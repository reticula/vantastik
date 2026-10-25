<?php

/**
 * Installateur web autonome : ne dépend pas de bootstrap.php (qui suppose une base déjà
 * configurée). Vérifie les prérequis, teste/crée la base, exécute le schéma, crée le compte
 * admin et écrit .env. Se verrouille tout seul dès que .env contient une installation valide —
 * pour relancer l'installateur sur un site déjà en place, il faut supprimer .env manuellement
 * (aucun contournement par URL, pour ne pas laisser n'importe qui réinitialiser le site).
 */

require_once __DIR__ . '/src/helpers.php';
require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Mailer.php';

// Langue de l'installateur : ?lang= (ou champ caché du formulaire), sinon l'en-tête Accept-Language du
// navigateur (anglais s'il commence par « en », français sinon). Elle s'applique à cette requête
// (I18N_OVERRIDE) et est écrite dans .env (APP_LANG) pour que l'application démarre dans la même langue.
$installLang = (string)($_POST['lang'] ?? $_GET['lang'] ?? '');
if (!isset(I18n::LANGS[$installLang])) {
    $installLang = str_starts_with(strtolower(trim((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''))), 'en') ? 'en' : 'fr';
}
$GLOBALS['I18N_OVERRIDE']['lang'] = $installLang;

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => request_is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

$root = __DIR__;
$envPath = $root . '/.env';

/** Relit les paires clé=valeur d'un fichier .env existant (même format que config/env.php). */
function install_read_env(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $values = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim($value);
    }
    return $values;
}

$existingEnv = install_read_env($envPath);
$alreadyInstalled = !empty($existingEnv['DB_DATABASE']) && !empty($existingEnv['ADMIN_EMAIL']) && !empty($existingEnv['ADMIN_PASSWORD_HASH']);

if ($alreadyInstalled) {
    header('Location: /login');
    exit;
}

/** @return array<int, array{label:string, ok:bool, detail:string, critical:bool}> */
function install_check_requirements(string $root): array
{
    $checks = [];

    $phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
    $checks[] = ['label' => __('PHP 8.1 ou supérieur'), 'ok' => $phpOk, 'critical' => true,
        'detail' => __f('Version détectée : %s', PHP_VERSION)];

    foreach (['pdo_mysql' => 'PDO MySQL', 'mbstring' => 'mbstring'] as $ext => $label) {
        $ok = extension_loaded($ext);
        $checks[] = ['label' => __f('Extension %s', $label), 'ok' => $ok, 'critical' => true,
            'detail' => $ok ? __('Chargée.') : __f('Manquante — activez l\'extension %s dans la configuration PHP de l\'hébergeur.', $ext)];
    }

    $exifOk = extension_loaded('exif');
    $checks[] = ['label' => __('Extension exif (optionnelle)'), 'ok' => $exifOk, 'critical' => false,
        'detail' => $exifOk
            ? __('Chargée — la date de prise de vue des photos sera lue automatiquement.')
            : __('Absente — la date de prise de vue sera saisie manuellement pour les photos de la galerie.')];

    $zipOk = class_exists('ZipArchive');
    $checks[] = ['label' => __('Extension zip (optionnelle)'), 'ok' => $zipOk, 'critical' => false,
        'detail' => $zipOk
            ? __('Chargée — les mises à jour (Paramètres > Mise à jour) pourront être appliquées automatiquement.')
            : __('Absente — activez l\'extension zip pour pouvoir appliquer les mises à jour depuis Paramètres > Mise à jour.')];

    $gdOk = extension_loaded('gd');
    $checks[] = ['label' => __('Extension GD (optionnelle)'), 'ok' => $gdOk, 'critical' => false,
        'detail' => $gdOk
            ? __('Chargée — les photos de la galerie seront converties en WebP avec vignette automatique.')
            : __('Absente — activez l\'extension GD pour que les photos de la galerie soient converties en WebP et affichées via des vignettes.')];

    $mailOk = Mailer::detect();
    $checks[] = ['label' => __('Envoi d\'emails (optionnel)'), 'ok' => $mailOk, 'critical' => false,
        'detail' => $mailOk
            ? __('Disponible — le changement d\'adresse email sera validé par un code et des alertes de sécurité seront envoyées.')
            : __('Indisponible — le changement d\'adresse email se fera sans code de validation, et « Mot de passe oublié » ne pourra pas envoyer de lien. Aucune alerte de sécurité ne sera envoyée.')];

    $envWritable = is_file("$root/.env") ? is_writable("$root/.env") : is_writable($root);
    $checks[] = ['label' => __('Fichier .env inscriptible'), 'ok' => $envWritable, 'critical' => true,
        'detail' => $envWritable ? __('OK.') : __('Le dossier racine doit être inscriptible par le serveur web pour créer .env.')];

    foreach (['uploads/vehicules', 'uploads/galerie', 'uploads/galerie/thumbs'] as $dir) {
        $full = "$root/$dir";
        if (!is_dir($full)) {
            @mkdir($full, 0775, true);
        }
        if (is_dir($full)) {
            uploads_dir_protect($full);
        }
        $ok = is_dir($full) && is_writable($full);
        $checks[] = ['label' => __f('Dossier %s inscriptible', $dir), 'ok' => $ok, 'critical' => true,
            'detail' => $ok ? __('OK.') : __('Doit être inscriptible par le serveur web pour l\'upload de photos.')];
    }

    return $checks;
}

/** Tente de créer la base si absente (best-effort), puis retourne une connexion à celle-ci. */
function install_connect_database(string $host, string $port, string $dbName, string $user, string $pass, array &$errors): ?PDO
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
        $errors[] = __('Le nom de la base ne doit contenir que des lettres, chiffres et underscores.');
        return null;
    }

    try {
        $rootDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port);
        $pdoRoot = new PDO($rootDsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdoRoot->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        // Pas grave en soi : sur un hébergement mutualisé la base est souvent déjà créée par
        // l'hébergeur et l'utilisateur n'a pas le droit d'en créer une autre. On continue et on
        // tente une connexion directe ci-dessous ; si la base n'existe vraiment pas, ça échouera
        // là et le message d'erreur guidera vers la bonne solution.
    }

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (Throwable $e) {
        $errors[] = __f('Connexion à la base « %1$s » impossible : %2$s Sur un hébergement mutualisé, créez d\'abord la base et l\'utilisateur depuis le panneau de contrôle, avec ces mêmes identifiants.', h($dbName), h($e->getMessage()));
        return null;
    }
}

function install_run_schema(PDO $pdo, string $schemaPath): void
{
    // Retire d'abord les lignes 100% commentaire (préfixées par --) avant de découper sur les
    // points-virgules : certains commentaires en français contiennent eux-mêmes un ";", ce qui
    // casserait un découpage naïf sur le texte brut.
    $lines = file($schemaPath, FILE_IGNORE_NEW_LINES);
    $cleaned = array_filter($lines, fn($line) => !str_starts_with(ltrim($line), '--'));
    $sql = implode("\n", $cleaned);

    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

function install_write_env(string $envPath, array $values): void
{
    $lines = [];
    foreach ($values as $key => $value) {
        $lines[] = "$key=$value";
    }
    file_put_contents($envPath, implode("\n", $lines) . "\n");
    @chmod($envPath, 0640);
}

/** Valeur POST texte, coupée aux espaces. */
function post_str_install(string $key, string $default): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    return $value === '' ? $default : $value;
}

$errors = [];
$success = false;
$old = [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_database' => '',
    'db_username' => '',
    'admin_email' => '',
    'charger_demo' => true,
];

// Changement de langue depuis le sélecteur du formulaire : on réaffiche le formulaire (champs conservés,
// mots de passe exceptés) dans la nouvelle langue, sans lancer l'installation.
$changementLangue = $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['switch_lang']);
if ($changementLangue) {
    $old['db_host'] = post_str_install('db_host', '127.0.0.1');
    $old['db_port'] = post_str_install('db_port', '3306');
    $old['db_database'] = post_str_install('db_database', '');
    $old['db_username'] = post_str_install('db_username', '');
    $old['admin_email'] = post_str_install('admin_email', '');
    $old['charger_demo'] = !empty($_POST['charger_demo']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$changementLangue) {
    if (!Csrf::check()) {
        $errors[] = __('Session expirée, merci de recharger la page et réessayer.');
    }

    $old['db_host'] = post_str_install('db_host', '127.0.0.1');
    $old['db_port'] = post_str_install('db_port', '3306');
    $old['db_database'] = post_str_install('db_database', '');
    $old['db_username'] = post_str_install('db_username', '');
    $old['admin_email'] = post_str_install('admin_email', '');
    $old['charger_demo'] = !empty($_POST['charger_demo']);
    $dbPassword = (string)($_POST['db_password'] ?? '');
    $adminPassword = (string)($_POST['admin_password'] ?? '');
    $adminPasswordConfirm = (string)($_POST['admin_password_confirm'] ?? '');

    if (!$errors) {
        $requirements = install_check_requirements($root);
        foreach ($requirements as $check) {
            if ($check['critical'] && !$check['ok']) {
                $errors[] = __f('Prérequis non satisfait : %s', $check['label']);
            }
        }
    }

    if (!$old['db_database']) {
        $errors[] = __('Le nom de la base de données est obligatoire.');
    }
    if (!$old['db_username']) {
        $errors[] = __('L\'utilisateur de la base de données est obligatoire.');
    }
    if (!$old['admin_email'] || !filter_var($old['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = __('Adresse email administrateur invalide.');
    }
    if (strlen($adminPassword) < 8) {
        $errors[] = __('Le mot de passe administrateur doit contenir au moins 8 caractères.');
    }
    if ($adminPassword !== $adminPasswordConfirm) {
        $errors[] = __('La confirmation ne correspond pas au mot de passe administrateur.');
    }

    $pdo = null;
    if (!$errors) {
        $pdo = install_connect_database($old['db_host'], $old['db_port'], $old['db_database'], $old['db_username'], $dbPassword, $errors);
    }

    if (!$errors && $pdo) {
        try {
            install_run_schema($pdo, $root . '/database/schema.sql');
            // Valeurs par défaut des colonnes de statut dans la langue choisie (voir Vocab).
            Vocab::applyColumnDefaults($pdo, $installLang);

            install_write_env($envPath, [
                'DB_HOST' => $old['db_host'],
                'DB_PORT' => $old['db_port'],
                'DB_DATABASE' => $old['db_database'],
                'DB_USERNAME' => $old['db_username'],
                'DB_PASSWORD' => $dbPassword,
                'APP_ENV' => 'production',
                'APP_LANG' => $installLang,
                'ADMIN_EMAIL' => $old['admin_email'],
                'MAIL_ENABLED' => Mailer::detect() ? '1' : '0',
                'ADMIN_PASSWORD_HASH' => password_hash($adminPassword, PASSWORD_DEFAULT),
            ]);

            if ($old['charger_demo']) {
                require_once __DIR__ . '/src/DemoData.php';
                ensure_listes_valeurs_seeded($pdo);
                ensure_categories_seeded($pdo);
                if (!demo_vehicule_exists($pdo)) {
                    load_demo_data($pdo);
                }
            }

            $success = true;
        } catch (Throwable $e) {
            $errors[] = __f('Échec de l\'installation : %s', h($e->getMessage()));
        }
    }
}

$requirements = install_check_requirements($root);
$criticalFailure = false;
foreach ($requirements as $check) {
    if ($check['critical'] && !$check['ok']) {
        $criticalFailure = true;
    }
}

ob_start();
?><!doctype html>
<html lang="<?= h(I18n::htmlLang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(__f('Installation — %s', APP_NAME)) ?></title>
<link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
<link rel="stylesheet" href="/assets/style.css">
<script>window.I18N_DATA=<?= json_encode(I18n::jsConfig(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/assets/i18n.js"></script>
</head>
<body>
<div class="login-wrap">
    <div class="card install-card">
        <h1 class="login-brand"><?= app_logo('vertical') ?></h1>

        <?php if ($success): ?>
            <div class="install-success">
                <?= icon('check-circle', 'icon-success') ?>
                <h2><?= __h('Installation terminée') ?></h2>
                <p class="text-muted">
                    <?= __h('La base de données a été créée et le compte administrateur configuré.') ?>
                    <?= $old['charger_demo'] ? __h('Le van d\'exemple a été chargé pour découvrir l\'application.') : '' ?>
                </p>
            </div>
            <div class="form-actions" style="justify-content:center">
                <a href="/login" class="btn btn-primary"><?= __h('Se connecter') ?></a>
            </div>

        <?php else: ?>
            <div class="install-errors">
                <p><?= icon('x-circle') ?> <?= __h('Tant que cette page reste accessible, n\'importe qui la trouvant peut créer le compte administrateur. Terminez l\'installation tout de suite après avoir déployé les fichiers ; une fois faite, cette page se verrouille automatiquement.') ?></p>
            </div>
            <h3 class="mt-0"><?= __h('Vérification des prérequis') ?></h3>
            <ul class="install-checklist">
                <?php foreach ($requirements as $check): ?>
                    <li class="<?= $check['ok'] ? 'is-ok' : ($check['critical'] ? 'is-error' : 'is-warn') ?>">
                        <?= icon($check['ok'] ? 'check-circle' : 'x-circle') ?>
                        <div>
                            <strong><?= h($check['label']) ?></strong>
                            <div class="field-hint"><?= h($check['detail']) ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if ($criticalFailure): ?>
                <p class="text-danger">
                    <?= __h('Corrigez les points ci-dessus (marqués en rouge) puis rechargez cette page pour continuer.') ?>
                </p>
            <?php else: ?>
                <?php if ($errors): ?>
                    <div class="install-errors">
                        <?php foreach ($errors as $error): ?>
                            <p><?= icon('x-circle') ?> <?= h($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="/install.php" class="form-grid">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="switch_lang" value="">

                    <h3><?= __h('Langue') ?></h3>
                    <div class="field">
                        <label for="lang"><?= __h('Langue de l\'application et des données') ?></label>
                        <select id="lang" name="lang" onchange="this.form.elements.switch_lang.value='1'; this.form.submit();">
                            <?php foreach (I18n::LANGS as $code => $nomLangue): ?>
                                <option value="<?= h($code) ?>" <?= $code === $installLang ? 'selected' : '' ?>><?= h($nomLangue) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" name="switch_lang" value="1" class="btn"><?= __h('Appliquer') ?></button></noscript>
                        <p class="field-hint"><?= __h('Préselectionnée d\'après la langue de votre navigateur. Elle détermine la langue de l\'interface, des listes par défaut (statuts, priorités, catégories) et du van d\'exemple ; elle reste modifiable ensuite dans Paramètres.') ?></p>
                    </div>

                    <h3><?= __h('Base de données') ?></h3>
                    <div class="form-grid cols-2">
                        <div class="field">
                            <label for="db_host"><?= __h('Hôte') ?></label>
                            <input type="text" id="db_host" name="db_host" required value="<?= h($old['db_host']) ?>">
                        </div>
                        <div class="field">
                            <label for="db_port"><?= __h('Port') ?></label>
                            <input type="number" id="db_port" name="db_port" required value="<?= h($old['db_port']) ?>">
                        </div>
                        <div class="field span-2">
                            <label for="db_database"><?= __h('Nom de la base') ?></label>
                            <input type="text" id="db_database" name="db_database" required pattern="[A-Za-z0-9_]+"
                                   title="<?= __h('Lettres, chiffres et underscores uniquement') ?>" value="<?= h($old['db_database']) ?>">
                            <span class="field-hint"><?= __h('Créée automatiquement si le compte a le droit, sinon créez-la d\'abord depuis le panneau de votre hébergeur.') ?></span>
                        </div>
                        <div class="field">
                            <label for="db_username"><?= __h('Utilisateur') ?></label>
                            <input type="text" id="db_username" name="db_username" required value="<?= h($old['db_username']) ?>">
                        </div>
                        <div class="field">
                            <label for="db_password"><?= __h('Mot de passe') ?></label>
                            <div class="password-field">
                                <input type="password" id="db_password" name="db_password" autocomplete="new-password">
                                <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                            </div>
                        </div>
                    </div>

                    <h3><?= __h('Compte administrateur') ?></h3>
                    <div class="field">
                        <label for="admin_email"><?= __h('Email') ?></label>
                        <input type="email" id="admin_email" name="admin_email" required value="<?= h($old['admin_email']) ?>">
                    </div>
                    <div class="form-grid cols-2">
                        <div class="field">
                            <label for="nouveau_mot_de_passe"><?= __h('Mot de passe') ?></label>
                            <div class="password-field">
                                <input type="password" id="nouveau_mot_de_passe" name="admin_password" required minlength="8" autocomplete="new-password">
                                <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                            </div>
                            <?= password_strength_block('nouveau_mot_de_passe') ?>
                        </div>
                        <div class="field">
                            <label for="confirmation_mot_de_passe"><?= __h('Confirmation') ?></label>
                            <div class="password-field">
                                <input type="password" id="confirmation_mot_de_passe" name="admin_password_confirm" required minlength="8" autocomplete="new-password">
                                <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                            </div>
                        </div>
                    </div>

                    <h3><?= __h('Données de démonstration') ?></h3>
                    <label class="field-hint" style="display:flex;align-items:center;gap:.4rem">
                        <input type="checkbox" name="charger_demo" value="1" <?= $old['charger_demo'] ? 'checked' : '' ?>>
                        <?= __h('Charger un van d\'exemple pour découvrir l\'application (supprimable à tout moment depuis Paramètres)') ?>
                    </label>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" style="width:100%"><?= __h('Installer') ?></button>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<script>window.APP_BASE = <?= json_encode(base_path()) ?>;</script>
<script src="/assets/app.js"></script>
</body>
</html>
<?php echo rewrite_base_path(ob_get_clean());
