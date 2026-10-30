<?php

function phase_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    // Synthèse (mini tableau de bord) par défaut, puis timeline et liste.
    $vueDemandee = (string)($_GET['vue'] ?? 'synthese');
    // « gantt » : ancien nom de la valeur d'URL, toujours accepté (favoris, filtres mémorisés).
    if ($vueDemandee === 'gantt') {
        $vueDemandee = 'timeline';
    }
    $vue = in_array($vueDemandee, ['timeline', 'liste'], true) ? $vueDemandee : 'synthese';

    // Remise à niveau à chaque affichage : les périodes sont normalement recalculées à chaque
    // modification de tâche, mais toute modification passée par un autre chemin (ancienne version,
    // import, glissé Gantt avant correctif) les aurait laissées en retard. Idempotent et très
    // léger (une requête par phase).
    $idsStmt = db()->prepare('SELECT id FROM phases WHERE vehicule_id = ?');
    $idsStmt->execute([$vehiculeId]);
    foreach ($idsStmt->fetchAll(PDO::FETCH_COLUMN) as $phaseId) {
        phase_recalculer_dates((int)$phaseId);
        phase_demarrer_si_taches_commencees((int)$phaseId);
    }

    // dates_calculees : vrai dès qu'au moins une tâche liée a une date (début ou échéance) — dans
    // ce cas les dates de la phase sont calculées automatiquement à partir des siennes (voir
    // phase_recalculer_dates()) et ne doivent plus être modifiables à la main (voir
    // views/phases/index.php, phases/_form.php et Charts::ganttPhases()).
    $stmt = db()->prepare('SELECT p.*,
            COUNT(t.id) AS nb_taches,
            SUM(' . Vocab::sqlIn('t.statut', ['done']) . ') AS nb_terminees,
            COALESCE(AVG(CASE WHEN ' . Vocab::sqlIn('t.statut', ['done']) . ' THEN 100 ELSE LEAST(100, GREATEST(0, t.pct_termine)) END), 0) AS pct_moyen,
            SUM(t.date_debut IS NOT NULL OR t.echeance IS NOT NULL) > 0 AS dates_calculees
        FROM phases p
        LEFT JOIN tasks t ON t.phase_id = p.id
        WHERE p.vehicule_id = ?
        GROUP BY p.id
        ORDER BY p.ordre, p.id');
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
        'pageTitle' => __('Phases de construction'),
        'vue' => $vue,
        'phases' => $phases,
        'tachesParPhase' => $tachesParPhase,
        'statuts' => listes_valeurs('statut_tache'),
        'fieldError' => pull_field_error(),
    ]);
}

function phase_create(array $params): void
{
    Csrf::verifyOrFail();
    phase_save(null);
    redirect(safe_retour('/phases', '/phases'));
}

function phase_edit(array $params): void
{
    $phase = phase_find((int)$params['id']);
    if (!$phase) {
        redirect('/phases');
    }
    View::render('phases/edit', [
        'pageTitle' => __('Modifier une phase'),
        'phase' => $phase,
        'statuts' => listes_valeurs('statut_tache'),
        'datesCalculees' => phase_a_taches_datees((int)$phase['id']),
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
    redirect(safe_retour('/phases', '/phases'));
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
        '_retour' => $retour,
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
    $retour = safe_retour('/phases', '/phases?vue=timeline');
    $_POST = [
        'nom' => $existing['nom'],
        'ordre' => (string)$existing['ordre'],
        'statut' => $existing['statut'],
        'date_debut' => post_str('date_debut'),
        'date_fin' => post_str('date_fin'),
        'notes' => $existing['notes'] ?? '',
        '_retour' => $retour,
    ];
    phase_save($id);
    redirect($retour);
}

/**
 * Persiste en arrière-plan (JSON, sans message flash ni redirection) la période d'une phase
 * glissée ou redimensionnée dans la vue Gantt (voir assets/app.js) — même principe que
 * task_gantt_dates() dans TaskController.php : la barre a déjà été déplacée à l'écran, seule la
 * valeur doit être enregistrée derrière, sans passer par phase_save() (pas de cascade de statut
 * sur les tâches liées, pas de recalcul d'ordre).
 */
function phase_gantt_dates(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');
    $id = (int)$params['id'];
    if (!phase_find($id)) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
        return;
    }
    db()->prepare('UPDATE phases SET date_debut = :date_debut, date_fin = :date_fin WHERE id = :id')
        ->execute([
            'date_debut' => post_str('date_debut'),
            'date_fin' => post_str('date_fin'),
            'id' => $id,
        ]);
    echo json_encode(['ok' => true]);
}

function phase_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (phase_find($id)) {
        db()->prepare('DELETE FROM phases WHERE id = ?')->execute([$id]);
        Flash::success(__('Phase supprimée.'));
    }
    redirect(safe_retour('/phases', '/phases'));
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

    // La liste reçue peut être partielle (la timeline ne montre que les phases datées) : les phases
    // absentes gardent leur place, seules les positions occupées par les phases reçues sont
    // réattribuées dans le nouvel ordre.
    $tousStmt = db()->prepare('SELECT id FROM phases WHERE vehicule_id = ? ORDER BY ordre, id');
    $tousStmt->execute([$vehiculeId]);
    $tous = array_map('intval', $tousStmt->fetchAll(PDO::FETCH_COLUMN));
    $ids = array_values(array_intersect(array_unique($ids), $tous));
    $file = $ids;
    foreach ($tous as $position => $id) {
        if (in_array($id, $ids, true)) {
            $tous[$position] = array_shift($file);
        }
    }

    $stmt = db()->prepare('UPDATE phases SET ordre = ? WHERE id = ? AND vehicule_id = ?');
    $positions = [];
    foreach ($tous as $index => $id) {
        $stmt->execute([$index, $id, $vehiculeId]);
        $positions[$id] = $index + 1;
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'positions' => $positions]);
}

function phase_save(?int $id): void
{
    $nom = post_str('nom');
    $vehiculeId = current_vehicule_id();
    if (!$nom || !$vehiculeId) {
        Flash::error(__('Le nom de la phase est obligatoire.'));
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
        'statut' => post_str('statut', Vocab::stored(db(), 'statut_tache', 'not_started')),
        'date_debut' => post_str('date_debut'),
        'date_fin' => post_str('date_fin'),
        'notes' => post_str('notes'),
    ];

    // Redirige vers la page d'origine (pas la fiche d'édition complète) et signale le champ en
    // cause via set_field_error(), pour le surligner sur place plutôt que de forcer l'ouverture
    // d'un formulaire pour corriger une simple date — même principe que livraison_save() dans
    // LivraisonController.php et task_save() dans TaskController.php.
    if ($data['date_debut'] && $data['date_fin'] && $data['date_fin'] < $data['date_debut']) {
        Flash::error(__('La date de fin ne peut pas être antérieure à la date de début.'));
        if ($id !== null) {
            set_field_error('phase', $id, 'date_fin');
        }
        redirect(safe_retour('/phases', '/phases'));
    }

    if ($id === null) {
        $data['vehicule_id'] = $vehiculeId;
        db()->prepare('INSERT INTO phases (vehicule_id, nom, ordre, statut, date_debut, date_fin, notes)
            VALUES (:vehicule_id, :nom, :ordre, :statut, :date_debut, :date_fin, :notes)')->execute($data);
        Flash::success(__('Phase ajoutée.'));
    } else {
        $data['id'] = $id;
        db()->prepare('UPDATE phases SET nom = :nom, ordre = :ordre, statut = :statut,
                date_debut = :date_debut, date_fin = :date_fin, notes = :notes
            WHERE id = :id')->execute($data);
        // Couplage statut phase -> tâches (voir aussi phase_completer_si_taches_terminees(), pour
        // le sens inverse) : une phase marquée "Terminé" entraîne toutes ses tâches, avancement
        // compris — cohérent avec le même couplage déjà appliqué au niveau d'une tâche seule
        // (voir task_update_statut() dans TaskController.php).
        if (Vocab::is($data['statut'], 'done')) {
            db()->prepare('UPDATE tasks SET statut = ?, pct_termine = 100 WHERE phase_id = ?')
                ->execute([Vocab::stored(db(), 'statut_tache', 'done'), $id]);
        }
        // Les dates saisies ci-dessus (formulaire complet, éditeur inline ou glissé Gantt) ne
        // valent que tant qu'aucune tâche liée n'a de date propre : dès que c'est le cas, elles
        // sont immédiatement recalculées et écrasées (voir phase_recalculer_dates()) — source
        // unique de vérité, quelle que soit l'origine de l'appel.
        phase_recalculer_dates($id);
        Flash::success(__('Phase mise à jour.'));
    }
}

/**
 * Recalcule les dates d'une phase à partir de ses tâches liées : début = la plus proche des dates
 * de début, fin = la plus lointaine des échéances (voir la demande utilisateur — la phase doit
 * couvrir exactement la période de ses tâches). Une tâche sans l'une des deux dates utilise
 * l'autre à sa place (même repli que Charts::gantt()/ganttPhases()). N'écrase rien si aucune tâche
 * liée n'a de date : la phase reste alors modifiable à la main (voir phase_a_taches_datees()).
 */
function phase_recalculer_dates(int $phaseId): void
{
    $stmt = db()->prepare('SELECT date_debut, echeance FROM tasks
        WHERE phase_id = ? AND (date_debut IS NOT NULL OR echeance IS NOT NULL)');
    $stmt->execute([$phaseId]);
    $taches = $stmt->fetchAll();
    if (!$taches) {
        return;
    }

    $debut = null;
    $fin = null;
    foreach ($taches as $t) {
        $s = $t['date_debut'] ?: $t['echeance'];
        $e = $t['echeance'] ?: $t['date_debut'];
        if ($debut === null || $s < $debut) {
            $debut = $s;
        }
        if ($fin === null || $e > $fin) {
            $fin = $e;
        }
    }

    db()->prepare('UPDATE phases SET date_debut = :date_debut, date_fin = :date_fin WHERE id = :id')
        ->execute(['date_debut' => $debut, 'date_fin' => $fin, 'id' => $phaseId]);
}

/**
 * Vrai si au moins une tâche liée à cette phase a une date (début ou échéance) — dans ce cas ses
 * dates sont calculées automatiquement (voir phase_recalculer_dates()) et ne doivent plus être
 * modifiables à la main, ni dans le tableau (liste/Gantt) ni dans le formulaire complet. Utilisé
 * là où l'information n'est pas déjà disponible via la colonne dates_calculees de phase_index().
 */
function phase_a_taches_datees(int $phaseId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM tasks
        WHERE phase_id = ? AND (date_debut IS NOT NULL OR echeance IS NOT NULL) LIMIT 1');
    $stmt->execute([$phaseId]);
    return (bool)$stmt->fetchColumn();
}

/**
 * Sens inverse du couplage ci-dessus : si toutes les tâches d'une phase sont désormais
 * "Terminé" (donc son avancement affiché à 100 %, voir phase_index()), la phase elle-même passe
 * automatiquement à "Terminé" ; dès qu'une tâche est commencée, une phase « Non commencé » ou « Planifié »
 * passe à « En cours ». Appelé après chaque sauvegarde de tâche (voir task_save() dans
 * TaskController.php) qui a une phase associée.
 */
function phase_completer_si_taches_terminees(int $phaseId): void
{
    $stmt = db()->prepare("SELECT COUNT(*) AS total, SUM(" . Vocab::sqlIn('statut', ['done']) . ') AS terminees FROM tasks WHERE phase_id = ?');
    $stmt->execute([$phaseId]);
    $row = $stmt->fetch();
    if ((int)$row['total'] > 0 && (int)$row['total'] === (int)$row['terminees']) {
        db()->prepare('UPDATE phases SET statut = ? WHERE id = ? AND ' . Vocab::sqlIn('statut', ['done'], true))
            ->execute([Vocab::stored(db(), 'statut_tache', 'done'), $phaseId]);
    } else {
        phase_demarrer_si_taches_commencees($phaseId);
    }
}

/**
 * Une tâche est commencée (« En cours », terminée ou avec un avancement) : la phase passe « En cours » si elle
 * n'avait pas démarré (« Non commencé » ou « Planifié »). Plusieurs phases peuvent être en cours en même temps ;
 * une phase « En attente », « Bloqué » ou « Terminé » n'est jamais modifiée ici. Appelé après chaque
 * enregistrement de tâche (via phase_completer_si_taches_terminees()) et à l'affichage de la page Phases.
 */
function phase_demarrer_si_taches_commencees(int $phaseId): void
{
    $stmt = db()->prepare('SELECT 1 FROM tasks WHERE phase_id = ? AND (' . Vocab::sqlIn('statut', ['in_progress', 'done']) . ' OR pct_termine > 0) LIMIT 1');
    $stmt->execute([$phaseId]);
    if ($stmt->fetchColumn()) {
        db()->prepare('UPDATE phases SET statut = ? WHERE id = ? AND ' . Vocab::sqlIn('statut', ['not_started', 'scheduled']))
            ->execute([Vocab::stored(db(), 'statut_tache', 'in_progress'), $phaseId]);
    }
}
