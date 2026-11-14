# Construit l'archive de livraison/mise a jour a partir du commit HEAD courant, en local.
# Usage : scripts\build-release.ps1
#
# C'est la meme commande que le workflow GitHub (.github/workflows/release.yml), qui publie l'archive
# en Release quand on pousse un tag vX.Y.Z : `git archive` applique les `export-ignore` de
# .gitattributes, qui est la seule liste des fichiers exclus (config d'IDE, scripts locaux, outils de
# traduction et de design system, documentation). L'archive locale n'est pas commitee (*.zip ignore).
#
# `-c core.autocrlf=false` : sans lui, un poste Windows exporte les fichiers en CRLF, alors que GitHub
# (Linux) les construit en LF ; l'archive locale doit etre identique a celle de la Release.

$ProjectRoot = Split-Path $PSScriptRoot -Parent
Set-Location $ProjectRoot

$versionLine = Select-String -Path 'src/helpers.php' -Pattern "const APP_VERSION = '([\d.]+)'"
if (-not $versionLine) {
    Write-Error "APP_VERSION introuvable dans src/helpers.php"
    exit 1
}
$version = $versionLine.Matches[0].Groups[1].Value
$out = "vantastik-v$version.zip"

if (Test-Path $out) { Remove-Item $out }
git -c core.autocrlf=false archive --format=zip -o $out HEAD

Write-Host "Archive creee : $out"
