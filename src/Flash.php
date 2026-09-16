<?php

final class Flash
{
    /**
     * @param array{label:string,url:string}|null $action Bouton d'action optionnel affiché dans
     *        le toast (ex. « Ajouter le suivi de livraison » → /livraisons?...). Le label et l'URL
     *        sont échappés à l'affichage (voir layout.php) : ne jamais y passer de HTML brut.
     */
    public static function set(string $type, string $message, ?array $action = null): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message, 'action' => $action];
    }

    public static function success(string $message, ?array $action = null): void
    {
        self::set('success', $message, $action);
    }

    public static function error(string $message): void
    {
        self::set('error', $message);
    }

    /** Récupère et vide les messages en attente. */
    public static function pull(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }
}
