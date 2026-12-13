<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Utilisateur — Gestion des comptes membres
// ============================================================
class Utilisateur extends Model
{
    protected string $table = 'utilisateurs';
    protected string $pk    = 'id_utilisateur';

    // Attributs privés
    private ?int    $idUtilisateur;
    private string  $nom;
    private string  $prenom;
    private string  $email;
    private string  $motDePasse;
    private bool    $estActif;
    private ?string $photoProfil;

    // --------------------------------------------------------
    // Getters
    // --------------------------------------------------------
    public function getIdUtilisateur(): ?int    { return $this->idUtilisateur; }
    public function getNom():           string  { return $this->nom;           }
    public function getPrenom():        string  { return $this->prenom;        }
    public function getEmail():         string  { return $this->email;         }
    public function estActif():         bool    { return $this->estActif;      }
    public function getPhotoProfil():   ?string { return $this->photoProfil;   }

    // --------------------------------------------------------
    // Setters
    // --------------------------------------------------------
    public function setNom(string $nom): void           { $this->nom          = trim($nom); }
    public function setPrenom(string $prenom): void     { $this->prenom       = trim($prenom); }
    public function setEmail(string $email): void       { $this->email        = trim($email); }
    public function setEstActif(bool $actif): void      { $this->estActif     = $actif; }
    public function setPhotoProfil(?string $url): void  { $this->photoProfil  = $url; }

    // Le mot de passe est toujours hashé avant stockage
    public function setMotDePasse(string $mdp): void
    {
        $this->motDePasse = password_hash($mdp, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    // --------------------------------------------------------
    // Inscription d'un nouvel utilisateur
    // --------------------------------------------------------
    public function inscrire(string $nom, string $prenom, string $email, string $mdp): int
    {
        $sql = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe)
                VALUES (:nom, :prenom, :email, :mdp)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'    => trim($nom),
            ':prenom' => trim($prenom),
            ':email'  => trim($email),
            ':mdp'    => password_hash($mdp, PASSWORD_BCRYPT, ['cost' => 12]),
        ]);
        return (int) $this->db->lastInsertId();
    }

    // --------------------------------------------------------
    // Authentification : retourne le tableau utilisateur ou false
    // --------------------------------------------------------
    public function authentifier(string $email, string $mdp): array|false
    {
        $sql  = "SELECT * FROM utilisateurs WHERE email = :email AND est_actif = 1 LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim($email)]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            return $user;
        }
        return false;
    }

    // --------------------------------------------------------
    // Vérifie si un email est déjà utilisé
    // --------------------------------------------------------
    public function emailExiste(string $email, int $exceptId = 0): bool
    {
        $sql  = "SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id_utilisateur != :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim($email), ':id' => $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --------------------------------------------------------
    // Mise à jour du profil (sans changer le mot de passe)
    // --------------------------------------------------------
    public function modifierProfil(int $id, string $nom, string $prenom, string $email, ?string $photo): bool
    {
        $sql = "UPDATE utilisateurs
                SET nom = :nom, prenom = :prenom, email = :email, photo_profil = :photo
                WHERE id_utilisateur = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nom'    => trim($nom),
            ':prenom' => trim($prenom),
            ':email'  => trim($email),
            ':photo'  => $photo,
            ':id'     => $id,
        ]);
    }

    // --------------------------------------------------------
    // Mise à jour du mot de passe uniquement
    // --------------------------------------------------------
    public function changerMotDePasse(int $id, string $nouveauMdp): bool
    {
        $sql  = "UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id_utilisateur = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':mdp' => password_hash($nouveauMdp, PASSWORD_BCRYPT, ['cost' => 12]),
            ':id'  => $id,
        ]) && $this->deconnecterTelephones($id);
    }

    // --------------------------------------------------------
    // Récupère les utilisateurs pour l'admin (avec stats)
    // --------------------------------------------------------
    public function findAllAvecStats(): array
    {
        $sql = "SELECT u.*,
                    COUNT(dl.id_download) AS nb_telechargements
                FROM utilisateurs u
                LEFT JOIN telechargements dl ON u.id_utilisateur = dl.id_utilisateur
                GROUP BY u.id_utilisateur
                ORDER BY u.date_inscription DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Activer / désactiver un compte
    // --------------------------------------------------------
    public function toggleActif(int $id): bool
    {
        $sql  = "UPDATE utilisateurs SET est_actif = NOT est_actif WHERE id_utilisateur = :id";
        $stmt = $this->db->prepare($sql);
        // Un compte bloqué est aussi déconnecté de ses téléphones
        // (un compte débloqué n'a de toute façon aucun jeton)
        return $stmt->execute([':id' => $id]) && $this->deconnecterTelephones($id);
    }

    // --------------------------------------------------------
    // Supprime plusieurs comptes (leurs téléchargements restent,
    // id_utilisateur passe à NULL — dossier §5.2)
    // --------------------------------------------------------
    public function supprimerPlusieurs(array $ids): int
    {
        if (!$ids) {
            return 0;
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM utilisateurs WHERE id_utilisateur IN ($marques)");
        $stmt->execute($ids);
        return $stmt->rowCount();
    }

    // --------------------------------------------------------
    // « Se souvenir de moi » (maquette 7.4)
    // Le jeton est stocké hashé : une fuite de la base ne
    // permet pas de se connecter avec.
    // --------------------------------------------------------
    public function creerJetonSouvenir(int $id, int $jours): string
    {
        $jeton = bin2hex(random_bytes(32));
        $stmt  = $this->db->prepare(
            "UPDATE utilisateurs
             SET jeton_souvenir = :h, jeton_expiration = DATE_ADD(NOW(), INTERVAL :j DAY)
             WHERE id_utilisateur = :id"
        );
        $stmt->execute([':h' => hash('sha256', $jeton), ':j' => $jours, ':id' => $id]);
        return $jeton;
    }

    public function findParJetonSouvenir(string $jeton): array|false
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return false;
        }
        $stmt = $this->db->prepare(
            "SELECT * FROM utilisateurs
             WHERE jeton_souvenir = :h AND jeton_expiration > NOW() AND est_actif = 1 LIMIT 1"
        );
        $stmt->execute([':h' => hash('sha256', $jeton)]);
        return $stmt->fetch();
    }

    public function oublierJetonSouvenir(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE utilisateurs SET jeton_souvenir = NULL, jeton_expiration = NULL WHERE id_utilisateur = :id"
        );
        $stmt->execute([':id' => $id]);
    }

    // --------------------------------------------------------
    // Vérifie le mot de passe actuel (paramètres du compte)
    // --------------------------------------------------------
    public function verifierMotDePasse(int $id, string $mdp): bool
    {
        $stmt = $this->db->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id_utilisateur = :id");
        $stmt->execute([':id' => $id]);
        $hash = $stmt->fetchColumn();
        return $hash !== false && password_verify($mdp, $hash);
    }

    // --------------------------------------------------------
    // Bon mot de passe mais compte bloqué : l'application
    // affiche alors « compte bloqué » (403) au lieu de
    // « mot de passe incorrect ». Sans le bon mot de passe,
    // on n'apprend rien sur le compte.
    // --------------------------------------------------------
    public function estBloque(string $email, string $mdp): bool
    {
        $stmt = $this->db->prepare("SELECT mot_de_passe FROM utilisateurs WHERE email = :email AND est_actif = 0 LIMIT 1");
        $stmt->execute([':email' => trim($email)]);
        $hash = $stmt->fetchColumn();
        return $hash !== false && password_verify($mdp, $hash);
    }

    // --------------------------------------------------------
    // Supprime les jetons de l'application mobile (dossier 10.3)
    // --------------------------------------------------------
    private function deconnecterTelephones(int $id): bool
    {
        return $this->db->prepare("DELETE FROM jetons_api WHERE id_utilisateur = :id")->execute([':id' => $id]);
    }
}
