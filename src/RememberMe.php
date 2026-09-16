<?php

/**
 * "Se souvenir de moi" : connexion automatique sur un ordinateur de confiance, au-delà de la
 * session PHP normale (qui expire à la fermeture du navigateur). État stocké dans un fichier
 * JSON, comme LoginThrottle — pas de table dédiée, donc aucune migration requise sur les
 * installations existantes. Jeton glissant : chaque connexion automatique reporte
 * l'expiration de 30 jours et fait tourner sélecteur + validateur, pour limiter les dégâts
 * si le cookie venait à fuiter (ex. poste partagé, extension de navigateur malveillante).
 */
final class RememberMe
{
    private const COOKIE_NAME = 'van_remember';
    private const LIFETIME_SECONDS = 30 * 24 * 60 * 60;

    private static function storePath(): string
    {
        $dir = dirname(__DIR__) . '/storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0770, true);
        }
        return $dir . '/remember_tokens.json';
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

    /** @return array Les entrées encore valides, jetons expirés retirés. */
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

    private static function setCookie(string $selector, string $validator, int $expires): void
    {
        setcookie(self::COOKIE_NAME, $selector . ':' . $validator, [
            'expires' => $expires,
            'path' => '/',
            'domain' => '',
            'secure' => request_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function clearCookie(): void
    {
        unset($_COOKIE[self::COOKIE_NAME]);
        setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => request_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** Crée un nouveau jeton "se souvenir de moi" pour l'email donné et pose le cookie. */
    public static function remember(string $email): void
    {
        $selector = bin2hex(random_bytes(9));
        $validator = bin2hex(random_bytes(32));
        $expires = time() + self::LIFETIME_SECONDS;

        $data = self::purgeExpired(self::read());
        $data[$selector] = [
            'hash' => hash('sha256', $validator),
            'email' => $email,
            'expires' => $expires,
        ];
        self::write($data);

        self::setCookie($selector, $validator, $expires);
    }

    /**
     * Si un cookie "se souvenir de moi" valide est présent et qu'aucune session n'est active,
     * ouvre la session correspondante et fait glisser son expiration de 30 jours (rotation du
     * jeton à chaque utilisation, donc un jeton volé et déjà utilisé par son propriétaire
     * légitime devient sans valeur). Ne fait rien si déjà connecté ou si le cookie est
     * absent/invalide/expiré (et le nettoie le cas échéant).
     */
    public static function resume(): void
    {
        if (Auth::check() || empty($_COOKIE[self::COOKIE_NAME])) {
            return;
        }

        $parts = explode(':', (string)$_COOKIE[self::COOKIE_NAME], 2);
        if (count($parts) !== 2) {
            self::clearCookie();
            return;
        }
        [$selector, $validator] = $parts;

        $data = self::purgeExpired(self::read());
        $entry = $data[$selector] ?? null;
        if (!$entry || !hash_equals($entry['hash'], hash('sha256', $validator))) {
            self::clearCookie();
            return;
        }

        $expectedEmail = (string)getenv('ADMIN_EMAIL');
        unset($data[$selector]);
        self::write($data);

        if ($expectedEmail === '' || !hash_equals(strtolower($expectedEmail), strtolower((string)$entry['email']))) {
            self::clearCookie();
            return;
        }

        session_regenerate_id(true);
        $_SESSION['auth_user'] = $expectedEmail;

        self::remember($expectedEmail);
    }

    /** Révoque le jeton courant (déconnexion) : supprime son entrée et le cookie. */
    public static function forget(): void
    {
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            $parts = explode(':', (string)$_COOKIE[self::COOKIE_NAME], 2);
            if (count($parts) === 2) {
                $data = self::read();
                unset($data[$parts[0]]);
                self::write($data);
            }
        }
        self::clearCookie();
    }

    /**
     * Révoque TOUS les jetons émis, sur tous les appareils (ex. après réinitialisation du
     * mot de passe : un jeton "se souvenir de moi" existant ne doit pas rester valable si le
     * mot de passe a été changé parce qu'il était compromis).
     */
    public static function forgetAll(): void
    {
        self::write([]);
        self::clearCookie();
    }
}
