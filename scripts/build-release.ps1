# Construit l'archive de livraison/mise a jour a partir du commit HEAD courant.
# Usage : scripts\build-release.ps1
#
# Repack via `git archive` sur la liste des fichiers suivis par git, moins les fichiers qui ne
# servent qu'au developpement local sur ce poste (config d'IDE, scripts de demarrage avec des
# chemins locaux en dur) : ces derniers seraient inutiles, voire trompeurs, une fois deposes sur
# un autre serveur. La liste ci-dessous doit rester alignee avec celle du meme nom dans
# UpdateManager.php si elle evolue un jour cote applicatif.

$ProjectRoot = Split-Path $PSScriptRoot -Parent
Set-Location $ProjectRoot

$ExcludePatterns = @(
    '.claude/*',
    'scripts/init-db.ps1',
    'scripts/start-db.ps1',
    'scripts/stop-db.ps1',
    'scripts/start-server.ps1',
    'scripts/build-release.ps1',
    # Outils de traduction/test, utiles uniquement pour developper (jamais appeles par le site) :
    # le site n'a besoin que de src/I18n.php, assets/i18n.js et locale/en.po, qui restent livres.
    'scripts/i18n.php',
    'scripts/render-page.php',
    'scripts/snapshot-pages.sh',
    'scripts/fr-regression.sh',
    'scripts/make-test-db.php',
    # Outils du design system (captures d'ecran, comparaison, controle des ecarts) et sa documentation :
    'scripts/ds-capture.js',
    'scripts/ds-capture-forms.js',
    'scripts/ds-diff.php',
    'scripts/ds-unused.php',
    'scripts/ds-edit.php',
    'scripts/design-check.php',
    'scripts/design-check.baseline.json',
    'DESIGN.md',
    'DESIGN-PROPOSITION.md',
    'CLAUDE.md',
    'locale/messages.pot',
    'src/i18n-declare/*',
    'README.md',
    'FONCTIONNALITES.md',
    'PRODUCT.md',
    'vantastik-v*.zip'
)

$versionLine = Select-String -Path 'src/helpers.php' -Pattern "const APP_VERSION = '([\d.]+)'"
if (-not $versionLine) {
    Write-Error "APP_VERSION introuvable dans src/helpers.php"
    exit 1
}
$version = $versionLine.Matches[0].Groups[1].Value
$out = "vantastik-v$version.zip"

$allFiles = git ls-files
$files = $allFiles | Where-Object {
    $f = $_
    -not ($ExcludePatterns | Where-Object { $f -like $_ })
}

if (Test-Path $out) { Remove-Item $out }
git archive --format=zip -o $out HEAD -- $files

$excludedCount = $allFiles.Count - $files.Count
Write-Host "Archive creee : $out ($($files.Count) fichiers, $excludedCount exclus)"
