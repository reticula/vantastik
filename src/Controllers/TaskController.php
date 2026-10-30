<?php

/** Colonnes triables des vues liste et planning (clé GET « tri » => expression SQL ORDER BY). */
const TASK_SORT_COLUMNS = [
    'numero' => 't.numero',
    'titre' => 't.titre',
    'poste' => 'c.nom',
    'priorite' => 'lvp.ordre',
    'date_debut' => 't.date_debut',
    'echeance' => 't.echeance',
    'statut' => 'lvs.ordre',
    'avancement' => 't.pct_termine',
];

function task_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    // Synthèse (mini tableau de bord) par défaut.
    $vueDemandee = (string)($_GET['vue'] ?? 'synthese');
    // « gantt » : ancien nom de la valeur d'URL, toujours accepté (favoris, filtres mémorisés).
    if ($vueDemandee === 'gantt') {
        $vueDemandee = 'timeline';
    }
    $vue = in_array($vueDemandee, ['liste', 'planning', 'timeline'], true) ? $vueDemandee : 'synthese';
    $filtreStatuts = get_filter_values('statut');
    $filtrePriorites = get_filter_values('priorite');
    $filtrePhases = get_filter_int_values('phase_id');
    $filtreEcheanceMin = get_filter_date('echeance_min');
    $filtreEcheanceMax = get_filter_date('echeance_max');
    $recherche = trim((string)($_GET['recherche'] ?? ''));
    $triDemande = (string)($_GET['tri'] ?? '');
    $tri = array_key_exists($triDemande, TASK_SORT_COLUMNS) ? $triDemande : 'echeance';
    $direction = ($_GET['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

    $where = ['t.vehicule_id = ?'];
    $args = [$vehiculeId];
    add_in_clause($where, $args, 't.statut', $filtreStatuts);
    add_in_clause($where, $args, 't.priorite', $filtrePriorites);
    add_in_clause($where, $args, 't.phase_id', $filtrePhases);
    add_date_range_clause($where, $args, 't.echeance', $filtreEcheanceMin, $filtreEcheanceMax);
    if ($recherche !== '') {
        $where[] = '(t.titre LIKE ? OR t.numero LIKE ? OR t.notes LIKE ?)';
        $like = '%' . $recherche . '%';
        $args[] = $like;
        $args[] = $like;
        $args[] = $like;
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    if ($vue === 'synthese') {
        // La synthèse ignore les filtres : elle ne garde que les tâches (pour leurs fenêtres de modification).
        $tasksStmt = db()->prepare('SELECT t.* FROM tasks t WHERE t.vehicule_id = ? ORDER BY (t.echeance IS NULL), t.echeance, t.ordre');
        $tasksStmt->execute([$vehiculeId]);
        $tasks = $tasksStmt->fetchAll();
        $groups = [];
    } elseif ($vue === 'planning' || $vue === 'timeline') {
        // Le regroupement par phase reste la clé de tri principale (une phase ne doit jamais se
        // retrouver éclatée) ; $tri ne s'applique qu'à l'ordre des tâches à l'intérieur de chaque
        // groupe, et seulement en vue planning — la vue Gantt garde un ordre fixe (date de
        // début), plus adapté à une frise chronologique qu'un tri par colonne.
        $sqlDirection = strtoupper($direction);
        // Vue planning : les tâches "Terminé" passent toujours en dernier dans leur phase (grisées
        // et barrées à l'affichage, voir taches/index.php), quel que soit le tri choisi sur les
        // autres colonnes.
        $orderBy = $vue === 'planning'
            ? 'COALESCE(ph.ordre, 999), (' . Vocab::sqlIn('t.statut', ['done']) . '), ' . ($tri === 'echeance'
                ? "(t.echeance IS NULL), t.echeance $sqlDirection"
                : TASK_SORT_COLUMNS[$tri] . " $sqlDirection") . ', t.ordre'
            : 'COALESCE(ph.ordre, 999), t.ordre, t.date_debut';

        $sql = "SELECT t.*, ph.nom AS phase_nom, ph.ordre AS phase_ordre, ph.statut AS phase_statut, c.nom AS categorie_nom,
                DATEDIFF(t.echeance, t.date_debut) AS duree_jours
            FROM tasks t
            LEFT JOIN phases ph ON ph.id = t.phase_id
            LEFT JOIN categories c ON c.id = t.categorie_id
            LEFT JOIN listes_valeurs lvp ON lvp.type = 'priorite' AND lvp.valeur = t.priorite
            LEFT JOIN listes_valeurs lvs ON lvs.type = 'statut_tache' AND lvs.valeur = t.statut
            $whereSql
            ORDER BY $orderBy";
        $tasks = db()->prepare($sql);
        $tasks->execute($args);
        $tasks = $tasks->fetchAll();

        $groups = [];
        foreach ($tasks as $t) {
            $key = $t['phase_nom'] ?? 'Sans phase';
            $groups[$key][] = $t;
        }
    } else {
        $sqlDirection = strtoupper($direction);
        $orderBy = $tri === 'echeance'
            ? "(t.echeance IS NULL), t.echeance $sqlDirection"
            : TASK_SORT_COLUMNS[$tri] . " $sqlDirection, t.ordre";

        $sql = "SELECT t.*, c.nom AS categorie_nom,
                DATEDIFF(t.echeance, CURDATE()) AS jours_restants
            FROM tasks t
            LEFT JOIN categories c ON c.id = t.categorie_id
            LEFT JOIN listes_valeurs lvp ON lvp.type = 'priorite' AND lvp.valeur = t.priorite
            LEFT JOIN listes_valeurs lvs ON lvs.type = 'statut_tache' AND lvs.valeur = t.statut
            $whereSql
            ORDER BY $orderBy";
        $tasks = db()->prepare($sql);
        $tasks->execute($args);
        $tasks = $tasks->fetchAll();
        $groups = [];
    }

    $phasesStmt = db()->prepare('SELECT id, nom FROM phases WHERE vehicule_id = ? ORDER BY ordre');
    $phasesStmt->execute([$vehiculeId]);
    $categoriesStmt = db()->query('SELECT id, nom FROM categories ORDER BY ordre');

    // Bilan de toutes les tâches du véhicule, hors filtres (tuiles du haut de page : à traiter, semaine, statuts).
    $bilanStmt = db()->prepare('SELECT id, numero, titre, statut, priorite, echeance, pct_termine, phase_id FROM tasks
        WHERE vehicule_id = ? ORDER BY (echeance IS NULL), echeance, ordre');
    $bilanStmt->execute([$vehiculeId]);

    View::render('taches/index', [
        'bilan' => $bilanStmt->fetchAll(),
        'pageTitle' => __('Tâches'),
        'vue' => $vue,
        'zoom' => in_array($_GET['zoom'] ?? '', ['semaine', 'mois', 'trimestre', 'annee'], true) ? $_GET['zoom'] : 'mois',
        'tasks' => $tasks,
        'groups' => $groups,
        'statuts' => listes_valeurs('statut_tache'),
        'priorites' => listes_valeurs('priorite'),
        'phases' => $phasesStmt->fetchAll(),
        'categories' => $categoriesStmt->fetchAll(),
        'filtreStatuts' => $filtreStatuts,
        'filtrePriorites' => $filtrePriorites,
        'filtrePhases' => $filtrePhases,
        'filtreEcheanceMin' => $filtreEcheanceMin,
        'filtreEcheanceMax' => $filtreEcheanceMax,
        'recherche' => $recherche,
        'tri' => $tri,
        'direction' => $direction,
        'fieldError' => pull_field_error(),
    ]);
}

function task_create(array $params): void
{
    Csrf::verifyOrFail();
    task_save(null);
    redirect(safe_retour('/taches', '/taches'));
}

function task_edit(array $params): void
{
    $task = task_find((int)$params['id']);
    if (!$task) {
        redirect('/taches');
    }
    $phasesStmt = db()->prepare('SELECT id, nom FROM phases WHERE vehicule_id = ? ORDER BY ordre');
    $phasesStmt->execute([current_vehicule_id()]);
    $categoriesStmt = db()->query('SELECT id, nom FROM categories ORDER BY ordre');

    View::render('taches/edit', [
        'pageTitle' => __('Modifier une tâche'),
        'task' => $task,
        'statuts' => listes_valeurs('statut_tache'),
        'priorites' => listes_valeurs('priorite'),
        'phases' => $phasesStmt->fetchAll(),
        'categories' => $categoriesStmt->fetchAll(),
    ]);
}

function task_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!task_find($id)) {
        redirect('/taches');
    }
    task_save($id);
    redirect(safe_retour('/taches', '/taches'));
}

/**
 * Change uniquement le statut d'une tâche depuis le <select> intégré au tableau (voir
 * badge_select() dans helpers.php) : recharge l'enregistrement existant, ne remplace que le
 * statut, puis rappelle task_save() normalement. Reprend au passage le même couplage statut <->
 * % terminé que le formulaire complet (voir assets/app.js) pour les statuts à avancée univoque.
 */
function task_update_statut(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = task_find($id);
    if (!$existing) {
        redirect('/taches');
    }

    $nouveauStatut = post_str('statut', $existing['statut']);
    $pct = match (Vocab::key($nouveauStatut)) {
        'done' => 100,
        'not_started' => 0,
        default => (int)$existing['pct_termine'],
    };
    // Lu avant d'écraser $_POST ci-dessous (safe_retour() lirait sinon la reconstitution de
    // l'enregistrement plutôt que la vraie page d'origine). '/phases' accepté : le statut d'une
    // tâche se change aussi depuis la fenêtre d'une phase (liste « Tâches liées »), où l'on doit
    // rester au lieu d'être renvoyé vers la page Tâches.
    $retour = safe_retour(['/taches', '/phases'], '/taches');

    $_POST = [
        'titre' => $existing['titre'],
        'phase_id' => $existing['phase_id'] !== null ? (string)$existing['phase_id'] : '',
        'categorie_id' => $existing['categorie_id'] !== null ? (string)$existing['categorie_id'] : '',
        'priorite' => $existing['priorite'],
        'statut' => $nouveauStatut,
        'pct_termine' => (string)$pct,
        'date_debut' => $existing['date_debut'] ?? '',
        'echeance' => $existing['echeance'] ?? '',
        'notes' => $existing['notes'] ?? '',
        'alerte' => $existing['alerte_active'] ? '1' : '',
        '_retour' => $retour,
    ];
    task_save($id);
    redirect($retour);
}

/**
 * Ne change que la période (date_debut/échéance) d'une tâche — utilisé par le clic sur la barre
 * de la vue Gantt (voir Charts::gantt()), qui ne propose qu'un éditeur de dates plutôt que le
 * formulaire complet (réservé au clic sur le nom de la tâche). Même principe que
 * task_update_statut() : recharge l'existant, ne remplace que les deux dates, puis rappelle
 * task_save() normalement.
 */
/**
 * Changement de priorité depuis la liste déroulante d'une ligne (vues planning et liste) — jumelle de
 * task_update_statut() : même reconstitution de l'enregistrement, seule la priorité change.
 */
function task_update_priorite(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = task_find($id);
    if (!$existing) {
        redirect('/taches');
    }
    $priorite = post_str('priorite', $existing['priorite']);
    // Lu avant d'écraser $_POST (voir task_update_statut()).
    $retour = safe_retour('/taches', '/taches');

    $_POST = [
        'titre' => $existing['titre'],
        'phase_id' => $existing['phase_id'] !== null ? (string)$existing['phase_id'] : '',
        'categorie_id' => $existing['categorie_id'] !== null ? (string)$existing['categorie_id'] : '',
        'priorite' => $priorite,
        'statut' => $existing['statut'],
        'pct_termine' => (string)$existing['pct_termine'],
        'date_debut' => $existing['date_debut'] ?? '',
        'echeance' => $existing['echeance'] ?? '',
        'notes' => $existing['notes'] ?? '',
        'alerte' => $existing['alerte_active'] ? '1' : '',
        '_retour' => $retour,
    ];
    task_save($id);
    redirect($retour);
}
function task_update_dates(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = task_find($id);
    if (!$existing) {
        redirect('/taches');
    }
    // Lu avant d'écraser $_POST ci-dessous (safe_retour() lirait sinon la reconstitution de
    // l'enregistrement plutôt que la vraie page d'origine).
    $retour = safe_retour('/taches', '/taches?vue=timeline');

    $_POST = [
        'titre' => $existing['titre'],
        'phase_id' => $existing['phase_id'] !== null ? (string)$existing['phase_id'] : '',
        'categorie_id' => $existing['categorie_id'] !== null ? (string)$existing['categorie_id'] : '',
        'priorite' => $existing['priorite'],
        'statut' => $existing['statut'],
        'pct_termine' => (string)$existing['pct_termine'],
        'date_debut' => post_str('date_debut'),
        'echeance' => post_str('echeance'),
        'notes' => $existing['notes'] ?? '',
        'alerte' => $existing['alerte_active'] ? '1' : '',
        '_retour' => $retour,
    ];
    task_save($id);
    redirect($retour);
}

/**
 * Persiste en arrière-plan (JSON, sans message flash ni redirection) la période d'une tâche
 * glissée ou redimensionnée dans la vue Gantt (voir assets/app.js) — contrairement à
 * task_update_dates() ci-dessus (formulaires classiques : éditeur de date inline des vues
 * planning/liste), un glissé ne doit provoquer ni rechargement de page ni toast : la barre a déjà
 * été déplacée à l'écran, seule la valeur doit être enregistrée derrière.
 */
function task_gantt_dates(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');
    $id = (int)$params['id'];
    $task = task_find($id);
    if (!$task) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
        return;
    }
    // Glisser vertical (voir assets/app.js) : 'phase_id' (vide = sans phase) rattache la tâche à la phase de
    // la ligne visée, 'ligne' (vide = rangement automatique) fixe son numéro de ligne dans le groupe.
    // Champs absents du POST = inchangés (cas d'un glissé horizontal ou d'un annuler/rétablir de dates).
    $phaseId = $task['phase_id'];
    if (array_key_exists('phase_id', $_POST)) {
        $demandee = trim((string)$_POST['phase_id']);
        if ($demandee === '') {
            $phaseId = null;
        } elseif (find_owned('phases', (int)$demandee)) {
            $phaseId = (int)$demandee;
        } else {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            return;
        }
    }
    $ligne = $task['ligne'];
    if (array_key_exists('ligne', $_POST)) {
        $demandee = trim((string)$_POST['ligne']);
        $ligne = $demandee === '' ? null : max(0, min(50, (int)$demandee));
    }
    db()->prepare('UPDATE tasks SET date_debut = :date_debut, echeance = :echeance, phase_id = :phase_id, ligne = :ligne WHERE id = :id')
        ->execute([
            'date_debut' => post_str('date_debut'),
            'echeance' => post_str('echeance'),
            'phase_id' => $phaseId,
            'ligne' => $ligne,
            'id' => $id,
        ]);
    // Ce chemin ne passe pas par task_save() : sans ce recalcul, la période de la phase (calculée à
    // partir de ses tâches, voir phase_recalculer_dates() dans PhaseController.php) restait figée
    // après un glissé dans le Gantt des tâches — la phase quittée comme celle rejointe.
    foreach (array_unique(array_filter([$task['phase_id'], $phaseId], fn($p) => $p !== null)) as $p) {
        phase_recalculer_dates((int)$p);
        // Une tâche terminée qui change de phase peut finir (ou laisser finie) la phase concernée.
        phase_completer_si_taches_terminees((int)$p);
    }
    echo json_encode(['ok' => true]);
}

/**
 * Menu contextuel du Gantt (voir assets/app.js, initGanttMenuContextuel()) : change le statut et/ou la
 * priorité d'une tâche en arrière-plan (JSON, ni flash ni redirection). Mêmes valeurs autorisées que les
 * formulaires (listes_valeurs) ; mêmes couplages statut <-> avancement que task_update_statut().
 */
function task_gantt_attributs(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');
    $id = (int)$params['id'];
    $task = task_find($id);
    if (!$task) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
        return;
    }
    $sets = [];
    $args = ['id' => $id];
    $reponse = ['ok' => true];
    if (array_key_exists('statut', $_POST)) {
        $statut = trim((string)$_POST['statut']);
        if (!array_key_exists($statut, listes_valeurs('statut_tache'))) {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            return;
        }
        $pct = match (Vocab::key($statut)) {
            'done' => 100,
            'not_started' => 0,
            default => (int)$task['pct_termine'],
        };
        $sets[] = 'statut = :statut';
        $sets[] = 'pct_termine = :pct';
        $args['statut'] = $statut;
        $args['pct'] = $pct;
        $reponse['statut'] = $statut;
        $reponse['pct'] = $pct;
    }
    if (array_key_exists('priorite', $_POST)) {
        $priorite = trim((string)$_POST['priorite']);
        if (!array_key_exists($priorite, listes_valeurs('priorite'))) {
            http_response_code(400);
            echo json_encode(['ok' => false]);
            return;
        }
        $sets[] = 'priorite = :priorite';
        $args['priorite'] = $priorite;
        $reponse['priorite'] = $priorite;
    }
    if (!$sets) {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        return;
    }
    db()->prepare('UPDATE tasks SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($args);
    // Même couplage que task_save() : terminer la dernière tâche en attente d'une phase la termine aussi.
    if (isset($args['statut']) && $task['phase_id'] !== null) {
        phase_completer_si_taches_terminees((int)$task['phase_id']);
    }
    echo json_encode($reponse);
}

/** Suppression en arrière-plan depuis le menu contextuel du Gantt (JSON) — même effet que task_delete(). */
function task_gantt_supprimer(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');
    $id = (int)$params['id'];
    $task = task_find($id);
    if (!$task) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
        return;
    }
    db()->prepare('DELETE FROM tasks WHERE id = ?')->execute([$id]);
    if ($task['phase_id'] !== null) {
        phase_recalculer_dates((int)$task['phase_id']);
        // Supprimer la dernière tâche non terminée laisse une phase entièrement terminée.
        phase_completer_si_taches_terminees((int)$task['phase_id']);
    }
    echo json_encode(['ok' => true]);
}

function task_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    // Phase récupérée avant suppression (voir delete_owned() dans helpers.php, qui ne l'expose
    // pas) : si la tâche supprimée définissait une des bornes de sa phase, celle-ci doit être
    // recalculée (voir phase_recalculer_dates() dans PhaseController.php).
    $phaseId = task_find($id)['phase_id'] ?? null;
    delete_owned('tasks', $id, __('Tâche supprimée.'));
    if ($phaseId !== null) {
        phase_recalculer_dates((int)$phaseId);
        // Supprimer la dernière tâche non terminée laisse une phase entièrement terminée.
        phase_completer_si_taches_terminees((int)$phaseId);
    }
    redirect(safe_retour('/taches', '/taches'));
}

function task_find(int $id): array|false
{
    return find_owned('tasks', $id);
}

/**
 * Reporte de 12h l'alerte d'échéance proche (voir taches_alertes_actives() dans helpers.php et la
 * bannière affichée dans views/layout.php) — action "Me rappeler plus tard" de la notification.
 * L'alerte reste active, seule sa réapparition est repoussée.
 */
function task_alerte_snooze(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!task_find($id)) {
        redirect('/taches');
    }
    db()->prepare('UPDATE tasks SET alerte_snooze_until = DATE_ADD(NOW(), INTERVAL 12 HOUR) WHERE id = ?')
        ->execute([$id]);
    // La bannière apparaît sur n'importe quelle page du site (pas seulement /taches) : contrairement
    // aux autres actions ci-dessus, restreindre le retour à un préfixe précis renverrait toujours
    // vers /taches même déclenché depuis le tableau de bord. Le préfixe '/' couvre tout chemin
    // interne ; safe_retour() garde par ailleurs ses protections contre une redirection externe.
    redirect(safe_retour('/', '/'));
}

/** Action "Désactiver l'alerte" de la notification : coupe simplement le bascule (voir _form.php). */
function task_alerte_desactiver(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!task_find($id)) {
        redirect('/taches');
    }
    db()->prepare('UPDATE tasks SET alerte_active = 0, alerte_snooze_until = NULL WHERE id = ?')
        ->execute([$id]);
    // Voir le commentaire équivalent dans task_alerte_snooze() ci-dessus.
    redirect(safe_retour('/', '/'));
}

function task_save(?int $id): void
{
    $titre = post_str('titre');
    $vehiculeId = current_vehicule_id();
    if (!$titre || !$vehiculeId) {
        Flash::error(__('Le titre de la tâche est obligatoire.'));
        redirect($id ? "/taches/{$id}/edit" : '/taches');
    }

    $alerteActive = post_bool('alerte');

    // Capturée avant l'UPDATE plus bas : nécessaire pour recalculer aussi l'ancienne phase si
    // cette sauvegarde déplace la tâche vers une autre (voir phase_recalculer_dates() en fin de
    // fonction).
    $ancienPhaseId = null;
    if ($id !== null) {
        $ancien = task_find($id)['phase_id'] ?? null;
        $ancienPhaseId = $ancien !== null ? (int)$ancien : null;
    }

    $data = [
        'titre' => $titre,
        'phase_id' => post_int('phase_id') ?: null,
        'categorie_id' => post_int('categorie_id') ?: null,
        'priorite' => post_str('priorite', Vocab::stored(db(), 'priorite', 'medium')),
        'statut' => post_str('statut', Vocab::stored(db(), 'statut_tache', 'not_started')),
        'pct_termine' => max(0, min(100, post_int('pct_termine', 0))),
        'date_debut' => post_str('date_debut'),
        'echeance' => post_str('echeance'),
        'notes' => post_str('notes'),
        'alerte_active' => $alerteActive ? 1 : 0,
    ];

    // Redirige vers la page d'origine (pas la fiche d'édition complète) et signale le champ en
    // cause via set_field_error(), pour le surligner sur place plutôt que de forcer l'ouverture
    // d'un formulaire pour corriger une simple date — même principe que livraison_save() dans
    // LivraisonController.php.
    if ($data['date_debut'] && $data['echeance'] && $data['echeance'] < $data['date_debut']) {
        Flash::error(__("L'échéance ne peut pas être antérieure à la date de début."));
        if ($id !== null) {
            set_field_error('task', $id, 'echeance');
        }
        redirect(safe_retour(['/taches', '/phases'], '/taches'));
    }

    if ($id === null) {
        // Pas de champ "ordre" dans le formulaire (inutilisé) : les nouvelles tâches démarrent à 0,
        // seul le tri secondaire (vue planning) s'en sert encore.
        $data['ordre'] = 0;
        $data['vehicule_id'] = $vehiculeId;
        $data['numero'] = next_task_numero($vehiculeId);
        $data['alerte_snooze_until'] = null;
        db()->prepare('INSERT INTO tasks
            (vehicule_id, numero, titre, phase_id, categorie_id, priorite, statut, pct_termine, date_debut, echeance, ordre, notes, alerte_active, alerte_snooze_until)
            VALUES (:vehicule_id, :numero, :titre, :phase_id, :categorie_id, :priorite, :statut, :pct_termine, :date_debut, :echeance, :ordre, :notes, :alerte_active, :alerte_snooze_until)')
            ->execute($data);
        Flash::success(__('Tâche ajoutée.'));
    } else {
        // Désactiver l'alerte efface aussi son report en cours ("Me rappeler plus tard", voir
        // task_alerte_snooze()) : sinon une réactivation ultérieure la retrouverait déjà reportée
        // sans qu'aucun report n'ait été redemandé. Tant qu'elle reste active, ce report est
        // conservé tel quel — l'édition normale du formulaire (ce champ n'y figure pas) ne doit
        // pas l'effacer par effet de bord.
        $data['alerte_snooze_until'] = $alerteActive ? (task_find($id)['alerte_snooze_until'] ?? null) : null;
        $data['id'] = $id;
        db()->prepare('UPDATE tasks SET titre = :titre, phase_id = :phase_id, categorie_id = :categorie_id,
                priorite = :priorite, statut = :statut, pct_termine = :pct_termine,
                date_debut = :date_debut, echeance = :echeance, notes = :notes,
                alerte_active = :alerte_active, alerte_snooze_until = :alerte_snooze_until
            WHERE id = :id')->execute($data);
        Flash::success(__('Tâche mise à jour.'));
    }

    // Recalcule automatique des dates de phase à partir de leurs tâches (voir
    // phase_recalculer_dates() dans PhaseController.php) : la phase actuelle de la tâche et, si
    // cette sauvegarde l'en a détachée (changement de phase), son ancienne phase.
    if ($data['phase_id'] !== null) {
        phase_recalculer_dates($data['phase_id']);
    }
    if ($ancienPhaseId !== null && $ancienPhaseId !== $data['phase_id']) {
        phase_recalculer_dates($ancienPhaseId);
    }

    // Sens inverse du couplage phase -> tâches (voir phase_save() dans PhaseController.php) :
    // si cette sauvegarde vient de terminer la dernière tâche en attente de sa phase, la phase
    // passe elle-même automatiquement à "Terminé".
    if ($data['phase_id'] !== null) {
        phase_completer_si_taches_terminees($data['phase_id']);
    }
}
