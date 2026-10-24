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
        'pageTitle' => 'Paramètres',
        'categories' => $categories,
        'listeTypes' => LISTE_TYPES,
        'listesParType' => $listesParType,
        'demoDataExists' => demo_vehicule_exists($pdo),
        'demoDataCounts' => demo_vehicule_counts($pdo),
        'adminEmail' => (string)getenv('ADMIN_EMAIL'),
        'themeColors' => theme_colors(),
        'updateInfo' => update_available(),
        'changelog' => parse_changelog(),
    ]);
}

function demo_data_load_action(array $params): void
{
    Csrf::verifyOrFail();
    try {
        $stats = load_demo_data(db());
        Flash::success(sprintf(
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
    Flash::success('Le van d\'exemple et tout son chantier ont été supprimés.');
    redirect(demo_data_retour_path());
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
        Flash::error('Le nom de la catégorie est obligatoire.');
        redirect('/parametres#categories');
    }
    try {
        // Pas de champ "ordre" dans le formulaire : le glisser-déposer suffit à réordonner,
        // donc une nouvelle catégorie s'ajoute simplement en dernière position.
        $ordre = (int)db()->query('SELECT COALESCE(MAX(ordre), -1) + 1 FROM categories')->fetchColumn();
        $utilisees = db()->query('SELECT couleur FROM categories WHERE couleur IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);
        $couleur = couleur_hex_valide(post_str('couleur')) ?? categorie_couleur_suivante($nom, $utilisees);
        db()->prepare('INSERT INTO categories (nom, ordre, notes, couleur) VALUES (?, ?, ?, ?)')
            ->execute([$nom, $ordre, post_str('notes'), $couleur]);
        Flash::success('Catégorie ajoutée.');
    } catch (PDOException $e) {
        Flash::error('Cette catégorie existe déjà.');
    }
    redirect('/parametres#categories');
}

function categorie_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $nom = post_str('nom');
    if (!$nom) {
        Flash::error('Le nom de la catégorie est obligatoire.');
        redirect('/parametres#categories');
    }
    try {
        // "ordre" n'est plus dans le formulaire (voir categorie_reorder pour le glisser-déposer) :
        // ne pas l'écraser ici.
        // Couleur invalide ou absente : on garde celle déjà enregistrée plutôt que de l'effacer.
        db()->prepare('UPDATE categories SET nom = ?, notes = ?, couleur = COALESCE(?, couleur) WHERE id = ?')
            ->execute([$nom, post_str('notes'), couleur_hex_valide(post_str('couleur')), $id]);
        Flash::success('Catégorie mise à jour.');
    } catch (PDOException $e) {
        Flash::error('Cette catégorie existe déjà.');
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
            Flash::success('Catégorie supprimée.');
        } else {
            Flash::error("Cette catégorie n'existe plus (déjà supprimée ?) — la page va se rafraîchir.");
        }
    } catch (PDOException $e) {
        // Seules les pièces bloquent réellement la suppression (FK sans ON DELETE) : les tâches
        // qui référencent cette catégorie sont simplement détachées (ON DELETE SET NULL), donc
        // on ne les mentionne pas ici pour ne pas induire en erreur sur la vraie cause du blocage.
        $stmt = db()->prepare('SELECT COUNT(*) FROM pieces WHERE categorie_id = ?');
        $stmt->execute([$id]);
        $nb = (int)$stmt->fetchColumn();
        Flash::error(sprintf(
            "Impossible de supprimer cette catégorie : %d pièce%s encore classée%s dedans. Change leur catégorie (ou supprime ces pièces) avant de réessayer.",
            $nb,
            $nb > 1 ? 's' : '',
            $nb > 1 ? 's' : ''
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
        Flash::error('Type ou valeur invalide.');
        redirect('/parametres#listes');
    }
    try {
        // Pas de champ "ordre" dans le formulaire : le glisser-déposer suffit à réordonner,
        // donc une nouvelle valeur s'ajoute simplement en dernière position (au sein de son type).
        $ordreStmt = db()->prepare('SELECT COALESCE(MAX(ordre), -1) + 1 FROM listes_valeurs WHERE type = ?');
        $ordreStmt->execute([$type]);
        $ordre = (int)$ordreStmt->fetchColumn();
        db()->prepare('INSERT INTO listes_valeurs (type, valeur, couleur, ordre) VALUES (?, ?, ?, ?)')
            ->execute([$type, $valeur, post_str('couleur', '#64748b'), $ordre]);
        Flash::success('Valeur ajoutée.');
    } catch (PDOException $e) {
        Flash::error('Cette valeur existe déjà pour ce type.');
    }
    redirect('/parametres#listes');
}

function liste_valeur_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $valeur = post_str('valeur');
    if (!$valeur) {
        Flash::error('La valeur est obligatoire.');
        redirect('/parametres#listes');
    }
    try {
        // "ordre" n'est plus dans le formulaire (voir liste_valeur_reorder pour le glisser-déposer) :
        // ne pas l'écraser ici.
        db()->prepare('UPDATE listes_valeurs SET valeur = ?, couleur = ? WHERE id = ?')
            ->execute([$valeur, post_str('couleur', '#64748b'), $id]);
        Flash::success('Valeur mise à jour.');
    } catch (PDOException $e) {
        Flash::error('Cette valeur existe déjà pour ce type.');
    }
    redirect('/parametres#listes');
}

function liste_valeur_delete(array $params): void
{
    Csrf::verifyOrFail();
    db()->prepare('DELETE FROM listes_valeurs WHERE id = ?')->execute([(int)$params['id']]);
    Flash::success('Valeur supprimée.');
    redirect('/parametres#listes');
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

function personnalisation_update(array $params): void
{
    Csrf::verifyOrFail();

    $primary = post_str('couleur_primaire', '');
    $bg = post_str('couleur_fond', '');
    $darkPrimary = post_str('couleur_primaire_dark', '');
    $darkBg = post_str('couleur_fond_dark', '');
    $isHex = fn($v) => preg_match('/^#[0-9a-fA-F]{6}$/', (string)$v);
    if (!$isHex($primary) || !$isHex($bg) || !$isHex($darkPrimary) || !$isHex($darkBg)) {
        Flash::error('Couleur invalide.');
        redirect('/parametres#personnalisation');
    }

    write_env_value('THEME_PRIMARY', $primary);
    write_env_value('THEME_BG', $bg);
    write_env_value('THEME_DARK_PRIMARY', $darkPrimary);
    write_env_value('THEME_DARK_BG', $darkBg);

    Flash::success('Couleurs mises à jour.');
    redirect('/parametres#personnalisation');
}

function personnalisation_reset(array $params): void
{
    Csrf::verifyOrFail();

    write_env_value('THEME_PRIMARY', THEME_DEFAULTS['primary']);
    write_env_value('THEME_BG', THEME_DEFAULTS['bg']);
    write_env_value('THEME_DARK_PRIMARY', hex_complementary(THEME_DEFAULTS['primary']));
    write_env_value('THEME_DARK_BG', THEME_DEFAULTS['dark_bg']);

    Flash::success('Couleurs réinitialisées.');
    redirect('/parametres#personnalisation');
}

/** Envoie une archive de mise à jour à la racine du site (si aucune n'y est déjà présente). */
function maj_uploader(array $params): void
{
    Csrf::verifyOrFail();
    $file = $_FILES['zip'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        Flash::error('Choisissez un fichier .zip à envoyer.');
        redirect('/parametres#maj');
    }
    if ($file['size'] > 50 * 1024 * 1024) {
        Flash::error('Fichier trop volumineux (50 Mo maximum).');
        redirect('/parametres#maj');
    }
    if (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'zip') {
        Flash::error('Le fichier envoyé doit être une archive .zip.');
        redirect('/parametres#maj');
    }

    $filename = basename($file['name']);
    // Nom de fichier neutre, jamais celui envoyé tel quel : évite qu'un nom fantaisiste
    // (ex. contenant des espaces ou des caractères spéciaux) ne perturbe le glob de recherche.
    $dest = project_root() . '/maj-' . date('YmdHis') . '.zip';
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        Flash::error("Échec de l'envoi du fichier.");
        redirect('/parametres#maj');
    }

    $version = zip_peek_version($dest);
    if (!$version) {
        @unlink($dest);
        Flash::error("« {$filename} » ne ressemble pas à une archive de mise à jour valide (version introuvable dans src/helpers.php).");
        redirect('/parametres#maj');
    }
    if (version_compare($version, APP_VERSION, '<=') === true) {
        @unlink($dest);
        Flash::error("« {$filename} » (v{$version}) n'est pas plus récente que la version déjà installée (v" . APP_VERSION . ').');
        redirect('/parametres#maj');
    }

    Flash::success("Archive v{$version} envoyée. Vérifiez le changelog ci-dessous puis cliquez sur « Mettre à jour ».");
    redirect('/parametres#maj');
}

/** Applique la mise à jour trouvée à la racine du site. */
function maj_appliquer(array $params): void
{
    Csrf::verifyOrFail();
    $info = update_available();
    if (!$info) {
        Flash::error('Aucune mise à jour valide disponible à la racine du site.');
        redirect('/parametres#maj');
    }

    try {
        apply_update($info['path']);
    } catch (Throwable $e) {
        Flash::error('Échec de la mise à jour : ' . $e->getMessage());
        redirect('/parametres#maj');
    }

    // Données d'exemple seulement : elles sont synthétiques et peuvent être régénérées sans
    // perte, contrairement aux véhicules/tâches/pièces réels de l'utilisateur, jamais touchés.
    try {
        if (demo_vehicule_exists(db())) {
            clear_demo_data(db());
            load_demo_data(db());
        }
    } catch (Throwable $e) {
        // Non bloquant : la mise à jour du code a déjà réussi, le rechargement de la démo n'est qu'un bonus.
    }

    Flash::success("Mise à jour v{$info['version']} appliquée avec succès.");
    redirect('/parametres#maj');
}

function admin_password_update(array $params): void
{
    Csrf::verifyOrFail();

    $current = (string)($_POST['mot_de_passe_actuel'] ?? '');
    $new = (string)($_POST['nouveau_mot_de_passe'] ?? '');
    $confirm = (string)($_POST['confirmation_mot_de_passe'] ?? '');

    if (!password_verify($current, (string)getenv('ADMIN_PASSWORD_HASH'))) {
        Flash::error('Mot de passe actuel incorrect.');
        redirect('/parametres#securite');
    }
    if (strlen($new) < 8) {
        Flash::error('Le nouveau mot de passe doit contenir au moins 8 caractères.');
        redirect('/parametres#securite');
    }
    if ($new !== $confirm) {
        Flash::error('La confirmation ne correspond pas au nouveau mot de passe.');
        redirect('/parametres#securite');
    }

    write_env_value('ADMIN_PASSWORD_HASH', password_hash($new, PASSWORD_DEFAULT));

    Flash::success('Mot de passe mis à jour.');
    redirect('/parametres#securite');
}

function admin_email_update(array $params): void
{
    Csrf::verifyOrFail();

    $current = (string)($_POST['mot_de_passe_actuel_email'] ?? '');
    $newEmail = trim((string)($_POST['nouvel_email'] ?? ''));

    if (!password_verify($current, (string)getenv('ADMIN_PASSWORD_HASH'))) {
        Flash::error('Mot de passe incorrect.');
        redirect('/parametres#securite');
    }
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        Flash::error('Adresse email invalide.');
        redirect('/parametres#securite');
    }

    write_env_value('ADMIN_EMAIL', $newEmail);

    Flash::success('Adresse email mise à jour.');
    redirect('/parametres#securite');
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
