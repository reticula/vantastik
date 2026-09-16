<?php

final class Auth
{
    public static function check(): bool
    {
        return !empty($_SESSION['auth_user']);
    }

    public static function attempt(string $email, string $password): bool
    {
        $expectedEmail = (string)getenv('ADMIN_EMAIL');
        $expectedHash = (string)getenv('ADMIN_PASSWORD_HASH');

        if ($expectedEmail === '' || $expectedHash === '') {
            return false;
        }

        if (!hash_equals(strtolower($expectedEmail), strtolower($email))) {
            return false;
        }

        if (!password_verify($password, $expectedHash)) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['auth_user'] = $expectedEmail;
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('/login');
        }
    }
}
