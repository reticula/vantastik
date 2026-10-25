<?php
/**
 * Outil de développement : (re)crée une base de test complète dans la langue demandée — schéma, listes,
 * catégories par défaut et van d'exemple — pour vérifier qu'une installation anglaise est 100 % anglaise
 * (valeurs de la base comprises).
 *
 *   DB_DATABASE=van_en php scripts/make-test-db.php en
 *   DB_DATABASE=van_en php scripts/render-page.php "/taches" --lang=en
 *
 * La base (DB_DATABASE, déjà créée et accessible à DB_USERNAME) est VIDÉE avant d'être remplie : ne jamais
 * viser la base réelle. Le script refuse la base nommée dans le fichier .env.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
chdir($root);
$lang = $argv[1] ?? 'en';
$GLOBALS['I18N_OVERRIDE'] = ['lang' => $lang];

require_once $root . '/src/helpers.php';
require_once $root . '/config/database.php';
require_once $root . '/src/DemoData.php';

$cible = getenv('DB_DATABASE');
$envFile = is_file($root . '/.env') ? (string)file_get_contents($root . '/.env') : '';
preg_match('/^DB_DATABASE=(.*)$/m', $envFile, $m);
if (!$cible || $cible === trim($m[1] ?? '')) {
    fwrite(STDERR, "Refusé : définir DB_DATABASE sur une base de test (différente de celle de .env).\n");
    exit(2);
}

$pdo = db();
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $pdo->exec('DROP TABLE `' . $table . '`');
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$lines = file($root . '/database/schema.sql', FILE_IGNORE_NEW_LINES);
$sql = implode("\n", array_filter($lines, fn($l) => !str_starts_with(ltrim($l), '--')));
foreach (explode(';', $sql) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}
Vocab::applyColumnDefaults($pdo, $lang);

ensure_listes_valeurs_seeded($pdo);
ensure_categories_seeded($pdo);
$stats = load_demo_data($pdo);
echo $cible . ' (' . $lang . ') : ' . json_encode($stats) . "\n";
