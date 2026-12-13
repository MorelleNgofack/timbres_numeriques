<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Pays — Gestion CRUD de la table `pays`
// ============================================================
class Pays extends Model
{
    protected string $table = 'pays';
    protected string $pk    = 'id_pays';

    // Attributs privés
    private ?int    $idPays;
    private string  $nomPays;
    private string  $codePays;
    private string  $continent;
    private ?string $drapeauUrl;

    // --------------------------------------------------------
    // Getters
    // --------------------------------------------------------
    public function getIdPays():    ?int    { return $this->idPays;    }
    public function getNomPays():   string  { return $this->nomPays;   }
    public function getCodePays():  string  { return $this->codePays;  }
    public function getContinent(): string  { return $this->continent; }
    public function getDrapeauUrl():?string { return $this->drapeauUrl;}

    // --------------------------------------------------------
    // Setters avec validation basique
    // --------------------------------------------------------
    public function setNomPays(string $nom): void
    {
        $this->nomPays = trim($nom);
    }

    public function setCodePays(string $code): void
    {
        $this->codePays = strtoupper(trim($code));
    }

    public function setContinent(string $continent): void
    {
        $this->continent = trim($continent);
    }

    public function setDrapeauUrl(?string $url): void
    {
        $this->drapeauUrl = $url;
    }

    // --------------------------------------------------------
    // Insère un nouveau pays
    // --------------------------------------------------------
    public function creer(string $nom, string $code, string $continent, ?string $drapeau): int
    {
        $sql = "INSERT INTO pays (nom_pays, code_pays, continent, drapeau_url)
                VALUES (:nom, :code, :continent, :drapeau)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'       => trim($nom),
            ':code'      => strtoupper(trim($code)),
            ':continent' => $continent,
            ':drapeau'   => $drapeau,
        ]);
        return (int) $this->db->lastInsertId();
    }

    // --------------------------------------------------------
    // Met à jour un pays existant
    // --------------------------------------------------------
    public function modifier(int $id, string $nom, string $code, string $continent, ?string $drapeau): bool
    {
        $sql = "UPDATE pays
                SET nom_pays = :nom, code_pays = :code,
                    continent = :continent, drapeau_url = :drapeau
                WHERE id_pays = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nom'       => trim($nom),
            ':code'      => strtoupper(trim($code)),
            ':continent' => $continent,
            ':drapeau'   => $drapeau,
            ':id'        => $id,
        ]);
    }

    // --------------------------------------------------------
    // Recherche les pays dont le nom contient un mot-clé
    // --------------------------------------------------------
    public function rechercherParNom(string $motCle): array
    {
        $sql  = "SELECT * FROM pays WHERE nom_pays LIKE :motcle ORDER BY nom_pays";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':motcle' => '%' . trim($motCle) . '%']);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Récupère tous les pays triés par nom (pour les listes)
    // --------------------------------------------------------
    public function findAllTriesParNom(): array
    {
        return $this->findAll('nom_pays ASC');
    }

    // --------------------------------------------------------
    // Vérifie si un code pays existe déjà (hors mise à jour)
    // --------------------------------------------------------
    public function codeExiste(string $code, int $exceptId = 0): bool
    {
        $sql  = "SELECT COUNT(*) FROM pays WHERE code_pays = :code AND id_pays != :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':code' => strtoupper($code), ':id' => $exceptId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --------------------------------------------------------
    // Récupère un pays par son code (null si absent)
    // --------------------------------------------------------
    public function findParCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM pays WHERE code_pays = :code");
        $stmt->execute([':code' => strtoupper(trim($code))]);
        return $stmt->fetch() ?: null;
    }

    // --------------------------------------------------------
    // Récupère les continents distincts présents en base
    // --------------------------------------------------------
    public function getContinents(): array
    {
        $sql  = "SELECT DISTINCT continent FROM pays ORDER BY continent";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // --------------------------------------------------------
    // Admin : pays avec leur nombre de timbres (maquette 7.9)
    // --------------------------------------------------------
    public function findAllAvecNbTimbres(string $motCle = ''): array
    {
        $sql = "SELECT p.*, COUNT(t.id_timbre) AS nb_timbres
                FROM pays p
                LEFT JOIN timbres t ON t.id_pays = p.id_pays";
        $params = [];
        if ($motCle !== '') {
            $sql .= " WHERE p.nom_pays LIKE :q1 OR p.code_pays LIKE :q2 OR p.continent LIKE :q3";
            $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $motCle . '%';
        }
        $sql .= " GROUP BY p.id_pays ORDER BY p.nom_pays ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Supprime plusieurs pays (les timbres liés partent en cascade)
    // --------------------------------------------------------
    public function supprimerPlusieurs(array $ids): int
    {
        if (!$ids) {
            return 0;
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM pays WHERE id_pays IN ($marques)");
        $stmt->execute($ids);
        return $stmt->rowCount();
    }

    // --------------------------------------------------------
    // Nombre de timbres rattachés à une liste de pays
    // --------------------------------------------------------
    public function countTimbresLies(array $ids): int
    {
        if (!$ids) {
            return 0;
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM timbres WHERE id_pays IN ($marques)");
        $stmt->execute($ids);
        return (int) $stmt->fetchColumn();
    }

    // ========================================================
    // SITE PUBLIC — maquettes 7.1 et 7.6
    // ========================================================

    // --------------------------------------------------------
    // Page pays : filtre continent + recherche, avec le nombre
    // de timbres publiés par pays
    // --------------------------------------------------------
    private function wherePublic(string $continent, string $motCle, array &$params): string
    {
        $where = [];
        if ($continent !== '') {
            $where[] = 'p.continent = :continent';
            $params[':continent'] = $continent;
        }
        if ($motCle !== '') {
            $where[] = 'p.nom_pays LIKE :q';
            $params[':q'] = '%' . $motCle . '%';
        }
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    public function findPagePublic(string $continent, string $motCle, int $page, int $perPage): array
    {
        $params = [];
        $sql = "SELECT p.*,
                       (SELECT COUNT(*) FROM timbres t
                        WHERE t.id_pays = p.id_pays AND t.statut = 'VALIDE') AS nb_timbres
                FROM pays p"
             . $this->wherePublic($continent, $motCle, $params)
             . " ORDER BY nb_timbres DESC, p.nom_pays ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $cle => $val) {
            $stmt->bindValue($cle, $val);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countPublic(string $continent, string $motCle): int
    {
        $params = [];
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM pays p" . $this->wherePublic($continent, $motCle, $params));
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Pays les plus consultés (téléchargements), pour l'accueil
    // --------------------------------------------------------
    public function getPlusConsultes(int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id_pays, p.nom_pays, p.code_pays, p.drapeau_url,
                    (SELECT COUNT(*) FROM telechargements dl
                    INNER JOIN timbres t ON dl.id_timbre = t.id_timbre
                    WHERE t.id_pays = p.id_pays) AS nb_dl,
                    (SELECT COUNT(*) FROM timbres t
                    WHERE t.id_pays = p.id_pays AND t.statut = 'VALIDE') AS nb_timbres
            FROM pays p
            HAVING nb_timbres > 0
            ORDER BY nb_dl DESC, nb_timbres DESC, p.nom_pays ASC
            LIMIT :l"
        );
        $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }


    // --------------------------------------------------------
    // API (GET /v1/pays) : pays ayant au moins un timbre publié,
    // avec leur nombre de timbres, par ordre alphabétique
    // --------------------------------------------------------
    public function findAvecTimbresPublies(): array
    {
        return $this->db->query(
            "SELECT p.id_pays, p.nom_pays, p.code_pays, p.continent, p.drapeau_url,
                    COUNT(*) AS nb_timbres
            FROM pays p INNER JOIN timbres t ON t.id_pays = p.id_pays
            WHERE t.statut = 'VALIDE'
            GROUP BY p.id_pays, p.nom_pays, p.code_pays, p.continent, p.drapeau_url
            ORDER BY p.nom_pays ASC"
        )->fetchAll();
    }

}
