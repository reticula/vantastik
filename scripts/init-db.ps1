# Cree la base et l'utilisateur (si absents) puis applique le schema.
# Necessite que MariaDB tourne (voir start-db.ps1) et un client mysql en PATH
# ou installe avec MariaDB (adapter $MysqlBin si besoin).

$ProjectRoot = Split-Path $PSScriptRoot -Parent
$installDir = Get-ChildItem "C:\Program Files" -Directory -Filter "MariaDB*" -ErrorAction SilentlyContinue |
    Sort-Object Name -Descending | Select-Object -First 1
if (-not $installDir) {
    Write-Error "Aucune installation MariaDB trouvee sous C:\Program Files."
    exit 1
}
$MysqlBin = Join-Path $installDir.FullName "bin\mysql.exe"

function Get-EnvValue($name) {
    $line = Get-Content "$ProjectRoot\.env" | Where-Object { $_ -match "^$name=" }
    if ($line) { return ($line -split '=', 2)[1] }
    return $null
}

$DbName = Get-EnvValue 'DB_DATABASE'
$DbUser = Get-EnvValue 'DB_USERNAME'
$DbPass = Get-EnvValue 'DB_PASSWORD'

Write-Host "Creation de la base '$DbName' et de l'utilisateur '$DbUser' (si absents)..."

$sql = @"
CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DbUser'@'localhost' IDENTIFIED BY '$DbPass';
GRANT ALL PRIVILEGES ON ``$DbName``.* TO '$DbUser'@'localhost';
FLUSH PRIVILEGES;
"@

$sql | & $MysqlBin -u root

Write-Host "Application du schema..."
Get-Content "$ProjectRoot\database\schema.sql" -Raw | & $MysqlBin -u root $DbName

Write-Host "Termine. Pour charger les donnees d'exemple :"
Write-Host "  php database/seed.php"
