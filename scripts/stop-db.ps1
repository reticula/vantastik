Get-Process mysqld -ErrorAction SilentlyContinue | Stop-Process
Write-Host "MariaDB arrete."
