<?php
// ============================================================
// Catalogue complet d'une source, gardé en cache 7 jours dans
// database/cache/catalogue_<source>.json (dossier interdit au web,
// comme database/backups).
// Utilisé par les sources qui ont peu de timbres (Smithsonian,
// Wikidata) : la source est lue en entier une fois, puis la
// recherche (pays + mot-clé) se fait dans ce fichier.
// La classe qui utilise ce trait écrit lireCatalogue().
// ============================================================
trait CatalogueEnCache
{
    // Catalogue déjà chargé pendant cette requête (évite de relire le fichier)
    private ?array $catalogueCharge = null;

    // Tous les timbres de la source (candidats, voir SourceImport),
    // chacun avec 'codes_pays' : codes alpha-3 des pays cités (vide si inconnu)
    abstract protected function lireCatalogue(): array;

    // --------------------------------------------------------
    // Pays où la source a des timbres (interface SourceAvecCatalogue)
    // --------------------------------------------------------
    public function inventairePays(bool $lireSource): ?array
    {
        $cache = $this->catalogue($lireSource);
        if ($cache === null) {
            return null;
        }
        $pays = [];
        $sansPays = 0;
        foreach ($cache['timbres'] as $t) {
            if (!$t['codes_pays']) {
                $sansPays++;
            }
            foreach ($t['codes_pays'] as $code) {
                $pays[$code] = ($pays[$code] ?? 0) + 1;
            }
        }
        arsort($pays);
        return ['pays' => $pays, 'total' => count($cache['timbres']), 'sans_pays' => $sansPays, 'date' => $cache['date']];
    }

    // Relit tout le catalogue à la source
    public function actualiserCatalogue(): array
    {
        $this->ecrireCache($this->lireCatalogue());
        return $this->inventairePays(false);
    }

    // --------------------------------------------------------
    // Recherche dans le catalogue en cache (interface SourceImport)
    // --------------------------------------------------------
    public function rechercher(array $criteres, int $limite): array
    {
        $fiche = ImportTimbres::paysParCode((string) ($criteres['code_pays'] ?? ''));
        // Mot-clé : chaque mot doit se trouver dans le titre ou la description
        $mots = preg_split('/\s+/u', mb_strtolower(trim((string) ($criteres['mot_cle'] ?? ''))), -1, PREG_SPLIT_NO_EMPTY);
        // « Autre » : timbres dont le pays n'est pas reconnu (pays = '')
        $pays    = !empty($criteres['autre']) ? '' : ($fiche['code'] ?? '-');
        $requete = json_encode(['pays' => $pays, 'mots' => array_slice($mots, 0, 5)]);
        return $this->page($requete, $limite, 0, $total) + ['total' => $total];
    }

    public function page(string $requete, int $limite, int $rang, ?int &$total = null): array
    {
        $r = json_decode($requete, true);
        if (!is_array($r) || !isset($r['pays'], $r['mots'])) {
            throw new RuntimeException('Recherche ' . $this->nom() . ' illisible : relancez-la.');
        }
        $trouves = [];
        foreach ($this->catalogue(true)['timbres'] as $t) {
            $garde = $r['pays'] === '' ? !$t['codes_pays'] : in_array($r['pays'], $t['codes_pays'], true);
            if (!$garde) {
                continue;
            }
            $texte = mb_strtolower($t['titre'] . ' ' . $t['description']);
            foreach ($r['mots'] as $mot) {
                if (!str_contains($texte, $mot)) {
                    continue 2;
                }
            }
            $trouves[] = $t;
        }
        $total  = count($trouves);
        $limite = max(1, $limite);
        return [
            'resultats' => array_slice($trouves, $rang, $limite),
            'suite'     => $rang + $limite < $total ? $rang + $limite : null,
            'requete'   => $requete,
        ];
    }

    // Les timbres affichés sont toujours ceux du pays choisi
    public function estAutrePays(array $candidat, array $criteres, string $codePays): bool
    {
        return false;
    }

    // ========================================================
    // Fichier de cache
    // ========================================================
    private function fichierCatalogue(): string
    {
        return ROOT_PATH . '/database/cache/catalogue_' . $this->code() . '.json';
    }

    // Catalogue en cache. Plus de 7 jours (ou absent) : relu à la source si $lireSource ;
    // si la source ne répond pas, l'ancien catalogue sert encore.
    // Retourne ['date' => ..., 'timbres' => [...]] ou null
    private function catalogue(bool $lireSource): ?array
    {
        if ($this->catalogueCharge !== null) {
            return $this->catalogueCharge;
        }
        $fichier = $this->fichierCatalogue();
        $cache   = is_file($fichier) ? json_decode((string) file_get_contents($fichier), true) : null;
        $valide  = is_array($cache) && isset($cache['date'], $cache['timbres']);
        if ($valide && strtotime($cache['date']) > time() - 7 * 86400) {
            return $this->catalogueCharge = $cache;
        }
        if ($lireSource) {
            try {
                return $this->ecrireCache($this->lireCatalogue());
            } catch (RuntimeException $e) {
                if (!$valide) {
                    throw $e;
                }
            }
        }
        return $valide ? ($this->catalogueCharge = $cache) : null;
    }

    private function ecrireCache(array $timbres): array
    {
        if (!$timbres) {
            throw new RuntimeException($this->nom() . ' n\'a renvoyé aucun timbre : catalogue non mis à jour.');
        }
        $cache   = ['date' => date('Y-m-d H:i'), 'timbres' => array_values($timbres)];
        $dossier = dirname($this->fichierCatalogue());
        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        if (file_put_contents($this->fichierCatalogue(), json_encode($cache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
            throw new RuntimeException('Écriture impossible dans database/cache.');
        }
        return $this->catalogueCharge = $cache;
    }
}