<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Timbre.php';
require_once __DIR__ . '/sources/SourceImport.php';
require_once __DIR__ . '/sources/CommonsSource.php';
require_once __DIR__ . '/sources/WikidataSource.php';
require_once __DIR__ . '/sources/SmithsonianSource.php';
require_once __DIR__ . '/sources/EuropeanaSource.php';

// ============================================================
// Import de timbres — partie COMMUNE à toutes les sources
// - choix de la source (classe qui implémente SourceImport)
// - détection des doublons AVANT et PENDANT l'import
// - contrôle et enregistrement de l'image dans assets/uploads
// - création du timbre (statut EN_ATTENTE)
// Ce qui est propre à un site (recherche, format des réponses,
// adresses autorisées) est dans models/sources/.
// ============================================================
class ImportTimbres
{
    // Sources programmées : code (= sources.code_source) => classe
    private const SOURCES = [
        'commons'  => CommonsSource::class,
        'wikidata' => WikidataSource::class,
        'smithsonian' => SmithsonianSource::class,
        'europeana' => EuropeanaSource::class,
    ];

    // Statuts de doublon (bloquant = l'import est refusé)
    public const DEJA_IMPORTE    = 'deja_importe';
    public const EXCLU           = 'exclu';
    public const IMAGE_EXISTANTE = 'image_existante';
    public const DOUBLON_LOT     = 'doublon_lot';
    public const TITRE_SIMILAIRE = 'titre_similaire';   // simple avertissement
    public const NOUVEAU         = 'nouveau';

    public const LIBELLES = [
        self::DEJA_IMPORTE    => 'Déjà importé',
        self::EXCLU           => 'Exclu (supprimé auparavant)',
        self::IMAGE_EXISTANTE => 'Image identique déjà en base',
        self::DOUBLON_LOT     => 'Doublon dans les résultats',
        self::TITRE_SIMILAIRE => 'Titre similaire existant',
        self::NOUVEAU         => 'Nouveau',
    ];

    // Formats d'image acceptés (type réel du fichier => extension)
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    private Timbre $modelTimbre;

    public function __construct()
    {
        $this->modelTimbre = new Timbre();
    }

    // --------------------------------------------------------
    // Sources
    // --------------------------------------------------------

    // Objet de la source demandée ; source inconnue => exception
    public static function source(string $code): SourceImport
    {
        $classe = self::SOURCES[$code] ?? null;
        if ($classe === null) {
            throw new InvalidArgumentException("Source d'import inconnue : " . $code);
        }
        return new $classe();
    }

    // La source est-elle programmée ?
    public static function sourceExiste(string $code): bool
    {
        return isset(self::SOURCES[$code]);
    }

    
    // Codes des sources programmées
    public static function codesSources(): array
    {
        return array_keys(self::SOURCES);
    }

    // --------------------------------------------------------
    // Pays du monde (config/pays_monde.php), indexés par code alpha-3
    // --------------------------------------------------------
    public static function paysMonde(): array
    {
        static $liste = null;
        return $liste ??= require __DIR__ . '/../config/pays_monde.php';
    }

    // Fiche d'un pays du monde par code alpha-3 ou alpha-2
    public static function paysParCode(string $code): ?array
    {
        $code = strtoupper(trim($code));
        foreach (self::paysMonde() as $alpha3 => [$alpha2, $nom, $continent, $commons]) {
            if ($code === $alpha3 || $code === $alpha2) {
                return ['code' => $alpha3, 'nom' => $nom, 'continent' => $continent, 'commons' => $commons];
            }
        }
        return null;
    }

    // Pays du monde absents de la table `pays` (proposés à l'import,
    // créés au premier import), triés par nom
    public static function paysAbsents(array $listePays): array
    {
        $presents = [];
        foreach ($listePays as $p) {
            $presents[] = ($f = self::paysParCode($p['code_pays'])) ? $f['code'] : strtoupper($p['code_pays']);
        }
        $absents = [];
        foreach (self::paysMonde() as $alpha3 => [, $nom]) {
            if (!in_array($alpha3, $presents, true)) {
                $absents[$alpha3] = $nom;
            }
        }
        asort($absents, SORT_LOCALE_STRING);
        return $absents;
    }

    // Pays ou territoire annoncé par le candidat (affiché « Autre pays : ... »)
    public static function paysDetecte(array $candidat): string
    {
        return ($candidat['pays_source'] ?? '') !== '' ? $candidat['pays_source'] : ($candidat['territoire'] ?? '');
    }

    // --------------------------------------------------------
    // Marque chaque candidat avec son statut de doublon
    // Contrôles, dans l'ordre :
    //  1. référence déjà présente dans `timbres`
    //  2. référence exclue (supprimée/rejetée par un admin)
    //  3. même image (SHA-1 de l'original) déjà en base, sous un autre nom
    //  4. même image deux fois dans les résultats
    //  5. même titre dans le pays de destination (avertissement)
    // --------------------------------------------------------
    public function analyserDoublons(array $candidats, int $idPays): array
    {
        $empreintesVues = [];
        foreach ($candidats as &$c) {
            $c['statut']   = self::NOUVEAU;
            $c['existant'] = null;

            if ($t = $this->modelTimbre->findParRefExterne($c['ref'])) {
                $c['statut']   = self::DEJA_IMPORTE;
                $c['existant'] = $t;
            } elseif ($this->modelTimbre->estExclue($c['ref'])) {
                $c['statut'] = self::EXCLU;
            } elseif ($c['sha1'] !== '' && ($t = $this->modelTimbre->findParEmpreinte($c['sha1']))) {
                $c['statut']   = self::IMAGE_EXISTANTE;
                $c['existant'] = $t;
            } elseif ($c['sha1'] !== '' && isset($empreintesVues[$c['sha1']])) {
                $c['statut'] = self::DOUBLON_LOT;
            } elseif ($idPays > 0 && ($t = $this->modelTimbre->findParTitre($c['titre'], $idPays))) {
                $c['statut']   = self::TITRE_SIMILAIRE;
                $c['existant'] = $t;
            }

            // Une source qui ne donne pas d'empreinte ne crée pas de faux « doublon dans les résultats »
            if ($c['sha1'] !== '') {
                $empreintesVues[$c['sha1']] = true;
            }
            $c['bloque'] = !in_array($c['statut'], [self::NOUVEAU, self::TITRE_SIMILAIRE], true);
        }
        unset($c);
        return $candidats;
    }

    // --------------------------------------------------------
    // Importe un candidat de la source : re-vérifie les doublons
    // (l'état a pu changer depuis l'aperçu), télécharge l'image,
    // insère. Retourne ['ok' => bool, 'message' => string, 'id' => int]
    // --------------------------------------------------------
    public function importer(SourceImport $source, array $candidat, int $idPays, string $devise): array
    {
        $verif = $this->analyserDoublons([$candidat], $idPays)[0];
        if ($verif['bloque']) {
            return ['ok' => false, 'message' => self::LIBELLES[$verif['statut']], 'id' => 0];
        }

        $image = $this->enregistrerImage($source, $candidat);
        if (!$image['ok']) {
            return ['ok' => false, 'message' => $image['message'], 'id' => 0];
        }
        $fichier = ROOT_PATH . '/assets/' . $image['chemin'];

        // Le fichier réellement reçu (souvent une miniature) peut aussi
        // correspondre à une image ajoutée à la main : on le compare aussi
        $sha1Fichier = sha1_file($fichier);
        if ($this->modelTimbre->findParEmpreinte($sha1Fichier)) {
            @unlink($fichier);
            return ['ok' => false, 'message' => self::LIBELLES[self::IMAGE_EXISTANTE], 'id' => 0];
        }

        try {
            $id = $this->modelTimbre->creerDepuisImport([
                'titre'            => $candidat['titre'],
                'image_url'        => $image['chemin'],
                'date_parution'    => $candidat['date_parution'],
                'precision_date'   => $candidat['precision_date'] ?? 'JOUR',
                'description'      => $candidat['description'],
                // Valeur faciale donnée par la source (Smithsonian : timbres des États-Unis), sinon 0
                'valeur'           => $candidat['valeur'] ?? 0,
                'devise'           => $candidat['devise'] ?? $devise,
                'id_pays'          => $idPays,
                'source'           => $source->code(),
                'ref_externe'      => $candidat['ref'],
                'source_url'       => $candidat['page_url'],
                'licence'          => $candidat['licence'],
                'auteur'           => $candidat['auteur'],
                'empreinte_image'  => $sha1Fichier,
                'empreinte_source' => $candidat['sha1'],
            ]);
        } catch (PDOException $e) {
            // Clé unique ref_externe : un import concurrent est passé avant
            @unlink($fichier);
            if ($e->getCode() === '23000') {
                return ['ok' => false, 'message' => self::LIBELLES[self::DEJA_IMPORTE], 'id' => 0];
            }
            throw $e;
        }

        return ['ok' => true, 'message' => 'Importé (en attente de validation)', 'id' => $id];
    }

    // --------------------------------------------------------
    // Télécharge l'image par la source, vérifie son type réel
    // et l'écrit dans assets/uploads/timbres/<source>_<id>.<ext>
    // --------------------------------------------------------
    private function enregistrerImage(SourceImport $source, array $candidat): array
    {
        try {
            $donnees = $source->telecharger($candidat);
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($donnees);
        if (!isset(self::EXTENSIONS[$mime])) {
            return ['ok' => false, 'message' => "Format d'image non pris en charge (" . $mime . ')'];
        }

        if (!is_dir(TIMBRE_PATH)) {
            mkdir(TIMBRE_PATH, 0755, true);
        }
        // Nom de fichier sûr, quel que soit l'identifiant donné par la source
        $id  = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $candidat['id']);
        $nom = $source->code() . '_' . $id . '.' . self::EXTENSIONS[$mime];
        if (file_put_contents(TIMBRE_PATH . '/' . $nom, $donnees) === false) {
            return ['ok' => false, 'message' => "Écriture de l'image impossible"];
        }
        return ['ok' => true, 'chemin' => 'uploads/timbres/' . $nom];
    }
}