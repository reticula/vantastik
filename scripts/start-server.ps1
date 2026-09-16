Set-Location (Split-Path $PSScriptRoot -Parent)
php -S localhost:8000 -t . router.php
