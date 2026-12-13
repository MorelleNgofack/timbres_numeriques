<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/SourceImport.php';
require_once __DIR__ . '/SourceAvecCle.php';
require_once __DIR__ . '/SourceAvecCatalogue.php';
require_once __DIR__ . '/CatalogueEnCache.php';
require_once __DIR__ . '/../ImportTimbres.php';

// ============================================================
// Source d'import : Europeana (API Search, api.europeana.eu)
// - clé personnelle gratuite obligatoire, envoyée dans l'en-tête
//   X-Api-Key ; elle est tapée par l'administrateur dans l'écran
//   d'import et gardée dans sa session (pas de variable d'environnement)
// - 3 collections retenues pendant l'étude de la source (≈ 10 000 timbres) :
//     Musée national des sciences et techniques (Suède), collection
//       Gösta Bodman : timbres du monde entier, pays et année dans le titre
//     Philatelic Postal Museum (Grèce) : timbres grecs
//     Postmuseum (Suède) : seulement ses vrais timbres (fiches « objet »)
// - seulement les licences ouvertes (domaine public, CC0, CC BY, CC BY-SA),
//   vérifiées fiche par fiche
// - image d'origine si son serveur est autorisé, sinon la miniature
//   Europeana de 400 px (le serveur du musée grec est injoignable)
// - catalogue complet lu par pages de 100, gardé 7 jours en cache
//   (CatalogueEnCache) : la recherche par pays se fait dans ce cache
// ============================================================
class EuropeanaSource implements SourceImport, SourceAvecCle, SourceAvecCatalogue
{
    // Catalogue en cache : rechercher(), page(), estAutrePays(), inventairePays()
    use CatalogueEnCache;

    // Préfixe des références externes stockées en base
    public const PREFIXE_REF = 'europeana:';

    private const API        = 'https://api.europeana.eu/record/v2/search.json';
    private const MINIATURE  = 'https://api.europeana.eu/thumbnail/v2/url.json';
    private const FICHE      = 'https://www.europeana.eu/item';
    private const PAR_PAGE   = 50;
    private const LOT        = 25;
    private const RANG_MAX   = 20000;
    private const PAR_APPEL  = 100;     // fiches par requête (maximum de l'API)

    // Collections retenues : fournisseur (DATA_PROVIDER) => [auteur enregistré, pays (null = lu dans le titre)]
    private const COLLECTIONS = [
        'Swedish National Museum of Science and Technology' => ['Tekniska museet (Musée national des sciences et techniques, Suède)', null],
        'Philatelic Postal Museum'                          => ['Philatelic Postal Museum (Grèce)', 'GRC'],
        'Postmuseum'                                        => ['Postmuseum (Suède)', 'SWE'],
    ];

    // Licences acceptées : adresse de la licence => libellé enregistré avec le timbre
    private const LICENCES = [
        'http://creativecommons.org/publicdomain/mark/1.0'  => 'Public domain',
        'http://creativecommons.org/publicdomain/zero/1.0'  => 'CC0',
        'http://creativecommons.org/licenses/by/4.0'        => 'CC BY 4.0',
        'http://creativecommons.org/licenses/by/3.0'        => 'CC BY 3.0',
        'http://creativecommons.org/licenses/by-sa/4.0'     => 'CC BY-SA 4.0',
        'http://creativecommons.org/licenses/by-sa/3.0'     => 'CC BY-SA 3.0',
    ];

    // Serveurs d'images d'origine autorisés (DigitaltMuseum, musées suédois)
    private const SERVEURS_IMAGES = ['ems.dimu.org', 'mm.dimu.org'];

    // Colonies et territoires (« Franska Marocko », « Brit. Indien »...) : pays laissé à l'administrateur
    private const COLONIES = '/^(?:(?:fr|sp|brit|britt|belg|nederl|nederländ|port|ital)\.|(?:franska|spanska|brittiska|brittisk|belgiska|bengaliska|italienska|portugisiska|nederländska|engelska|tyska)\b)/u';

    // Clé Europeana utilisée pour les appels (jamais affichée par cette classe)
    private string $cle = '';

    // --------------------------------------------------------
    // Clé d'API (interface SourceAvecCle) : seulement la saisie de
    // l'administrateur, aucune variable d'environnement
    // --------------------------------------------------------
    public function variableCle(): string { return ''; }
    public function aUneCle(): bool       { return $this->cle !== ''; }

    public function utiliserCle(string $cle): void
    {
        $cle = trim($cle);
        if (self::cleValide($cle)) {
            $this->cle = $cle;
        }
    }

    // Lettres et chiffres seulement (la clé est placée dans un en-tête HTTP)
    public static function cleValide(string $cle): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9]{6,64}$/', $cle);
    }

    // Petite requête (aucun timbre demandé) : lève une exception si la clé est refusée
    public function verifierCle(): void
    {
        $this->api([['query', '"postage stamp"'], ['rows', '0']]);
    }

    // --------------------------------------------------------
    // Description de la source (interface SourceImport)
    // --------------------------------------------------------
    public function code(): string    { return 'europeana'; }
    public function nom(): string     { return 'Europeana'; }
    public function parPage(): int    { return self::PAR_PAGE; }
    public function lot(): int        { return self::LOT; }
    public function rangMax(): int    { return self::RANG_MAX; }

    // Le pays suffit (mot-clé facultatif), mais la clé est obligatoire
    public function erreurCriteres(array $criteres): ?string
    {
        return $this->aUneCle() ? null
            : 'Indiquez votre clé Europeana pour utiliser cette source (champ « Clé API »).';
    }

    // --------------------------------------------------------
    // Image du candidat : serveur d'origine autorisé ou miniature Europeana
    // (pas de clé nécessaire pour les images)
    // --------------------------------------------------------
    public function telecharger(array $candidat): string
    {
        $url = (string) ($candidat['image_url'] ?? '');
        if (!$this->imageAutorisee($url)) {
            throw new RuntimeException("Adresse d'image refusée (serveur non autorisé)");
        }
        return $this->requeteHttp($url, false, 60, MAX_FILE_SIZE);
    }

    // ========================================================
    // Méthodes internes
    // ========================================================

    // --------------------------------------------------------
    // Catalogue complet (CatalogueEnCache) : chaque collection est
    // lue par pages de 100 fiches (pagination par « curseur »),
    // soit environ 105 requêtes pour les 3 collections. Europeana met
    // 1 à 2 secondes par page : la lecture complète prend 2 à 3 minutes
    // (une fois tous les 7 jours au plus).
    // --------------------------------------------------------
    protected function lireCatalogue(): array
    {
        // Délai de PHP porté à 10 minutes pour cette lecture (recherche ou bouton « Actualiser »)
        set_time_limit(600);
        $timbres = [];
        foreach (self::COLLECTIONS as $collection => $infos) {
            $curseur = '*';
            for ($n = 0; $curseur !== null && $n * self::PAR_APPEL < self::RANG_MAX; $n++) {
                $json = $this->api([
                    ['query', '"postage stamp"'],
                    ['qf', 'DATA_PROVIDER:"' . $collection . '"'],
                    ['qf', 'TYPE:IMAGE'],
                    ['reusability', 'open'],
                    ['media', 'true'],
                    ['profile', 'minimal'],   // réponse légère : tous les champs utiles, sans les traductions
                    ['rows', (string) self::PAR_APPEL],
                    ['cursor', $curseur],
                ]);
                foreach ($json['items'] ?? [] as $fiche) {
                    if ($c = $this->normaliser($fiche, $collection)) {
                        $timbres[$c['ref']] = $c;
                    }
                }
                $curseur = isset($json['nextCursor']) && is_string($json['nextCursor']) ? $json['nextCursor'] : null;
                usleep(100000);   // courtoisie : un petit temps entre deux requêtes (règles d'Europeana)
            }
        }
        return array_values($timbres);
    }

    // Appel de l'API Search (avec la clé), réponse JSON contrôlée.
    // $params : liste de [nom, valeur] (« qf » peut être répété)
    private function api(array $params): array
    {
        $requete = implode('&', array_map(fn($p) => rawurlencode($p[0]) . '=' . rawurlencode($p[1]), $params));
        // Le catalogue demande une centaine de requêtes : une coupure réseau passagère
        // ne doit pas tout faire échouer (2 nouveaux essais, après 2 puis 4 secondes)
        for ($essai = 1; ; $essai++) {
            try {
                $corps = $this->requeteHttp(self::API . '?' . $requete, true, 90);
                break;
            } catch (RuntimeException $e) {
                if ($essai >= 3 || !str_contains($e->getMessage(), '(lent)')) {
                    throw $e;
                }
                sleep(2 * $essai);
            }
        }
        $json = json_decode($corps, true);
        if (!is_array($json) || empty($json['success'])) {
            throw new RuntimeException('Réponse illisible d\'Europeana.');
        }
        return $json;
    }

    // --------------------------------------------------------
    // Transforme une fiche Europeana en candidat (voir SourceImport)
    // --------------------------------------------------------
    private function normaliser(array $f, string $collection): ?array
    {
        $id = (string) ($f['id'] ?? '');
        // Identifiant « /916118/S_TEK_photo_TEKA0232720 » (la référence tient dans 100 caractères)
        if (!preg_match('#^/[A-Za-z0-9_]+/[A-Za-z0-9_.-]+$#', $id) || strlen($id) > 85) {
            return null;
        }
        // Licence ouverte vérifiée ici aussi (pas seulement par le filtre de l'API)
        $droits  = preg_replace('#^https://#', 'http://', rtrim((string) ($f['rights'][0] ?? ''), '/'));
        $licence = self::LICENCES[$droits] ?? null;
        $image   = (string) ($f['edmIsShownBy'][0] ?? '');
        if ($licence === null || !str_starts_with($image, 'http')) {
            return null;
        }

        [$auteur, $codeFixe] = self::COLLECTIONS[$collection];
        $titreSource  = trim((string) ($f['title'][0] ?? ''));
        $descriptions = array_values(array_unique(array_map('trim', $f['dcDescription'] ?? [])));
        $annee = null;
        $codes = $codeFixe ? [$codeFixe] : [];
        $paysSource = $codeFixe ? (ImportTimbres::paysParCode($codeFixe)['nom'] ?? '') : '';

        if ($codeFixe === null) {
            // Collection Bodman : « Frimärke från Österrike, 1935. Motiv av ... »
            if (!preg_match('/^(Frimärke|Frimärken|Märke)\b/u', $titreSource)) {
                return null;   // diapositives et autres objets qui ne sont pas des timbres
            }
            if (preg_match('/Frimärke från (.+?),\s*(1[89]\d\d|20\d\d)\b/u', $titreSource, $m)) {
                $paysSource = trim($m[1]);
                $annee = $m[2];
                if ($code = $this->paysBodman($paysSource)) {
                    $codes = [$code];
                }
            }
            // Titre = le motif (« Motiv av ... »), sans la boîte de rangement (« Ur låda ... »)
            $titre = preg_match('/Motiv av\s+(.+)$/su', $titreSource, $m) ? $m[1] : 'Frimärke ' . $paysSource;
            $titre = str_replace('"', '', preg_replace('/\s*Ur låda\b.*$/su', '', $titre));
            $titre = mb_strtoupper(mb_substr($titre, 0, 1)) . mb_substr($titre, 1);
        } elseif ($collection === 'Postmuseum') {
            // Seulement les vrais timbres (les autres fiches sont des projets et dessins)
            if (!str_contains($id, '_object_')) {
                return null;
            }
            $titre = $descriptions[0] ?? $titreSource;
        } else {
            // Musée philatélique grec : année fournie ; feuille entière signalée dans le titre
            $titre = $titreSource;
            $annee = preg_match('/^(1[89]\d\d|20\d\d)$/', (string) ($f['year'][0] ?? ''), $m) ? $m[1] : null;
            if (preg_match('/φύλλο/iu', implode(' ', $descriptions))) {
                $titre .= ' (feuille de timbres)';
            }
        }

        $titre = trim(preg_replace('/\s+/u', ' ', $titre), " .\"");
        $titre = mb_substr($titre !== '' ? $titre : 'Timbre', 0, 180);
        if ($annee && !str_contains($titre, $annee)) {
            $titre .= ' (' . $annee . ')';
        }

        return [
            'id'             => $id,
            'ref'            => self::PREFIXE_REF . $id,
            'titre'          => $titre,
            'annee'          => $annee,
            'date_parution'  => $annee ? $annee . '-01-01' : null,
            'precision_date' => 'ANNEE',
            'description'    => mb_substr(implode(' — ', $descriptions), 0, 600),
            'auteur'         => $auteur,
            'licence'        => $licence,
            'sha1'           => '',      // la source ne donne pas d'empreinte : contrôle après téléchargement
            'image_url'      => $this->adresseImage($image),
            'page_url'       => self::FICHE . $id,
            'pays_source'    => $paysSource,
            'territoire'     => $codes ? '' : ($paysSource !== '' ? $paysSource : 'pays non indiqué'),
            'codes_pays'     => $codes,
            'valeur'         => null,
            'devise'         => null,
        ];
    }

    // Pays d'un nom suédois de la collection Bodman (config/pays_europeana.php)
    // « (Berlin) Tyskland », « Afrika: Liberia », « Frankrike: - Paris » => Tyskland, Liberia, Frankrike
    private function paysBodman(string $nom): ?string
    {
        static $table = null;
        $table ??= require __DIR__ . '/../../config/pays_europeana.php';

        $nom = mb_strtolower($nom);
        $nom = preg_replace(['/^afrika:\s*/u', '/\([^)]*\)/u'], '', $nom);
        $nom = trim(preg_split('/[,:]| - /u', $nom)[0]);
        $nom = preg_replace('/\s+/u', ' ', $nom);
        if ($nom === '' || preg_match(self::COLONIES, $nom)) {
            return null;
        }
        foreach ($table as $motif => $code) {
            if (preg_match('/^(?:' . $motif . ')/u', $nom)) {
                return $code;
            }
        }
        return null;
    }

    // Image d'origine si son serveur est autorisé, sinon miniature Europeana de 400 px
    private function adresseImage(string $origine): string
    {
        $hote = parse_url($origine, PHP_URL_HOST);
        if (str_starts_with($origine, 'https://') && in_array($hote, self::SERVEURS_IMAGES, true)) {
            return $origine;
        }
        return self::MINIATURE . '?' . http_build_query(['uri' => $origine, 'type' => 'IMAGE', 'size' => 'w400']);
    }

    private function imageAutorisee(string $url): bool
    {
        if (str_starts_with($url, self::MINIATURE . '?')) {
            return true;
        }
        return str_starts_with($url, 'https://') && in_array(parse_url($url, PHP_URL_HOST), self::SERVEURS_IMAGES, true);
    }

    // --------------------------------------------------------
    // Requête HTTPS GET. $avecCle : ajoute l'en-tête X-Api-Key (API seulement)
    // --------------------------------------------------------
    private function requeteHttp(string $url, bool $avecCle, int $timeout, int $tailleMax = 0): string
    {
        if ($avecCle && !$this->aUneCle()) {
            throw new RuntimeException('Clé Europeana manquante.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER     => $avecCle ? ['X-Api-Key: ' . $this->cle, 'Accept: application/json'] : [],
        ]);
        if (CA_BUNDLE !== '') {
            curl_setopt($ch, CURLOPT_CAINFO, CA_BUNDLE);
        }
        if ($tailleMax > 0) {
            // Coupe le transfert si le fichier dépasse la taille autorisée
            curl_setopt($ch, CURLOPT_NOPROGRESS, false);
            curl_setopt($ch, CURLOPT_XFERINFOFUNCTION, fn($ch, $total, $recu) => $recu > $tailleMax ? 1 : 0);
        }
        $corps = curl_exec($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err   = curl_error($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        // Aucun message ne reprend la clé ni la réponse brute du serveur
        if ($corps === false) {
            // Connexion impossible, délai dépassé, coupure : le serveur est juste lent.
            // Le repère « (lent) » fait faire une pause à l'import, qui reprend à ce timbre.
            if (in_array($errno, [7, 28, 35, 56], true)) {
                throw new RuntimeException('Europeana : le serveur ne répond pas assez vite (lent).');
            }
            $aide = in_array($errno, [77, 60], true)
                ? ' — renseignez CA_BUNDLE dans config/config.php (fichier de certificats).' : '';
            throw new RuntimeException('Connexion à Europeana impossible : ' . $err . $aide);
        }
        if ($avecCle && in_array($code, [401, 403], true)) {
            throw new RuntimeException('Clé Europeana refusée : vérifiez-la et tapez-la de nouveau.');
        }
        if ($code === 429) {
            throw new RuntimeException('Europeana : limite de requêtes atteinte (429). Réessayez plus tard.');
        }
        if ($code !== 200) {
            throw new RuntimeException('Europeana a répondu ' . $code);
        }
        return $corps;
    }
}