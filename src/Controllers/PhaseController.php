<?php

function phase_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    $vue = ($_GET['vue'] ?? 'liste') === 'gantt' ? 'gantt' : 'liste';

    $stmt = db()->prepare("SELECT p.*,
            COUNT(t.id) AS nb_taches,
            SUM(t.statut = 'Terminé') AS nb_terminees
        FROM phases p
        LEFT JOIN tasks t ON t.phase_id = p.id
        WHERE p.vehicule_id = ?
        GROUP BY p.id
        ORDER BY p.ordre, p.id");
    $stmt->execute([$vehiculeId]);
    $phases = $stmt->fetchAll();

    // Tâches de chaque phase, pour la popover ouverte au clic sur son nom (liste et Gantt, voir
    // views/phases/index.php) : une seule requête pour toutes les phases plutôt qu'une par ligne.
    $tachesStmt = db()->prepare("SELECT t.*, DATEDIFF(t.echeance, CURDATE()) AS jours_restants
        FROM tasks t WHERE t.vehicule_id = ? AND t.phase_id IS NOT NULL ORDER BY t.ordre, t.echeance");
    $tachesStmt->execute([$vehiculeId]);
    $tachesParPhase = [];
    foreach ($tachesStmt->fetchAll() as $t) {
        $tachesParPhase[(int)$t['phase_id']][] = $t;
    }

    View::render('phases/index', [
        'pageTitle' => 'Phases de construction',
        'vue' => $vue,
        'phases' => $phases,
        'tachesParPhase' => $tachesParPhase,
        'statuts' => listes_valeurs('statut_tache'),
    ]);
}

function phase_create(array $params): void
{
    Csrf::verifyOrFail();
    phase_save(null);
    redirect('/phases');
}

function phase_edit(array $params): void
{
    $phase = phase_find((int)$params['id']);
    if (!$phase) {
        redirect('/phases');
    }
    View::render('phases/edit', [
        'pageTitle' => 'Modifier une phase',
        'phase' => $phase,
        'statuts' => listes_valeurs('statut_tache'),
    ]);
}

function phase_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!phase_find($id)) {
        redirect('/phases');
    }
    phase_save($id);
    redirect('/phases');
}

/**
 * Change uniquement le statut d'une phase depuis le <select> intégré au tableau (voir
 * badge_select() dans helpers.php) : recharge l'enregistrement existant, ne remplace que le
 * statut, puis rappelle phase_save() normalement.
 */
function phase_update_statut(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = phase_find($id);
    if (!$existing) {
        redirect('/phases');
    }
    // Lu avant d'écraser $_POST ci-dessous (safe_retour() lirait sinon la reconstitution de
    // l'enregistrement plutôt que la vraie page d'origine).
    $retour = safe_retour('/phases', '/phases');
    $_POST = [
        'nom' => $existing['nom'],
        'ordre' => (string)$existing['ordre'],
        'statut' => post_str('statut', $existing['statut']),
        'date_debut' => $existing['date_debut'] ?? '',
        'date_fin' => $existing['date_fin'] ?? '',
        'notes' => $existing['notes'] ?? '',
    ];
    phase_save($id);
    redirect($retour);
}

/**
 * Ne change que la période (date_debut/date_fin) d'une phase — utilisé par le clic sur la barre
 * de la vue Gantt (voir Charts::ganttPhases()), qui ne propose qu'un éditeur de dates plutôt que
 * le formulaire complet. Même principe que phase_update_statut() : recharge l'existant, ne
 * remplace que les deux dates, puis rappelle phase_save() normalement.
 */
function phase_update_dates(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = phase_find($id);
    if (!$existing) {
        redirect('/phases');
    }
    // Lu avant d'écraser $_POST ci-dessous (safe_retour() lirait sinon la reconstitution de
    // l'enregistrement plutôt que la vraie page d'origine).
    $retour = safe_retour('/phases', '/phases?vue=gantt');
    $_POST = [
        'nom' => $existing['nom'],
        'ordre' => (string)$existing['ordre'],
        'statut' => $existing['statut'],
        'date_debut' => post_str('date_debut'),
        'date_fin' => post_str('date_fin'),
        'notes' => $existing['notes'] ?? '',
    ];
    phase_save($id);
    redirect($retour);
}

function phase_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (phase_find($id)) {
        db()->prepare('DELETE FROM phases WHERE id = ?')->execute([$id]);
        Flash::success('Phase supprimée.');
    }
    redirect('/phases');
}

function phase_find(int $id): array|false
{
    $stmt = db()->prepare('SELECT * FROM phases WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([$id, current_vehicule_id()]);
    return $stmt->fetch();
}

/** Prochain ordre disponible (après la dernière phase) pour un véhicule. */
function next_phase_ordre(int $vehiculeId): int
{
    $stmt = db()->prepare('SELECT COALESCE(MAX(ordre), 0) + 1 AS n FROM phases WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    return (int)$stmt->fetch()['n'];
}

/** Persiste l'ordre après un glisser-déposer (liste d'ids dans le nouvel ordre, pour le véhicule actif). */
function phase_reorder(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $ids = array_map('intval', (array)($_POST['ids'] ?? []));
    $stmt = db()->prepare('UPDATE phases SET ordre = ? WHERE id = ? AND vehicule_id = ?');
    foreach ($ids as $index => $id) {
        $stmt->execute([$index, $id, $vehiculeId]);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
}

function phase_save(?int $id): void
{
    $nom = post_str('nom');
    $vehiculeId = current_vehicule_id();
    if (!$nom || !$vehiculeId) {
        Flash::error('Le nom de la phase est obligatoire.');
        redirect($id ? "/phases/{$id}/edit" : '/phases');
    }

    // Ordre : valeur du formulaire si précisée, sinon après la dernière phase (création)
    // ou valeur existante inchangée (modification).
    $ordreSaisi = post_str('ordre');
    if ($ordreSaisi !== null) {
        $ordre = max(0, (int)$ordreSaisi);
    } elseif ($id === null) {
        $ordre = next_phase_ordre($vehiculeId);
    } else {
        $ordre = (int)(phase_find($id)['ordre'] ?? 0);
    }

    $data = [
        'nom' => $nom,
        'ordre' => $ordre,
        'statut' => post_str('statut', 'Non commencé'),
        'date_debut' => post_str('date_debut'),
        'date_fin' => post_str('date_fin'),
        'notes' => post_str('notes'),
    ];

    if ($id === null) {
        $data['vehicule_id'] = $vehiculeId;
        db()->prepare('INSERT INTO phases (vehicule_id, nom, ordre, statut, date_debut, date_fin, notes)
            VALUES (:vehicule_id, :nom, :ordre, :statut, :date_debut, :date_fin, :notes)')->execute($data);
        Flash::success('Phase ajoutée.');
    } else {
        $data['id'] = $id;
        db()->prepare('UPDATE phases SET nom = :nom, ordre = :ordre, statut = :statut,
                date_debut = :date_debut, date_fin = :date_fin, notes = :notes
            WHERE id = :id')->execute($data);
        // Couplage statut phase -> tâches (voir aussi phase_completer_si_taches_terminees(), pour
        // le sens inverse) : une phase marquée "Terminé" entraîne toutes ses tâches, avancement
        // compris — cohérent avec le même couplage déjà appliqué au niveau d'une tâche seule
        // (voir task_update_statut() dans TaskController.php).
        if ($data['statut'] === 'Terminé') {
            db()->prepare("UPDATE tasks SET statut = 'Terminé', pct_termine = 100 WHERE phase_id = ?")->execute([$id]);
        }
        Flash::success('Phase mise à jour.');
    }
}

/**
 * Sens inverse du couplage ci-dessus : si toutes les tâches d'une phase sont désormais
 * "Terminé" (donc son avancement affiché à 100 %, voir phase_index()), la phase elle-même passe
 * automatiquement à "Terminé". Appelé après chaque sauvegarde de tâche (voir task_save() dans
 * TaskController.php) qui a une phase associée.
 */
function phase_completer_si_taches_terminees(int $phaseId): void
{
    $stmt = db()->prepare("SELECT COUNT(*) AS total, SUM(statut = 'Terminé') AS terminees FROM tasks WHERE phase_id = ?");
    $stmt->execute([$phaseId]);
    $row = $stmt->fetch();
    if ((int)$row['total'] > 0 && (int)$row['total'] === (int)$row['terminees']) {
        db()->prepare("UPDATE phases SET statut = 'Terminé' WHERE id = ? AND statut <> 'Terminé'")->execute([$phaseId]);
    }
}
