<?php

/**
 * Jetons de réinitialisation de mot de passe ("mot de passe oublié"). Même approche que
 * LoginThrottle/RememberMe : état dans un fichier JSON (pas de table dédiée, donc aucune
 * migration requise sur les installations existantes). Jeton à usage unique et courte durée
 * de vie (1h) ; sélecteur + validateur comme RememberMe, pour ne jamais stocker le secret en
 * clair et éviter les comparaisons sensibles au timing.
 */
final class PasswordReset
{
    private const LIFETIME_SECONDS = 3600;

    private static function storePath(): string
    {
        $dir = dirname(__DIR__) . '/storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        return $dir . '/password_reset_tokens.json';
    }

    private static function read(): array
    {
        $path = self::storePath();
        if (!is_file($path)) {
            return [];
        }
        $data = json_decode((string)file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    private static function write(array $data): void
    {
        @file_put_contents(self::storePath(), json_encode($data), LOCK_EX);
    }

    private static function purgeExpired(array $data): array
    {
        $now = time();
        foreach ($data as $selector => $entry) {
            if (($entry['expires'] ?? 0) < $now) {
                unset($data[$selector]);
            }
        }
        return $data;
    }

    /** Crée un nouveau jeton et retourne la chaîne "selector:validator" à mettre dans le lien envoyé par email. */
    public static function create(): string
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));

        $data = self::purgeExpired(self::read());
        $data[$selector] = [
            'hash' => hash('sha256', $validator),
            'expires' => time() + self::LIFETIME_SECONDS,
        ];
        self::write($data);

        return $selector . ':' . $validator;
    }

    /** Vérifie un jeton sans le consommer (pour n'afficher le formulaire que si le lien est valide). */
    public static function isValid(string $raw): bool
    {
        return self::find($raw) !== null;
    }

    /** Vérifie puis invalide immédiatement le jeton (usage unique, même si le mot de passe n'est pas modifié à nouveau). */
    public static function consume(string $raw): bool
    {
        $parts = explode(':', $raw, 2);
        if (count($parts) !== 2 || self::find($raw) === null) {
            return false;
        }
        $data = self::read();
        unset($data[$parts[0]]);
        self::write($data);
        return true;
    }

    private static function find(string $raw): ?array
    {
        $parts = explode(':', $raw, 2);
        if (count($parts) !== 2) {
            return null;
        }
        [$selector, $validator] = $parts;

        $data = self::purgeExpired(self::read());
        self::write($data);
        $entry = $data[$selector] ?? null;
        if (!$entry || !hash_equals($entry['hash'], hash('sha256', $validator))) {
            return null;
        }
        return $entry;
    }
}
