<?php

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . h(self::token()) . '">';
    }

    public static function check(): bool
    {
        $sent = (string)($_POST['_csrf'] ?? '');
        $known = (string)($_SESSION['csrf_token'] ?? '');
        return $known !== '' && hash_equals($known, $sent);
    }

    public static function verifyOrFail(): void
    {
        if (!self::check()) {
            http_response_code(419);
            echo __('Session expirée, merci de recharger la page et réessayer.');
            exit;
        }
    }
}
