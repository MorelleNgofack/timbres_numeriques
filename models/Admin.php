<?php
require_once __DIR__ . '/Model.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Modèle Admin — Authentification des administrateurs
// ============================================================
class Admin extends Model
{
    protected string $table = 'administrateurs';
    protected string $pk    = 'id_admin';

    private ?int   $idAdmin;
    private string $nom;
    private string $prenom;
    private string $email;
    private int    $niveauAcces;

    // --------------------------------------------------------
    // Getters
    // --------------------------------------------------------
    public function getIdAdmin():     ?int   { return $this->idAdmin;     }
    public function getNom():         string { return $this->nom;         }
    public function getPrenom():      string { return $this->prenom;      }
    public function getEmail():       string { return $this->email;       }
    public function getNiveauAcces(): int    { return $this->niveauAcces; }

    // --------------------------------------------------------
    // Authentification administrateur
    // --------------------------------------------------------
    public function authentifier(string $email, string $mdp): array|false
    {
        $sql  = "SELECT * FROM administrateurs WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim($email)]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($mdp, $admin['mot_de_passe'])) {
            return $admin;
        }
        return false;
    }

    // --------------------------------------------------------
    // Statistiques pour le tableau de bord
    // --------------------------------------------------------
    public function getStatistiques(): array
    {
        $stats = [];

        $stats['nb_timbres']       = (int) $this->db->query("SELECT COUNT(*) FROM timbres")->fetchColumn();
        $stats['nb_pays']          = (int) $this->db->query("SELECT COUNT(*) FROM pays")->fetchColumn();
        $stats['nb_utilisateurs']  = (int) $this->db->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
        $stats['nb_telechargements']=(int) $this->db->query("SELECT COUNT(*) FROM telechargements")->fetchColumn();

        // Téléchargements du mois en cours
        $stats['dl_mois'] = (int) $this->db->query(
            "SELECT COUNT(*) FROM telechargements
             WHERE MONTH(date_download) = MONTH(NOW())
             AND YEAR(date_download) = YEAR(NOW())"
        )->fetchColumn();

        return $stats;
    }

    // --------------------------------------------------------
    // Gestion des comptes administrateurs (super admin)
    // --------------------------------------------------------
    public function lister(): array
    {
        return $this->db->query(
            "SELECT id_admin, nom, prenom, email, niveau_acces, derniere_connexion, date_creation
             FROM administrateurs ORDER BY niveau_acces DESC, nom, prenom"
        )->fetchAll();
    }

    public function creer(string $nom, string $prenom, string $email, string $mdp, int $niveau): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO administrateurs (nom, prenom, email, mot_de_passe, niveau_acces)
             VALUES (:nom, :prenom, :email, :mdp, :niveau)"
        );
        $stmt->execute([
            ':nom'    => trim($nom),
            ':prenom' => trim($prenom),
            ':email'  => trim($email),
            ':mdp'    => password_hash($mdp, PASSWORD_BCRYPT, ['cost' => 12]),
            ':niveau' => $niveau === 2 ? 2 : 1,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, string $nom, string $prenom, string $email, int $niveau): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE administrateurs SET nom = :nom, prenom = :prenom, email = :email, niveau_acces = :niveau
             WHERE id_admin = :id"
        );
        return $stmt->execute([
            ':nom'    => trim($nom),
            ':prenom' => trim($prenom),
            ':email'  => trim($email),
            ':niveau' => $niveau === 2 ? 2 : 1,
            ':id'     => $id,
        ]);
    }

    public function changerMotDePasse(int $id, string $mdp): bool
    {
        $stmt = $this->db->prepare("UPDATE administrateurs SET mot_de_passe = :mdp WHERE id_admin = :id");
        return $stmt->execute([':mdp' => password_hash($mdp, PASSWORD_BCRYPT, ['cost' => 12]), ':id' => $id]);
    }

    public function verifierMotDePasse(int $id, string $mdp): bool
    {
        $stmt = $this->db->prepare("SELECT mot_de_passe FROM administrateurs WHERE id_admin = :id");
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash !== false && password_verify($mdp, $hash);
    }

    public function emailExiste(string $email, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM administrateurs WHERE email = :email AND id_admin != :id");
        $stmt->execute([':email' => trim($email), ':id' => $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // Nombre de super administrateurs (hors $exceptId)
    public function compterSupers(int $exceptId = 0): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM administrateurs WHERE niveau_acces = 2 AND id_admin != :id");
        $stmt->execute([':id' => $exceptId]);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Mémorise la date de dernière connexion (dossier §4.5)
    // --------------------------------------------------------
    public function noterConnexion(int $idAdmin): void
    {
        $stmt = $this->db->prepare(
            "UPDATE administrateurs SET derniere_connexion = NOW() WHERE id_admin = :id"
        );
        $stmt->execute([':id' => $idAdmin]);
    }

    // --------------------------------------------------------
    // Statistiques détaillées (maquette 7.10)
    // --------------------------------------------------------
    public function getStatistiquesDetaillees(): array
    {
        $stats = [];
        $stats['total_dl'] = (int) $this->db->query("SELECT COUNT(*) FROM telechargements")->fetchColumn();

        // Top 5 des timbres les plus téléchargés
        $stats['top_timbres'] = $this->db->query(
            "SELECT t.id_timbre, t.titre, p.nom_pays, COUNT(*) AS nb
             FROM telechargements dl
             INNER JOIN timbres t ON dl.id_timbre = t.id_timbre
             INNER JOIN pays p    ON t.id_pays   = p.id_pays
             GROUP BY t.id_timbre, t.titre, p.nom_pays
             ORDER BY nb DESC, t.titre ASC
             LIMIT 5"
        )->fetchAll();

        // Pays le plus populaire (en téléchargements)
        $stats['top_pays'] = $this->db->query(
            "SELECT p.nom_pays, COUNT(*) AS nb
             FROM telechargements dl
             INNER JOIN timbres t ON dl.id_timbre = t.id_timbre
             INNER JOIN pays p    ON t.id_pays   = p.id_pays
             GROUP BY p.id_pays, p.nom_pays
             ORDER BY nb DESC LIMIT 1"
        )->fetch() ?: null;

        // Téléchargements par mois sur les 12 derniers mois (mois vides = 0)
        $lignes = $this->db->query(
            "SELECT DATE_FORMAT(date_download, '%Y-%m') AS mois, COUNT(*) AS nb
             FROM telechargements
             WHERE date_download >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 11 MONTH)
             GROUP BY mois"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $stats['par_mois'] = [];
        $debut = new DateTime('first day of this month');
        $debut->modify('-11 months');
        for ($i = 0; $i < 12; $i++) {
            $cle = $debut->format('Y-m');
            $stats['par_mois'][] = [
                'mois'  => $cle,
                'label' => mois_fr((int) $debut->format('n'), true) . ' ' . $debut->format('y'),
                'nb'    => (int) ($lignes[$cle] ?? 0),
            ];
            $debut->modify('+1 month');
        }

        // Répartition des téléchargements par continent
        $stats['par_continent'] = $this->db->query(
            "SELECT p.continent, COUNT(*) AS nb
             FROM telechargements dl
             INNER JOIN timbres t ON dl.id_timbre = t.id_timbre
             INNER JOIN pays p    ON t.id_pays   = p.id_pays
             GROUP BY p.continent
             ORDER BY p.continent"
        )->fetchAll();

        // Origine des timbres du catalogue
        $stats['par_source'] = $this->db->query(
            "SELECT COALESCE(source, 'manuel') AS source, statut, COUNT(*) AS nb
             FROM timbres GROUP BY COALESCE(source, 'manuel'), statut"
        )->fetchAll();

        return $stats;
    }
}
