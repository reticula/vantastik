<?php

const LISTE_TYPES = [
    'priorite' => 'Priorités des tâches',
    'statut_tache' => 'Statuts des tâches / phases',
    'statut_piece' => 'Statuts des pièces & coûts',
    'statut_livraison' => 'Statuts des livraisons',
];

function settings_index(array $params): void
{
    $pdo = db();

    $categories = $pdo->query("SELECT c.*, COUNT(p.id) AS nb_pieces
        FROM categories c LEFT JOIN pieces p ON p.categorie_id = c.id
        GROUP BY c.id ORDER BY c.ordre, c.nom")->fetchAll();

    $listesParType = [];
    foreach (array_keys(LISTE_TYPES) as $type) {
        $stmt = $pdo->prepare('SELECT * FROM listes_valeurs WHERE type = ? ORDER BY ordre, valeur');
        $stmt->execute([$type]);
        $listesParType[$type] = $stmt->fetchAll();
    }

    View::render('parametres/index', [
        'pageTitle' => __('Paramètres'),
        'categories' => $categories,
        'listeTypes' => LISTE_TYPES,
        'listesParType' => $listesParType,
        'demoDataExists' => demo_vehicule_exists($pdo),
        'demoDataCounts' => demo_vehicule_counts($pdo),
        'demoDataId' => demo_vehicule_id($pdo),
        'demoDataCreeLe' => demo_vehicule_cree_le($pdo),
        'demoDataPrevus' => demo_volumes_prevus($pdo),
        'adminEmail' => (string)getenv('ADMIN_EMAIL'),
        'themeColors' => theme_colors(),
        'updateInfo' => update_available(),
        'githubCheck' => update_github_check(false),
        'changelog' => parse_changelog(),
    ]);
}

function demo_data_load_action(array $params): void
{
    Csrf::verifyOrFail();
    try {
        $stats = load_demo_data(db());
        Flash::success(__f(
            'Van d\'exemple chargé : %d tâches, %d pièces, %d livraisons, %d phases.',
            $stats['tasks'],
            $stats['pieces'],
            $stats['livraisons'],
            $stats['phases']
        ));
    } catch (Throwable $e) {
        Flash::error($e->getMessage());
    }

    $retour = demo_data_retour_path();
    // Depuis l'onboarding, charger le van d'exemple donne immédiatement un véhicule à explorer :
    // direction le tableau de bord plutôt que de renvoyer vers le formulaire de création.
    if (str_starts_with($retour, '/vehicule/nouveau')) {
        $retour = '/';
    }
    redirect($retour);
}

function demo_data_clear_action(array $params): void
{
    Csrf::verifyOrFail();
    clear_demo_data(db());
    Flash::success(__('Le van d\'exemple et tout son chantier ont été supprimés.'));
    redirect(demo_data_retour_path());
}

/** Remet le van d'exemple dans son état d'origine (suppression puis rechargement), sans changer le véhicule actif. */
function demo_data_reload_action(array $params): void
{
    Csrf::verifyOrFail();
    $pdo = db();
    $ancienId = demo_vehicule_id($pdo);
    $actifAvant = $_SESSION['vehicule_id'] ?? null;
    try {
        clear_demo_data($pdo);
        load_demo_data($pdo);
        // Le chargement active Bertha : on ne bascule que si l'utilisateur était déjà dessus.
        if ($actifAvant !== null && $actifAvant != $ancienId) {
            $_SESSION['vehicule_id'] = $actifAvant;
        }
        Flash::success(__('Le van d\'exemple a été rechargé dans son état d\'origine.'));
    } catch (Throwable $e) {
        Flash::error($e->getMessage());
    }
    redirect('/parametres#donnees');
}

/** Autorise uniquement les pages qui proposent réellement l'action, pour éviter une redirection ouverte. */
function demo_data_retour_path(): string
{
    $retour = post_str('retour', '/parametres');
    $retour = in_array($retour, [
        '/parametres', '/', '/vehicule/nouveau?onboarding=1', '/vehicule/nouveau?onboarding=1#slide-2',
    ], true) ? $retour : '/parametres';
    return $retour === '/parametres' ? '/parametres#donnees' : $retour;
}

function categorie_create(array $params): void
{
    Csrf::verifyOrFail();
    $nom = post_str('nom');
    if (!$nom) {
        Flash::error(__('Le nom de la catégorie est obligatoire.'));
        redirect('/parametres#categories');
    }
    try {
        // Pas de champ "ordre" dans le formulaire : le glisser-déposer suffit à réordonner,
        // donc une nouvelle catégorie s'ajoute simplement en dernière position.
        $ordre = (int)db()->query('SELECT COALESCE(MAX(ordre), -1) + 1 FROM categories')->fetchColumn();
        $utilisees = db()->query('SELECT couleur FROM categories WHERE couleur IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
        $couleur = couleur_hex_valide(post_str('couleur')) ?? categorie_couleur_suivante($nom, $utilisees);
        db()->prepare('INSERT INTO categories (nom, ordre, couleur) VALUES (?, ?, ?)')
            ->execute([$nom, $ordre, $couleur]);
        Flash::success(__('Catégorie ajoutée.'));
    } catch (PDOException $e) {
        Flash::error(__('Cette catégorie existe déjà.'));
    }
    redirect('/parametres#categories');
}

/** Enregistre d'un coup toutes les catégories et listes de valeurs modifiées de l'onglet « Catégories et listes ». */
function parametres_listes_save(array $params): void
{
    Csrf::verifyOrFail();
    $cats = (array)($_POST['cat'] ?? []);
    $listes = (array)($_POST['liste'] ?? []);
    $pdo = db();

    foreach ($cats as $row) {
        if (trim((string)($row['nom'] ?? '')) === '') {
            Flash::error(__('Le nom de la catégorie est obligatoire.'));
            redirect('/parametres#categories');
        }
    }
    foreach ($listes as $row) {
        if (trim((string)($row['valeur'] ?? '')) === '') {
            Flash::error(__('La valeur est obligatoire.'));
            redirect('/parametres#categories');
        }
    }

    try {
        $pdo->beginTransaction();
        // "ordre" n'est pas concerné (voir categorie_reorder / liste_valeur_reorder). Couleur
        // invalide ou absente d'une catégorie : on garde celle déjà enregistrée.
        $upCat = $pdo->prepare('UPDATE categories SET nom = ?, couleur = COALESCE(?, couleur) WHERE id = ?');
        foreach ($cats as $id => $row) {
            $upCat->execute([trim((string)$row['nom']), couleur_hex_valide((string)($row['couleur'] ?? '')), (int)$id]);
        }
        $upListe = $pdo->prepare('UPDATE listes_valeurs SET valeur = ?, couleur = ? WHERE id = ?');
        foreach ($listes as $id => $row) {
            $upListe->execute([trim((string)$row['valeur']), couleur_hex_valide((string)($row['couleur'] ?? '')) ?? '#64748b', (int)$id]);
        }
        $pdo->commit();
        Flash::success(__('Modifications enregistrées.'));
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        Flash::error(__('Enregistrement impossible : un nom ou une valeur existe déjà (aucune modification n\'a été appliquée).'));
    }
    redirect('/parametres#categories');
}

function categorie_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $nom = post_str('nom');
    if (!$nom) {
        Flash::error(__('Le nom de la catégorie est obligatoire.'));
        redirect('/parametres#categories');
    }
    try {
        // "ordre" n'est plus dans le formulaire (voir categorie_reorder pour le glisser-déposer) :
        // ne pas l'écraser ici.
        // Couleur invalide ou absente : on garde celle déjà enregistrée plutôt que de l'effacer.
        db()->prepare('UPDATE categories SET nom = ?, couleur = COALESCE(?, couleur) WHERE id = ?')
            ->execute([$nom, couleur_hex_valide(post_str('couleur')), $id]);
        Flash::success(__('Catégorie mise à jour.'));
    } catch (PDOException $e) {
        Flash::error(__('Cette catégorie existe déjà.'));
    }
    redirect('/parametres#categories');
}

function categorie_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    try {
        $deleted = db()->prepare('DELETE FROM categories WHERE id = ?');
        $deleted->execute([$id]);
        if ($deleted->rowCount() > 0) {
            Flash::success(__('Catégorie supprimée.'));
        } else {
            Flash::error(__('Cette catégorie n\'existe plus (déjà supprimée ?) — la page va se rafraîchir.'));
        }
    } catch (PDOException $e) {
        // Seules les pièces bloquent réellement la suppression (FK sans ON DELETE) : les tâches
        // qui référencent cette catégorie sont simplement détachées (ON DELETE SET NULL), donc
        // on ne les mentionne pas ici pour ne pas induire en erreur sur la vraie cause du blocage.
        $stmt = db()->prepare('SELECT COUNT(*) FROM pieces WHERE categorie_id = ?');
        $stmt->execute([$id]);
        $nb = (int)$stmt->fetchColumn();
        Flash::error(_nf(
            'Impossible de supprimer cette catégorie : %d pièce encore classée dedans. Change leur catégorie (ou supprime ces pièces) avant de réessayer.',
            'Impossible de supprimer cette catégorie : %d pièces encore classées dedans. Change leur catégorie (ou supprime ces pièces) avant de réessayer.',
            $nb
        ));
    }
    redirect('/parametres#categories');
}

/** Persiste l'ordre après un glisser-déposer (liste d'ids dans le nouvel ordre). */
function categorie_reorder(array $params): void
{
    Csrf::verifyOrFail();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $stmt = db()->prepare('UPDATE categories SET ordre = ? WHERE id = ?');
    foreach ($ids as $index => $id) {
        $stmt->execute([$index, $id]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
}

function liste_valeur_create(array $params): void
{
    Csrf::verifyOrFail();
    $type = post_str('type', '');
    $valeur = post_str('valeur');
    if (!array_key_exists($type, LISTE_TYPES) || !$valeur) {
        Flash::error(__('Type ou valeur invalide.'));
        redirect('/parametres#categories');
    }
    try {
        // Pas de champ "ordre" dans le formulaire : le glisser-déposer suffit à réordonner,
        // donc une nouvelle valeur s'ajoute simplement en dernière position (au sein de son type).
        $ordreStmt = db()->prepare('SELECT COALESCE(MAX(ordre), -1) + 1 FROM listes_valeurs WHERE type = ?');
        $ordreStmt->execute([$type]);
        $ordre = (int)$ordreStmt->fetchColumn();
        db()->prepare('INSERT INTO listes_valeurs (type, valeur, couleur, ordre) VALUES (?, ?, ?, ?)')
            ->execute([$type, $valeur, post_str('couleur', '#64748b'), $ordre]);
        Flash::success(__('Valeur ajoutée.'));
    } catch (PDOException $e) {
        Flash::error(__('Cette valeur existe déjà pour ce type.'));
    }
    redirect('/parametres#categories');
}

function liste_valeur_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $valeur = post_str('valeur');
    if (!$valeur) {
        Flash::error(__('La valeur est obligatoire.'));
        redirect('/parametres#categories');
    }
    try {
        // "ordre" n'est plus dans le formulaire (voir liste_valeur_reorder pour le glisser-déposer) :
        // ne pas l'écraser ici.
        db()->prepare('UPDATE listes_valeurs SET valeur = ?, couleur = ? WHERE id = ?')
            ->execute([$valeur, post_str('couleur', '#64748b'), $id]);
        Flash::success(__('Valeur mise à jour.'));
    } catch (PDOException $e) {
        Flash::error(__('Cette valeur existe déjà pour ce type.'));
    }
    redirect('/parametres#categories');
}

function liste_valeur_delete(array $params): void
{
    Csrf::verifyOrFail();
    db()->prepare('DELETE FROM listes_valeurs WHERE id = ?')->execute([(int)$params['id']]);
    Flash::success(__('Valeur supprimée.'));
    redirect('/parametres#categories');
}

/** Persiste l'ordre après un glisser-déposer (liste d'ids dans le nouvel ordre, un seul type à la fois). */
function liste_valeur_reorder(array $params): void
{
    Csrf::verifyOrFail();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $stmt = db()->prepare('UPDATE listes_valeurs SET ordre = ? WHERE id = ?');
    foreach ($ids as $index => $id) {
        $stmt->execute([$index, $id]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
}

/** Langue, unités de mesure, format de l'heure et de la date (réglages stockés dans .env, voir I18n). */
function regional_update(array $params): void
{
    Csrf::verifyOrFail();

    $langue = post_str('langue', '');
    $unites = post_str('unites', '');
    $heure = post_str('heure', '');
    $date = post_str('date', '');
    if (!isset(I18n::LANGS[$langue]) || !in_array($unites, I18n::UNIT_SYSTEMS, true)
        || !in_array($heure, I18n::TIME_FORMATS, true) || !isset(I18n::DATE_FORMATS[$date])) {
        Flash::error(__('Réglage invalide.'));
        redirect('/parametres#personnalisation');
    }

    write_env_value('APP_LANG', $langue);
    write_env_value('APP_UNITS', $unites);
    write_env_value('APP_TIME_FORMAT', $heure);
    write_env_value('APP_DATE_FORMAT', $date);

    // write_env_value() met aussi à jour getenv() : le message sort déjà dans la nouvelle langue.
    Flash::success(__('Langue et formats enregistrés.'));
    redirect('/parametres#personnalisation');
}

function personnalisation_update(array $params): void
{
    Csrf::verifyOrFail();

    $primary = post_str('couleur_primaire', '');
    $bg = post_str('couleur_fond', '');
    $darkPrimary = post_str('couleur_primaire_dark', '');
    $darkBg = post_str('couleur_fond_dark', '');
    $isHex = fn($v) => preg_match('/^#[0-9a-fA-F]{6}$/', (string)$v);
    if (!$isHex($primary) || !$isHex($bg) || !$isHex($darkPrimary) || !$isHex($darkBg)) {
        Flash::error(__('Couleur invalide.'));
        redirect('/parametres#personnalisation');
    }

    write_env_value('THEME_PRIMARY', $primary);
    write_env_value('THEME_BG', $bg);
    // Couleur sombre égale à celle que la règle déduirait de la couleur principale : on n'enregistre rien (valeur vide),
    // elle continuera de suivre la couleur principale ; sinon c'est un choix manuel, conservé tel quel.
    write_env_value('THEME_DARK_PRIMARY', strcasecmp($darkPrimary, hex_dark_variant($primary)) === 0 ? '' : $darkPrimary);
    write_env_value('THEME_DARK_BG', $darkBg);

    Flash::success(__('Couleurs mises à jour.'));
    redirect('/parametres#personnalisation');
}

function personnalisation_reset(array $params): void
{
    Csrf::verifyOrFail();

    write_env_value('THEME_PRIMARY', THEME_DEFAULTS['primary']);
    write_env_value('THEME_BG', THEME_DEFAULTS['bg']);
    write_env_value('THEME_DARK_PRIMARY', '');
    write_env_value('THEME_DARK_BG', THEME_DEFAULTS['dark_bg']);

    Flash::success(__('Couleurs réinitialisées.'));
    redirect('/parametres#personnalisation');
}

/** Envoie une archive de mise à jour à la racine du site (si aucune n'y est déjà présente). */
function maj_uploader(array $params): void
{
    Csrf::verifyOrFail();
    $file = $_FILES['zip'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        Flash::error(__('Choisissez un fichier .zip à envoyer.'));
        redirect('/parametres#maj');
    }
    if ($file['size'] > 50 * 1024 * 1024) {
        Flash::error(__('Fichier trop volumineux (50 Mo maximum).'));
        redirect('/parametres#maj');
    }
    if (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'zip') {
        Flash::error(__('Le fichier envoyé doit être une archive .zip.'));
        redirect('/parametres#maj');
    }

    $filename = basename($file['name']);
    // Nom de fichier neutre, jamais celui envoyé tel quel : évite qu'un nom fantaisiste
    // (ex. contenant des espaces ou des caractères spéciaux) ne perturbe le glob de recherche.
    $dest = project_root() . '/maj-' . date('YmdHis') . '.zip';
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        Flash::error(__('Échec de l\'envoi du fichier.'));
        redirect('/parametres#maj');
    }

    $version = zip_peek_version($dest);
    if (!$version) {
        @unlink($dest);
        Flash::error(__f('« %s » ne ressemble pas à une archive de mise à jour valide (version introuvable dans src/helpers.php).', $filename));
        redirect('/parametres#maj');
    }
    if (version_compare($version, APP_VERSION, '<=') === true) {
        @unlink($dest);
        Flash::error(__f('« %1$s » (v%2$s) n\'est pas plus récente que la version déjà installée (v%3$s).', $filename, $version, APP_VERSION));
        redirect('/parametres#maj');
    }

    Flash::success(__f('Archive v%s envoyée. Vérifiez le changelog ci-dessous puis cliquez sur « Mettre à jour ».', $version));
    redirect('/parametres#maj');
}

/** Relance la vérification d'une nouvelle version sur GitHub sans attendre l'expiration du cache. */
function maj_verifier(array $params): void
{
    Csrf::verifyOrFail();
    update_github_check(true);
    redirect('/parametres#maj');
}

/** Supprime l'archive de mise à jour envoyée mais pas encore appliquée. */
function maj_supprimer(array $params): void
{
    Csrf::verifyOrFail();
    $info = update_available();
    if (!$info) {
        Flash::error(__('Aucune mise à jour valide disponible à la racine du site.'));
        redirect('/parametres#maj');
    }
    // update_available() ne renvoie qu'un .zip situé à la racine du site (voir update_zip_path()).
    if (!@unlink($info['path'])) {
        Flash::error(__('Impossible de supprimer l\'archive de mise à jour.'));
        redirect('/parametres#maj');
    }
    Flash::success(__f('Archive v%s supprimée.', $info['version']));
    redirect('/parametres#maj');
}

/** Applique la mise à jour trouvée à la racine du site. */
function maj_appliquer(array $params): void
{
    Csrf::verifyOrFail();
    $info = update_available();
    if (!$info) {
        Flash::error(__('Aucune mise à jour valide disponible à la racine du site.'));
        redirect('/parametres#maj');
    }

    try {
        apply_update($info['path']);
    } catch (Throwable $e) {
        Flash::error(__f('Échec de la mise à jour : %s', $e->getMessage()));
        redirect('/parametres#maj');
    }

    // Données d'exemple seulement : synthétiques, régénérées sans perte (jamais les données réelles).
    update_post_apply();

    Flash::success(__f('Mise à jour v%s appliquée avec succès.', $info['version']));
    redirect('/parametres#maj');
}

/** Télécharge sur GitHub la version publiée la plus récente, puis l'installe (même chemin que l'installation automatique). */
function maj_installer(array $params): void
{
    Csrf::verifyOrFail();
    $res = update_github_check(true);
    if (empty($res['ok']) || empty($res['plus_recent'])) {
        Flash::error(__('Aucune version plus récente n\'est publiée sur GitHub.'));
        redirect('/parametres#maj');
    }
    $r = update_github_install($res['release']);
    if ($r['ok']) {
        Flash::success(__f('Mise à jour v%s installée avec succès.', $res['release']['version']));
    } else {
        Flash::error(__f('Échec de la mise à jour : %s', $r['erreur']));
    }
    redirect('/parametres#maj');
}

function admin_password_update(array $params): void
{
    Csrf::verifyOrFail();

    $current = (string)($_POST['mot_de_passe_actuel'] ?? '');
    $new = (string)($_POST['nouveau_mot_de_passe'] ?? '');
    $confirm = (string)($_POST['confirmation_mot_de_passe'] ?? '');

    if (!password_verify($current, (string)getenv('ADMIN_PASSWORD_HASH'))) {
        Flash::error(__('Mot de passe actuel incorrect.'));
        redirect('/parametres#securite');
    }
    if (strlen($new) < 8) {
        Flash::error(__('Le nouveau mot de passe doit contenir au moins 8 caractères.'));
        redirect('/parametres#securite');
    }
    if ($new !== $confirm) {
        Flash::error(__('La confirmation ne correspond pas au nouveau mot de passe.'));
        redirect('/parametres#securite');
    }

    write_env_value('ADMIN_PASSWORD_HASH', password_hash($new, PASSWORD_DEFAULT));
    security_alert(__('Mot de passe modifié'), __f('Le mot de passe du compte %s vient d\'être modifié.', APP_NAME));

    Flash::success(__('Mot de passe mis à jour.'));
    redirect('/parametres#securite');
}

function admin_email_update(array $params): void
{
    Csrf::verifyOrFail();

    $current = (string)($_POST['mot_de_passe_actuel_email'] ?? '');
    $newEmail = trim((string)($_POST['nouvel_email'] ?? ''));

    if (!password_verify($current, (string)getenv('ADMIN_PASSWORD_HASH'))) {
        Flash::error(__('Mot de passe incorrect.'));
        redirect('/parametres#securite');
    }
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        Flash::error(__('Adresse e-mail invalide.'));
        redirect('/parametres#securite');
    }
    if (strtolower($newEmail) === strtolower((string)getenv('ADMIN_EMAIL'))) {
        Flash::error(__('Cette adresse est déjà celle du compte.'));
        redirect('/parametres#securite');
    }

    // Pas de serveur mail (détecté à l'installation) : impossible d'envoyer un code, on applique
    // directement — le mot de passe actuel, déjà vérifié, reste alors la seule protection.
    if (!Mailer::isAvailable()) {
        write_env_value('ADMIN_EMAIL', $newEmail);
        $_SESSION['auth_user'] = $newEmail;
        Flash::success(__('Adresse e-mail mise à jour.'));
        redirect('/parametres#securite');
    }

    // Le changement n'est appliqué qu'après saisie du code envoyé à la NOUVELLE adresse : prouve
    // qu'elle existe et appartient bien à l'utilisateur (pas de faute de frappe, pas de détournement).
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $body = __f('Code de validation pour utiliser cette adresse comme compte %s :', APP_NAME)
        . "\n\n" . $code
        . "\n\n" . __('Ce code est valable 15 minutes. Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail.');
    if (!Mailer::send($newEmail, __f('Code de validation — %s', APP_NAME), $body)) {
        Flash::error(__('Le code de validation n\'a pas pu être envoyé à cette adresse. Vérifiez qu\'elle est correcte et que l\'envoi d\'e-mails fonctionne sur ce serveur.'));
        redirect('/parametres#securite');
    }

    $_SESSION['email_change'] = [
        'email' => $newEmail,
        'hash' => hash('sha256', $code),
        'expires' => time() + 900,
        'attempts' => 0,
    ];
    Flash::success(__f('Un code de validation a été envoyé à %s.', $newEmail));
    redirect('/parametres#securite');
}

function admin_email_confirm(array $params): void
{
    Csrf::verifyOrFail();

    $pending = $_SESSION['email_change'] ?? null;
    if (!$pending || $pending['expires'] < time()) {
        unset($_SESSION['email_change']);
        Flash::error(__('Le code a expiré. Recommencez le changement d\'adresse.'));
        redirect('/parametres#securite');
    }

    $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? ''));
    if (!hash_equals($pending['hash'], hash('sha256', $code))) {
        $_SESSION['email_change']['attempts']++;
        if ($_SESSION['email_change']['attempts'] >= 5) {
            unset($_SESSION['email_change']);
            Flash::error(__('Trop de codes erronés. Recommencez le changement d\'adresse.'));
        } else {
            Flash::error(__('Code incorrect.'));
        }
        redirect('/parametres#securite');
    }

    $oldEmail = (string)getenv('ADMIN_EMAIL');
    $newEmail = $pending['email'];
    write_env_value('ADMIN_EMAIL', $newEmail);
    $_SESSION['auth_user'] = $newEmail;
    unset($_SESSION['email_change']);

    // Alerte sur l'ancienne adresse : permet de repérer un changement non voulu.
    if ($oldEmail !== '') {
        Mailer::send($oldEmail, __f('Adresse e-mail modifiée — %s', APP_NAME),
            __f('L\'adresse e-mail du compte %s a été remplacée par %s.', APP_NAME, $newEmail)
            . "\n\n" . __('Si vous n\'êtes pas à l\'origine de ce changement, réinitialisez votre mot de passe immédiatement.'));
    }

    Flash::success(__('Adresse e-mail mise à jour.'));
    redirect('/parametres#securite');
}

function admin_email_cancel(array $params): void
{
    Csrf::verifyOrFail();
    unset($_SESSION['email_change']);
    redirect('/parametres#securite');
}

/** Prévient l'adresse du compte qu'un changement sensible vient d'avoir lieu (aucune action requise). */
function security_alert(string $sujet, string $message): void
{
    $to = (string)getenv('ADMIN_EMAIL');
    if ($to === '' || !Mailer::isAvailable()) {
        return;
    }
    Mailer::send($to, $sujet . ' — ' . APP_NAME, $message
        . "\n\n" . __('Si vous n\'êtes pas à l\'origine de ce changement, réinitialisez votre mot de passe immédiatement via « Mot de passe oublié ».'));
}

/** Réécrit une variable dans le fichier .env (la crée si absente). */
function write_env_value(string $key, string $value): void
{
    $envPath = dirname(__DIR__, 2) . '/.env';
    $lines = is_file($envPath) ? file($envPath, FILE_IGNORE_NEW_LINES) : [];

    $found = false;
    foreach ($lines as $i => $line) {
        if (str_starts_with($line, "$key=")) {
            $lines[$i] = "$key=$value";
            $found = true;
            break;
        }
    }
    if (!$found) {
        $lines[] = "$key=$value";
    }

    file_put_contents($envPath, implode("\n", $lines) . "\n");
    putenv("$key=$value");
}
