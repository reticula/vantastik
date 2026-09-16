<?php

/**
 * Limitation basique des tentatives de connexion (par adresse IP), pour ralentir le
 * brute-force sur le compte admin unique. État stocké dans un fichier JSON (pas besoin
 * de table en base, donc aucune migration requise sur les installations existantes).
 */
final class LoginThrottle
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300;

    private static function storePath(): string
    {
        $dir = dirname(__DIR__) . '/storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        return $dir . '/login_attempts.json';
    }

    private static function ip(): string
    {
        return (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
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

    private static function entry(array $data): ?array
    {
        return $data[self::ip()] ?? null;
    }

    public static function isLocked(): bool
    {
        $entry = self::entry(self::read());
        if (!$entry || $entry['count'] < self::MAX_ATTEMPTS) {
            return false;
        }
        return (time() - $entry['last']) < self::LOCKOUT_SECONDS;
    }

    public static function remainingSeconds(): int
    {
        $entry = self::entry(self::read());
        if (!$entry) {
            return 0;
        }
        return max(0, self::LOCKOUT_SECONDS - (time() - $entry['last']));
    }

    public static function recordFailure(): void
    {
        $data = self::read();
        $ip = self::ip();
        $entry = $data[$ip] ?? ['count' => 0, 'last' => 0];
        // Fenêtre glissante : une tentative trop ancienne remet le compteur à zéro.
        if ((time() - $entry['last']) > self::LOCKOUT_SECONDS) {
            $entry['count'] = 0;
        }
        $entry['count']++;
        $entry['last'] = time();
        $data[$ip] = $entry;
        self::write($data);
    }

    public static function recordSuccess(): void
    {
        $data = self::read();
        unset($data[self::ip()]);
        self::write($data);
    }
}
