<?php
/**
 * Rend une page de l'application en ligne de commande (connecté, sans navigateur ni serveur),
 * avec langue / unités / formats forcés — pour vérifier les traductions.
 *
 *   php scripts/render-page.php "/pieces?vue=liste" [--lang=en] [--units=imperial] [--time=12h] [--date=mdy] [--scan] [--post=champ=valeur&...]
 *
 * Sans --scan : imprime le HTML. Avec --scan : imprime la liste des textes visibles qui ressemblent
 * encore à du français (à lire avec bon sens : les données saisies par l'utilisateur ou chargées
 * depuis la base — noms de pièces, catégories, van d'exemple — restent dans leur langue d'origine).
 * Nécessite la base de données du site (celle de .env).
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
chdir($root);
$opts = [];
$url = null;
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        $kv = explode('=', substr($a, 2), 2);
        $opts[$kv[0]] = $kv[1] ?? true;
    } elseif ($url === null) {
        $url = $a;
    }
}
if ($url === null) {
    fwrite(STDERR, "Usage: php scripts/render-page.php \"/chemin?query\" [--lang=en] [--units=imperial] [--time=12h] [--date=mdy] [--scan]\n");
    exit(2);
}

// Git Bash (MSYS) convertit « /aide » en « C:/Program Files/Git/aide » : on retire ce préfixe.
$url = preg_replace('#^[A-Za-z]:/.*?/Git(?:/usr)?(?=/)#i', '', str_replace('\\', '/', $url));

$override = [];
foreach (['lang', 'units', 'time', 'date'] as $k) {
    if (isset($opts[$k])) {
        $override[$k] = (string)$opts[$k];
    }
}
$GLOBALS['I18N_OVERRIDE'] = $override;

$parts = parse_url($url);
$_SERVER['REQUEST_URI'] = $url;
$_SERVER['REQUEST_METHOD'] = isset($opts['post']) ? 'POST' : 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
parse_str((string)($parts['query'] ?? ''), $_GET);
if (isset($opts['post'])) {
    parse_str((string)$opts['post'], $_POST);
}

// Session déjà ouverte et connectée : bootstrap.php ne la redémarre pas.
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
session_save_path(sys_get_temp_dir());
session_name('van_session');
session_id('cli-render-' . getmypid());
session_start();
$_SESSION['auth_user'] = 'cli@localhost';
require_once $root . '/src/Csrf.php';
$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(16));
if (isset($opts['post'])) {
    $_POST['_csrf'] = $_POST['_csrf'] ?? $_SESSION['csrf_token'];
}

ob_start();
register_shutdown_function(function () use ($opts) {
    $html = '';
    while (ob_get_level() > 0) {
        $html = ob_get_clean() . $html;
    }
    echo isset($opts['scan']) ? scan_french($html) : $html;
});

require $root . '/index.php';

/** Textes visibles (hors scripts/styles/svg) qui contiennent des accents ou des mots courants du français. */
function scan_french(string $html): string
{
    $html = preg_replace('#<(script|style|svg|textarea)\b.*?</\1>#is', ' ', $html);
    $html = preg_replace('#<!--.*?-->#s', ' ', $html);
    // Attributs visibles : title, placeholder, aria-label, alt, data-confirm, data-tip, data-tooltip, value de boutons.
    preg_match_all('#\b(?:title|placeholder|aria-label|alt|data-confirm|data-tip(?:-[a-z]+)?|data-tooltip(?:-[a-z]+)?|data-[a-z-]*label)="([^"]+)"#i', $html, $attrs);
    $texts = array_map(fn($t) => '[attr] ' . $t, $attrs[1]);
    $body = preg_replace('#<[^>]+>#', "\n", $html);
    foreach (preg_split('/\n+/', html_entity_decode($body, ENT_QUOTES, 'UTF-8')) as $line) {
        $line = trim(preg_replace('/\s+/', ' ', $line));
        if ($line !== '') {
            $texts[] = $line;
        }
    }
    $words = '/\b(le|la|les|des|du|une|et|ou|pour|avec|sur|dans|est|sont|pas|votre|vos|vous|cette|ces|aux|que|qui|ajouter|enregistrer|supprimer|modifier|annuler|aucun|aucune|tous|toutes|nouveau|nouvelle|retour|lien|nom|prix|coût|poids|pièce|pièces|tâche|tâches|livraison|livraisons|véhicule|statut|voir|choisir|fermer|rechercher|recherche)\b/iu';
    $out = [];
    foreach (array_unique($texts) as $t) {
        $visible = preg_replace('/^\[attr\] /', '', $t);
        if (preg_match('/[éèêëàâçùûôîïœÉÈÀÇ]/u', $visible) || preg_match_all($words, $visible) >= 1 && preg_match('/[a-zA-Z]{3,}/', $visible)) {
            $out[] = $t;
        }
    }
    return implode("\n", $out) . "\n--- " . count($out) . " suspicious text(s)\n";
}
