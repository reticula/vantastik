<?php

function auth_login_show(array $params): void
{
    if (Auth::check()) {
        redirect('/');
    }
    View::render('auth/login', ['pageTitle' => 'Connexion']);
}

function auth_login_submit(array $params): void
{
    Csrf::verifyOrFail();

    if (LoginThrottle::isLocked()) {
        $minutes = (int)ceil(LoginThrottle::remainingSeconds() / 60);
        Flash::error("Trop de tentatives échouées. Réessayez dans environ $minutes minute(s).");
        View::render('auth/login', ['pageTitle' => 'Connexion']);
        return;
    }

    $email = post_str('email', '');
    $password = (string)($_POST['password'] ?? '');

    if (Auth::attempt((string)$email, $password)) {
        LoginThrottle::recordSuccess();
        if (post_bool('remember')) {
            RememberMe::remember((string)getenv('ADMIN_EMAIL'));
        }
        redirect('/');
    }

    LoginThrottle::recordFailure();
    Flash::error('Identifiants incorrects.');
    View::render('auth/login', ['pageTitle' => 'Connexion', 'old' => ['email' => $email]]);
}

function auth_logout(array $params): void
{
    RememberMe::forget();
    Auth::logout();
    redirect('/login');
}

function auth_forgot_password_show(array $params): void
{
    if (Auth::check()) {
        redirect('/');
    }
    View::render('auth/forgot_password', ['pageTitle' => 'Mot de passe oublié']);
}

/**
 * Ne révèle jamais si l'adresse saisie correspond à un compte : le message affiché est
 * toujours le même, que l'email envoyé ait réellement eu lieu ou non. Seule une adresse qui
 * correspond exactement (insensible à la casse) à ADMIN_EMAIL déclenche un envoi.
 */
function auth_forgot_password_submit(array $params): void
{
    Csrf::verifyOrFail();

    if (LoginThrottle::isLocked()) {
        $minutes = (int)ceil(LoginThrottle::remainingSeconds() / 60);
        Flash::error("Trop de tentatives. Réessayez dans environ $minutes minute(s).");
        redirect('/mot-de-passe-oublie');
    }

    $email = trim((string)post_str('email', ''));
    $adminEmail = (string)getenv('ADMIN_EMAIL');

    if ($email !== '' && $adminEmail !== '' && hash_equals(strtolower($adminEmail), strtolower($email))) {
        $token = PasswordReset::create();
        $scheme = request_is_https() ? 'https' : 'http';
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        $link = $scheme . '://' . $host . base_path() . '/reinitialiser-mot-de-passe?token=' . urlencode($token);

        $appName = APP_NAME;
        Mailer::send($adminEmail, "Réinitialisation de votre mot de passe — $appName", <<<TXT
Une demande de réinitialisation de mot de passe a été effectuée pour votre compte
$appName.

Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :
$link

Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet email : votre
mot de passe actuel reste inchangé.
TXT
        );
    }

    LoginThrottle::recordFailure();
    View::render('auth/forgot_password', ['pageTitle' => 'Mot de passe oublié', 'sent' => true]);
}

function auth_reset_password_show(array $params): void
{
    $token = (string)($_GET['token'] ?? '');
    if ($token === '' || !PasswordReset::isValid($token)) {
        Flash::error('Ce lien de réinitialisation est invalide ou a expiré.');
        redirect('/mot-de-passe-oublie');
    }
    View::render('auth/reset_password', ['pageTitle' => 'Nouveau mot de passe', 'token' => $token]);
}

function auth_reset_password_submit(array $params): void
{
    Csrf::verifyOrFail();

    $token = (string)($_POST['token'] ?? '');
    if ($token === '' || !PasswordReset::isValid($token)) {
        Flash::error('Ce lien de réinitialisation est invalide ou a expiré.');
        redirect('/mot-de-passe-oublie');
    }

    $new = (string)($_POST['nouveau_mot_de_passe'] ?? '');
    $confirm = (string)($_POST['confirmation_mot_de_passe'] ?? '');

    if (strlen($new) < 8) {
        Flash::error('Le nouveau mot de passe doit contenir au moins 8 caractères.');
        redirect('/reinitialiser-mot-de-passe?token=' . urlencode($token));
    }
    if ($new !== $confirm) {
        Flash::error('La confirmation ne correspond pas au nouveau mot de passe.');
        redirect('/reinitialiser-mot-de-passe?token=' . urlencode($token));
    }

    PasswordReset::consume($token);
    write_env_value('ADMIN_PASSWORD_HASH', password_hash($new, PASSWORD_DEFAULT));
    RememberMe::forgetAll();

    Flash::success('Mot de passe mis à jour, vous pouvez vous connecter.');
    redirect('/login');
}
