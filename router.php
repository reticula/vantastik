<?php
/**
 * Routeur pour le serveur de développement intégré de PHP
 * (php -S ... -t . router.php).
 * Sert les fichiers statiques existants tels quels, route tout le reste
 * vers index.php.
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
