<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/SourceImport.php';
require_once __DIR__ . '/SourceAvecCatalogue.php';
require_once __DIR__ . '/CatalogueEnCache.php';
require_once __DIR__ . '/RequeteWikimedia.php';
require_once __DIR__ . '/CommonsSource.php';
require_once __DIR__ . '/../ImportTimbres.php';

// ============================================================
// Source d'import : Wikidata (API MediaWiki de wikidata.org)
// - recherche des fiches « timbre-poste » (Q37930) qui ont une image
// - lecture des fiches par paquets de 50 (wbgetentities)
// - l'image est un fichier Wikimedia Commons : adresse, empreinte,
//   auteur et licence sont demandés à l'API Commons
// - catalogue complet (≈ 84 timbres) lu une fois, gardé 7 jours en
//   cache (CatalogueEnCache) : la recherche par pays se fait dans ce cache
// Le service SPARQL (query.wikidata.org) n'est PAS utilisé : son débit
// est très limité et cette version s'arrête en juin 2027.
// Données Wikidata : CC0 ; images : licence de chaque fichier Commons.
// ============================================================
class WikidataSource implements SourceImport, SourceAvecCatalogue
{
    // Requêtes HTTP vers Wikimedia (models/sources/RequeteWikimedia.php)
    use RequeteWikimedia;
    // Catalogue en cache : rechercher(), page(), estAutrePays(), inventairePays()
    use CatalogueEnCache;

    // Préfixe des références externes stockées en base
    public const PREFIXE_REF = 'wikidata:';

    private const API           = 'https://www.wikidata.org/w/api.php';
    private const PAGE_ENTITE   = 'https://www.wikidata.org/wiki/';
    private const TIMBRE        = 'Q37930';   // élément « timbre-poste »
    private const PAR_PAGE      = 50;         // maximum de l'API (recherche et lecture des fiches)
    private const LOT           = 25;
    private const RANG_MAX      = 10000;      // la recherche ne pagine pas au-delà
    private const LARGEUR_IMAGE = 800;

    // --------------------------------------------------------
    // Description de la source (interface SourceImport)
    // --------------------------------------------------------
    public function code(): string    { return 'wikidata'; }
    public function nom(): string     { return 'Wikidata'; }
    public function parPage(): int    { return self::PAR_PAGE; }
    public function lot(): int        { return self::LOT; }
    public function rangMax(): int    { return self::RANG_MAX; }

    // Le pays suffit : le mot-clé est facultatif
    public function erreurCriteres(array $criteres): ?string
    {
        return null;
    }

    // --------------------------------------------------------
    // L'image est un fichier Commons : même téléchargement contrôlé
    // --------------------------------------------------------
    public function telecharger(array $candidat): string
    {
        return (new CommonsSource())->telecharger($candidat);
    }

    // ========================================================
    // Méthodes internes
    // ========================================================

    // --------------------------------------------------------
    // Catalogue complet (CatalogueEnCache) : toutes les fiches
    // « timbre-poste » avec image, puis le code ISO de leurs pays
    // --------------------------------------------------------
    protected function lireCatalogue(): array
    {
        $timbres = [];
        for ($rang = 0; $rang !== null && $rang < self::RANG_MAX; ) {
            // 1. Recherche des fiches (identifiants Q…), 50 par 50
            $reponse = $this->api(self::API, [
                'action'      => 'query',
                'list'        => 'search',
                'srsearch'    => 'haswbstatement:P31=' . self::TIMBRE . ' haswbstatement:P18',
                'srnamespace' => 0,
                'srlimit'     => self::PAR_PAGE,
                'sroffset'    => $rang,
            ]);
            $timbres = array_merge($timbres, $this->fiches(array_column($reponse['query']['search'] ?? [], 'title')));
            $rang = isset($reponse['continue']['sroffset']) ? (int) $reponse['continue']['sroffset'] : null;
        }

        // Code ISO alpha-3 des pays cités par les fiches
        $codes = $this->codesIso(array_unique(array_merge(...array_column($timbres, 'pays_q') ?: [[]])));
        foreach ($timbres as &$t) {
            $t['codes_pays'] = array_values(array_unique(array_filter(array_map(fn($q) => $codes[$q] ?? null, $t['pays_q']))));
            unset($t['pays_q']);
        }
        unset($t);
        return $timbres;
    }

    // Code ISO alpha-3 (P298) de chaque pays cité, s'il est dans config/pays_monde.php.
    // Un ancien État (Royaume d'Italie, Guyane britannique…) prend le code de l'État
    // qui l'a remplacé (P1366), seulement s'il n'y en a qu'un (pas l'URSS ni la
    // Tchécoslovaquie, partagées entre plusieurs pays) ; 3 remplacements au plus.
    private function codesIso(array $elements): array
    {
        $codes = [];
        $aChercher = array_combine($elements, $elements);   // élément actuel => pays cité au départ
        for ($etape = 0; $aChercher && $etape < 4; $etape++) {
            $suivants = [];
            foreach ($this->entites(array_keys($aChercher), 'claims') as $q => $e) {
                $fiche = ImportTimbres::paysParCode((string) ($this->valeurs($e, 'P298')[0] ?? ''));
                $remplacants = array_column($this->valeurs($e, 'P1366'), 'id');
                if ($fiche) {
                    $codes[$aChercher[$q]] = $fiche['code'];
                } elseif (count($remplacants) === 1) {
                    $suivants[$remplacants[0]] = $aChercher[$q];
                }
            }
            $aChercher = $suivants;
        }
        return $codes;
    }

    // Candidats correspondant à une liste de fiches (Q…)
    private function fiches(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        // 2. Contenu des fiches, 3. noms des pays, monnaies et créateurs cités, 4. images
        $entites = $this->entites($ids, 'labels|descriptions|claims');
        $cites = [];
        foreach ($entites as $e) {
            foreach (['P17', 'P495', 'P170'] as $p) {
                $cites = array_merge($cites, array_column($this->valeurs($e, $p), 'id'));
            }
            foreach ($this->valeurs($e, 'P3934') as $v) {
                $cites[] = basename($v['unit'] ?? '');
            }
        }
        $noms = [];
        foreach ($this->entites(array_filter(array_unique($cites), fn($q) => preg_match('/^Q\d+$/', $q)), 'labels') as $q => $e) {
            $noms[$q] = $this->libelle($e);
        }
        $fichiers = [];
        foreach ($entites as $e) {
            if ($f = $this->valeurs($e, 'P18')[0] ?? null) {
                $fichiers[] = $f;
            }
        }
        $images = $this->infosImages($fichiers);

        $resultats = [];
        foreach ($ids as $q) {
            if (isset($entites[$q]) && ($c = $this->normaliser($q, $entites[$q], $noms, $images))) {
                $resultats[] = $c;
            }
        }
        return $resultats;
    }

    // Fiches Wikidata par paquets de 50, indexées par identifiant
    private function entites(array $ids, string $props): array
    {
        $resultat = [];
        foreach (array_chunk(array_values($ids), 50) as $paquet) {
            $reponse = $this->api(self::API, ['action' => 'wbgetentities', 'ids' => implode('|', $paquet),
                                              'props' => $props, 'languages' => 'fr|en']);
            foreach ($reponse['entities'] ?? [] as $q => $e) {
                if (!isset($e['missing'])) {
                    $resultat[$q] = $e;
                }
            }
        }
        return $resultat;
    }

    // Adresse, empreinte, auteur et licence des fichiers Commons, indexés par nom de fichier
    private function infosImages(array $fichiers): array
    {
        if (!$fichiers) {
            return [];
        }
        $reponse = $this->api(COMMONS_API, [
            'action'              => 'query',
            'titles'              => implode('|', array_map(fn($f) => 'File:' . $f, array_slice($fichiers, 0, 50))),
            'prop'                => 'imageinfo',
            'iiprop'              => 'url|sha1|mime|extmetadata',
            'iiurlwidth'          => self::LARGEUR_IMAGE,
            'iiextmetadatafilter' => 'Artist|LicenseShortName',
        ]);
        // Commons corrige l'écriture des noms (« _ » → espace…) : on garde la correspondance
        $vers = array_column($reponse['query']['normalized'] ?? [], 'to', 'from');
        $pages = array_column($reponse['query']['pages'] ?? [], null, 'title');
        $infos = [];
        foreach ($fichiers as $f) {
            $titre = $vers['File:' . $f] ?? 'File:' . $f;
            if ($info = $pages[$titre]['imageinfo'][0] ?? null) {
                $infos[$f] = $info;
            }
        }
        return $infos;
    }

    // --------------------------------------------------------
    // Transforme une fiche Wikidata en candidat (voir SourceImport)
    // 'pays_q' : éléments des pays cités, convertis en codes ISO par lireCatalogue()
    // --------------------------------------------------------
    private function normaliser(string $q, array $e, array $noms, array $images): ?array
    {
        $fichier = $this->valeurs($e, 'P18')[0] ?? null;
        $info    = $fichier !== null ? ($images[$fichier] ?? null) : null;
        if (!$info || empty($info['url'])) {
            return null;
        }
        $meta = $info['extmetadata'] ?? [];

        [$date, $precision, $annee] = $this->dateEmission($e);
        // Fiche sans nom en français ni en anglais : nom du fichier image
        $titre = isset($e['labels']['fr']) || isset($e['labels']['en']) ? $this->libelle($e)
               : trim(str_replace('_', ' ', preg_replace('/\.[a-z0-9]{2,5}$/i', '', $fichier)));
        $titre = mb_substr($titre, 0, 190);
        if ($annee && !str_contains($titre, $annee)) {
            $titre .= ' (' . $annee . ')';
        }

        // Pays de la fiche (« pays », puis « pays d'origine »)
        $pays = array_values(array_unique(array_merge(array_column($this->valeurs($e, 'P17'), 'id'),
                                                      array_column($this->valeurs($e, 'P495'), 'id'))));
        $paysSource = $pays ? ($noms[$pays[0]] ?? $pays[0]) : '';

        return [
            'id'             => $q,
            'ref'            => self::PREFIXE_REF . $q,
            'titre'          => $titre,
            'annee'          => $annee,
            'date_parution'  => $date,
            'precision_date' => $precision,
            'description'    => mb_substr($this->description($e, $noms), 0, 2000),
            'auteur'         => mb_substr($this->texte($meta['Artist']['value'] ?? ''), 0, 255),
            'licence'        => $this->texte($meta['LicenseShortName']['value'] ?? ''),
            'sha1'           => strtolower($info['sha1'] ?? ''),
            'image_url'      => $info['thumburl'] ?? $info['url'],
            'page_url'       => self::PAGE_ENTITE . $q,
            'pays_source'    => $paysSource,
            'territoire'     => $pays ? '' : 'pays non indiqué',
            'pays_q'         => $pays,
        ];
    }

    // Valeurs d'une propriété, rang « préféré » d'abord, valeurs « obsolètes » ignorées
    private function valeurs(array $e, string $propriete): array
    {
        $declarations = $e['claims'][$propriete] ?? [];
        usort($declarations, fn($a, $b) => (($b['rank'] ?? '') === 'preferred') <=> (($a['rank'] ?? '') === 'preferred'));
        $valeurs = [];
        foreach ($declarations as $d) {
            if (($d['rank'] ?? '') !== 'deprecated' && isset($d['mainsnak']['datavalue']['value'])) {
                $valeurs[] = $d['mainsnak']['datavalue']['value'];
            }
        }
        return $valeurs;
    }

    // Nom en français, sinon en anglais, sinon l'identifiant
    private function libelle(array $e): string
    {
        return $e['labels']['fr']['value'] ?? $e['labels']['en']['value'] ?? ($e['id'] ?? '');
    }

    // Date d'émission : la plus ancienne « date de publication » (P577),
    // à défaut « date de création » (P571).
    // Retourne [AAAA-MM-JJ|null, 'JOUR'|'ANNEE', AAAA|null]
    private function dateEmission(array $e): array
    {
        foreach (['P577', 'P571'] as $propriete) {
            $meilleure = null;
            foreach ($this->valeurs($e, $propriete) as $v) {
                // Précision Wikidata : 11 = jour, 10 = mois, 9 = année (en dessous : inutilisable)
                if (($v['precision'] ?? 0) < 9 || !preg_match('/^\+(\d{4})-(\d{2})-(\d{2})/', $v['time'] ?? '', $m)) {
                    continue;
                }
                $jour = $v['precision'] >= 11 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
                $date = $jour ? "$m[1]-$m[2]-$m[3]" : "$m[1]-01-01";
                if ($meilleure === null || $date < $meilleure[0]) {
                    $meilleure = [$date, $jour ? 'JOUR' : 'ANNEE', $m[1]];
                }
            }
            if ($meilleure) {
                return $meilleure;
            }
        }
        return [null, 'ANNEE', null];
    }

    // Description de la fiche, complétée par la valeur faciale et le créateur
    // (la valeur reste dans le texte : les anciennes monnaies n'ont pas de code ISO)
    private function description(array $e, array $noms): string
    {
        $parties = [];
        if ($d = $e['descriptions']['fr']['value'] ?? $e['descriptions']['en']['value'] ?? '') {
            $parties[] = rtrim(mb_strtoupper(mb_substr($d, 0, 1)) . mb_substr($d, 1), '. ');
        }
        // Plusieurs valeurs = même valeur dans plusieurs unités (1 penny = 0,0042 livre) :
        // on garde la plus « parlante », c'est-à-dire le plus grand montant
        $valeurs = $this->valeurs($e, 'P3934');
        usort($valeurs, fn($a, $b) => (float) ($b['amount'] ?? 0) <=> (float) ($a['amount'] ?? 0));
        if ($v = $valeurs[0] ?? null) {
            $montant = (string) round((float) ($v['amount'] ?? 0), 4);
            $unite   = basename($v['unit'] ?? '');
            $parties[] = 'Valeur faciale : ' . str_replace('.', ',', $montant)
                       . (isset($noms[$unite]) ? ' ' . $noms[$unite] : '');
        }
        $createurs = array_map(fn($c) => $noms[$c['id']] ?? $c['id'], $this->valeurs($e, 'P170'));
        if ($createurs) {
            $parties[] = 'Création : ' . implode(', ', $createurs);
        }
        return implode('. ', $parties) . ($parties ? '.' : '');
    }

    // Les métadonnées Commons contiennent du HTML : texte brut uniquement
    private function texte(string $html): string
    {
        $txt = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $txt));
    }

    // Appel d'une API MediaWiki (Wikidata ou Commons) en JSON
    // Le moteur de recherche répond parfois « too busy » : 2 nouveaux essais espacés
    private function api(string $adresse, array $params): array
    {
        $params += ['format' => 'json', 'formatversion' => 2];
        for ($essai = 1; ; $essai++) {
            $json = json_decode($this->requeteHttp($adresse . '?' . http_build_query($params), 20), true);
            if (!is_array($json)) {
                throw new RuntimeException('Réponse illisible de Wikidata.');
            }
            if (!isset($json['error'])) {
                return $json;
            }
            $message = $json['error']['info'] ?? 'erreur inconnue';
            if ($essai >= 3 || stripos($message, 'busy') === false) {
                throw new RuntimeException('Wikidata : ' . $message);
            }
            sleep(2 * $essai);
        }
    }
}