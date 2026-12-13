# Régénère les images des maquettes V2 à partir des fichiers HTML (Chrome sans fenêtre).
# Usage : powershell -ExecutionPolicy Bypass -File generer.ps1
$chrome = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
$source = $PSScriptRoot
$sortie = Split-Path $source -Parent
$ecrans = @(
    @{ Nom = 'mobile_1';              L = 1100; H = 660 },
    @{ Nom = 'mobile_2';              L = 1100; H = 660 },
    @{ Nom = 'admin_soumissions';     L = 1100; H = 660 },
    @{ Nom = 'admin_import_sources';  L = 1100; H = 640 },
    @{ Nom = 'web_soumissions_appli'; L = 1100; H = 580 }
)
foreach ($e in $ecrans) {
    $html = 'file:///' + ((Join-Path $source "$($e.Nom).html") -replace '\\', '/')
    $png  = Join-Path $sortie "$($e.Nom).png"
    & $chrome --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=1.5 `
        "--window-size=$($e.L),$($e.H)" "--screenshot=$png" $html 2>$null | Out-Null
    Write-Host "$($e.Nom).png"
}
