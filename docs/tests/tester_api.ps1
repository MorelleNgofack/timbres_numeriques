# ============================================================
# Test de l'API de l'application mobile (dossier 10.3 à 10.5) :
#   étape 2 : inscription, connexion, /moi, déconnexion, limite des essais
#   étape 3 : favoris (« Mon catalogue »)
#   étape 4 : soumissions (proposer un timbre avec une photo)
# Lancement (PowerShell) :
#   powershell -ExecutionPolicy Bypass -File docs\tests\tester_api.ps1
# Crée un compte de test « Api Test » (adresse test.api.XXXX@exemple.test),
# à supprimer ensuite dans le panel admin (Utilisateurs).
# ============================================================
param(
    [string]$Api = "http://localhost/timbres_numeriques/api/index.php/v1"
)

$ErrorActionPreference = "Stop"
$script:ok = 0
$script:echecs = 0

# Envoie une demande à l'API ; retourne le code HTTP et la réponse JSON
function Invoke-Api([string]$Methode, [string]$Route, $Corps = $null, [string]$Jeton = "") {
    $params = @{ Method = $Methode; Uri = "$Api$Route"; UseBasicParsing = $true }
    if ($Corps -ne $null) {
        $params.ContentType = "application/json; charset=utf-8"
        $params.Body = [Text.Encoding]::UTF8.GetBytes(($Corps | ConvertTo-Json))
    }
    if ($Jeton -ne "") { $params.Headers = @{ Authorization = "Bearer $Jeton" } }
    try {
        $r = Invoke-WebRequest @params
        $texte = [Text.Encoding]::UTF8.GetString($r.RawContentStream.ToArray())
        return @{ Code = [int]$r.StatusCode; Json = ($texte | ConvertFrom-Json) }
    } catch {
        if ($_.Exception.Response -eq $null) { throw "Le serveur ne répond pas à $Api (Apache est-il démarré ?)" }
        $code = [int]$_.Exception.Response.StatusCode
        # Corps de la réponse d'erreur, relu en UTF-8 (accents)
        $json = $null
        try {
            $flux = $_.Exception.Response.GetResponseStream()
            $flux.Position = 0
            $texte = (New-Object IO.StreamReader($flux, [Text.Encoding]::UTF8)).ReadToEnd()
            if ($texte) { $json = $texte | ConvertFrom-Json }
        } catch { }
        return @{ Code = $code; Json = $json }
    }
}

# Envoi d'un formulaire avec une photo (multipart/form-data), comme
# l'application. PowerShell 5.1 n'a pas d'option pour ça : le corps
# est construit à la main (chaque champ entre deux « frontières »).
function Invoke-ApiFormulaire([string]$Route, [hashtable]$Champs, [byte[]]$Photo, [string]$Jeton) {
    $frontiere = [guid]::NewGuid().ToString("N")
    $flux = New-Object IO.MemoryStream
    $ecrire = { param($texte) $b = [Text.Encoding]::UTF8.GetBytes($texte); $flux.Write($b, 0, $b.Length) }
    foreach ($nom in $Champs.Keys) {
        & $ecrire "--$frontiere`r`nContent-Disposition: form-data; name=`"$nom`"`r`n`r`n$($Champs[$nom])`r`n"
    }
    if ($Photo) {
        & $ecrire "--$frontiere`r`nContent-Disposition: form-data; name=`"photo`"; filename=`"photo.png`"`r`nContent-Type: image/png`r`n`r`n"
        $flux.Write($Photo, 0, $Photo.Length)
        & $ecrire "`r`n"
    }
    & $ecrire "--$frontiere--`r`n"
    $params = @{ Method = "POST"; Uri = "$Api$Route"; UseBasicParsing = $true; Body = $flux.ToArray();
                 ContentType = "multipart/form-data; boundary=$frontiere"; Headers = @{ Authorization = "Bearer $Jeton" } }
    try {
        $r = Invoke-WebRequest @params
        return @{ Code = [int]$r.StatusCode; Json = ([Text.Encoding]::UTF8.GetString($r.RawContentStream.ToArray()) | ConvertFrom-Json) }
    } catch {
        $code = [int]$_.Exception.Response.StatusCode
        $json = $null
        try {
            $f = $_.Exception.Response.GetResponseStream(); $f.Position = 0
            $json = (New-Object IO.StreamReader($f, [Text.Encoding]::UTF8)).ReadToEnd() | ConvertFrom-Json
        } catch { }
        return @{ Code = $code; Json = $json }
    }
}

# Petite image PNG aux couleurs tirées au hasard : une photo
# différente à chaque lancement (le site refuse une photo déjà envoyée)
function New-PhotoTest {
    Add-Type -AssemblyName System.Drawing
    $img = New-Object Drawing.Bitmap 40, 40
    $hasard = New-Object Random
    for ($x = 0; $x -lt 40; $x++) { for ($y = 0; $y -lt 40; $y++) {
        $img.SetPixel($x, $y, [Drawing.Color]::FromArgb($hasard.Next(256), $hasard.Next(256), $hasard.Next(256))) } }
    $flux = New-Object IO.MemoryStream
    $img.Save($flux, [Drawing.Imaging.ImageFormat]::Png)
    $img.Dispose()
    return ,$flux.ToArray()
}

# Affiche le résultat d'un test
function Test-Resultat([string]$Nom, [bool]$Reussi, [string]$Detail) {
    if ($Reussi) { $script:ok++;     Write-Host ("  OK     " + $Nom) -ForegroundColor Green }
    else         { $script:echecs++; Write-Host ("  ÉCHEC  " + $Nom + " -> " + $Detail) -ForegroundColor Red }
}

function Get-CodeErreur($r) { if ($r.Json -and $r.Json.erreur) { return $r.Json.erreur.code } return "" }

# Compte de test : adresse et mot de passe au hasard (jamais affichés)
$email = "test.api." + (Get-Random -Minimum 1000 -Maximum 9999) + "@exemple.test"
$mdp   = [guid]::NewGuid().ToString("N").Substring(0, 12)

Write-Host ""
Write-Host "Test de l'API : $Api" -ForegroundColor Cyan
Write-Host "Compte de test : $email" -ForegroundColor Cyan
Write-Host ""

# 1. Inscription incomplète
$r = Invoke-Api "POST" "/auth/inscription" @{ email = "pas-un-mail"; mot_de_passe = "123" }
Test-Resultat "Inscription incomplète refusée (422, erreurs par champ)" ($r.Code -eq 422 -and $r.Json.erreur.champs.email) "code $($r.Code)"

# 2. Inscription correcte
$r = Invoke-Api "POST" "/auth/inscription" @{ nom = "Test"; prenom = "Api"; email = $email; mot_de_passe = $mdp; conditions = $true; appareil = "PC test" }
Test-Resultat "Inscription correcte (201 + jeton)" ($r.Code -eq 201 -and $r.Json.jeton.Length -eq 64) "code $($r.Code) $(Get-CodeErreur $r)"

# 3. E-mail déjà utilisé
$r = Invoke-Api "POST" "/auth/inscription" @{ nom = "Test"; prenom = "Api"; email = $email; mot_de_passe = $mdp; conditions = $true }
Test-Resultat "Même e-mail refusé (422)" ($r.Code -eq 422) "code $($r.Code)"

# 4. Connexion
$r = Invoke-Api "POST" "/auth/connexion" @{ email = $email; mot_de_passe = $mdp; appareil = "PC test" }
$jeton = ""
if ($r.Json -and $r.Json.jeton) { $jeton = $r.Json.jeton }
Test-Resultat "Connexion (200 + jeton valable 30 jours)" ($r.Code -eq 200 -and $jeton.Length -eq 64) "code $($r.Code) $(Get-CodeErreur $r)"

# 5. /moi sans jeton
$r = Invoke-Api "GET" "/moi"
Test-Resultat "Profil sans jeton refusé (401)" ($r.Code -eq 401) "code $($r.Code)"

# 6. /moi avec le jeton
$r = Invoke-Api "GET" "/moi" $null $jeton
Test-Resultat "Profil avec le jeton (200, bon e-mail)" ($r.Code -eq 200 -and $r.Json.email -eq $email) "code $($r.Code) $(Get-CodeErreur $r)"

# ---------------- Étape 3 : favoris ----------------
# Deux timbres publiés pris dans le catalogue
$cat = Invoke-Api "GET" "/timbres?par_page=2"
$t1 = $cat.Json.timbres[0].id
$t2 = $cat.Json.timbres[1].id

$r = Invoke-Api "GET" "/favoris"
Test-Resultat "Favoris sans jeton refusés (401)" ($r.Code -eq 401) "code $($r.Code)"

$r = Invoke-Api "PUT" "/favoris/$t1" $null $jeton
Test-Resultat "Ajout d'un favori (201)" ($r.Code -eq 201 -and $r.Json.favori -eq $true) "code $($r.Code) $(Get-CodeErreur $r)"

$r = Invoke-Api "PUT" "/favoris/$t1" $null $jeton
Test-Resultat "Même favori ajouté 2 fois : pas de doublon (200)" ($r.Code -eq 200) "code $($r.Code)"

$null = Invoke-Api "PUT" "/favoris/$t2" $null $jeton
$r = Invoke-Api "PUT" "/favoris/999999999" $null $jeton
Test-Resultat "Timbre inexistant refusé (404)" ($r.Code -eq 404) "code $($r.Code)"

$r = Invoke-Api "GET" "/favoris" $null $jeton
$ids = @($r.Json.timbres | ForEach-Object { $_.id })
Test-Resultat "Liste des favoris (2 timbres)" ($r.Code -eq 200 -and $r.Json.total -eq 2 -and $ids -contains $t1 -and $ids -contains $t2) "code $($r.Code), total $($r.Json.total)"

$r = Invoke-Api "GET" "/favoris?classer=nimporte" $null $jeton
Test-Resultat "Classement invalide refusé (422)" ($r.Code -eq 422) "code $($r.Code)"

$r = Invoke-Api "DELETE" "/favoris/$t1" $null $jeton
$liste = Invoke-Api "GET" "/favoris" $null $jeton
Test-Resultat "Retrait d'un favori (il en reste 1)" ($r.Code -eq 200 -and $liste.Json.total -eq 1) "code $($r.Code), total $($liste.Json.total)"

$r = Invoke-Api "DELETE" "/favoris/$t1" $null $jeton
Test-Resultat "Retirer un favori absent n'est pas une erreur (200)" ($r.Code -eq 200) "code $($r.Code)"

# ---------------- Étape 4 : soumissions ----------------
$r = Invoke-Api "GET" "/soumissions/formulaire" $null $jeton
$paysChoix = ""
if ($r.Json -and $r.Json.pays_catalogue) { $paysChoix = $r.Json.pays_catalogue[0].choix }
Test-Resultat "Listes du formulaire (pays, devises)" ($r.Code -eq 200 -and $paysChoix -ne "" -and $r.Json.devises -contains "EUR") "code $($r.Code)"

$champsOk = @{ titre = "Timbre de test (API)"; id_pays = $paysChoix; date_parution = "1958"; valeur = "2,50"; devise = "EUR"; description = "Envoyé par tester_api.ps1" }
$photo = New-PhotoTest

$r = Invoke-ApiFormulaire "/soumissions" @{ titre = "X" } $photo $jeton
Test-Resultat "Proposition invalide refusée (422, titre, pays, date)" ($r.Code -eq 422 -and $r.Json.erreur.champs.titre -and $r.Json.erreur.champs.date_parution) "code $($r.Code)"

$r = Invoke-ApiFormulaire "/soumissions" $champsOk $null $jeton
Test-Resultat "Proposition sans photo refusée (422, champ photo)" ($r.Code -eq 422 -and $r.Json.erreur.champs.photo) "code $($r.Code)"

$r = Invoke-ApiFormulaire "/soumissions" $champsOk $photo $jeton
$idSoumission = 0
if ($r.Json -and $r.Json.id) { $idSoumission = $r.Json.id }
Test-Resultat "Proposition correcte (201, en attente)" ($r.Code -eq 201 -and $r.Json.statut -eq "EN_ATTENTE") "code $($r.Code) $(Get-CodeErreur $r)"

$r = Invoke-ApiFormulaire "/soumissions" $champsOk $photo $jeton
Test-Resultat "Même photo envoyée 2 fois refusée (422)" ($r.Code -eq 422 -and $r.Json.erreur.champs.photo) "code $($r.Code)"

$r = Invoke-Api "GET" "/soumissions?statut=EN_ATTENTE" $null $jeton
Test-Resultat "Mes soumissions en attente (1)" ($r.Code -eq 200 -and $r.Json.total -eq 1) "code $($r.Code), total $($r.Json.total)"

$r = Invoke-Api "GET" "/soumissions?statut=FAUX" $null $jeton
Test-Resultat "Statut invalide refusé (422)" ($r.Code -eq 422) "code $($r.Code)"

$r = Invoke-Api "GET" "/soumissions/$idSoumission" $null $jeton
Test-Resultat "Détail de ma soumission (200)" ($r.Code -eq 200 -and $r.Json.titre -eq $champsOk.titre) "code $($r.Code)"

$r = Invoke-Api "GET" "/soumissions/999999999" $null $jeton
Test-Resultat "Soumission inconnue (404)" ($r.Code -eq 404) "code $($r.Code)"

try {
    $p = Invoke-WebRequest -UseBasicParsing -Uri "$Api/soumissions/$idSoumission/photo" -Headers @{ Authorization = "Bearer $jeton" }
    Test-Resultat "Photo de ma soumission (image PNG)" ($p.Headers["Content-Type"] -eq "image/png" -and $p.RawContentLength -eq $photo.Length) "type $($p.Headers['Content-Type'])"
} catch { Test-Resultat "Photo de ma soumission (image PNG)" $false "code $([int]$_.Exception.Response.StatusCode)" }

$r = Invoke-Api "GET" "/soumissions/$idSoumission/photo"
Test-Resultat "Photo sans jeton refusée (401)" ($r.Code -eq 401) "code $($r.Code)"

# 7. Déconnexion puis /moi
$r = Invoke-Api "POST" "/auth/deconnexion" $null $jeton
Test-Resultat "Déconnexion (200)" ($r.Code -eq 200) "code $($r.Code)"
$r = Invoke-Api "GET" "/moi" $null $jeton
Test-Resultat "Jeton refusé après la déconnexion (401)" ($r.Code -eq 401) "code $($r.Code)"

# 8. Mauvaise méthode
$r = Invoke-Api "GET" "/auth/connexion"
Test-Resultat "GET sur la connexion refusé (405)" ($r.Code -eq 405) "code $($r.Code)"

# 9. Limite des essais : 5 mauvais mots de passe, puis le 6e est bloqué
$codes = @()
for ($i = 1; $i -le 6; $i++) {
    $codes += (Invoke-Api "POST" "/auth/connexion" @{ email = $email; mot_de_passe = "faux$i" }).Code
}
Test-Resultat "5 mots de passe faux = 401, le 6e = 429" (($codes[0..4] | Where-Object { $_ -ne 401 }).Count -eq 0 -and $codes[5] -eq 429) "codes $($codes -join ', ')"

# Le blocage de 15 minutes est levé pour que tu puisses continuer à tester
$compteur = Join-Path $PSScriptRoot "..\..\database\cache\api_tentatives"
if (Test-Path $compteur) { Remove-Item $compteur -Recurse -Force }

Write-Host ""
if ($script:echecs -eq 0) { Write-Host "Résultat : les $($script:ok) tests sont OK." -ForegroundColor Green }
else { Write-Host "Résultat : $($script:ok) OK, $($script:echecs) en échec." -ForegroundColor Red }
Write-Host "À faire dans le panel admin :" -ForegroundColor Yellow
Write-Host "  1. Soumissions : refuser « Timbre de test (API) » (motif : test)." -ForegroundColor Yellow
Write-Host "  2. Utilisateurs : supprimer le compte « Api Test » ($email)." -ForegroundColor Yellow
Write-Host ""
