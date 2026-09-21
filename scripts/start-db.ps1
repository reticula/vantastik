# Demarre MariaDB (non installe comme service Windows sur cette machine).
# Detection automatique du dossier d'installation : la version installee differe selon le poste.
$installDir = Get-ChildItem "C:\Program Files" -Directory -Filter "MariaDB*" -ErrorAction SilentlyContinue |
    Sort-Object Name -Descending | Select-Object -First 1
if (-not $installDir) {
    Write-Error "Aucune installation MariaDB trouvee sous C:\Program Files."
    exit 1
}
$mysqld = Join-Path $installDir.FullName "bin\mysqld.exe"
$ini = Join-Path $installDir.FullName "data\my.ini"

if (Get-Process mysqld -ErrorAction SilentlyContinue) {
    Write-Host "MariaDB est deja en cours d'execution."
    exit 0
}

Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=`"$ini`"" -WindowStyle Hidden
Start-Sleep -Seconds 2
Get-Process mysqld -ErrorAction SilentlyContinue | Select-Object Id, ProcessName
