<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/SourceImport.php';
require_once __DIR__ . '/RequeteWikimedia.php';
require_once __DIR__ . '/../ImportTimbres.php';

// ============================================================
// Source d'import : Wikimedia Commons (API MediaWiki)
// - recherche de fichiers images de timbres par catégorie
// - transformation des réponses en « candidats » (SourceImport)
// - téléchargement de l'image depuis les seuls serveurs Wikimedia
// Les doublons et l'enregistrement sont communs : ImportTimbres.
// ============================================================
class CommonsSource implements SourceImport
{
    // Requêtes HTTP vers Wikimedia (models/sources/RequeteWikimedia.php)
    use RequeteWikimedia;

    // Préfixe des références externes stockées en base
    public const PREFIXE_REF = 'commons:';

    // Seuls ces hôtes sont autorisés pour télécharger une image
    private const HOTES_IMAGES = ['upload.wikimedia.org', 'thumb.wikimedia.org'];

    // Largeur de l'image enregistrée (miniature fournie par Commons)
    private const LARGEUR_IMAGE = 800;

    // Colonies, mandats et anciens territoires des puissances coloniales. Commons les range
    // sous le pays colonisateur (« Stamps of Belgium » contient le Congo belge, puis le
    // Rwanda, le Burundi…). Ces mots sont exclus dès la recherche, et un fichier qui en
    // cite un est signalé « autre pays ». Listes par pays : un mot comme « Togo » est
    // aussi un nom propre japonais (Commons limite une recherche à 300 caractères).
    private const EXCLUS_RECHERCHE = [
        'BEL' => ['Congo', 'Ruanda', 'Urundi', 'Rwanda', 'Burundi', 'Zaire', 'Katanga', 'Kasai', 'Alaouites', 'Syria', 'Lebanon'],
        'FRA' => ['Algeria', 'Tunisia', 'Morocco', 'Senegal', 'Indochina', 'Madagascar', 'Monaco', 'Andorra',
                'Caledonia', 'Polynesia', 'Reunion', 'Martinique', 'Guadeloupe', 'Dahomey', 'Cameroun', 'Djibouti',
                'Alaouites', 'Syria', 'Lebanon', 'Cilicia', 'India', 'Colonies'],
        'NLD' => ['Indies', 'Suriname', 'Surinam', 'Curaçao', 'Antilles', 'Aruba'],
        'PRT' => ['Angola', 'Mozambique', 'Macau', 'Timor', 'Guinea', 'Cape Verde'],
        'ESP' => ['Sahara', 'Ifni', 'Guinea', 'Morocco', 'Tangier'],
        'ITA' => ['Eritrea', 'Somalia', 'Libya', 'Tripolitania', 'Cyrenaica', 'Aegean', 'San Marino', 'Vatican'],
        'DEU' => ['Danzig', 'Saar', 'Memel', 'East Africa', 'South West Africa', 'Kamerun'],
    ];

    // --------------------------------------------------------
    // Description de la source (interface SourceImport)
    // --------------------------------------------------------
    public function code(): string    { return 'commons'; }
    public function nom(): string     { return 'Wikimedia Commons'; }
    public function parPage(): int    { return COMMONS_MAX_IMPORT; }
    public function lot(): int        { return COMMONS_LOT; }
    public function rangMax(): int    { return COMMONS_OFFSET_MAX; }

    
    // Commons cherche dans une catégorie : il faut une catégorie ou un mot-clé
    public function erreurCriteres(array $criteres): ?string
    {
        if (($criteres['mot_cle'] ?? '') === '' && ($criteres['categorie'] ?? '') === '') {
            return 'Indiquez la catégorie Commons du pays (ex : Stamps of Belgium) ou un mot-clé.';
        }
        return null;
    }

    // --------------------------------------------------------
    // Catégorie Commons proposée pour un code pays
    // --------------------------------------------------------
    public static function categorieSuggeree(string $codePays): string
    {
        $fiche = ImportTimbres::paysParCode($codePays);
        return $fiche ? 'Stamps of ' . $fiche['commons'] : '';
    }

    // Toutes les suggestions, pour pré-remplir le formulaire en JS
    public static function categoriesParCode(array $listePays): array
    {
        $map = [];
        foreach ($listePays as $p) {
            $map[$p['id_pays']] = self::categorieSuggeree($p['code_pays']);
        }
        foreach (ImportTimbres::paysAbsents($listePays) as $code => $nom) {
            $map['nouveau:' . $code] = self::categorieSuggeree($code);
        }
        return $map;
    }

    // Le fichier annonce un autre pays que la catégorie demandée (ex : colonies).
    // Un territoire cité dans le nom du fichier ne compte que s'il fait partie
    // des anciens territoires du pays importé.
    public function estAutrePays(array $candidat, array $criteres, string $codePays): bool
    {
        $categorie = (string) ($criteres['categorie'] ?? '');
        if ($categorie === '') {
            return false;
        }
        if ($candidat['pays_source'] !== '') {
            return stripos($categorie, $candidat['pays_source']) === false;
        }
        $territoire = $candidat['territoire'] ?? '';
        $fiche = ImportTimbres::paysParCode($codePays);
        $liste = $fiche ? (self::EXCLUS_RECHERCHE[$fiche['code']] ?? []) : [];
        return $territoire !== '' && in_array(mb_strtolower($territoire), array_map('mb_strtolower', $liste), true);
    }

    // --------------------------------------------------------
    // Nouvelle recherche de timbres sur Commons (1re page)
    // Critères utilisés : mot_cle, categorie, code_pays, strict
    // strict : seulement les fichiers dont le nom cite le pays (« Stamp of Belgium… »,
    // « Belgium 1981… ») : beaucoup moins de résultats, mais presque plus d'intrus
    // --------------------------------------------------------
    public function rechercher(array $criteres, int $limite): array
    {
        $motCle    = (string) ($criteres['mot_cle'] ?? '');
        $categorie = (string) ($criteres['categorie'] ?? '');
        $fiche  = ImportTimbres::paysParCode((string) ($criteres['code_pays'] ?? ''));
        $exclus = $fiche ? (self::EXCLUS_RECHERCHE[$fiche['code']] ?? []) : [];
        $titre  = !empty($criteres['strict']) && $fiche ? preg_replace('/^the /i', '', $fiche['commons']) : '';
        $requete = $this->construireRequete($motCle, $categorie, 'deepcat', $exclus, $titre);
        $res     = $this->page($requete, $limite, 0);

        // deepcat échoue sur les très grosses arborescences : on retente en incategory,
        // puis avec « ... by year » (ex : Commons n'a que « Stamps of Morocco by year »)
        $variantes = [[$categorie, 'incategory'], [$categorie . ' by year', 'deepcat']];
        foreach ($variantes as [$cat, $operateur]) {
            if ($categorie === '' || $res['resultats']) {
                break;
            }
            $requete = $this->construireRequete($motCle, $cat, $operateur, $exclus, $titre);
            $res     = $this->page($requete, $limite, 0);
        }

        $res['total'] = $res['resultats'] ? $this->compter($requete) : 0;
        return $res;
    }

    // --------------------------------------------------------
    // Une page de résultats pour une requête déjà construite
    // --------------------------------------------------------
    public function page(string $requete, int $limite, int $rang): array
    {
        $limite  = max(1, min($limite, COMMONS_MAX_IMPORT));
        $reponse = $this->appelerApi($requete, $limite, $rang);

        $pages = $reponse['query']['pages'] ?? [];
        usort($pages, fn($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));

        $resultats = [];
        foreach ($pages as $page) {
            $candidat = $this->normaliser($page);
            if ($candidat !== null) {
                $resultats[] = $candidat;
            }
        }

        $suite = $reponse['continue']['gsroffset'] ?? null;
        return [
            'resultats' => $resultats,
            'suite'     => $suite !== null && $suite < COMMONS_OFFSET_MAX ? (int) $suite : null,
            'requete'   => $requete,
        ];
    }

    // --------------------------------------------------------
    // Image du candidat : seulement depuis les serveurs Wikimedia,
    // en respectant la politique d'usage (1 requête / seconde)
    // --------------------------------------------------------
    public function telecharger(array $candidat): string
    {
        $url  = $candidat['image_url'];
        $hote = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || !in_array($hote, self::HOTES_IMAGES, true)) {
            throw new RuntimeException("Adresse d'image non autorisée");
        }
        usleep(COMMONS_PAUSE_US);
        return $this->requeteHttp($url, 30, MAX_FILE_SIZE);
    }

    // ========================================================
    // Méthodes internes
    // ========================================================

    // Nombre total de fichiers trouvés par Commons pour une requête
    private function compter(string $requete): int
    {
        $params = [
            'action'      => 'query',
            'format'      => 'json',
            'formatversion' => 2,
            'list'        => 'search',
            'srnamespace' => 6,
            'srsearch'    => $requete,
            'srlimit'     => 1,
            'srprop'      => '',
            'srinfo'      => 'totalhits',
        ];
        $json = json_decode($this->requeteHttp(COMMONS_API . '?' . http_build_query($params), 20), true);
        return (int) ($json['query']['searchinfo']['totalhits'] ?? 0);
    }

    // Premier territoire des listes cité dans le texte (le plus long d'abord)
    private function territoireCite(string $texte): string
    {
        static $motif = null;
        if ($motif === null) {
            $liste = array_unique(array_merge(...array_values(self::EXCLUS_RECHERCHE)));
            usort($liste, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $motif = '/(?<![\p{L}])(' . implode('|', array_map(fn($t) => preg_quote($t, '/'), $liste)) . ')(?![\p{L}])/iu';
        }
        return preg_match($motif, str_replace('_', ' ', $texte), $m) ? $m[1] : '';
    }

    private function construireRequete(string $motCle, string $categorie, string $operateur, array $exclus = [],
                                       string $titre = ''): string
    {
        // Sans mot-clé, « stamp » écarte les cartes postales, billets…
        // que l'arborescence « Stamps of ... » contient aussi
        $morceaux = [];
        if ($motCle !== '') {
            $morceaux[] = $motCle;
        }
        if ($motCle === '' || $categorie === '') {
            $morceaux[] = 'stamp';
        }
        if ($categorie !== '') {
            $morceaux[] = $operateur . ':"' . str_replace('"', '', $categorie) . '"';
            foreach ($exclus as $mot) {
                $morceaux[] = str_contains($mot, ' ') ? '-"' . $mot . '"' : '-' . $mot;
            }
        }
        if ($titre !== '') {
            // Mode strict : le nom du fichier doit citer le pays
            $morceaux[] = 'intitle:' . (str_contains($titre, ' ') ? '"' . $titre . '"' : $titre);
        }
        $morceaux[] = 'filetype:bitmap';
        return implode(' ', $morceaux);
    }

    private function appelerApi(string $requete, int $limite, int $offset): array
    {
        $params = [
            'action'              => 'query',
            'format'              => 'json',
            'formatversion'       => 2,
            'generator'           => 'search',
            'gsrnamespace'        => 6,
            'gsrsearch'           => $requete,
            'gsrlimit'            => $limite,
            'gsroffset'           => $offset,
            'prop'                => 'imageinfo',
            'iiprop'              => 'url|sha1|size|mime|extmetadata',
            'iiurlwidth'          => self::LARGEUR_IMAGE,
            'iiextmetadatafilter' => 'ObjectName|ImageDescription|Artist|LicenseShortName',
            'iiextmetadatalanguage' => 'fr',
        ];
        $corps = $this->requeteHttp(COMMONS_API . '?' . http_build_query($params), 20);
        $json  = json_decode($corps, true);
        if (!is_array($json)) {
            throw new RuntimeException('Réponse illisible de Wikimedia Commons.');
        }
        if (isset($json['error'])) {
            throw new RuntimeException('Wikimedia Commons : ' . ($json['error']['info'] ?? 'erreur inconnue'));
        }
        return $json;
    }

    // --------------------------------------------------------
    // Transforme une page de l'API en candidat (voir SourceImport)
    // --------------------------------------------------------
    private function normaliser(array $page): ?array
    {
        $info = $page['imageinfo'][0] ?? null;
        if (!$info || empty($info['url'])) {
            return null;
        }
        $meta = $info['extmetadata'] ?? [];

        $fichier = preg_replace('/^File:/', '', $page['title']);
        $titre   = $this->titreDepuisFichier($fichier);
        $annee   = $this->extraireAnnee($fichier)
                ?? $this->extraireAnnee($this->texte($meta['ObjectName']['value'] ?? ''));

        // L'année distingue deux timbres d'un même motif (« Marianne de Muller (1955) »)
        if ($annee && !str_contains($titre, $annee)) {
            $titre = mb_substr($titre, 0, 190) . ' (' . $annee . ')';
        }
        // Pays écrit dans le nom du fichier (« Stamp of Algeria - ... »)
        $paysSource = preg_match('/^Stamps? of (.+?) - \d{4}/i', $fichier, $m) ? trim($m[1]) : '';

        return [
            'id'             => (string) (int) $page['pageid'],
            'ref'            => self::PREFIXE_REF . (int) $page['pageid'],
            'fichier'        => $fichier,
            'titre'          => $titre,
            'annee'          => $annee,
            'pays_source'    => $paysSource,
            'territoire'     => $paysSource === '' ? $this->territoireCite($fichier) : '',
            // Commons ne donne que l'année : enregistrée au 1er janvier, précision ANNEE
            'date_parution'  => $annee ? $annee . '-01-01' : null,
            'precision_date' => 'ANNEE',
            'description'    => mb_substr($this->texte($meta['ImageDescription']['value'] ?? ''), 0, 2000),
            'auteur'         => mb_substr($this->texte($meta['Artist']['value'] ?? ''), 0, 255),
            'licence'        => $this->texte($meta['LicenseShortName']['value'] ?? ''),
            'sha1'           => strtolower($info['sha1'] ?? ''),
            'mime'           => $info['mime'] ?? '',
            'largeur'        => (int) ($info['width'] ?? 0),
            'hauteur'        => (int) ($info['height'] ?? 0),
            'image_url'      => $info['thumburl'] ?? $info['url'],
            'page_url'       => $info['descriptionurl'] ?? '',
        ];
    }

    // « Stamp of France - 1982 - Colnect 123 - Marianne de Béquet.jpeg »
    //   → « Marianne de Béquet »
    private function titreDepuisFichier(string $fichier): string
    {
        $titre = preg_replace('/\.[a-z0-9]{2,5}$/i', '', $fichier);
        $titre = str_replace('_', ' ', $titre);
        if (preg_match('/^Stamps? of .+? - \d{4} - Colnect \d+ - (.+)$/i', $titre, $m)) {
            $titre = $m[1];
        }
        $titre = trim(preg_replace('/\s+/', ' ', $titre));
        return mb_substr($titre, 0, 200);
    }

    private function extraireAnnee(string $texte): ?string
    {
        if (preg_match('/(?<!\d)(1[89]\d{2}|20[0-4]\d)(?!\d)/', $texte, $m)) {
            return $m[1];
        }
        return null;
    }

    // Les métadonnées Commons contiennent du HTML : texte brut uniquement
    private function texte(string $html): string
    {
        $txt = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $txt));
    }


}