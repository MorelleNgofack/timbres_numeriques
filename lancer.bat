@echo off
rem ============================================================
rem  Boutique de Timbres Numeriques : double-cliquez pour
rem  installer (premiere fois) puis lancer le site.
rem ============================================================
title Boutique de Timbres Numeriques
cd /d "%~dp0"

rem Lance depuis l'interieur d'un .zip : les autres fichiers ne sont pas la
if not exist "%~dp0installer.ps1" (
    echo.
    echo   Le projet n'est pas extrait.
    echo   Fermez cette fenetre, faites clic droit sur le fichier .zip
    echo   puis "Extraire tout...", et double-cliquez sur lancer.bat
    echo   dans le dossier extrait.
    echo.
    pause
    exit /b 1
)

rem Le script est lu puis execute en memoire : ni la strategie d'execution
rem des scripts ni le marquage "telecharge depuis Internet" ne le bloquent.
set "TIMBRES_RACINE=%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -Command "& ([scriptblock]::Create([IO.File]::ReadAllText($env:TIMBRES_RACINE + 'installer.ps1'))) %*"
if errorlevel 1 pause
