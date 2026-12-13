# ============================================================
# Boutique de Timbres Numériques — installation + lancement
# Lancé par lancer.bat (double-clic). Étapes :
#   1. trouve PHP et MySQL (Laragon ou XAMPP)
#   2. crée la base si elle n'existe pas, sinon applique les migrations manquantes
#   3. démarre le serveur PHP et ouvre le site dans le navigateur
# ============================================================
param(
    [string]$Base = 'timbres_numeriques',   # même nom que DB_NAME dans config/config.php
    [string]$Utilisateur = 'root',
    [string]$MotDePasse = ''
)

$ErrorActionPreference = 'Stop'
# Exécuté en mémoire par lancer.bat : $PSScriptRoot est alors vide
$Racine = if ($PSScriptRoot) { $PSScriptRoot } else { $env:TIMBRES_RACINE.TrimEnd('\') }
Set-Location $Racine

function Etape($texte)  { Write-Host "`n>> $texte" -ForegroundColor Cyan }
function Ok($texte)     { Write-Host "   OK  $texte" -ForegroundColor Green }
function Info($texte)   { Write-Host "       $texte" }
function Arret($texte) {
    Write-Host "`n   ERREUR : $texte" -ForegroundColor Red
    Read-Host "`nAppuyez sur Entrée pour fermer"
    exit 1
}

# Premier fichier existant parmi des motifs (le plus récent en premier)
function Trouver([string[]]$motifs) {
    foreach ($m in $motifs) {
        $f = Get-ChildItem -Path $m -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1
        if ($f) { return $f.FullName }
    }
    return $null
}

Write-Host '============================================================' -ForegroundColor Yellow
Write-Host '   Boutique de Timbres Numériques — installation / lancement' -ForegroundColor Yellow
Write-Host '============================================================' -ForegroundColor Yellow

# ------------------------------------------------------------
# 1. PHP et MySQL
# ------------------------------------------------------------
Etape 'Recherche de PHP et MySQL'

$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) {
    $php = Trouver @('C:\laragon\bin\php\php-8*\php.exe', 'C:\xampp\php\php.exe', 'C:\wamp64\bin\php\php8*\php.exe')
}
if (-not $php) { Arret 'PHP introuvable. Installez XAMPP (https://www.apachefriends.org) ou Laragon.' }
$versionPhp = & $php -r 'echo PHP_VERSION;'
if ([version]$versionPhp -lt [version]'8.1') { Arret "PHP $versionPhp trouvé, il faut PHP 8.1 ou plus ($php)." }
Ok "PHP $versionPhp ($php)"

foreach ($ext in 'pdo_mysql', 'curl', 'fileinfo') {
    $present = & $php -r "echo extension_loaded('$ext') ? 1 : 0;"
    if ($present -ne '1') { Arret "L'extension PHP « $ext » n'est pas activée : décommentez extension=$ext dans php.ini." }
}
Ok 'Extensions pdo_mysql, curl, fileinfo actives'

$mysql = (Get-Command mysql -ErrorAction SilentlyContinue).Source
if (-not $mysql) {
    $mysql = Trouver @('C:\laragon\bin\mysql\*\bin\mysql.exe', 'C:\xampp\mysql\bin\mysql.exe', 'C:\wamp64\bin\mysql\*\bin\mysql.exe')
}
if (-not $mysql) { Arret 'Client MySQL (mysql.exe) introuvable. Installez XAMPP ou Laragon.' }
Ok "MySQL ($mysql)"

# Connexion en TCP sur un hôte/port choisis à l'étape 2 (3306 ou serveur privé du projet)
$hoteMySql = 'localhost'
$portMySql = 3306
function MajConnexion {
    $script:argsConnexion = @("-h$hoteMySql", "-P$portMySql", '--protocol=tcp', "-u$Utilisateur", '--default-character-set=utf8mb4')
}
MajConnexion
# Mot de passe transmis par variable d'environnement : pas d'avertissement « insecure » sur stderr
$env:MYSQL_PWD = $MotDePasse

function Sql([string]$requete) {
    $sortie = & $mysql @argsConnexion -N -B -e $requete 2>&1
    if ($LASTEXITCODE -ne 0) { throw ($sortie | Out-String) }
    return ($sortie | Out-String).Trim()
}

# Exécute un fichier .sql (redirection d'entrée, comme « mysql < fichier »)
function SqlFichier([string]$fichier, [string]$base = '') {
    $arguments = $argsConnexion + $(if ($base) { @($base) } else { @() })
    $erreurs = Join-Path $env:TEMP 'timbres_mysql_erreurs.txt'
    $p = Start-Process -FilePath $mysql -ArgumentList $arguments -RedirectStandardInput $fichier `
                       -RedirectStandardError $erreurs -NoNewWindow -Wait -PassThru
    if ($p.ExitCode -ne 0) { throw (Get-Content $erreurs -Raw) }
}

# ------------------------------------------------------------
# 2. Serveur MySQL
#    a) celui de XAMPP/Laragon s'il répond avec root sans mot de passe
#    b) sinon (arrêté, mot de passe, port pris, données abîmées...) un serveur
#       privé au projet, lancé avec les mêmes programmes MySQL, sur un port libre.
#       Rien n'est modifié dans l'installation XAMPP/Laragon.
# ------------------------------------------------------------
Etape 'Connexion au serveur MySQL'

$derniereErreur = ''
function Joignable([int]$secondes) {
    $fin = (Get-Date).AddSeconds($secondes)
    do {
        try { Sql 'SELECT 1' | Out-Null; return $true }
        catch { $script:derniereErreur = $_.Exception.Message.Trim() }
        Start-Sleep -Milliseconds 700
    } while ((Get-Date) -lt $fin)
    return $false
}
function PortLibre([int]$port) {
    -not (Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
}

if (Joignable 3) {
    Ok "Serveur MySQL joignable (port $portMySql)"
} else {
    $raison = ($derniereErreur -split "`n" | Where-Object { $_.Trim() } | Select-Object -First 1)
    Info ("MySQL de XAMPP/Laragon indisponible" + $(if ($raison) { " ($($raison.Trim()))" } else { '' }))
    Info 'Utilisation du serveur MySQL privé du projet'

    $dossierBin = Split-Path $mysql
    $mysqld     = Join-Path $dossierBin 'mysqld.exe'
    if (-not (Test-Path $mysqld)) { Arret "Serveur MySQL (mysqld.exe) introuvable à côté de $mysql." }

    $dossierPrive = Join-Path $env:LOCALAPPDATA 'TimbresNumeriques'
    $donnees      = Join-Path $dossierPrive 'mysql-data'
    $fichierPort  = Join-Path $dossierPrive 'port.txt'
    $journal      = Join-Path $dossierPrive 'mysql-erreurs.log'
    $MotDePasse   = ''
    $env:MYSQL_PWD = ''
    # IPv4 explicite : avec « localhost », Windows essaie d'abord ::1 et perd ~2 s par connexion
    $hoteMySql    = '127.0.0.1'

    # Déjà lancé lors d'une précédente ouverture ?
    $dejaLance = $false
    if (Test-Path $fichierPort) {
        $portMySql = [int](Get-Content $fichierPort -Raw).Trim()
        MajConnexion
        $dejaLance = Joignable 5
    }

    if (-not $dejaLance) {
        # Première fois : création du dossier de données
        if (-not (Test-Path (Join-Path $donnees 'mysql'))) {
            Info "Préparation des données MySQL dans $donnees (une seule fois)"
            if (Test-Path $donnees) { Remove-Item $donnees -Recurse -Force }
            New-Item -ItemType Directory -Force $dossierPrive | Out-Null
            $installDb = Join-Path $dossierBin 'mysql_install_db.exe'
            if (Test-Path $installDb) {   # MariaDB (XAMPP)
                $init = Start-Process -FilePath $installDb -ArgumentList "--datadir=`"$donnees`"" `
                        -RedirectStandardOutput "$journal.init" -RedirectStandardError $journal -NoNewWindow -Wait -PassThru
            } else {                      # MySQL 8 (Laragon)
                $init = Start-Process -FilePath $mysqld -ArgumentList '--no-defaults', '--initialize-insecure', "--datadir=`"$donnees`"" `
                        -RedirectStandardOutput "$journal.init" -RedirectStandardError $journal -NoNewWindow -Wait -PassThru
            }
            if ($init.ExitCode -ne 0) {
                Arret ("Préparation des données MySQL impossible :`n" + (Get-Content $journal -Tail 10 -ErrorAction SilentlyContinue | Out-String))
            }
        }

        $portMySql = 3307
        while (-not (PortLibre $portMySql) -and $portMySql -lt 3330) { $portMySql++ }
        MajConnexion
        Start-Process -FilePath $mysqld -WindowStyle Hidden -ArgumentList @(
            '--no-defaults', "--datadir=`"$donnees`"", "--port=$portMySql", '--bind-address=127.0.0.1',
            '--character-set-server=utf8mb4', '--collation-server=utf8mb4_unicode_ci', "--log-error=`"$journal`""
        ) | Out-Null
        Write-Host '   Démarrage du serveur privé...' -NoNewline
        if (-not (Joignable 60)) {
            Arret ("Le serveur MySQL privé ne démarre pas.`n   Message : $derniereErreur`n" +
                   (Get-Content $journal -Tail 10 -ErrorAction SilentlyContinue | Out-String))
        }
        Write-Host ''
        Set-Content -Path $fichierPort -Value $portMySql
    }
    Ok "Serveur MySQL privé joignable (port $portMySql)"
}
$env:TIMBRES_DB_HOST = $hoteMySql
$env:TIMBRES_DB_PORT = "$portMySql"
$env:TIMBRES_DB_PASS = $MotDePasse

# ------------------------------------------------------------
# 3. Base de données : création ou mise à jour
# ------------------------------------------------------------
Etape "Base de données « $Base »"
$existe = Sql "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = '$Base'"

if ($existe -eq '0') {
    Info 'Base absente : création à partir de database/timbres_numeriques.sql'
    $source = Get-Content (Join-Path $Racine 'database\timbres_numeriques.sql') -Raw -Encoding UTF8
    if ($Base -ne 'timbres_numeriques') {
        $source = $source -replace 'IF NOT EXISTS timbres_numeriques\b', "IF NOT EXISTS $Base" `
                          -replace 'USE timbres_numeriques;', "USE $Base;"
    }
    $temp = Join-Path $env:TEMP 'timbres_installation.sql'
    [IO.File]::WriteAllText($temp, $source, (New-Object Text.UTF8Encoding $false))
    try { SqlFichier $temp } catch { Arret "Création de la base impossible :`n$_" }
    Remove-Item $temp -ErrorAction SilentlyContinue
    Ok 'Base créée avec les données de démonstration'
} else {
    Info 'Base existante : vérification des migrations'
    $colonne = { param($t, $c) Sql "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='$Base' AND table_name='$t' AND column_name='$c'" }
    $table   = { param($t) Sql "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$Base' AND table_name='$t'" }
    $migrations = @(
        @{ Fichier = 'V1__import_timbres.sql';     Faite = { (& $colonne 'timbres' 'statut') -ne '0' } },
        @{ Fichier = 'V2__references_exclues.sql'; Faite = { (& $table 'references_exclues') -ne '0' } },
        @{ Fichier = 'V3__alignement_dossier.sql'; Faite = { (& $colonne 'timbres' 'empreinte_source') -ne '0' } },
        @{ Fichier = 'V4__espace_utilisateur.sql'; Faite = { (& $table 'favoris') -ne '0' } },
        @{ Fichier = 'V5__super_admin.sql';        Faite = { (Sql "SELECT COUNT(*) FROM $Base.administrateurs WHERE niveau_acces = 2") -ne '0' } },
        @{ Fichier = 'V6__soumissions_sources_api.sql'; Faite = { (& $table 'jetons_api') -ne '0' } },
        @{ Fichier = 'V7__sources_actives.sql';    Faite = { (Sql "SELECT COUNT(*) FROM $Base.sources WHERE code_source IN ('wikidata','smithsonian') AND conditions_utilisation LIKE '%avant activation%'") -eq '0' } },
        @{ Fichier = 'V8__europeana_active.sql';   Faite = { (Sql "SELECT COUNT(*) FROM $Base.sources WHERE code_source = 'europeana' AND conditions_utilisation LIKE '%avant activation%'") -eq '0' } }
        @{ Fichier = 'V9__soumissions_pays_monde.sql'; Faite = { (& $colonne 'soumissions_timbres' 'code_pays_monde') -ne '0' } }
    )
    foreach ($m in $migrations) {
        if (& $m.Faite) { Ok "$($m.Fichier) déjà appliquée"; continue }
        try { SqlFichier (Join-Path $Racine "database\migrations\$($m.Fichier)") $Base }
        catch { Arret "Migration $($m.Fichier) en échec :`n$_" }
        Ok "$($m.Fichier) appliquée"
    }
}

# ------------------------------------------------------------
# 4. Certificats HTTPS (import Wikimedia Commons)
# ------------------------------------------------------------
Etape 'Certificats HTTPS pour l''import'
$ca = Trouver @('C:\laragon\etc\ssl\cacert.pem', 'C:\xampp\apache\bin\curl-ca-bundle.crt',
                'C:\xampp\php\extras\ssl\cacert.pem', 'C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt',
                'C:\Program Files\Git\mingw64\ssl\certs\ca-bundle.crt')
if ($ca) { $env:TIMBRES_CA_BUNDLE = $ca; Ok $ca }
else { Write-Host '   Aucun fichier trouvé : l''import peut échouer (voir CA_BUNDLE dans config/config.php).' -ForegroundColor Yellow }

# ------------------------------------------------------------
# 5. Lancement du serveur PHP + navigateur
# ------------------------------------------------------------
Etape 'Démarrage du site'
$port = 8000
while ($port -lt 8020 -and (Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)) { $port++ }
$url = "http://localhost:$port"
$env:TIMBRES_URL = $url
$env:TIMBRES_DB  = $Base

# Ouvre le navigateur dès que le serveur répond
Start-Job -ArgumentList $url -ScriptBlock {
    param($url)
    for ($i = 0; $i -lt 40; $i++) {
        try { Invoke-WebRequest "$url/index.php" -UseBasicParsing -TimeoutSec 2 | Out-Null; break } catch { Start-Sleep -Milliseconds 500 }
    }
    $firefox = 'C:\Program Files\Mozilla Firefox\firefox.exe'
    if (Test-Path $firefox) { Start-Process $firefox "$url/index.php" } else { Start-Process "$url/index.php" }
} | Out-Null

Write-Host ''
Write-Host "   Site         : $url" -ForegroundColor Green
Write-Host "   Panel admin  : $url/index.php?page=connexion" -ForegroundColor Green
Write-Host '   Compte admin : admin@timbres.local / Admin@123' -ForegroundColor Green
Write-Host ''
Write-Host '   Laissez cette fenêtre ouverte. Ctrl+C ou fermer la fenêtre pour arrêter le site.' -ForegroundColor Yellow
Write-Host ''

# Le serveur PHP écrit son journal sur stderr : ce n'est pas une erreur
$ErrorActionPreference = 'Continue'
# routeur.php bloque l'accès web aux sauvegardes et au code (le serveur intégré ignore .htaccess) ;
# limites d'envoi relevées pour l'ajout de timbres en lot et la restauration de sauvegardes .zip
& $php -d upload_max_filesize=200M -d post_max_size=210M -d max_file_uploads=200 -d memory_limit=512M `
       -d max_execution_time=300 -S "localhost:$port" -t $Racine (Join-Path $Racine 'routeur.php')
