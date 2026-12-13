<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ArchiveZip.php';
require_once __DIR__ . '/Parametres.php';

// ============================================================
// Sauvegarde / restauration / vidage des tables
// Les fichiers sont écrits dans le dossier choisi par
// l'administrateur (par défaut database/backups, interdit
// d'accès web). Deux formats :
//   .sql : la base seule (ou quelques tables)
//   .zip : entete.txt + base.sql + les images (uploads/...)
// Format SQL : une instruction par ligne, ce qui permet de
// restaurer sans découper le SQL à l'aveugle.
// ============================================================
class Sauvegarde
{
    // Tables gérées, avec les tables modifiées par effet de cascade
    // (dossier d'analyse §5.2 — règles d'intégrité)
     public const TABLES = [
        'pays'                => ['libelle' => 'Pays',            'cascade' => ['timbres', 'telechargements', 'favoris', 'soumissions_timbres'], 'vidable' => true],
        'timbres'             => ['libelle' => 'Timbres',         'cascade' => ['telechargements', 'favoris', 'soumissions_timbres'],            'vidable' => true],
        'telechargements'     => ['libelle' => 'Téléchargements', 'cascade' => [],                                        'vidable' => true],
        'utilisateurs'        => ['libelle' => 'Utilisateurs',    'cascade' => ['telechargements', 'favoris', 'soumissions_timbres', 'jetons_api'], 'vidable' => true],
        'favoris'             => ['libelle' => 'Mon catalogue',         'cascade' => [],                                        'vidable' => true],
        'references_exclues'  => ['libelle' => 'Références exclues', 'cascade' => [],                          'vidable' => true],
        'soumissions_timbres' => ['libelle' => 'Soumissions',     'cascade' => [],                                        'vidable' => true],
        'jetons_api'          => ['libelle' => 'Jetons API (mobile)', 'cascade' => [],                                    'vidable' => true],
        // Jamais vidées : on se retrouverait sans accès au panel / sans sources
        'administrateurs'     => ['libelle' => 'Administrateurs', 'cascade' => [],                             'vidable' => false],
        'sources'             => ['libelle' => 'Sources',         'cascade' => [],                             'vidable' => false],
    ];

    // Ordre d'écriture (parents avant enfants)
    private const ORDRE = ['sources', 'pays', 'administrateurs', 'utilisateurs', 'timbres', 'telechargements', 'favoris',
                        'references_exclues', 'soumissions_timbres', 'jetons_api'];
    private const MOTIF_FICHIER = '/^sauvegarde_\d{8}_\d{6}_[a-z_-]+\.(sql|zip)$/';

    // Images acceptées dans une archive : uploads/<dossier>/<fichier>
    private const MOTIF_IMAGE = '#^uploads/(timbres|profils|soumissions)/[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$#i';

    private const MAX_SQL = 256 * 1024 * 1024;   // base.sql lue depuis une archive

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnexion();
    }

    public static function tableValide(string $table): bool
    {
        return isset(self::TABLES[$table]);
    }

    // --------------------------------------------------------
    // Dossier de sauvegarde en service (réglage de l'admin, ou
    // database/backups si le dossier choisi n'existe plus)
    // --------------------------------------------------------
    public static function dossier(): string
    {
        $choisi = (string) Parametres::lire('dossier_sauvegarde');
        if ($choisi !== '' && is_dir($choisi)) {
            return rtrim($choisi, '\\/');
        }
        if (!is_dir(BACKUP_PATH)) {
            mkdir(BACKUP_PATH, 0750, true);
        }
        return realpath(BACKUP_PATH) ?: BACKUP_PATH;
    }

    // Le dossier choisi a disparu (clé USB retirée...) : on écrit
    // dans le dossier par défaut et l'écran le signale.
    public static function dossierIndisponible(): string
    {
        $choisi = (string) Parametres::lire('dossier_sauvegarde');
        return $choisi !== '' && !is_dir($choisi) ? $choisi : '';
    }

    // --------------------------------------------------------
    // Crée une sauvegarde. $tables vide = base complète.
    // $images = archive .zip avec les images du site.
    // Retourne le nom du fichier créé.
    // --------------------------------------------------------
    public function creer(array $tables, string $auteur, string $motif = '', bool $images = false): string
    {
        $tables = $tables ? array_values(array_filter(self::ORDRE, fn($t) => in_array($t, $tables, true)))
                          : self::ORDRE;
        if (!$tables) {
            throw new InvalidArgumentException('Aucune table valide à sauvegarder.');
        }

        $dossier   = self::dossier();
        $etiquette = count($tables) === count(self::ORDRE) ? 'complete' : implode('-', $tables);
        $extension = $images ? 'zip' : 'sql';
        $nom = 'sauvegarde_' . date('Ymd_His') . '_' . $etiquette . '.' . $extension;
        // Deux sauvegardes dans la même seconde : on attend la suivante
        while (file_exists($dossier . '/' . $nom)) {
            sleep(1);
            $nom = 'sauvegarde_' . date('Ymd_His') . '_' . $etiquette . '.' . $extension;
        }

        $entete = "-- Sauvegarde Boutique de Timbres Numériques\n"
                . '-- Date : ' . date('Y-m-d H:i:s') . "\n"
                . '-- Tables : ' . implode(', ', $tables) . "\n"
                . '-- Auteur : ' . str_replace(["\r", "\n"], ' ', $auteur) . "\n"
                . '-- Motif : ' . str_replace(["\r", "\n"], ' ', $motif ?: 'manuelle') . "\n"
                . '-- Images : ' . ($images ? 'oui' : 'non') . "\n";

        // Fichier provisoire dans le même dossier, renommé une fois complet :
        // une sauvegarde interrompue n'apparaît jamais dans la liste
        $provisoire = $dossier . '/.' . $nom . '.tmp';
        try {
            if ($images) {
                $sql = tempnam(sys_get_temp_dir(), 'sql');
                $this->ecrireSql($sql, $tables, $entete);
                $zip = ArchiveZip::creer($provisoire);
                $zip->ajouterContenu('entete.txt', $entete);
                $zip->ajouterFichier('base.sql', $sql);
                unlink($sql);
                foreach ($this->imagesDuSite() as $interne => $chemin) {
                    $zip->ajouterFichier($interne, $chemin);
                }
                $zip->fermer();
            } else {
                $this->ecrireSql($provisoire, $tables, $entete);
            }
            if (!rename($provisoire, $dossier . '/' . $nom)) {
                throw new RuntimeException('Écriture impossible dans ' . $dossier . '.');
            }
        } catch (Throwable $e) {
            if (is_file($provisoire)) {
                unlink($provisoire);
            }
            throw $e;
        }
        return $nom;
    }

    // --------------------------------------------------------
    // Liste des sauvegardes, la plus récente en premier
    // --------------------------------------------------------
    public function lister(string $filtreTable = ''): array
    {
        $dossier = self::dossier();
        $liste = [];
        foreach (self::fichiers($dossier) as $chemin) {
            $nom = basename($chemin);
            if (!preg_match(self::MOTIF_FICHIER, $nom)) {
                continue;
            }
            try {
                $entete = $this->lireEntete($chemin);
            } catch (Throwable $e) {
                continue; // archive abîmée : ignorée
            }
            if ($filtreTable !== '' && !in_array($filtreTable, $entete['tables'], true)) {
                continue;
            }
            $liste[] = [
                'nom'    => $nom,
                'taille' => filesize($chemin),
                'date'   => $entete['date'] ?: date('Y-m-d H:i:s', filemtime($chemin)),
                'tables' => $entete['tables'],
                'auteur' => $entete['auteur'],
                'motif'  => $entete['motif'] . (str_contains($nom, '_importee.') ? ' (fichier importé)' : ''),
                'images' => str_ends_with($nom, '.zip'),
            ];
        }
        usort($liste, fn($a, $b) => [$b['date'], $b['nom']] <=> [$a['date'], $a['nom']]);
        return $liste;
    }

    // --------------------------------------------------------
    // Chemin sûr d'un fichier de sauvegarde (false si invalide)
    // --------------------------------------------------------
    public function chemin(string $nom): string|false
    {
        $nom = basename($nom);
        if (!preg_match(self::MOTIF_FICHIER, $nom)) {
            return false;
        }
        $chemin = self::dossier() . '/' . $nom;
        return is_file($chemin) ? $chemin : false;
    }

    // --------------------------------------------------------
    // Restaure une sauvegarde. Une sauvegarde de sécurité des
    // mêmes tables (et des images s'il y en a) est faite juste
    // avant. Retourne son nom.
    // --------------------------------------------------------
    public function restaurer(string $nom, string $auteur): string
    {
        $chemin = $this->chemin($nom);
        if ($chemin === false) {
            throw new InvalidArgumentException('Fichier de sauvegarde introuvable.');
        }
        $entete = $this->lireEntete($chemin);
        $tables = array_values(array_filter($entete['tables'], [self::class, 'tableValide']));
        if (!$tables) {
            throw new RuntimeException('Ce fichier ne contient aucune table reconnue.');
        }

        // Archive : base.sql extraite dans un fichier temporaire
        $estZip  = str_ends_with($nom, '.zip');
        $images  = [];
        $sqlTemp = null;
        if ($estZip) {
            $entrees = ArchiveZip::lister($chemin);
            if (!isset($entrees['base.sql'])) {
                throw new RuntimeException('Archive incomplète : base.sql manquant.');
            }
            $sqlTemp = tempnam(sys_get_temp_dir(), 'sql');
            file_put_contents($sqlTemp, ArchiveZip::lire($chemin, $entrees['base.sql'], self::MAX_SQL));
            foreach ($entrees as $interne => $entree) {
                if (preg_match(self::MOTIF_IMAGE, $interne)) {
                    $images[$interne] = $entree;
                }
            }
        }

        try {
            $lignes = file($sqlTemp ?? $chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        } finally {
            if ($sqlTemp) {
                unlink($sqlTemp);
            }
        }
        $creations = [];
        $donnees   = [];
        foreach ($lignes as $ligne) {
            if (str_starts_with($ligne, '--')) {
                continue;
            }
            if (!$this->instructionAutorisee($ligne, $tables)) {
                throw new RuntimeException('Instruction non autorisée dans le fichier de sauvegarde.');
            }
            if (str_starts_with($ligne, 'CREATE TABLE')) {
                $creations[] = $ligne;
            } else {
                $donnees[] = $ligne;
            }
        }

        // Fichier vérifié : on peut sauvegarder l'état actuel avant d'écraser
        $securite = $this->creer($tables, $auteur, 'avant restauration de ' . $nom, (bool) $images);

        // Les CREATE TABLE valident implicitement : hors transaction
        foreach ($creations as $sql) {
            $this->db->exec($sql);
        }

        $this->db->beginTransaction();
        try {
            foreach ($donnees as $sql) {
                $this->db->exec($sql);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');
            throw new RuntimeException('Restauration annulée : ' . $e->getMessage());
        }
        $this->db->exec('SET FOREIGN_KEY_CHECKS = 1');

        // Images remises en place (les fichiers de même nom sont remplacés)
        foreach ($images as $interne => $entree) {
            $dest = UPLOAD_PATH . '/' . substr($interne, strlen('uploads/'));
            if (!is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0755, true);
            }
            file_put_contents($dest, ArchiveZip::lire($chemin, $entree, MAX_FILE_SIZE * 4));
        }

        return $securite;
    }

    // --------------------------------------------------------
    // Ajoute au dossier de sauvegarde un fichier envoyé depuis
    // le navigateur (.sql ou .zip produit par ce site).
    // Retourne le nom sous lequel il est rangé.
    // --------------------------------------------------------
    public function importer(array $fichier): string
    {
        if (($fichier['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException(($fichier['error'] ?? 0) === UPLOAD_ERR_NO_FILE
                ? 'Choisissez un fichier de sauvegarde (.zip ou .sql).'
                : 'Fichier non reçu : il est peut-être trop volumineux.');
        }
        $extension = strtolower(pathinfo((string) $fichier['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['sql', 'zip'], true)) {
            throw new RuntimeException('Format refusé : seuls les fichiers .zip ou .sql de ce site sont acceptés.');
        }
        // Contenu vérifié : en-tête écrit par creer()
        $entete = $this->lireEntete($fichier['tmp_name'], $extension === 'zip');
        if (!$entete['tables']) {
            throw new RuntimeException('Ce fichier n\'est pas une sauvegarde de la Boutique de Timbres.');
        }

        $dossier = self::dossier();
        do {
            $nom = 'sauvegarde_' . date('Ymd_His') . '_importee.' . $extension;
            if (file_exists($dossier . '/' . $nom)) {
                sleep(1);
            }
        } while (file_exists($dossier . '/' . $nom));

        if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nom)) {
            throw new RuntimeException('Impossible d\'enregistrer le fichier dans ' . $dossier . '.');
        }
        return $nom;
    }

    public function supprimer(string $nom): bool
    {
        $chemin = $this->chemin($nom);
        return $chemin !== false && unlink($chemin);
    }

    // --------------------------------------------------------
    // Sauvegarde automatique : une sauvegarde complète (base +
    // images) au plus par 24 h, en gardant les N dernières.
    // Retourne le nom créé, ou null si rien à faire.
    // --------------------------------------------------------
    public function sauvegardeAutomatique(string $auteur): ?string
    {
        if (!Parametres::lire('auto_sauvegarde')) {
            return null;
        }
        $automatiques = array_values(array_filter($this->lister(), fn($s) => $s['motif'] === 'automatique'));
        if ($automatiques && strtotime($automatiques[0]['date']) > time() - 86400) {
            return null;
        }

        $nom = $this->creer([], $auteur, 'automatique', true);

        $conserver = max(1, (int) Parametres::lire('auto_conserver'));
        $automatiques = array_values(array_filter($this->lister(), fn($s) => $s['motif'] === 'automatique'));
        foreach (array_slice($automatiques, $conserver) as $ancienne) {
            $this->supprimer($ancienne['nom']);
        }
        return $nom;
    }

    // --------------------------------------------------------
    // Change le dossier de sauvegarde. $deplacer : les
    // sauvegardes existantes suivent dans le nouveau dossier.
    // Retourne le nombre de fichiers déplacés.
    // --------------------------------------------------------
    public function changerDossier(string $chemin, bool $deplacer): int
    {
        $reel = realpath($chemin);
        if ($reel === false || !is_dir($reel)) {
            throw new RuntimeException('Ce dossier n\'existe pas.');
        }
        $parDefaut = realpath(BACKUP_PATH) ?: BACKUP_PATH;

        $test = $reel . DIRECTORY_SEPARATOR . '.test_ecriture_' . bin2hex(random_bytes(4));
        if (@file_put_contents($test, 'ok') === false) {
            throw new RuntimeException('Le site n\'a pas le droit d\'écrire dans ce dossier.');
        }
        unlink($test);

        $ancien   = self::dossier();
        $deplaces = 0;
        if ($deplacer && (realpath($ancien) ?: $ancien) !== $reel) {
            foreach (self::fichiers($ancien) as $fichier) {
                if (!preg_match(self::MOTIF_FICHIER, basename($fichier))) {
                    continue;
                }
                $cible = $reel . DIRECTORY_SEPARATOR . basename($fichier);
                if (!file_exists($cible) && (@rename($fichier, $cible) || (copy($fichier, $cible) && unlink($fichier)))) {
                    $deplaces++;
                }
            }
        }

        Parametres::ecrire(['dossier_sauvegarde' => $reel === $parDefaut ? '' : $reel]);
        return $deplaces;
    }

    // --------------------------------------------------------
    // Navigateur de dossiers du panel. $chemin vide = racines
    // (lecteurs) et raccourcis. Retourne ['courant', 'parent',
    // 'dossiers' => [nom => chemin], 'racines' => [libellé => chemin]]
    // --------------------------------------------------------
    public static function parcourir(string $chemin): array
    {
        $racines = [];
        if (DIRECTORY_SEPARATOR === '\\') {
            foreach (range('C', 'Z') as $lettre) {
                if (is_dir($lettre . ':\\')) {
                    $racines['Lecteur ' . $lettre . ':'] = $lettre . ':\\';
                }
            }
        } else {
            $racines['Racine /'] = '/';
        }
        $profil = getenv('USERPROFILE') ?: getenv('HOME');
        foreach (['Bureau' => 'Desktop', 'Documents' => 'Documents'] as $libelle => $sous) {
            if ($profil && is_dir($profil . DIRECTORY_SEPARATOR . $sous)) {
                $racines[$libelle] = $profil . DIRECTORY_SEPARATOR . $sous;
            }
        }
        $racines['Dossier par défaut du site'] = realpath(BACKUP_PATH) ?: BACKUP_PATH;

        $courant = $chemin !== '' ? realpath($chemin) : false;
        if ($courant === false || !is_dir($courant)) {
            return ['courant' => '', 'parent' => '', 'dossiers' => [], 'racines' => $racines];
        }

        $dossiers = [];
        foreach (@scandir($courant) ?: [] as $nom) {
            if ($nom === '.' || $nom === '..' || $nom[0] === '.' || $nom[0] === '$'
                || in_array($nom, ['System Volume Information', 'Recovery'], true)) {
                continue;
            }
            $complet = rtrim($courant, '\\/') . DIRECTORY_SEPARATOR . $nom;
            if (is_dir($complet)) {
                $dossiers[$nom] = $complet;
            }
        }
        uksort($dossiers, 'strnatcasecmp');

        $parent = dirname($courant);
        return [
            'courant'  => $courant,
            'parent'   => $parent !== $courant ? $parent : '',
            'dossiers' => array_slice($dossiers, 0, 500, true),
            'racines'  => $racines,
        ];
    }

    // --------------------------------------------------------
    // Vide une table après sauvegarde automatique de la table
    // et de celles touchées par la cascade.
    // Retourne ['supprimees' => int, 'sauvegarde' => nom]
    // --------------------------------------------------------
    public function vider(string $table, string $auteur, bool $exclureImports = false): array
    {
        if (!self::tableValide($table) || !self::TABLES[$table]['vidable']) {
            throw new InvalidArgumentException('Cette table ne peut pas être vidée.');
        }
        $aSauver = array_merge([$table], self::TABLES[$table]['cascade']);
        if ($exclureImports) {
            $aSauver[] = 'references_exclues';
        }
        $sauvegarde = $this->creer(array_unique($aSauver), $auteur, 'avant vidage de ' . $table);

        $this->db->beginTransaction();
        try {
            // Mémorise les timbres importés pour qu'ils ne reviennent pas
            if ($exclureImports && in_array($table, ['pays', 'timbres'], true)) {
                $stmt = $this->db->prepare(
                    "INSERT IGNORE INTO references_exclues (ref_externe, titre, motif, exclu_par)
                    SELECT ref_externe, titre, :motif, :par FROM timbres WHERE ref_externe IS NOT NULL"
                );
                $stmt->execute([':motif' => 'table ' . $table . ' vidée', ':par' => $auteur]);
            }
            // DELETE (et non TRUNCATE) pour déclencher les cascades
                    $nb = $this->db->exec("DELETE FROM `$table`");
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            // Clé étrangère RESTRICT (ex. : un pays utilisé par une soumission)
            if ($e instanceof PDOException && $e->getCode() === '23000') {
                throw new RuntimeException("Impossible de vider « $table » : d'autres données y font encore "
                    . "référence (par exemple des soumissions liées à un pays). Rien n'a été supprimé.");
            }
            throw $e;
        }

        return ['supprimees' => (int) $nb, 'sauvegarde' => $sauvegarde];
    }

        // --------------------------------------------------------
    // Vide toute la base, sauf les administrateurs (sinon plus
    // d'accès au panel) et les sources (réglage du site).
    // Sauvegarde complète faite juste avant.
    // Retourne ['supprimees' => int, 'sauvegarde' => nom]
    // --------------------------------------------------------
    public function viderBase(string $auteur): array
    {
        $sauvegarde = $this->creer([], $auteur, 'avant vidage de la base');

        $this->db->beginTransaction();
        try {
            $nb = 0;
            // Enfants avant parents (ordre inverse de l'écriture)
            foreach (array_reverse(self::ORDRE) as $table) {
                if (self::TABLES[$table]['vidable']) {
                    $nb += $this->db->exec("DELETE FROM `$table`");
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw new RuntimeException('Vidage annulé, rien n\'a été supprimé : ' . $e->getMessage());
        }
        return ['supprimees' => $nb, 'sauvegarde' => $sauvegarde];
    }

    // --------------------------------------------------------
    // Sauvegardes complètes du dossier (toutes les tables), la
    // plus récente en premier. Les sauvegardes de sécurité
    // « avant … » sont incluses : elles permettent de revenir
    // en arrière après un vidage ou un chargement.
    // --------------------------------------------------------
    public function sauvegardesCompletes(): array
    {
        return array_values(array_filter($this->lister(), fn($s) => !array_diff(self::ORDRE, $s['tables'])));
    }

    // --------------------------------------------------------
    // Ouvre la fenêtre Windows « Rechercher un dossier » sur le
    // PC où tourne le site (avec lancer.bat, c'est le même PC
    // que le navigateur). Retourne le dossier choisi, '' si
    // l'admin a annulé, null si la fenêtre ne peut pas s'ouvrir
    // (autre système, serveur lancé comme service Windows...).
    // Sans choix au bout de $delai secondes, la fenêtre se ferme.
    // --------------------------------------------------------
    public static function choisirDossierWindows(string $depart, int $delai = 120): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows' || !function_exists('proc_open')) {
            return null;
        }
        // Le dossier de départ passe en base64 : aucun caractère
        // du chemin ne peut casser le script PowerShell
        $script = <<<'PS'
$ProgressPreference = 'SilentlyContinue'
[Console]::OutputEncoding = [Text.Encoding]::UTF8
if ([Diagnostics.Process]::GetCurrentProcess().SessionId -eq 0) { [Console]::Out.Write('SERVICE'); exit }
Add-Type -AssemblyName System.Windows.Forms
Add-Type -Namespace Fenetre -Name Windows -MemberDefinition '[DllImport("user32.dll")] public static extern bool SetForegroundWindow(IntPtr h); [DllImport("user32.dll")] public static extern void keybd_event(byte k, byte s, uint f, UIntPtr i);'
# Petite fenêtre invisible, toujours devant, avec un bouton dans la barre des tâches :
# la fenêtre de choix s'ouvre par-dessus le navigateur
$devant = New-Object System.Windows.Forms.Form -Property @{ TopMost = $true; ShowInTaskbar = $true; Text = 'Choisir le dossier de sauvegarde'; FormBorderStyle = 'None'; Opacity = 0; StartPosition = 'CenterScreen'; Width = 1; Height = 1 }
$devant.Show()
# Windows ne laisse passer devant que l'appli où l'on vient d'agir : un appui sur Alt lève ce blocage
[Fenetre.Windows]::keybd_event(0x12, 0, 0, [UIntPtr]::Zero)
[Fenetre.Windows]::keybd_event(0x12, 0, 2, [UIntPtr]::Zero)
[void][Fenetre.Windows]::SetForegroundWindow($devant.Handle)
$devant.Activate()
$choix = New-Object System.Windows.Forms.FolderBrowserDialog
$choix.Description = 'Choisissez (ou créez) le dossier de sauvegarde de la base de données'
$choix.ShowNewFolderButton = $true
$choix.SelectedPath = [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('DEPART'))
if ($choix.ShowDialog($devant) -eq 'OK') { [Console]::Out.Write('OK:' + $choix.SelectedPath) } else { [Console]::Out.Write('ANNULE') }
$devant.Dispose()
PS;
        $script = str_replace('DEPART', base64_encode($depart), $script);
        $commande = ['powershell', '-NoProfile', '-STA', '-EncodedCommand',
                     base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'))];
        $proc = @proc_open($commande, [1 => ['pipe', 'w'], 2 => ['file', 'NUL', 'w']], $tubes);
        if (!is_resource($proc)) {
            return null;
        }
        // Le site attend le choix ; au bout de $delai secondes (fenêtre
        // oubliée), on la ferme pour ne pas bloquer le site
        set_time_limit($delai + 30);
        $fin = time() + $delai;
        while (proc_get_status($proc)['running'] && time() < $fin) {
            usleep(200000);
        }
        $etat = proc_get_status($proc);
        if ($etat['running']) {
            exec('taskkill /F /T /PID ' . (int) $etat['pid'] . ' 2>NUL');
            $sortie = 'ANNULE';
        } else {
            $sortie = (string) stream_get_contents($tubes[1]);
        }
        fclose($tubes[1]);
        proc_close($proc);

        if (str_starts_with($sortie, 'OK:')) {
            return substr($sortie, 3);
        }
        return $sortie === 'ANNULE' ? '' : null;
    }

    // --------------------------------------------------------
    // Nombre de lignes par table (pour les écrans admin)
    // --------------------------------------------------------
    public function compterLignes(): array
    {
        $res = [];
        foreach (array_keys(self::TABLES) as $table) {
            $res[$table] = (int) $this->db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        }
        return $res;
    }

    // ========================================================
    // Méthodes internes
    // ========================================================

    private function ecrireSql(string $chemin, array $tables, string $entete): void
    {
        $f = fopen($chemin, 'wb');
        if ($f === false) {
            throw new RuntimeException('Écriture impossible dans ' . dirname($chemin) . '.');
        }
        fwrite($f, $entete);
        fwrite($f, "SET NAMES utf8mb4;\n");
        fwrite($f, "SET FOREIGN_KEY_CHECKS = 0;\n");

        foreach ($tables as $table) {
            $create = $this->db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
            $create = preg_replace('/^CREATE TABLE/', 'CREATE TABLE IF NOT EXISTS', $create);
            fwrite($f, str_replace(["\r\n", "\n"], ' ', $create) . ";\n");
            fwrite($f, "DELETE FROM `$table`;\n");

            $stmt = $this->db->query("SELECT * FROM `$table`");
            $lot  = [];
            $colonnes = null;
            while ($ligne = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $colonnes ??= '`' . implode('`, `', array_keys($ligne)) . '`';
                $lot[] = '(' . implode(', ', array_map([$this, 'valeurSql'], $ligne)) . ')';
                if (count($lot) === 100) {
                    fwrite($f, "INSERT INTO `$table` ($colonnes) VALUES " . implode(', ', $lot) . ";\n");
                    $lot = [];
                }
            }
            if ($lot) {
                fwrite($f, "INSERT INTO `$table` ($colonnes) VALUES " . implode(', ', $lot) . ";\n");
            }
        }

        fwrite($f, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($f);
    }

    // Images du site : nom interne (uploads/...) => chemin réel
    private function imagesDuSite(): array
    {
        $images = [];
        foreach (['timbres', 'profils', 'soumissions'] as $sous) {
            foreach (glob(UPLOAD_PATH . '/' . $sous . '/*') ?: [] as $chemin) {
                $interne = 'uploads/' . $sous . '/' . basename($chemin);
                if (is_file($chemin) && preg_match(self::MOTIF_IMAGE, $interne)) {
                    $images[$interne] = $chemin;
                }
            }
        }
        return $images;
    }

    private function valeurSql(mixed $valeur): string
    {
        if ($valeur === null) {
            return 'NULL';
        }
        if (is_int($valeur) || is_float($valeur)) {
            return (string) $valeur;
        }
        // quote() échappe aussi \n et \r : chaque INSERT tient sur une ligne
        return $this->db->quote((string) $valeur);
    }

    // En-tête d'un .sql (premières lignes) ou d'un .zip (entete.txt)
    private function lireEntete(string $chemin, ?bool $estZip = null): array
    {
        $estZip ??= str_ends_with($chemin, '.zip');
        if ($estZip) {
            $entrees = ArchiveZip::lister($chemin);
            $texte = isset($entrees['entete.txt']) ? ArchiveZip::lire($chemin, $entrees['entete.txt'], 4096) : '';
        } else {
            $f = fopen($chemin, 'rb');
            $texte = (string) fread($f, 4096);
            fclose($f);
        }

        $entete = ['date' => '', 'tables' => [], 'auteur' => '', 'motif' => ''];
        if (!str_starts_with($texte, '-- Sauvegarde Boutique de Timbres')) {
            return $entete;
        }
        foreach (array_slice(explode("\n", $texte), 0, 7) as $ligne) {
            if (preg_match('/^-- (Date|Tables|Auteur|Motif) : (.*)$/', rtrim($ligne), $m)) {
                $cle = strtolower($m[1]);
                $entete[$cle] = $cle === 'tables' ? array_map('trim', explode(',', $m[2])) : $m[2];
            }
        }
        return $entete;
    }

    // Une restauration n'exécute que ce que creer() a pu écrire
    private function instructionAutorisee(string $sql, array $tables): bool
    {
        if (in_array($sql, ['SET NAMES utf8mb4;', 'SET FOREIGN_KEY_CHECKS = 0;', 'SET FOREIGN_KEY_CHECKS = 1;'], true)) {
            return true;
        }
        foreach ($tables as $t) {
            if (str_starts_with($sql, "CREATE TABLE IF NOT EXISTS `$t` ")
                || $sql === "DELETE FROM `$t`;"
                || str_starts_with($sql, "INSERT INTO `$t` (")) {
                return true;
            }
        }
        return false;
    }

    // Fichiers sauvegarde_*.sql et *.zip d'un dossier (GLOB_BRACE
    // n'existe pas sur tous les systèmes)
    private static function fichiers(string $dossier): array
    {
        return array_merge(glob($dossier . '/sauvegarde_*.sql') ?: [], glob($dossier . '/sauvegarde_*.zip') ?: []);
    }

    private static function estDans(string $chemin, string $dossier): bool
    {
        $c = strtolower(rtrim($chemin, '\\/')) . DIRECTORY_SEPARATOR;
        $d = strtolower(rtrim($dossier, '\\/')) . DIRECTORY_SEPARATOR;
        return str_starts_with($c, $d);
    }
}
