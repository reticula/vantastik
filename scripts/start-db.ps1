# Demarre MariaDB (non installe comme service Windows sur cette machine).
$mysqld = "C:\Program Files\MariaDB 13.0\bin\mysqld.exe"
$ini = "C:\Program Files\MariaDB 13.0\data\my.ini"

if (Get-Process mysqld -ErrorAction SilentlyContinue) {
    Write-Host "MariaDB est deja en cours d'execution."
    exit 0
}

Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=`"$ini`"" -WindowStyle Hidden
Start-Sleep -Seconds 2
Get-Process mysqld -ErrorAction SilentlyContinue | Select-Object Id, ProcessName
