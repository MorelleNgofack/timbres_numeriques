<?php
require_once __DIR__ . '/../models/ImportTimbres.php';
require_once __DIR__ . '/../models/Pays.php';
require_once __DIR__ . '/../models/ReferenceExclue.php';
require_once __DIR__ . '/../models/Source.php';
require_once __DIR__ . '/../config/admin_helpers.php';

// ============================================================
// Contrôleur Import — récupération automatique de timbres
// depuis une source externe (dossier §6.2 et §9.14), en 3 étapes :
//   1. recherche  → aperçu avec contrôle des doublons
//   2. import     → nouvelle vérification + téléchargement
//   3. validation → page admin_validation (TimbreController)
// La source choisie (Wikimedia Commons...) est retenue dans les
// critères de la recherche ; tout ce qui lui est propre est dans
// models/sources/, le reste dans models/ImportTimbres.php.
// ============================================================
class ImportController
{
    // Source proposée par défaut
    private const SOURCE_DEFAUT = 'commons';

        private ImportTimbres $import;
    private Pays          $modelPays;
    private Source        $modelSource;

    public function __construct()
    {
        $this->import      = new ImportTimbres();
        $this->modelPays   = new Pays();
        $this->modelSource = new Source();
    }

    // --------------------------------------------------------
    // Écran d'import (formulaire + résultats + rapport)
    // --------------------------------------------------------
    public function index(): void
    {
        exiger_admin();
        $listePays   = $this->modelPays->findAllTriesParNom();
        $categories  = CommonsSource::categoriesParCode($listePays);
        $session     = $_SESSION['import'] ?? null;
        $paysAbsents = ImportTimbres::paysAbsents($listePays);
        $criteres    = ($session['criteres'] ?? []) + ['source' => self::SOURCE_DEFAUT, 'mot_cle' => '', 'categorie' => '',
                                                    'id_pays' => 0, 'code_nouveau' => '', 'devise' => 'EUR',
                                                    'strict' => false, 'offset' => 0, 'autre' => false];
        $resultats   = $session['resultats'] ?? [];
        // Lien « importer pour ce pays » depuis la gestion des pays :
        // le formulaire est pré-rempli puis envoyé automatiquement
        $rechercheAuto = false;
        if (!empty($_GET['pays']) && ($p = $this->modelPays->findById((int) $_GET['pays']))) {
            $criteres = ['source' => $criteres['source'], 'mot_cle' => '',
                        'categorie' => CommonsSource::categorieSuggeree($p['code_pays']),
                        'id_pays' => (int) $p['id_pays'], 'code_nouveau' => '',
                        'devise' => $criteres['devise'], 'strict' => $criteres['strict'], 'offset' => 0];
            $resultats     = [];
        // Envoi automatique si les critères suffisent à la source (Commons : une catégorie)
            $rechercheAuto = $this->source($criteres)->erreurCriteres($criteres) === null;        }
        $suite       = $session['suite'] ?? null;
        $requete     = $session['requete'] ?? '';
        $total       = (int) ($session['total'] ?? 0);
        $paysChoisi  = $this->paysChoisi($criteres);
        $source      = $this->source($criteres);
        $sourcesImport = $this->sourcesImport();
        $rapport     = $_SESSION['import_rapport'] ?? null;
        unset($_SESSION['import_rapport']);
        $modelExclu   = new ReferenceExclue();
        $exclusions   = $modelExclu->findRecentes(50);
        $nbExclusions = $modelExclu->count();
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/import.php';
    }

    // --------------------------------------------------------
    // Étape 1 : affichage du catalogue du pays + analyse des
    // doublons (POST). Avec « offset », on parcourt les pages
    // suivantes de la recherche déjà lancée.
    // --------------------------------------------------------
    public function rechercher(): void
    {
        exiger_admin();
        csrf_verifier();

        $session = $_SESSION['import'] ?? [];
        $navigation = isset($_POST['offset']) && !empty($session['requete']);
        $cleSaisie  = '';

        if ($navigation) {
            $criteres = $session['criteres'];
            $source   = $this->source($criteres);
            $criteres['offset'] = min(max(0, (int) $_POST['offset']), $source->rangMax() - $source->parPage());
        } else {
            // « nouveau:BEL » = pays du monde pas encore dans la table `pays`
            $choix = (string) ($_POST['id_pays'] ?? '');
            $code  = (string) ($_POST['source'] ?? self::SOURCE_DEFAUT);
            $criteres = [
                // Source programmée (sinon Commons) ; son état actif est vérifié plus bas
                'source'       => ImportTimbres::sourceExiste($code) ? $code : self::SOURCE_DEFAUT,
                'mot_cle'      => mb_substr(trim($_POST['mot_cle'] ?? ''), 0, 100),
                'categorie'    => mb_substr(trim($_POST['categorie'] ?? ''), 0, 150),
                'id_pays'      => (int) $choix,
                'code_nouveau' => str_starts_with($choix, 'nouveau:') ? substr($choix, 8, 3) : '',
                'devise'       => strtoupper(trim($_POST['devise'] ?? 'EUR')),
                'strict'       => !empty($_POST['strict']),
                'offset'       => 0,
                // « Autre » : timbres sans pays reconnu (Smithsonian, Wikidata) ;
                // le pays de destination est choisi au moment de l'import
                'autre'        => $choix === 'autre',
            ];
            $source = $this->source($criteres);
            // Seule une source active (page Sources) est acceptée
            if (!$this->modelSource->estActive($source->code())) {
                $this->retour('erreur', $source->nom() . ' est désactivée (page Sources) : choisissez une autre source.', $criteres);
            }

            // Source à clé (Smithsonian) : clé tapée dans le formulaire ; à défaut,
            // celle déjà gardée en session ou la variable d'environnement
            $cleSaisie = trim((string) ($_POST['cle_api'] ?? ''));
            if ($source instanceof SourceAvecCle && $cleSaisie !== '') {
                if (!$source::cleValide($cleSaisie)) {
                    $this->retour('erreur', 'Clé API invalide : elle ne contient que des lettres et des chiffres.', $criteres);
                }
                $source->utiliserCle($cleSaisie);
                // Clé nouvelle : vérifiée tout de suite (la recherche peut se faire dans le catalogue en cache)
                if ($cleSaisie !== ($_SESSION['cles_api'][$source->code()] ?? '')) {
                    try {
                        $source->verifierCle();
                    } catch (RuntimeException $e) {
                        $this->retour('erreur', $e->getMessage(), $criteres);
                    }
                }
            }
        }
        if (!empty($criteres['autre']) && !$source instanceof SourceAvecCatalogue) {
            $this->retour('erreur', 'L\'option « Autre » existe seulement pour les sources qui ont une liste de pays.', $criteres);
        }
        $pays = $this->paysChoisi($criteres);
        if (!$pays) {
            $this->retour('erreur', 'Choisissez le pays dont vous voulez voir le catalogue.', $criteres);
        }
        if ((int) $pays['id_pays'] > 0) {
            // Pays déjà en base (éventuellement créé depuis un autre onglet)
            $criteres['id_pays']      = (int) $pays['id_pays'];
            $criteres['code_nouveau'] = '';
        }
        if ($message = $source->erreurCriteres($criteres)) {
            $this->retour('erreur', $message, $criteres);
        }
        // Source à catalogue (Smithsonian, Wikidata) : seulement un pays où elle a des timbres
        if ($source instanceof SourceAvecCatalogue) {
            try {
                $inventaire = $source->inventairePays(true);
            } catch (RuntimeException $e) {
                $this->retour('erreur', $e->getMessage(), $criteres);
            }
            $codePays = ImportTimbres::paysParCode($pays['code_pays'])['code'] ?? '';
            if (!empty($criteres['autre'])) {
                if (empty($inventaire['sans_pays'])) {
                    $this->retour('erreur', $source->nom() . ' n\'a aucun timbre sans pays reconnu.', $criteres);
                }
            } elseif (empty($inventaire['pays'][$codePays])) {                $this->retour('erreur', $source->nom() . ' n\'a aucun timbre pour « ' . $pays['nom_pays']
                    . ' ». Choisissez un pays de la liste.', $criteres);
            }
        }
        if (!preg_match('/^[A-Z]{3}$/', $criteres['devise'])) {
            $criteres['devise'] = 'EUR';
        }

        try {
            if ($navigation) {
                $res = $source->page($session['requete'], $source->parPage(), $criteres['offset']);
                $res['total'] = (int) ($session['total'] ?? 0);
            } else {
                $res = $source->rechercher(['code_pays' => $pays['code_pays']] + $criteres, $source->parPage());
            }
        } catch (RuntimeException $e) {
            $this->retour('erreur', $e->getMessage(), $criteres);
        }


        // La source a accepté la clé tapée : elle est gardée dans la session
        // (jusqu'à la déconnexion), jamais dans la base ni dans un fichier du projet
        if ($source instanceof SourceAvecCle && $cleSaisie !== '') {
            $_SESSION['cles_api'][$source->code()] = $cleSaisie;
        }

        $analyses = $this->import->analyserDoublons($res['resultats'], $criteres['id_pays']);

        // Les résultats restent côté serveur : le formulaire d'import
        // ne transmet que des références (ex : commons:123), jamais d'URL.
        $parRef = [];
        foreach ($analyses as $c) {
            $parRef[$c['ref']] = $c;
        }
        $_SESSION['import'] = [
            'criteres'  => $criteres,
            'resultats' => $parRef,
            'suite'     => $res['suite'],
            'requete'   => $res['requete'],
            'total'     => $res['total'],
        ];

        if ($navigation) {
            rediriger('index.php?page=admin_import#resultats');
        }
        rediriger('index.php?page=admin_import#resultats', 'succes',
            'Catalogue « ' . $pays['nom_pays'] . ' » : ' . number_format($res['total'], 0, ',', ' ')
            . ' timbre(s) trouvé(s) sur ' . $source->nom() . '.');
    }

    // --------------------------------------------------------
    // Étape 2 : import des résultats cochés (POST)
    // --------------------------------------------------------
    public function importer(): void
    {
        exiger_admin();
        csrf_verifier();
        set_time_limit(300);

        $session = $_SESSION['import'] ?? null;
        $choix   = array_map('strval', (array) ($_POST['refs'] ?? []));
        if (!$session || !$choix) {
            rediriger('index.php?page=admin_import', 'erreur', 'Aucun timbre sélectionné.');
        }

        $criteres = $this->creerPaysSiBesoin();
        if (!$criteres) {
            rediriger('index.php?page=admin_import#resultats', 'erreur', !empty($session['criteres']['autre'])
                ? 'Choisissez le pays dans lequel importer ces timbres.' : 'Le pays choisi n\'existe plus.');
        }

        $source  = $this->source($criteres);
        if (!$this->modelSource->estActive($source->code())) {
            rediriger('index.php?page=admin_import', 'erreur', $source->nom() . ' a été désactivée : import impossible.');
        }
        $rapport = ['importes' => 0, 'refuses' => 0, 'lignes' => []];
        $debitLimite = false;
        foreach (array_slice(array_unique($choix), 0, $source->parPage()) as $ref) {
            // Seules les références de la recherche gardée en session sont acceptées
            $candidat = $session['resultats'][$ref] ?? null;
            if (!$candidat) {
                continue;
            }
            if ($debitLimite) {
                // La source freine : inutile d'attendre pour chacun des suivants
                $r = ['ok' => false, 'message' => 'Non tenté : ' . $source->nom() . ' limite le débit, réessayez dans quelques minutes', 'id' => 0];
            } else {
                try {
                    $r = $this->import->importer($source, $candidat, $criteres['id_pays'], $criteres['devise']);
                } catch (Throwable $e) {
                    $r = ['ok' => false, 'message' => 'Erreur : ' . $e->getMessage(), 'id' => 0];
                }
                $debitLimite = !$r['ok'] && str_contains($r['message'], '(429)');
            }
            $rapport[$r['ok'] ? 'importes' : 'refuses']++;
            $rapport['lignes'][] = ['titre' => $candidat['titre'], 'image' => $candidat['image_url']] + $r;
        }

        // Les résultats ne sont plus à jour : nouvelle analyse au besoin
        unset($_SESSION['import']['resultats']);
        $_SESSION['import_rapport'] = $rapport;

        rediriger('index.php?page=admin_import#rapport', 'succes',
            $rapport['importes'] . ' timbre(s) importé(s), ' . $rapport['refuses']
            . ' refusé(s). Les timbres importés attendent votre validation.');
    }

    // --------------------------------------------------------
    // Import du catalogue complet du pays (POST, réponse JSON)
    // Appelé en boucle par la page : un lot de timbres (lot() de
    // la source) à partir de « offset », renvoie l'offset suivant.
    // Seuls les « Nouveau » du bon pays sont importés.
    // --------------------------------------------------------
    public function importerTout(): void
    {
        exiger_admin();
        csrf_verifier();
        set_time_limit(300);

        $session  = $_SESSION['import'] ?? null;
        if (!empty($session['criteres']['autre'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => '« Autre » : importez une sélection, en choisissant son pays.']);
            return;
        }
        $criteres = empty($session['requete']) ? null : $this->creerPaysSiBesoin();
        // Libère la session : l'admin peut continuer à naviguer pendant l'import
        session_write_close();
        header('Content-Type: application/json; charset=utf-8');

        if (!$criteres) {
            echo json_encode(['ok' => false, 'message' => 'Recherche expirée : réaffichez le catalogue du pays.']);
            return;
        }
        $source   = $this->source($criteres);
        if (!$this->modelSource->estActive($source->code())) {
            echo json_encode(['ok' => false, 'message' => $source->nom() . ' a été désactivée : import arrêté.']);
            return;
        }
        $offset   = min(max(0, (int) ($_POST['offset'] ?? 0)), $source->rangMax());

        try {
            $res = $source->page($session['requete'], $source->lot(), $offset);
        } catch (RuntimeException $e) {
            echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
            return;
        }

        $codePays = $this->modelPays->findById($criteres['id_pays'])['code_pays'] ?? '';
        $bilan = ['importes' => 0, 'ecartes' => 0, 'erreurs' => 0, 'motifs' => []];
        $traites = 0;
        $pause = false;
        foreach ($this->import->analyserDoublons($res['resultats'], $criteres['id_pays']) as $c) {
            if ($c['statut'] !== ImportTimbres::NOUVEAU || $source->estAutrePays($c, $criteres, $codePays)) {
                $bilan['ecartes']++;
                $traites++;
                continue;
            }
            try {
                $r = $this->import->importer($source, $c, $criteres['id_pays'], $criteres['devise']);
            } catch (Throwable $e) {
                $r = ['ok' => false, 'message' => 'Erreur : ' . $e->getMessage()];
            }
            // La source limite le débit (429) ou son serveur est trop lent : on s'arrête
            // sur ce timbre, la page reprendra à partir de lui après une pause (pas un refus)
            $lent = !$r['ok'] && str_contains($r['message'], '(lent)');
            if (!$r['ok'] && ($lent || str_contains($r['message'], '(429)'))) {
                $pause = $lent ? 'lent' : 'debit';
                break;
            }
            $traites++;
            $bilan[$r['ok'] ? 'importes' : 'erreurs']++;
            if (!$r['ok']) {
                // Motif du refus, affiché sous la barre de progression
                $motif = mb_substr($r['message'], 0, 120);
                $bilan['motifs'][$motif] = ($bilan['motifs'][$motif] ?? 0) + 1;
            }
        }

        echo json_encode([
            'ok'      => true,
            'traites' => $traites,
            'suite'   => $pause ? $offset + $traites : $res['suite'],
            'pause'   => $pause,
        ] + $bilan);
    }

    // --------------------------------------------------------
    // Retire des références de la liste d'exclusion (POST)
    // --------------------------------------------------------
    public function retirerExclusion(): void
    {
        exiger_admin();
        csrf_verifier();
        $nb = (new ReferenceExclue())->supprimerPlusieurs(ids_postes());
        rediriger('index.php?page=admin_import#exclusions', 'succes',
            $nb . ' référence(s) à nouveau importable(s).');
    }

    // --------------------------------------------------------
    // Efface les clés d'API tapées pendant cette session (POST)
    // --------------------------------------------------------
    public function oublierCle(): void
    {
        exiger_admin();
        csrf_verifier();
        unset($_SESSION['cles_api']);
        rediriger('index.php?page=admin_import', 'succes', 'Clé API oubliée : elle sera redemandée à la prochaine recherche.');
    }

    // --------------------------------------------------------
    // Relit tout le catalogue d'une source (Smithsonian, Wikidata)
    // pour mettre à jour la liste de ses pays (POST, bouton
    // « Charger / Actualiser la liste des pays »)
    // --------------------------------------------------------
    public function actualiser(): void
    {
        exiger_admin();
        csrf_verifier();
        set_time_limit(300);

        $code  = (string) ($_POST['source'] ?? '');
        $choix = (string) ($_POST['id_pays'] ?? '');
        // Saisie conservée pour le retour au formulaire
        $criteres = [
            'source'       => $code,
            'mot_cle'      => mb_substr(trim($_POST['mot_cle'] ?? ''), 0, 100),
            'id_pays'      => (int) $choix,
            'code_nouveau' => str_starts_with($choix, 'nouveau:') ? substr($choix, 8, 3) : '',
            'devise'       => preg_match('/^[A-Z]{3}$/', $_POST['devise'] ?? '') ? $_POST['devise'] : 'EUR',
            'autre'        => $choix === 'autre',
        ];
        if (!ImportTimbres::sourceExiste($code) || !$this->modelSource->estActive($code)) {
            rediriger('index.php?page=admin_import', 'erreur', 'Source inconnue ou inactive.');
        }
        $source = $this->source($criteres);
        if (!$source instanceof SourceAvecCatalogue) {
            $this->retour('succes', $source->nom() . ' propose tous les pays : rien à actualiser.', $criteres);
        }

        // Clé tapée dans le formulaire (Smithsonian)
        $cleSaisie = trim((string) ($_POST['cle_api'] ?? ''));
        if ($source instanceof SourceAvecCle) {
            if ($cleSaisie !== '') {
                if (!$source::cleValide($cleSaisie)) {
                    $this->retour('erreur', 'Clé API invalide : elle ne contient que des lettres et des chiffres.', $criteres);
                }
                $source->utiliserCle($cleSaisie);
            }
            if ($message = $source->erreurCriteres($criteres)) {
                $this->retour('erreur', $message, $criteres);
            }
        }

        try {
            $inventaire = $source->actualiserCatalogue();
        } catch (RuntimeException $e) {
            $this->retour('erreur', $e->getMessage(), $criteres);
        }
        // La source a accepté la clé : gardée dans la session
        if ($source instanceof SourceAvecCle && $cleSaisie !== '') {
            $_SESSION['cles_api'][$source->code()] = $cleSaisie;
        }
        $this->retour('succes', 'Liste des pays de ' . $source->nom() . ' à jour : '
            . number_format($inventaire['total'], 0, ',', ' ') . ' timbres, ' . count($inventaire['pays']) . ' pays.', $criteres);
    }


    // --------------------------------------------------------
        // Sources de données (dossier §9.14) : table `sources`.
    // « programmee » : le code de la source existe dans models/sources
    // (sinon elle ne peut pas être activée, ex. Europeana pour l'instant)
    // --------------------------------------------------------
    public function sources(): void
    {
        exiger_admin();
        $sources = [];
        foreach ($this->modelSource->findToutesParCode() as $code => $s) {
            $sources[$code] = $s + ['programmee' => ImportTimbres::sourceExiste($code)];
        }
        ['succes' => $succes, 'erreur' => $erreur] = flash_lire();
        require __DIR__ . '/../views/admin/sources.php';
    }

    // --------------------------------------------------------
    // Active / désactive une source externe (POST, bouton de la page Sources)
    // Une source inactive n'est plus proposée à l'import ; les timbres
    // déjà importés depuis cette source restent dans le catalogue.
    // --------------------------------------------------------
    public function changerEtatSource(): void
    {
        exiger_admin();
        csrf_verifier();
        $code   = (string) ($_POST['code'] ?? '');
        $source = $this->modelSource->findToutesParCode()[$code] ?? null;
        if (!$source || $source['type_acces'] !== 'API') {
            rediriger('index.php?page=admin_sources', 'erreur', 'Source inconnue, ou source de saisie (toujours active).');
        }
        $activer = !(int) $source['est_active'];
        if ($activer && !ImportTimbres::sourceExiste($code)) {
            rediriger('index.php?page=admin_sources', 'erreur', '« ' . $source['nom_source']
                . ' » n\'est pas encore programmée : elle ne peut pas être activée.');
        }
        $this->modelSource->changerEtat($code, $activer);
        rediriger('index.php?page=admin_sources', 'succes', '« ' . $source['nom_source'] . ' » '
            . ($activer ? 'activée : elle est proposée dans l\'import.' : 'désactivée : elle n\'est plus proposée dans l\'import.'));
    }

    // --------------------------------------------------------
    // Pays choisi : ligne de la table `pays`, ou fiche d'un pays
    // du monde pas encore créé (id_pays = 0)
    // --------------------------------------------------------
    private function paysChoisi(array $criteres): ?array
    {
        if (!empty($criteres['autre'])) {
            return ['id_pays' => 0, 'nom_pays' => 'Autre (pays non reconnu)', 'code_pays' => ''];
        }
        if ((int) $criteres['id_pays'] > 0) {
            return $this->modelPays->findById((int) $criteres['id_pays']) ?: null;
        }
        $fiche = ImportTimbres::paysParCode($criteres['code_nouveau'] ?? '');
        if (!$fiche) {
            return null;
        }
        return $this->modelPays->findParCode($fiche['code'])
            ?? ['id_pays' => 0, 'nom_pays' => $fiche['nom'], 'code_pays' => $fiche['code']];
    }

    // --------------------------------------------------------
    // Au premier import vers un pays du monde absent de la base,
    // crée ce pays. Renvoie les critères de la session (avec
    // l'id du pays), ou null si le pays est introuvable.
    // --------------------------------------------------------
    private function creerPaysSiBesoin(): ?array
    {
        $criteres = $_SESSION['import']['criteres'] ?? null;
        if (!$criteres) {
            return null;
        }
        // « Autre » : le pays de destination vient de la liste « Importer dans le pays »
        $cible = $criteres;
        if (!empty($criteres['autre'])) {
            $choix = (string) ($_POST['pays_cible'] ?? '');
            $cible = ['id_pays'      => (int) $choix,
                    'code_nouveau' => str_starts_with($choix, 'nouveau:') ? substr($choix, 8, 3) : ''];
        }
        if (!($pays = $this->paysChoisi($cible))) {
            return null;
        }
        if ((int) $pays['id_pays'] === 0) {
            $fiche = ImportTimbres::paysParCode($cible['code_nouveau']);
            $pays['id_pays'] = $this->modelPays->creer($fiche['nom'], $fiche['code'], $fiche['continent'], null);
        }
        if (!empty($criteres['autre'])) {
            // La recherche gardée en session reste « Autre »
            return ['id_pays' => (int) $pays['id_pays']] + $criteres;
        }
        $criteres['id_pays']      = (int) $pays['id_pays'];
        $criteres['code_nouveau'] = '';
        $_SESSION['import']['criteres'] = $criteres;
        return $criteres;
    }

        // Sources proposées dans le formulaire : celles qui sont programmées,
    // avec leur nom, leur licence et leur état dans la table sources
    private function sourcesImport(): array
    {
        $table = $this->modelSource->findToutesParCode();
        $liste = [];
        foreach (ImportTimbres::codesSources() as $code) {
            $ligne = $table[$code] ?? null;
            $objet = $this->source(['source' => $code]);
            // Clé d'API : null = pas de clé pour cette source ; sinon d'où vient la clé
            $cle = null;
            $valeurCle = '';
            if ($objet instanceof SourceAvecCle) {
                $cle = !empty($_SESSION['cles_api'][$code]) ? 'session' : ($objet->aUneCle() ? 'variable' : 'absente');
                // Choix de la stagiaire : la clé connue est réaffichée dans sa case pour pouvoir la modifier.
                // Elle apparaît donc dans le code HTML de la page (visible avec Ctrl+U) : page réservée à l'admin.
                $valeurCle = $cle === 'session' ? $_SESSION['cles_api'][$code] : ($cle === 'variable' ? (string) getenv($objet->variableCle()) : '');
            }
            // Pays où la source a des timbres (catalogue en cache, lu sans appel à la source :
            // l'affichage de la page reste rapide). false = tous les pays (Commons) ; null = liste pas encore chargée
            $inventaire = false;
            if ($objet instanceof SourceAvecCatalogue) {
                $inventaire = $objet->inventairePays(false);
            }
            $liste[$code] = [
                'nom'     => $ligne['nom_source'] ?? $objet->nom(),
                'licence' => $ligne['licence_defaut'] ?? '',
                'active'  => (int) ($ligne['est_active'] ?? 0) === 1,
                'cle'     => $cle,
                'inventaire' => $inventaire,
                'valeur_cle' => $valeurCle,
                ];
        }
        return $liste;
    }


    // Source des critères (Commons pour une recherche lancée
    // avant l'ajout du choix de la source)
    private function source(array $criteres): SourceImport
    {
        $code   = (string) ($criteres['source'] ?? self::SOURCE_DEFAUT);
        $source = ImportTimbres::source(ImportTimbres::sourceExiste($code) ? $code : self::SOURCE_DEFAUT);
        // Clé tapée plus tôt par l'administrateur (gardée dans sa session)
        if ($source instanceof SourceAvecCle && !empty($_SESSION['cles_api'][$source->code()])) {
            $source->utiliserCle($_SESSION['cles_api'][$source->code()]);
        }
        return $source;
    }

    // Conserve la saisie et revient au formulaire avec un message
    private function retour(string $type, string $message, array $criteres): never
    {
        $_SESSION['import'] = ['criteres' => $criteres];
        rediriger('index.php?page=admin_import', $type, $message);
    }
}