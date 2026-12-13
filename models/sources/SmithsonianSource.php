<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/SourceImport.php';
require_once __DIR__ . '/SourceAvecCle.php';
require_once __DIR__ . '/SourceAvecCatalogue.php';
require_once __DIR__ . '/CatalogueEnCache.php';
require_once __DIR__ . '/../ImportTimbres.php';

// ============================================================
// Source d'import : Smithsonian Open Access (National Postal Museum)
// - API api.si.edu, clé api.data.gov obligatoire (1 000 requêtes / heure)
// - seulement les « Postage stamps » avec image, sans enveloppes,
//   pages d'album, faux, épreuves ni essais (environ 1 130 timbres)
// - seulement les images marquées CC0, téléchargées depuis ids.si.edu
// - catalogue complet lu en 2 requêtes, gardé 7 jours en cache
//   (CatalogueEnCache) : la recherche par pays se fait dans ce cache
// La clé vient de la variable TIMBRES_SMITHSONIAN_KEY ou de la saisie
// de l'administrateur (voir SourceAvecCle) ; elle est envoyée dans
// l'en-tête X-Api-Key, jamais dans l'adresse.
// ============================================================
class SmithsonianSource implements SourceImport, SourceAvecCle, SourceAvecCatalogue
{
    // Catalogue en cache : rechercher(), page(), estAutrePays(), inventairePays()
    use CatalogueEnCache;

    // Préfixe des références externes stockées en base
    public const PREFIXE_REF = 'smithsonian:';

    private const VARIABLE_CLE = 'TIMBRES_SMITHSONIAN_KEY';
    private const API          = 'https://api.si.edu/openaccess/api/v1.0/search';
    private const IMAGES       = 'https://ids.si.edu/ids/deliveryService';
    private const FICHE        = 'https://collections.si.edu/search/detail/edanmdm:';
    private const PAR_PAGE     = 50;
    private const LOT          = 25;
    private const RANG_MAX     = 10000;
    private const PAR_APPEL    = 1000;      // fiches lues par requête (maximum de l'API)
    private const LARGEUR_IMAGE = 800;
    private const AUTEUR       = 'National Postal Museum, Smithsonian Institution';

    // Timbres seulement (recherche validée pendant l'étude de la source)
    private const REQUETE_TIMBRES = 'unit_code:NPM AND object_type:"Postage stamps" AND online_media_type:Images'
        . ' AND NOT proof AND NOT essay AND NOT cover AND NOT envelope AND NOT forgery AND NOT page';

    // Lieux de la fiche qui ne sont pas des noms de pays de config/pays_monde.php
    private const LIEUX = [
        'united states of america' => 'USA', 'great britain' => 'GBR', 'england' => 'GBR',
        'alabama' => 'USA', 'alaska' => 'USA', 'arizona' => 'USA', 'arkansas' => 'USA', 'california' => 'USA',
        'colorado' => 'USA', 'connecticut' => 'USA', 'delaware' => 'USA', 'district of columbia' => 'USA',
        'florida' => 'USA', 'idaho' => 'USA', 'illinois' => 'USA', 'indiana' => 'USA', 'iowa' => 'USA',
        'kansas' => 'USA', 'kentucky' => 'USA', 'louisiana' => 'USA', 'maine' => 'USA', 'maryland' => 'USA',
        'massachusetts' => 'USA', 'michigan' => 'USA', 'minnesota' => 'USA', 'mississippi' => 'USA',
        'missouri' => 'USA', 'montana' => 'USA', 'nebraska' => 'USA', 'nevada' => 'USA',
        'new hampshire' => 'USA', 'new jersey' => 'USA', 'new mexico' => 'USA', 'new york' => 'USA',
        'north carolina' => 'USA', 'north dakota' => 'USA', 'ohio' => 'USA', 'oklahoma' => 'USA',
        'oregon' => 'USA', 'pennsylvania' => 'USA', 'rhode island' => 'USA', 'south carolina' => 'USA',
        'south dakota' => 'USA', 'tennessee' => 'USA', 'texas' => 'USA', 'utah' => 'USA', 'vermont' => 'USA',
        'virginia' => 'USA', 'washington' => 'USA', 'west virginia' => 'USA', 'wisconsin' => 'USA', 'wyoming' => 'USA',
    ];

    // Mois en anglais, par leurs 3 premières lettres (« October », « Oct. », « Sept. »)
    private const MOIS = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6,
                          'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];

    // Clé api.data.gov utilisée pour les appels (jamais affichée)
    private string $cle;

    public function __construct()
    {
        $cle = trim((string) getenv(self::VARIABLE_CLE));
        $this->cle = self::cleValide($cle) ? $cle : '';
    }

    // --------------------------------------------------------
    // Clé d'API (interface SourceAvecCle)
    // --------------------------------------------------------
    public function variableCle(): string { return self::VARIABLE_CLE; }
    public function aUneCle(): bool       { return $this->cle !== ''; }

    public function utiliserCle(string $cle): void
    {
        $cle = trim($cle);
        if (self::cleValide($cle)) {
            $this->cle = $cle;
        }
    }

    // Une clé api.data.gov compte 40 lettres et chiffres ; rien d'autre n'est accepté
    // (elle est placée dans un en-tête HTTP : pas d'espace ni de retour à la ligne)
    public static function cleValide(string $cle): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9]{20,64}$/', $cle);
    }

    // Petite requête (aucun timbre demandé) : lève une exception si la clé est refusée
    public function verifierCle(): void
    {
        $this->api(['q' => self::REQUETE_TIMBRES, 'rows' => 0]);
    }

    // --------------------------------------------------------
    // Description de la source (interface SourceImport)
    // --------------------------------------------------------
    public function code(): string    { return 'smithsonian'; }
    public function nom(): string     { return 'Smithsonian'; }
    public function parPage(): int    { return self::PAR_PAGE; }
    public function lot(): int        { return self::LOT; }
    public function rangMax(): int    { return self::RANG_MAX; }

    // Le pays suffit (mot-clé facultatif), mais la clé est obligatoire
    public function erreurCriteres(array $criteres): ?string
    {
        return $this->aUneCle() ? null
            : 'Indiquez votre clé api.data.gov pour utiliser Smithsonian (champ « Clé API »).';
    }

    // --------------------------------------------------------
    // Image du candidat : uniquement sur ids.si.edu (pas de clé nécessaire)
    // --------------------------------------------------------
    public function telecharger(array $candidat): string
    {
        $url = (string) ($candidat['image_url'] ?? '');
        if (!str_starts_with($url, self::IMAGES . '?id=')) {
            throw new RuntimeException("Adresse d'image refusée (hors ids.si.edu)");
        }
        return $this->requeteHttp($url, false, 60, MAX_FILE_SIZE);
    }

    // ========================================================
    // Méthodes internes
    // ========================================================

    // --------------------------------------------------------
    // Catalogue complet (CatalogueEnCache) : 1 000 fiches par requête,
    // soit 2 requêtes pour les ≈ 1 130 timbres
    // --------------------------------------------------------
    protected function lireCatalogue(): array
    {
        $timbres = [];
        for ($rang = 0; $rang < self::RANG_MAX; $rang += self::PAR_APPEL) {
            $json = $this->api(['q' => self::REQUETE_TIMBRES, 'rows' => self::PAR_APPEL, 'start' => $rang, 'sort' => 'id']);
            foreach ($json['response']['rows'] as $ligne) {
                if ($c = $this->normaliser($ligne)) {
                    $timbres[$c['ref']] = $c;
                }
            }
            if ($rang + self::PAR_APPEL >= (int) ($json['response']['rowCount'] ?? 0)) {
                break;
            }
        }
        return array_values($timbres);
    }

    // Appel de l'API de recherche (avec la clé), réponse JSON contrôlée
    private function api(array $params): array
    {
        $json = json_decode($this->requeteHttp(self::API . '?' . http_build_query($params), true, 90), true);
        if (!is_array($json) || !isset($json['response']['rows'])) {
            throw new RuntimeException('Réponse illisible de Smithsonian.');
        }
        return $json;
    }

    // --------------------------------------------------------
    // Transforme une fiche Smithsonian en candidat (voir SourceImport)
    // --------------------------------------------------------
    private function normaliser(array $ligne): ?array
    {
        $contenu = $ligne['content'] ?? [];
        $fiche   = $contenu['descriptiveNonRepeating'] ?? [];
        $texte   = $contenu['freetext'] ?? [];
        $id      = (string) ($fiche['record_ID'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $id)) {
            return null;
        }

        // Première image publiée sous CC0
        $image = null;
        foreach ($fiche['online_media']['media'] ?? [] as $m) {
            if (($m['usage']['access'] ?? '') === 'CC0' && ($m['type'] ?? '') === 'Images'
                && preg_match('/^[A-Za-z0-9_.-]+$/', (string) ($m['idsId'] ?? ''))) {
                $image = $m['idsId'];
                break;
            }
        }
        if ($image === null) {
            return null;
        }

        [$date, $precision, $annee] = $this->dateEmission($this->contenus($texte, 'date'));
        $titre = trim((string) ($fiche['title']['content'] ?? $ligne['title'] ?? $id));
        $titre = mb_substr($titre, 0, 190);
        if ($annee && !str_contains($titre, $annee)) {
            $titre .= ' (' . $annee . ')';
        }

        // Pays : lieux de la fiche, à défaut le numéro du catalogue Scott (« Scott Catalogue USA 239 »)
        $lieux = $contenu['indexedStructured']['place'] ?? [];
        $scott = '';
        foreach ($this->contenus($texte, 'title') as $t) {
            if (preg_match('/^Scott Catalogue\s+(.+)$/i', $t, $m)) {
                $scott = trim($m[1]);
                break;
            }
        }
        $codePays = null;
        foreach ($lieux as $lieu) {
            if ($codePays = $this->paysDuLieu((string) $lieu)) {
                break;
            }
        }
        if ($codePays === null && !$lieux && preg_match('/^USA\b/', $scott)) {
            $codePays = 'USA';
        }
        $paysSource = $lieux ? (string) $lieux[0] : ($codePays ? (ImportTimbres::paysParCode($codePays)['nom'] ?? '') : '');

        // Valeur faciale lue dans le titre, seulement pour un timbre des États-Unis (en dollars)
        $valeur = $codePays === 'USA' ? $this->valeurFaciale($titre) : null;

        $page = (string) ($fiche['record_link'] ?? '');
        if (!preg_match('#^https://(postalmuseum|collections)\.si\.edu/#', $page)) {
            $page = self::FICHE . $id;
        }

        return [
            'id'             => $id,
            'ref'            => self::PREFIXE_REF . $id,
            'titre'          => $titre,
            'annee'          => $annee,
            'date_parution'  => $date,
            'precision_date' => $precision,
            'description'    => mb_substr($this->description($texte, $scott), 0, 2000),
            'auteur'         => self::AUTEUR,
            'licence'        => 'CC0',
            'sha1'           => '',      // la source ne donne pas d'empreinte : contrôle après téléchargement
            'image_url'      => self::IMAGES . '?id=' . rawurlencode($image) . '&max=' . self::LARGEUR_IMAGE,
            'page_url'       => $page,
            'pays_source'    => $paysSource,
            'territoire'     => $paysSource === '' ? 'pays non indiqué' : '',
            'codes_pays'     => $codePays ? [$codePays] : [],
            'valeur'         => $valeur,
            'devise'         => $valeur !== null ? 'USD' : null,
        ];
    }

    // Textes d'une rubrique de la fiche (date, title, notes...)
    private function contenus(array $texte, string $rubrique, ?string $libelle = null): array
    {
        $liste = [];
        foreach ($texte[$rubrique] ?? [] as $e) {
            if (isset($e['content']) && ($libelle === null || ($e['label'] ?? '') === $libelle)) {
                $liste[] = trim((string) $e['content']);
            }
        }
        return $liste;
    }

    // Code alpha-3 d'un lieu de la fiche (« United States of America », « Germany », « New York »...)
    private function paysDuLieu(string $lieu): ?string
    {
        $lieu = mb_strtolower(trim($lieu));
        if (isset(self::LIEUX[$lieu])) {
            return self::LIEUX[$lieu];
        }
        foreach (ImportTimbres::paysMonde() as $alpha3 => [, $nom, , $anglais]) {
            if ($lieu === mb_strtolower(preg_replace('/^the /', '', $anglais)) || $lieu === mb_strtolower($nom)) {
                return $alpha3;
            }
        }
        return null;
    }

    // Date d'émission. « October 2, 1906 » = date exacte ; « 1890 », « Issue date: 1883 »,
    // « 1861-1862 », « c. 1854 » = première année citée.
    // Retourne [AAAA-MM-JJ|null, 'JOUR'|'ANNEE', AAAA|null]
    private function dateEmission(array $dates): array
    {
        foreach ($dates as $d) {
            if (preg_match('/^([A-Za-z]+)\.? (\d{1,2}), (\d{4})$/', $d, $m)
                && ($mois = self::MOIS[strtolower(substr($m[1], 0, 3))] ?? 0) && checkdate($mois, (int) $m[2], (int) $m[3])) {
                return [sprintf('%04d-%02d-%02d', $m[3], $mois, $m[2]), 'JOUR', $m[3]];
            }
            if (preg_match('/\b(1[89]\d\d|20\d\d)\b/', $d, $m)) {
                return [$m[1] . '-01-01', 'ANNEE', $m[1]];
            }
        }
        return [null, 'ANNEE', null];
    }

    // Valeur faciale au début du titre : « 2c », « 4-cent », « 10 cents » (cents)
    // ou « $1 », « $2.50 » (dollars). Les demi-cents (« 1½c ») ne tiennent pas
    // dans la colonne valeur (2 décimales) : ils restent dans le titre.
    private function valeurFaciale(string $titre): ?float
    {
        if (preg_match('/^\$(\d{1,4}(?:\.\d{2})?)(?![\d.,\/½])/', $titre, $m)) {
            return (float) $m[1];
        }
        if (preg_match('/^(\d{1,4})(?:c|¢|-cents?| cents?)(?![\p{L}\d½\/])/u', $titre, $m)) {
            return (int) $m[1] / 100;
        }
        return null;
    }

    // Description : numéro du catalogue Scott, notes de la fiche, imprimeur
    private function description(array $texte, string $scott): string
    {
        $parties = [];
        if ($scott !== '') {
            $parties[] = 'Catalogue Scott : ' . $scott;
        }
        foreach ($this->contenus($texte, 'notes') as $note) {
            if ($note !== '') {
                $parties[] = rtrim(preg_replace('/\s+/u', ' ', $note), '. ');
            }
        }
        $imprimeurs = $this->contenus($texte, 'name', 'Printer');
        if ($imprimeurs) {
            $parties[] = 'Imprimeur : ' . implode(', ', $imprimeurs);
        }
        return implode('. ', $parties) . ($parties ? '.' : '');
    }

    // --------------------------------------------------------
    // Requête HTTPS GET. $avecCle : ajoute l'en-tête X-Api-Key (API seulement)
    // --------------------------------------------------------
    private function requeteHttp(string $url, bool $avecCle, int $timeout, int $tailleMax = 0): string
    {
        if ($avecCle && !$this->aUneCle()) {
            throw new RuntimeException('Clé api.data.gov manquante pour Smithsonian.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => $avecCle ? 10 : 20,   // images (ids.si.edu) : serveur parfois lent
            //             CURLOPT_USERAGENT      => COMMONS_USER_AGENT,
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
                throw new RuntimeException('Smithsonian : le serveur ne répond pas assez vite (lent).');
            }
            $aide = in_array($errno, [77, 60], true)
                ? ' — renseignez CA_BUNDLE dans config/config.php (fichier de certificats).' : '';
            throw new RuntimeException('Connexion à Smithsonian impossible : ' . $err . $aide);
        }
        if ($avecCle && in_array($code, [401, 403], true)) {
            throw new RuntimeException('Clé api.data.gov refusée par Smithsonian : vérifiez-la et tapez-la de nouveau.');
        }
        if ($code === 429) {
            throw new RuntimeException('Smithsonian : quota de requêtes atteint (429). Réessayez dans une heure.');
        }
        if ($code !== 200) {
            throw new RuntimeException('Smithsonian a répondu ' . $code);
        }
        return $corps;
    }
}