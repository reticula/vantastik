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
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = (string)getenv('ADMIN_EMAIL');
        $headers = [
            'From: Van Conversion Planner <' . $from . '>',
            'Content-Type: text/plain; charset=utf-8',
        ];

        $ok = @mail($to, $subject, $body, implode("\r\n", $headers));
        if (!$ok) {
            error_log("Mailer: échec d'envoi à \"$to\" (sujet : \"$subject\")");
        }
        return $ok;
    }
}
