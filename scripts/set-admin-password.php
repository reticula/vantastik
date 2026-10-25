<?php

/**
 * Définit ou change le mot de passe de connexion à l'application.
 * Usage : php scripts/set-admin-password.php [email]
 */

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../src/I18n.php';

$envPath = dirname(__DIR__) . '/.env';

fwrite(STDOUT, isset($argv[1]) ? __('Email admin : ') : __('Email admin (par défaut : conservé si déjà défini) : '));
$email = trim((string)fgets(STDIN));

fwrite(STDOUT, __('Nouveau mot de passe : '));
if (stripos(PHP_OS, 'WIN') === 0) {
    $password = trim((string)fgets(STDIN));
} else {
    system('stty -echo');
    $password = trim((string)fgets(STDIN));
    system('stty echo');
    fwrite(STDOUT, "\n");
}

if ($password === '') {
    fwrite(STDERR, __('Mot de passe vide, opération annulée.') . "\n");
    exit(1);
}

$lines = is_file($envPath) ? file($envPath, FILE_IGNORE_NEW_LINES) : [];
$hash = password_hash($password, PASSWORD_DEFAULT);

$found = ['ADMIN_EMAIL' => false, 'ADMIN_PASSWORD_HASH' => false];
foreach ($lines as $i => $line) {
    foreach (['ADMIN_EMAIL' => $email, 'ADMIN_PASSWORD_HASH' => $hash] as $key => $value) {
        if ($value === '' || $found[$key]) {
            continue;
        }
        if (str_starts_with($line, "$key=")) {
            $lines[$i] = "$key=$value";
            $found[$key] = true;
        }
    }
}
if ($email !== '' && !$found['ADMIN_EMAIL']) {
    $lines[] = "ADMIN_EMAIL=$email";
}
if (!$found['ADMIN_PASSWORD_HASH']) {
    $lines[] = "ADMIN_PASSWORD_HASH=$hash";
}

file_put_contents($envPath, implode("\n", $lines) . "\n");
echo __('Mot de passe mis à jour dans .env.') . "\n";
