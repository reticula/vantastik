<?php

function auth_login_show(array $params): void
{
    if (Auth::check()) {
        redirect('/');
    }
    View::render('auth/login', ['pageTitle' => __('Connexion')]);
}

function auth_login_submit(array $params): void
{
    Csrf::verifyOrFail();

    if (LoginThrottle::isLocked()) {
        $minutes = (int)ceil(LoginThrottle::remainingSeconds() / 60);
        Flash::error(_nf('Trop de tentatives échouées. Réessayez dans environ %d minute.', 'Trop de tentatives échouées. Réessayez dans environ %d minutes.', $minutes));
        View::render('auth/login', ['pageTitle' => __('Connexion')]);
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
    Flash::error(__('Identifiants incorrects.'));
    View::render('auth/login', ['pageTitle' => __('Connexion'), 'old' => ['email' => $email]]);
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
    View::render('auth/forgot_password', ['pageTitle' => __('Mot de passe oublié')]);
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
        Flash::error(_nf('Trop de tentatives. Réessayez dans environ %d minute.', 'Trop de tentatives. Réessayez dans environ %d minutes.', $minutes));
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
        $body = __f('Une demande de réinitialisation de mot de passe a été effectuée pour votre compte %s.', $appName)
            . "\n\n" . __('Pour choisir un nouveau mot de passe, ouvrez ce lien (valable 1 heure) :')
            . "\n" . $link
            . "\n\n" . __('Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet email : votre mot de passe actuel reste inchangé.');
        Mailer::send($adminEmail, __f('Réinitialisation de votre mot de passe — %s', $appName), $body);
    }

    LoginThrottle::recordFailure();
    View::render('auth/forgot_password', ['pageTitle' => __('Mot de passe oublié'), 'sent' => true]);
}

function auth_reset_password_show(array $params): void
{
    $token = (string)($_GET['token'] ?? '');
    if ($token === '' || !PasswordReset::isValid($token)) {
        Flash::error(__('Ce lien de réinitialisation est invalide ou a expiré.'));
        redirect('/mot-de-passe-oublie');
    }
    View::render('auth/reset_password', ['pageTitle' => __('Nouveau mot de passe'), 'token' => $token]);
}

function auth_reset_password_submit(array $params): void
{
    Csrf::verifyOrFail();

    $token = (string)($_POST['token'] ?? '');
    if ($token === '' || !PasswordReset::isValid($token)) {
        Flash::error(__('Ce lien de réinitialisation est invalide ou a expiré.'));
        redirect('/mot-de-passe-oublie');
    }

    $new = (string)($_POST['nouveau_mot_de_passe'] ?? '');
    $confirm = (string)($_POST['confirmation_mot_de_passe'] ?? '');

    if (strlen($new) < 8) {
        Flash::error(__('Le nouveau mot de passe doit contenir au moins 8 caractères.'));
        redirect('/reinitialiser-mot-de-passe?token=' . urlencode($token));
    }
    if ($new !== $confirm) {
        Flash::error(__('La confirmation ne correspond pas au nouveau mot de passe.'));
        redirect('/reinitialiser-mot-de-passe?token=' . urlencode($token));
    }

    PasswordReset::consume($token);
    write_env_value('ADMIN_PASSWORD_HASH', password_hash($new, PASSWORD_DEFAULT));
    RememberMe::forgetAll();
    security_alert(__('Mot de passe modifié'), __f('Le mot de passe du compte %s vient d\'être modifié.', APP_NAME));

    Flash::success(__('Mot de passe mis à jour, vous pouvez vous connecter.'));
    redirect('/login');
}
