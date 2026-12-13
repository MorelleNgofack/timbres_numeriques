<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Timbre — Gestion CRUD de la table `timbres`
// ============================================================
class Timbre extends Model
{
    protected string $table = 'timbres';
    protected string $pk    = 'id_timbre';

    // Attributs privés
    private ?int    $idTimbre;
    private string  $titre;
    private ?string $imageUrl;
    private ?string $dateParution;
    private ?string $description;
    private float   $valeur;
    private string  $devise;
    private int     $idPays;
    private bool    $estDisponible;

    // --------------------------------------------------------
    // Getters
    // --------------------------------------------------------
    public function getIdTimbre():    ?int    { return $this->idTimbre;    }
    public function getTitre():       string  { return $this->titre;       }
    public function getImageUrl():    ?string { return $this->imageUrl;    }
    public function getDateParution():?string { return $this->dateParution;}
    public function getDescription(): ?string { return $this->description; }
    public function getValeur():      float   { return $this->valeur;      }
    public function getDevise():      string  { return $this->devise;      }
    public function getIdPays():      int     { return $this->idPays;      }
    public function estDisponible():  bool    { return $this->estDisponible;}

    // --------------------------------------------------------
    // Setters
    // --------------------------------------------------------
    public function setTitre(string $titre): void         { $this->titre       = trim($titre); }
    public function setImageUrl(?string $url): void       { $this->imageUrl    = $url; }
    public function setDateParution(?string $d): void     { $this->dateParution = $d; }
    public function setDescription(?string $desc): void   { $this->description = $desc; }
    public function setValeur(float $val): void           { $this->valeur      = $val; }
    public function setDevise(string $dev): void          { $this->devise      = trim($dev); }
    public function setIdPays(int $id): void              { $this->idPays      = $id; }
    public function setEstDisponible(bool $dispo): void   { $this->estDisponible = $dispo; }

    // --------------------------------------------------------
    // Récupère les timbres avec leur nom de pays (jointure)
    // --------------------------------------------------------
    public function findAllAvecPays(string $orderBy = 't.date_ajout DESC'): array
    {
        $sql = "SELECT t.*, p.nom_pays, p.code_pays, p.continent
                FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays
                ORDER BY {$orderBy}";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Récupère un timbre avec son pays
    // --------------------------------------------------------
    public function findByIdAvecPays(int $id): array|false
    {
        $sql = "SELECT t.*, p.nom_pays, p.code_pays, p.continent
                FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays
                WHERE t.id_timbre = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // --------------------------------------------------------
    // Recherche plein-texte sur titre et description
    // --------------------------------------------------------
    public function rechercher(string $motCle, int $idPays = 0): array
    {
        $params = [':motcle' => '%' . trim($motCle) . '%', ':motcle2' => '%' . trim($motCle) . '%'];
        $sql = "SELECT t.*, p.nom_pays
                FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays
                WHERE (t.titre LIKE :motcle OR t.description LIKE :motcle2)";

        if ($idPays > 0) {
            $sql .= " AND t.id_pays = :id_pays";
            $params[':id_pays'] = $idPays;
        }
        $sql .= " ORDER BY t.titre ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Filtre les timbres par pays
    // --------------------------------------------------------
    public function filtrerParPays(int $idPays): array
    {
        $sql = "SELECT t.*, p.nom_pays
                FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays
                WHERE t.id_pays = :id_pays
                ORDER BY t.titre ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id_pays' => $idPays]);
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Pagination avec jointure pays
    // --------------------------------------------------------
    public function findPageAvecPays(int $page, int $perPage, int $idPays = 0, string $motCle = ''): array
    {
        $offset = ($page - 1) * $perPage;
        $params = [];
        $where  = [];

        $sql = "SELECT t.*, p.nom_pays FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays";

        // Les timbres importés non encore validés restent invisibles
        $where[] = "t.statut = 'VALIDE'";
        if ($idPays > 0) {
            $where[] = "t.id_pays = :id_pays";
            $params[':id_pays'] = $idPays;
        }
        if ($motCle !== '') {
            $where[] = "(t.titre LIKE :motcle OR t.description LIKE :motcle2)";
            $params[':motcle']  = '%' . $motCle . '%';
            $params[':motcle2'] = '%' . $motCle . '%';
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= " ORDER BY t.date_ajout DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Compte pour la pagination filtrée
    // --------------------------------------------------------
    public function countFiltre(int $idPays = 0, string $motCle = ''): int
    {
        $params = [];
        $where  = [];
        $sql = "SELECT COUNT(*) FROM timbres t";

        $where[] = "t.statut = 'VALIDE'";
        if ($idPays > 0) {
            $where[] = "t.id_pays = :id_pays";
            $params[':id_pays'] = $idPays;
        }
        if ($motCle !== '') {
            $where[] = "(t.titre LIKE :motcle OR t.description LIKE :motcle2)";
            $params[':motcle']  = '%' . $motCle . '%';
            $params[':motcle2'] = '%' . $motCle . '%';
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Insère un nouveau timbre
    // --------------------------------------------------------
    public function creer(array $data): int
    {
        $sql = "INSERT INTO timbres
                    (titre, image_url, date_parution, precision_date, description, valeur, devise, id_pays,
                    est_disponible, source, empreinte_image)
                VALUES
                    (:titre, :image, :parution, :precision, :description, :valeur, :devise, :id_pays,                     :dispo, 'manuel', :empreinte)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':titre'       => trim($data['titre']),
            ':image'       => $data['image_url']     ?? null,
            ':parution'    => $data['date_parution']  ?? null,
            ':precision'   => ($data['precision_date'] ?? 'JOUR') === 'ANNEE' ? 'ANNEE' : 'JOUR',
            ':description' => $data['description']    ?? null,
            ':valeur'      => $data['valeur']         ?? 0,
            ':devise'      => $data['devise']         ?? 'EUR',
            ':id_pays'     => (int) $data['id_pays'],
            ':dispo'       => !empty($data['est_disponible']) ? 1 : 0,
            ':empreinte'   => $data['empreinte_image'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    // --------------------------------------------------------
    // Met à jour un timbre existant
    // --------------------------------------------------------
    public function modifier(int $id, array $data): bool
    {
        $sql = "UPDATE timbres
                SET titre = :titre, date_parution = :parution, precision_date = :precision,                    description = :description, valeur = :valeur,
                    devise = :devise, id_pays = :id_pays,
                    est_disponible = :dispo";

        // L'image n'est mise à jour que si un nouveau fichier est fourni
        if (!empty($data['image_url'])) {
            $sql .= ", image_url = :image, empreinte_image = :empreinte";
        }
        $sql .= " WHERE id_timbre = :id";

        $params = [
            ':titre'       => trim($data['titre']),
            ':parution'    => $data['date_parution']  ?? null,
            ':precision'   => ($data['precision_date'] ?? 'JOUR') === 'ANNEE' ? 'ANNEE' : 'JOUR',
            ':description' => $data['description']    ?? null,
            ':valeur'      => $data['valeur']         ?? 0,
            ':devise'      => $data['devise']         ?? 'EUR',
            ':id_pays'     => (int) $data['id_pays'],
            ':dispo'       => !empty($data['est_disponible']) ? 1 : 0,
            ':id'          => $id,
        ];

        if (!empty($data['image_url'])) {
            $params[':image']     = $data['image_url'];
            $params[':empreinte'] = $data['empreinte_image'] ?? null;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    // --------------------------------------------------------
    // Récupère les derniers timbres ajoutés (page d'accueil)
    // --------------------------------------------------------
    public function getDerniers(int $limite = 8): array
    {
        $sql = "SELECT t.*, p.nom_pays FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays
                WHERE t.est_disponible = 1 AND t.statut = 'VALIDE'
                ORDER BY t.date_ajout DESC
                LIMIT :limite";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Les timbres les plus téléchargés (statistiques)
    // --------------------------------------------------------
    public function getPopulaires(int $limite = 5): array
    {
        $sql = "SELECT t.*, p.nom_pays, COUNT(dl.id_download) AS nb_dl
                FROM timbres t
                LEFT JOIN telechargements dl ON t.id_timbre = dl.id_timbre
                INNER JOIN pays p ON t.id_pays = p.id_pays
                GROUP BY t.id_timbre
                ORDER BY nb_dl DESC
                LIMIT :limite";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ========================================================
    // ADMINISTRATION — liste filtrée, doublons, validation
    // ========================================================

    // --------------------------------------------------------
    // Construit la clause WHERE des filtres admin
    // Filtres : q (texte), pays, dispo (0/1), statut
    // --------------------------------------------------------
    private function whereAdmin(array $filtres, array &$params): string
    {
        $where = [];
        if (($filtres['q'] ?? '') !== '') {
            $where[] = "(t.titre LIKE :q1 OR t.description LIKE :q2 OR p.nom_pays LIKE :q3)";
            // Un paramètre nommé ne peut servir qu'une fois (requêtes préparées natives)
            $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $filtres['q'] . '%';
        }
        if ((int) ($filtres['pays'] ?? 0) > 0) {
            $where[] = "t.id_pays = :pays";
            $params[':pays'] = (int) $filtres['pays'];
        }
        if (in_array($filtres['dispo'] ?? '', ['0', '1'], true)) {
            $where[] = "t.est_disponible = :dispo";
            $params[':dispo'] = (int) $filtres['dispo'];
        }
        if (in_array($filtres['statut'] ?? '', ['EN_ATTENTE', 'VALIDE', 'REJETE'], true)) {
            $where[] = "t.statut = :statut";
            $params[':statut'] = $filtres['statut'];
        }
        return $where ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    // --------------------------------------------------------
    // Page de la liste admin (avec pays + nb de téléchargements)
    // --------------------------------------------------------
    // Colonnes que l'on peut classer dans la liste admin (flèche à côté du titre)
    public const TRIS_ADMIN = ['titre', 'pays', 'date', 'valeur', 'dispo', 'statut'];

    // $tri : une valeur de TRIS_ADMIN ('' = derniers ajoutés) ; $ordre : 'asc' ou 'desc'
    public function findPageAdmin(int $page, int $perPage, array $filtres, string $tri = '', string $ordre = 'asc'): array
    {
        // Ordre choisi dans une liste fermée : jamais de texte de l'URL dans la requête
        $sens = $ordre === 'desc' ? 'DESC' : 'ASC';
        $ordreSql = match ($tri) {
            'titre'  => "t.titre $sens",
            'pays'   => "p.nom_pays $sens, t.titre ASC",
            'date'   => "t.date_parution IS NULL, t.date_parution $sens",   // sans date : à la fin
            'valeur' => "t.valeur $sens",
            'dispo'  => "t.est_disponible $sens",
            'statut' => "FIELD(t.statut, 'EN_ATTENTE', 'VALIDE', 'REJETE') $sens",
            default  => 't.date_ajout DESC',
        } . ', t.id_timbre DESC';
        $params = [];
        $sql = "SELECT t.*, p.nom_pays, p.code_pays,
                       (SELECT COUNT(*) FROM telechargements dl WHERE dl.id_timbre = t.id_timbre) AS nb_dl
                FROM timbres t
                INNER JOIN pays p ON t.id_pays = p.id_pays"
             . $this->whereAdmin($filtres, $params)
             . " ORDER BY {$ordreSql} LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $cle => $val) {
            $stmt->bindValue($cle, $val);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAdmin(array $filtres): int
    {
        $params = [];
        $sql = "SELECT COUNT(*) FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays"
             . $this->whereAdmin($filtres, $params);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Nombre de timbres par statut d'import
    // --------------------------------------------------------
    public function countParStatut(string $statut): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM timbres WHERE statut = :s");
        $stmt->execute([':s' => $statut]);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // DOUBLONS — un timbre existe-t-il déjà ?
    // --------------------------------------------------------

    // Même référence chez la source (ex : commons:123456)
    public function findParRefExterne(string $ref): array|false
    {
        $stmt = $this->db->prepare("SELECT id_timbre, titre FROM timbres WHERE ref_externe = :ref LIMIT 1");
        $stmt->execute([':ref' => $ref]);
        return $stmt->fetch();
    }

    // Même fichier image : SHA-1 du fichier stocké OU de l'original chez la source
    public function findParEmpreinte(string $sha1, int $exceptId = 0): array|false
    {
        $this->completerEmpreintes();
        $stmt = $this->db->prepare(
            "SELECT id_timbre, titre FROM timbres
             WHERE (empreinte_image = :sha1 OR empreinte_source = :sha2) AND id_timbre != :id LIMIT 1"
        );
        $sha1 = strtolower($sha1);
        $stmt->execute([':sha1' => $sha1, ':sha2' => $sha1, ':id' => $exceptId]);
        return $stmt->fetch();
    }

    // Calcule l'empreinte des timbres qui n'en ont pas encore
    // (timbres saisis avant la mise en place du contrôle des doublons)
    public function completerEmpreintes(): void
    {
        static $fait = false;
        if ($fait) {
            return;
        }
        $fait = true;
        $lignes = $this->db->query(
            "SELECT id_timbre, image_url FROM timbres WHERE empreinte_image IS NULL AND image_url IS NOT NULL"
        )->fetchAll();
        $maj = $this->db->prepare("UPDATE timbres SET empreinte_image = :sha WHERE id_timbre = :id");
        foreach ($lignes as $l) {
            $chemin = ROOT_PATH . '/assets/' . $l['image_url'];
            if (is_file($chemin)) {
                $maj->execute([':sha' => sha1_file($chemin), ':id' => $l['id_timbre']]);
            }
        }
    }

    // Même titre (sans tenir compte de la casse) dans le même pays : doublon probable
    public function findParTitre(string $titre, int $idPays, int $exceptId = 0): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT id_timbre, titre FROM timbres
             WHERE id_pays = :pays AND id_timbre != :id
               AND LOWER(TRIM(titre)) = LOWER(TRIM(:titre)) LIMIT 1"
        );
        $stmt->execute([':pays' => $idPays, ':id' => $exceptId, ':titre' => $titre]);
        return $stmt->fetch();
    }

    // Référence exclue (timbre importé puis supprimé / rejeté)
    public function estExclue(string $ref): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM references_exclues WHERE ref_externe = :ref");
        $stmt->execute([':ref' => $ref]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // --------------------------------------------------------
    // Insère un timbre provenant d'un import (statut EN_ATTENTE,
    // invisible côté public tant qu'il n'est pas validé)
    // --------------------------------------------------------
    public function creerDepuisImport(array $d): int
    {
        $sql = "INSERT INTO timbres
                        (titre, image_url, date_parution, precision_date, description, valeur, devise, id_pays,
                    est_disponible, statut, source, ref_externe, source_url, licence, auteur,
                    date_import, empreinte_image, empreinte_source)
                VALUES
                    (:titre, :image, :parution, :precision, :description, :valeur, :devise, :id_pays,
                    0, 'EN_ATTENTE', :source, :ref, :url, :licence, :auteur,
                    NOW(), :empreinte, :empreinte_source)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':titre'       => mb_substr($d['titre'], 0, 200),
            ':image'       => $d['image_url'],
            ':parution'    => $d['date_parution'] ?? null,
                // Année seule connue (ex : Commons) => ANNEE, sinon date exacte
            ':precision'   => ($d['precision_date'] ?? 'JOUR') === 'ANNEE' ? 'ANNEE' : 'JOUR',
            ':description' => $d['description'] ?? null,
            ':valeur'      => $d['valeur'] ?? 0,
            ':devise'      => $d['devise'] ?? 'EUR',
            ':id_pays'     => (int) $d['id_pays'],
            ':source'      => $d['source'],
            ':ref'         => $d['ref_externe'],
            ':url'         => mb_substr($d['source_url'] ?? '', 0, 500),
            ':licence'     => mb_substr($d['licence'] ?? '', 0, 100),
            ':auteur'      => mb_substr($d['auteur'] ?? '', 0, 255),
            ':empreinte'   => strtolower($d['empreinte_image']),
            ':empreinte_source' => strtolower($d['empreinte_source']),
        ]);
        return (int) $this->db->lastInsertId();
    }

    // --------------------------------------------------------
    // Insère un timbre de l'ajout en lot. Publié directement si
    // demandé ET si ses données sont complètes, sinon EN_ATTENTE
    // (à compléter dans l'écran Validation).
    // Retourne ['id' => int, 'publie' => bool, 'problemes' => [...]]
    // --------------------------------------------------------
    public function creerEnLot(array $d, bool $publier): array
    {
        $problemes = $this->controlerDonnees($d);
        $publie    = $publier && !$problemes;
        $sql = "INSERT INTO timbres
                    (titre, image_url, date_parution, description, valeur, devise, id_pays,
                     est_disponible, statut, source, date_import, empreinte_image)
                VALUES
                    (:titre, :image, :parution, :description, :valeur, :devise, :id_pays,
                     :dispo, :statut, 'manuel', NOW(), :empreinte)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':titre'       => mb_substr(trim($d['titre']), 0, 200),
            ':image'       => $d['image_url'],
            ':parution'    => $d['date_parution'] ?: null,
            ':description' => $d['description'] ?: null,
            ':valeur'      => $d['valeur'],
            ':devise'      => $d['devise'],
            ':id_pays'     => (int) $d['id_pays'],
            ':dispo'       => $publie ? 1 : 0,
            ':statut'      => $publie ? 'VALIDE' : 'EN_ATTENTE',
            ':empreinte'   => $d['empreinte_image'],
        ]);
        return ['id' => (int) $this->db->lastInsertId(), 'publie' => $publie, 'problemes' => $problemes];
    }

    // --------------------------------------------------------
    // Timbres en attente de validation
    // --------------------------------------------------------
    public function findEnAttente(): array
    {
        $sql = "SELECT t.*, p.nom_pays, p.code_pays
                FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays
                WHERE t.statut = 'EN_ATTENTE'
                ORDER BY t.date_import DESC, t.id_timbre DESC";
        return $this->db->query($sql)->fetchAll();
    }

    // --------------------------------------------------------
    // Liste les problèmes empêchant la validation d'un timbre
    // (vide = données conformes au dossier d'analyse §4.2)
    // --------------------------------------------------------
    public function controlerDonnees(array $t): array
    {
        $problemes = [];
        if (trim($t['titre'] ?? '') === '') {
            $problemes[] = 'titre manquant';
        }
        if (empty($t['image_url'])) {
            $problemes[] = 'image manquante';
        }
        if (empty($t['date_parution'])) {
            $problemes[] = 'date de parution manquante';
        }
        if (!isset($t['valeur']) || (float) $t['valeur'] < 0) {
            $problemes[] = 'valeur invalide';
        }
        if (!empty($t['titre']) && !empty($t['id_pays'])
            && $this->findParTitre($t['titre'], (int) $t['id_pays'], (int) ($t['id_timbre'] ?? 0))) {
            $problemes[] = 'un timbre du même titre existe déjà dans ce pays';
        }
        return $problemes;
    }

    // --------------------------------------------------------
    // Valide un timbre : il devient visible sur le site
    // --------------------------------------------------------
    public function valider(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE timbres SET statut = 'VALIDE', est_disponible = 1 WHERE id_timbre = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    // --------------------------------------------------------
    // Supprime des timbres. Ceux qui viennent d'un import sont
    // mémorisés dans references_exclues pour ne jamais revenir.
    // Retourne le nombre de timbres supprimés.
    // --------------------------------------------------------
    public function supprimerPlusieurs(array $ids, bool $exclure, string $motif, string $auteur): int
    {
        if (!$ids) {
            return 0;
        }
        $marques = implode(',', array_fill(0, count($ids), '?'));

        $this->db->beginTransaction();
        try {
            if ($exclure) {
                $sel = $this->db->prepare(
                    "SELECT ref_externe, titre FROM timbres
                     WHERE id_timbre IN ($marques) AND ref_externe IS NOT NULL"
                );
                $sel->execute($ids);
                $ins = $this->db->prepare(
                    "INSERT IGNORE INTO references_exclues (ref_externe, titre, motif, exclu_par)
                     VALUES (:ref, :titre, :motif, :par)"
                );
                foreach ($sel->fetchAll() as $row) {
                    $ins->execute([
                        ':ref'   => $row['ref_externe'],
                        ':titre' => $row['titre'],
                        ':motif' => $motif,
                        ':par'   => $auteur,
                    ]);
                }
            }
            $del = $this->db->prepare("DELETE FROM timbres WHERE id_timbre IN ($marques)");
            $del->execute($ids);
            $nb = $del->rowCount();
            $this->db->commit();
            return $nb;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // --------------------------------------------------------
    // Derniers timbres importés (tableau de bord)
    // --------------------------------------------------------
    public function getDerniersImports(int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.id_timbre, t.titre, t.statut, t.date_import, t.image_url, p.nom_pays
             FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays
             WHERE t.date_import IS NOT NULL
             ORDER BY t.date_import DESC, t.id_timbre DESC LIMIT :l"
        );
        $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ========================================================
    // SITE PUBLIC — maquettes 7.1 à 7.3
    // Seuls les timbres validés sont visibles
    // ========================================================

    // --------------------------------------------------------
    // Catalogue (maquette 7.2) : filtres pays[], continents[],
    // période (année de/à) et mot-clé
    // --------------------------------------------------------
    private function whereCatalogue(array $f, array &$params): string
    {
        $where = ["t.statut = 'VALIDE'"];
        // Seulement les timbres téléchargeables (case « disponible »)
        if (!empty($f['disponibles'])) {
            $where[] = 't.est_disponible = 1';
        }
        // Seulement les timbres cochés (« Télécharger la sélection »)
        if (isset($f['ids'])) {
            $ids  = array_values(array_filter(array_map('intval', $f['ids']))) ?: [0];
            $cles = [];
            foreach ($ids as $i => $id) {
                $cles[] = ":id$i";
                $params[":id$i"] = $id;
            }
            $where[] = 't.id_timbre IN (' . implode(',', $cles) . ')';
        }
        $pays = array_values(array_filter(array_map('intval', $f['pays'] ?? [])));
        if ($pays) {
            $cles = [];
            foreach ($pays as $i => $id) {
                $cles[] = ":pays$i";
                $params[":pays$i"] = $id;
            }
            $where[] = 't.id_pays IN (' . implode(',', $cles) . ')';
        }
        $continents = array_values(array_filter($f['continents'] ?? [], 'is_string'));
        if ($continents) {
            $cles = [];
            foreach ($continents as $i => $c) {
                $cles[] = ":cont$i";
                $params[":cont$i"] = $c;
            }
            $where[] = 'p.continent IN (' . implode(',', $cles) . ')';
        }
        if (!empty($f['de'])) {
            $where[] = 'YEAR(t.date_parution) >= :de';
            $params[':de'] = (int) $f['de'];
        }
        if (!empty($f['a'])) {
            $where[] = 'YEAR(t.date_parution) <= :a';
            $params[':a'] = (int) $f['a'];
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(t.titre LIKE :q1 OR t.description LIKE :q2 OR p.nom_pays LIKE :q3)';
            $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $f['q'] . '%';
        }
        return ' WHERE ' . implode(' AND ', $where);
    }

    // $classer : '' (derniers ajoutés), 'asc' ou 'desc' (date de parution)
    public function findCatalogue(array $filtres, int $page, int $perPage, string $classer = ''): array
    {
        // Ordre choisi dans une liste fermée (jamais de texte de l'URL dans la requête)
        // Les timbres sans date de parution sont toujours placés à la fin
        $ordre = match ($classer) {
            'asc'   => 't.date_parution IS NULL, t.date_parution ASC, t.id_timbre ASC',
            'desc'  => 't.date_parution IS NULL, t.date_parution DESC, t.id_timbre DESC',
            default => 't.date_ajout DESC, t.id_timbre DESC',
        };
        $params = [];
        $sql = "SELECT t.*, p.nom_pays, p.continent, p.drapeau_url
                FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays"
             . $this->whereCatalogue($filtres, $params)
             . " ORDER BY {$ordre} LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $cle => $val) {
            $stmt->bindValue($cle, $val);
        }
        $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Tous les timbres téléchargeables du catalogue filtré
    // (téléchargement complet en .zip), rangés par pays
    public function findCatalogueTelechargeables(array $filtres): array
    {
        $params = [];
        $sql = "SELECT t.*, p.nom_pays, p.continent
                FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays"
             . $this->whereCatalogue($filtres + ['disponibles' => true], $params)
             . " ORDER BY p.nom_pays, t.titre, t.id_timbre";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countCatalogue(array $filtres): int
    {
        $params = [];
        $sql = "SELECT COUNT(*) FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays"
             . $this->whereCatalogue($filtres, $params);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Timbres à la une (maquette 7.1) : les plus téléchargés,
    // complétés par les plus récents
    // --------------------------------------------------------
    public function getALaUne(int $limite = 4): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, p.nom_pays, p.drapeau_url,
                    (SELECT COUNT(*) FROM telechargements dl WHERE dl.id_timbre = t.id_timbre) AS nb_dl
             FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays
             WHERE t.statut = 'VALIDE' AND t.est_disponible = 1
             ORDER BY nb_dl DESC, t.date_ajout DESC, t.id_timbre DESC
             LIMIT :l"
        );
        $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Accueil : derniers timbres publiés (un timbre importé puis
    // validé y apparaît aussitôt), hors timbres déjà à la une
    // --------------------------------------------------------
    public function getDerniersAjouts(int $limite = 4, array $exclus = []): array
    {
        $exclus = array_map('intval', $exclus) ?: [0];
        $marques = implode(',', array_fill(0, count($exclus), '?'));
        $stmt = $this->db->prepare(
            "SELECT t.*, p.nom_pays, p.drapeau_url
             FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays
             WHERE t.statut = 'VALIDE' AND t.est_disponible = 1 AND t.id_timbre NOT IN ($marques)
             ORDER BY t.date_ajout DESC, t.id_timbre DESC
             LIMIT ?"
        );
        foreach ($exclus as $i => $id) {
            $stmt->bindValue($i + 1, $id, PDO::PARAM_INT);
        }
        $stmt->bindValue(count($exclus) + 1, $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // --------------------------------------------------------
    // Détail public (maquette 7.3) : timbre validé uniquement
    // --------------------------------------------------------
    public function findPublic(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, p.nom_pays, p.code_pays, p.continent, p.drapeau_url
             FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays
             WHERE t.id_timbre = :id AND t.statut = 'VALIDE' LIMIT 1"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    // --------------------------------------------------------
    // Timbres similaires : même pays d'abord, puis même continent
    // --------------------------------------------------------
    public function findSimilaires(array $timbre, int $limite = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.id_timbre, t.titre, t.image_url, p.nom_pays
             FROM timbres t INNER JOIN pays p ON t.id_pays = p.id_pays
             WHERE t.statut = 'VALIDE' AND t.id_timbre != :id
             ORDER BY (t.id_pays = :pays) DESC, (p.continent = :cont) DESC, t.date_ajout DESC
             LIMIT :l"
        );
        $stmt->bindValue(':id', (int) $timbre['id_timbre'], PDO::PARAM_INT);
        $stmt->bindValue(':pays', (int) $timbre['id_pays'], PDO::PARAM_INT);
        $stmt->bindValue(':cont', $timbre['continent']);
        $stmt->bindValue(':l', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
