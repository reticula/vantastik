<?php

/**
 * Envoi d'email minimal, sans dépendance externe : utilise mail(), qui fonctionne sur la
 * plupart des hébergements mutualisés via le sendmail local. En développement (pas de MTA
 * configuré), l'envoi échoue silencieusement côté utilisateur (jamais d'indice sur la
 * réussite réelle, pour ne pas révéler si une adresse correspond à un compte) mais l'échec
 * est journalisé pour l'administrateur.
 */
final class Mailer
{
    /**
     * Un transport d'email est-il utilisable ? MAIL_ENABLED=0/1 dans .env (écrit par l'installeur)
     * a le dernier mot ; sans cette variable (installations existantes) on détecte à la volée.
     * Ne prouve pas que les emails arrivent, seulement que mail() a un transport vers lequel écrire.
     */
    public static function isAvailable(): bool
    {
        // Mémorisé pour la requête : Paramètres > Sécurité l'interroge plusieurs fois, et la détection peut coûter une connexion réseau.
        static $memo = null;
        if ($memo !== null) {
            return $memo;
        }
        $flag = getenv('MAIL_ENABLED');
        if ($flag === '0' || $flag === '1') {
            return $memo = ($flag === '1');
        }
        return $memo = self::detect();
    }

    public static function detect(): bool
    {
        if (!function_exists('mail')) {
            return false;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $host = (string)ini_get('SMTP');
            $port = (int)ini_get('smtp_port') ?: 25;
            if ($host === '') {
                return false;
            }
            // Résultat gardé 5 minutes : un serveur SMTP absent ferait attendre 2 s à chaque page qui pose la question.
            $cache = sys_get_temp_dir() . '/vantastik-smtp-' . md5($host . ':' . $port) . '.txt';
            if (is_file($cache) && filemtime($cache) > time() - 300) {
                return trim((string)file_get_contents($cache)) === '1';
            }
            $sock = @fsockopen($host, $port, $errno, $errstr, 2);
            $disponible = (bool)$sock;
            if ($sock) {
                fclose($sock);
            }
            @file_put_contents($cache, $disponible ? '1' : '0');
            return $disponible;
        }
        // Premier mot de sendmail_path (ex. "/usr/sbin/sendmail -t -i") : binaire présent et exécutable.
        $bin = strtok(trim((string)ini_get('sendmail_path')), ' ');
        return $bin !== false && $bin !== '' && is_executable($bin);
    }

    public static function send(string $to, string $subject, string $body): bool
    {
        $from = (string)getenv('ADMIN_EMAIL');
        $headers = [
            'From: ' . APP_NAME . ' <' . $from . '>',
            'Content-Type: text/plain; charset=utf-8',
        ];

        $ok = @mail($to, $subject, $body, implode("\r\n", $headers));
        if (!$ok) {
            error_log("Mailer: échec d'envoi à \"$to\" (sujet : \"$subject\")");
        }
        return $ok;
    }
}
