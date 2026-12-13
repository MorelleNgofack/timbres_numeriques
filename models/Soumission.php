<?php
require_once __DIR__ . '/Model.php';

// ============================================================
// Modèle Soumission — table `soumissions_timbres` (dossier §6.3, §8.9)
// Timbres proposés par les utilisateurs, en attente de l'avis
// d'un administrateur (accepté → timbre publié, refusé → motif).
//
// Les photos sont rangées dans assets/uploads/soumissions :
// dossier INTERDIT au web (.htaccess + routeur.php), car une photo
// non validée ne doit pas être visible de tous. Elles sont
// incluses dans les sauvegardes .zip comme les autres images.
// ============================================================
class Soumission extends Model
{
    protected string $table = 'soumissions_timbres';
    protected string $pk    = 'id_soumission';

    // --------------------------------------------------------
    // Enregistre une proposition (statut EN_ATTENTE)
    // $d : id_utilisateur, titre, id_pays OU code_pays_monde (l'autre à null),
    //      date_parution, precision_date, valeur, devise, description,
    //      image_chemin, empreinte_image
    // --------------------------------------------------------
    public function creer(array $d): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO soumissions_timbres
                (id_utilisateur, titre, id_pays, code_pays_monde, date_parution, precision_date,
                 valeur, devise, description, image_chemin, empreinte_image)
            VALUES
                (:id_utilisateur, :titre, :id_pays, :code_pays_monde, :date_parution, :precision_date,
                 :valeur, :devise, :description, :image_chemin, :empreinte_image)
        ");
        $stmt->execute([
            ':id_utilisateur'  => $d['id_utilisateur'],
            ':titre'           => $d['titre'],
            ':id_pays'         => $d['id_pays'],
            ':code_pays_monde' => $d['code_pays_monde'],
            ':date_parution'   => $d['date_parution'],
            ':precision_date'  => $d['precision_date'],
            ':valeur'          => $d['valeur'],
            ':devise'          => $d['devise'],
            ':description'     => $d['description'] !== '' ? $d['description'] : null,
            ':image_chemin'    => $d['image_chemin'],
            ':empreinte_image' => $d['empreinte_image'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    // Nombre de propositions de l'utilisateur encore en attente (limite anti-abus)
    public function compterEnAttente(int $idUtilisateur): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM soumissions_timbres
                                    WHERE id_utilisateur = :id AND statut = 'EN_ATTENTE'");
        $stmt->execute([':id' => $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }
    // --------------------------------------------------------
    // Propositions d'un utilisateur (page « Mes soumissions »),
    // les plus récentes d'abord ; $statut : '' = toutes
    // --------------------------------------------------------
    public function findParUtilisateur(int $idUtilisateur, string $statut = ''): array
    {
        $sql = "SELECT s.id_soumission, s.titre, s.date_parution, s.precision_date, s.valeur, s.devise,
                    s.statut, s.motif_refus, s.date_soumission, s.date_traitement, s.id_timbre_cree,
                    s.code_pays_monde, s.description, p.nom_pays
                    FROM soumissions_timbres s
                LEFT JOIN pays p ON p.id_pays = s.id_pays
                WHERE s.id_utilisateur = :id";
        $params = [':id' => $idUtilisateur];
        if ($statut !== '') {
            $sql .= " AND s.statut = :statut";
            $params[':statut'] = $statut;
        }
        $stmt = $this->db->prepare($sql . " ORDER BY s.date_soumission DESC, s.id_soumission DESC");
        $stmt->execute($params);
        return self::completerPays($stmt->fetchAll());
    }

    // L'utilisateur a-t-il déjà envoyé cette même photo (en attente ou acceptée) ?
    public function photoDejaEnvoyee(int $idUtilisateur, string $empreinte): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM soumissions_timbres
                                    WHERE id_utilisateur = :id AND empreinte_image = :sha1
                                    AND statut IN ('EN_ATTENTE', 'ACCEPTEE') LIMIT 1");
        $stmt->execute([':id' => $idUtilisateur, ':sha1' => $empreinte]);
        return (bool) $stmt->fetchColumn();
    }

    // --------------------------------------------------------
    // Dossier des photos, créé au besoin AVEC son .htaccess
    // (sans lui, Apache servirait les photos à tout le monde)
    // --------------------------------------------------------
    public static function dossierPhotos(): string
    {
        if (!is_dir(SOUMISSION_PATH)) {
            mkdir(SOUMISSION_PATH, 0755, true);
        }
        $htaccess = SOUMISSION_PATH . '/.htaccess';
        if (!is_file($htaccess)) {
            file_put_contents($htaccess, "# Photos des soumissions : pas d'accès web direct\n# (affichées par index.php après contrôle des droits)\nRequire all denied\n");
        }
        return SOUMISSION_PATH;
    }

    // --------------------------------------------------------
    // Pays : l'utilisateur choisit parmi TOUS les pays du monde
    // (config/pays_monde.php), pas seulement ceux du catalogue.
    // Un pays absent de la table `pays` est gardé par son code
    // (code_pays_monde) et créé seulement à l'acceptation.
    // --------------------------------------------------------

    // Pays du monde : code alpha-3 => [alpha-2, nom français, continent, nom anglais]
    public static function paysMonde(): array
    {
        static $liste = null;
        return $liste ??= require __DIR__ . '/../config/pays_monde.php';
    }

    // Pays du monde absents du catalogue ($listePays = lignes de la table pays),
    // code alpha-3 => nom, triés par nom
    public static function paysHorsCatalogue(array $listePays): array
    {
        $presents = array_map(fn($p) => strtoupper($p['code_pays']), $listePays);
        $absents = [];
        foreach (self::paysMonde() as $alpha3 => [$alpha2, $nom]) {
            if (!in_array($alpha3, $presents, true) && !in_array($alpha2, $presents, true)) {
                $absents[$alpha3] = $nom;
            }
        }
        asort($absents, SORT_LOCALE_STRING);
        return $absents;
    }

    // Nom du pays d'une soumission dont le pays n'est pas encore dans le catalogue
    private static function completerPays(array $lignes): array
    {
        foreach ($lignes as &$l) {
            if (($l['nom_pays'] ?? null) === null && !empty($l['code_pays_monde'])) {
                $l['nom_pays'] = self::paysMonde()[$l['code_pays_monde']][1] ?? $l['code_pays_monde'];
            }
        }
        unset($l);
        return $lignes;
    }

    // Pays de la table `pays` pour un code du monde : celui qui existe déjà
    // (ajouté entre-temps, par exemple par un import), sinon il est créé.
    // Appelé DANS la transaction d'accepter() : annulé avec elle en cas d'échec.
    private function idPaysPourCode(string $alpha3): int
    {
        $fiche = self::paysMonde()[$alpha3] ?? null;
        if ($fiche === null) {
            throw new RuntimeException('Pays inconnu : ' . $alpha3 . '.');
        }
        $stmt = $this->db->prepare("SELECT id_pays FROM pays WHERE code_pays IN (:a3, :a2) LIMIT 1");
        $stmt->execute([':a3' => $alpha3, ':a2' => $fiche[0]]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
        $stmt = $this->db->prepare("INSERT INTO pays (nom_pays, code_pays, continent, drapeau_url)
                                    VALUES (:nom, :code, :continent, NULL)");
        $stmt->execute([':nom' => $fiche[1], ':code' => $alpha3, ':continent' => $fiche[2]]);
        return (int) $this->db->lastInsertId();
    }

    // ========================================================
    // Administration (maquette 7.20)
    // ========================================================

    // Nombre de soumissions par statut (badge du menu admin)
    public function compterParStatut(string $statut): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM soumissions_timbres WHERE statut = :s");
        $stmt->execute([':s' => $statut]);
        return (int) $stmt->fetchColumn();
    }

    // Soumissions pour l'administration, avec le pays et l'auteur
    // ('auteur' = null si le compte a été supprimé) ; $statut : '' = toutes.
    // En attente : les plus anciennes d'abord (traitées dans l'ordre d'arrivée).
    public function findPourAdmin(string $statut = ''): array
    {
        $sql = "SELECT s.*, p.nom_pays,
                       CASE WHEN u.id_utilisateur IS NULL THEN NULL
                            ELSE CONCAT(u.prenom, ' ', LEFT(u.nom, 1), '.') END AS auteur
                FROM soumissions_timbres s
                LEFT JOIN pays p ON p.id_pays = s.id_pays
                LEFT JOIN utilisateurs u ON u.id_utilisateur = s.id_utilisateur";
        $params = [];
        if ($statut !== '') {
            $sql .= " WHERE s.statut = :statut";
            $params[':statut'] = $statut;
        }
        $sql .= $statut === 'EN_ATTENTE'
            ? " ORDER BY s.date_soumission ASC, s.id_soumission ASC"
            : " ORDER BY s.date_soumission DESC, s.id_soumission DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return self::completerPays($stmt->fetchAll());
    }

    // --------------------------------------------------------
    // Contrôle des doublons (dossier §6.3) : SIGNALÉS à l'admin,
    // jamais de rejet automatique.
    //  - 'image'    : même photo (SHA-1) qu'un timbre du catalogue
    //                 ou qu'une autre soumission
    //  - 'possible' : timbre du même pays, même année, même valeur
    //                 et même devise
    // Chaque doublon : ['type', 'lien' (ou null), 'libelle', 'raison']
    // --------------------------------------------------------
    public function doublons(array $s): array
    {
        $liste = [];
        $stmt = $this->db->prepare("SELECT id_timbre, titre FROM timbres WHERE empreinte_image = :sha1 LIMIT 5");
        $stmt->execute([':sha1' => $s['empreinte_image']]);
        foreach ($stmt->fetchAll() as $t) {
            $liste[] = ['type' => 'image', 'lien' => 'index.php?page=admin_timbres_modifier&id=' . $t['id_timbre'],
                        'libelle' => 'Timbre n°' . $t['id_timbre'] . ' « ' . $t['titre'] . ' »',
                        'raison' => 'photo identique'];
        }
        $stmt = $this->db->prepare("SELECT id_soumission, titre FROM soumissions_timbres
                                    WHERE empreinte_image = :sha1 AND id_soumission <> :id LIMIT 5");
        $stmt->execute([':sha1' => $s['empreinte_image'], ':id' => $s['id_soumission']]);
        foreach ($stmt->fetchAll() as $o) {
            $liste[] = ['type' => 'image', 'lien' => 'index.php?page=admin_soumissions&statut=TOUS&id=' . $o['id_soumission'],
                        'libelle' => 'Soumission n°' . $o['id_soumission'] . ' « ' . $o['titre'] . ' »',
                        'raison' => 'photo identique'];
        }
        // Pays pas encore dans le catalogue : aucun timbre de ce pays, donc pas de doublon possible
        if ($s['id_pays'] === null) {
            return $liste;
        }
        $stmt = $this->db->prepare("SELECT t.id_timbre, t.titre, p.nom_pays, YEAR(t.date_parution) AS annee, t.valeur, t.devise
                                    FROM timbres t JOIN pays p ON p.id_pays = t.id_pays
                                    WHERE t.id_pays = :pays AND YEAR(t.date_parution) = YEAR(:parution)
                                      AND t.valeur = :valeur AND t.devise = :devise
                                    LIMIT 5");
        $stmt->execute([':pays' => $s['id_pays'], ':parution' => $s['date_parution'],
                        ':valeur' => $s['valeur'], ':devise' => $s['devise']]);
        foreach ($stmt->fetchAll() as $t) {
            if ($s['id_timbre_cree'] !== null && (int) $t['id_timbre'] === (int) $s['id_timbre_cree']) {
                continue;   // le timbre créé par cette soumission elle-même
            }
            $liste[] = ['type' => 'possible', 'lien' => 'index.php?page=admin_timbres_modifier&id=' . $t['id_timbre'],
                        'libelle' => 'Timbre n°' . $t['id_timbre'] . ' « ' . $t['titre'] . ' » · ' . $t['nom_pays'] . ' · ' . $t['annee']
                                   . ' · ' . number_format((float) $t['valeur'], 2, ',', ' ') . ' ' . $t['devise'],
                        'raison' => 'même pays, année, valeur et devise'];
        }
        return $liste;
    }

    // --------------------------------------------------------
    // Accepte une soumission EN_ATTENTE, en une seule transaction :
    //  1. la photo est copiée dans assets/uploads/timbres (dossier public)
    //  2. le timbre est créé : source « soumission », statut VALIDE,
    //     référence « soumission:<id> » (clé unique : jamais deux fois)
    //  3. la soumission passe ACCEPTEE (date, admin, timbre créé)
    // Un pays pas encore dans le catalogue est créé dans la même transaction.
    // $d : valeurs vérifiées (éventuellement corrigées par l'admin) :
    //      titre, id_pays OU code_pays_monde, date_parution, precision_date, valeur, devise
    // Retourne l'id du timbre créé ; exception si la soumission a
    // déjà été traitée ou si la photo est introuvable.
    // --------------------------------------------------------
    public function accepter(int $id, array $d, int $idAdmin): int
    {
        $copie = null;
        $this->db->beginTransaction();
        try {
            // FOR UPDATE : deux admins ne peuvent pas traiter la même soumission en même temps
            $stmt = $this->db->prepare("SELECT * FROM soumissions_timbres
                                        WHERE id_soumission = :id AND statut = 'EN_ATTENTE' FOR UPDATE");
            $stmt->execute([':id' => $id]);
            $s = $stmt->fetch();
            if (!$s) {
                throw new RuntimeException('Cette soumission a déjà été traitée.');
            }
            $source = ROOT_PATH . '/assets/' . $s['image_chemin'];
            if (!preg_match('#^uploads/soumissions/soumission_[a-f0-9]+\.(jpg|png)$#', $s['image_chemin'], $m) || !is_file($source)) {
                throw new RuntimeException('Photo de la soumission introuvable.');
            }
            if (!is_dir(TIMBRE_PATH)) {
                mkdir(TIMBRE_PATH, 0755, true);
            }
            $nom   = 'timbre_' . bin2hex(random_bytes(12)) . '.' . $m[1];
            $copie = TIMBRE_PATH . '/' . $nom;
            if (!copy($source, $copie)) {
                $copie = null;
                throw new RuntimeException('Copie de la photo impossible.');
            }
            $idPays = $d['id_pays'] ?? $this->idPaysPourCode((string) $d['code_pays_monde']);

            $stmt = $this->db->prepare("
                INSERT INTO timbres
                    (titre, image_url, date_parution, precision_date, description, valeur, devise, id_pays,
                     est_disponible, statut, source, ref_externe, empreinte_image)
                VALUES
                    (:titre, :image, :parution, :precision, :description, :valeur, :devise, :id_pays,
                     1, 'VALIDE', 'soumission', :ref, :empreinte)
            ");
            $stmt->execute([
                ':titre'       => $d['titre'],
                ':image'       => 'uploads/timbres/' . $nom,
                ':parution'    => $d['date_parution'],
                ':precision'   => $d['precision_date'],
                ':description' => $s['description'],
                ':valeur'      => $d['valeur'],
                ':devise'      => $d['devise'],
                ':id_pays'     => $idPays,
                ':ref'         => 'soumission:' . $id,
                ':empreinte'   => $s['empreinte_image'],
            ]);
            $idTimbre = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare("UPDATE soumissions_timbres
                SET statut = 'ACCEPTEE', date_traitement = NOW(), id_admin_traitement = :admin, id_timbre_cree = :timbre,
                    id_pays = :pays, code_pays_monde = NULL
                WHERE id_soumission = :id");
            $stmt->execute([':admin' => $idAdmin, ':timbre' => $idTimbre, ':pays' => $idPays, ':id' => $id]);

            $this->db->commit();
            return $idTimbre;
        } catch (Throwable $e) {
            $this->db->rollBack();
            if ($copie) {
                @unlink($copie);   // rien ne doit rester d'un traitement annulé
            }
            throw $e;
        }
    }

    // Refuse une soumission EN_ATTENTE (motif obligatoire, visible par
    // l'utilisateur). Retourne false si elle a déjà été traitée.
    public function refuser(int $id, string $motif, int $idAdmin): bool
    {
        $stmt = $this->db->prepare("UPDATE soumissions_timbres
            SET statut = 'REFUSEE', motif_refus = :motif, date_traitement = NOW(), id_admin_traitement = :admin
            WHERE id_soumission = :id AND statut = 'EN_ATTENTE'");
        $stmt->execute([':motif' => $motif, ':admin' => $idAdmin, ':id' => $id]);
        return $stmt->rowCount() === 1;
    }
}