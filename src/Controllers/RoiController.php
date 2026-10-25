<?php

function roi_index(array $params): void
{
    $pdo = db();
    $vehiculeId = current_vehicule_id();

    $stmt = $pdo->prepare('SELECT * FROM roi_hypotheses WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    $hypotheses = $stmt->fetch() ?: [
        'vehicule_id' => $vehiculeId, 'valeur_revente_estimee' => 0, 'mois_possession' => 12, 'notes' => null,
    ];

    $coutStmt = $pdo->prepare('SELECT
            COALESCE(SUM(quantite * cout_unit_reel), 0) AS reel,
            COALESCE(SUM(quantite * cout_unit_prevu), 0) AS prevu
        FROM pieces WHERE vehicule_id = ?');
    $coutStmt->execute([$vehiculeId]);
    $couts = $coutStmt->fetch();
    $coutTotalReel = (float)$couts['reel'];
    $coutTotalPrevu = (float)$couts['prevu'];

    $scenariosStmt = $pdo->prepare('SELECT * FROM roi_scenarios WHERE vehicule_id = ? ORDER BY ordre, id');
    $scenariosStmt->execute([$vehiculeId]);
    $scenarios = $scenariosStmt->fetchAll();
    foreach ($scenarios as &$s) {
        $valeurRevente = $hypotheses['valeur_revente_estimee'] * $s['mult_valeur_revente'];
        $coutTotal = $coutTotalReel * $s['mult_cout_total'];
        $s['valeur_revente'] = $valeurRevente;
        $s['cout_total'] = $coutTotal;
        $s['profit'] = $valeurRevente - $coutTotal;
        $s['roi'] = $coutTotal > 0 ? ($valeurRevente - $coutTotal) / $coutTotal * 100 : 0;
    }
    unset($s);

    View::render('roi/index', [
        'pageTitle' => __('Prévision ROI'),
        'hypotheses' => $hypotheses,
        'coutTotalReel' => $coutTotalReel,
        'coutTotalPrevu' => $coutTotalPrevu,
        'scenarios' => $scenarios,
    ]);
}

function roi_update_hypotheses(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    db()->prepare('INSERT INTO roi_hypotheses (vehicule_id, valeur_revente_estimee, mois_possession, notes) VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE valeur_revente_estimee = VALUES(valeur_revente_estimee),
            mois_possession = VALUES(mois_possession), notes = VALUES(notes)')
        ->execute([
            $vehiculeId,
            post_float('valeur_revente_estimee', 0),
            post_int('mois_possession', 12),
            post_str('notes'),
        ]);
    Flash::success(__('Hypothèses mises à jour.'));
    redirect('/roi');
}

function roi_scenario_create(array $params): void
{
    Csrf::verifyOrFail();
    roi_scenario_save(null);
    redirect('/roi');
}

function roi_scenario_edit(array $params): void
{
    $scenario = roi_scenario_find((int)$params['id']);
    if (!$scenario) {
        redirect('/roi');
    }
    View::render('roi/scenario_edit', [
        'pageTitle' => __('Modifier un scénario'),
        'scenario' => $scenario,
    ]);
}

function roi_scenario_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!roi_scenario_find($id)) {
        redirect('/roi');
    }
    roi_scenario_save($id);
    redirect('/roi');
}

function roi_scenario_delete(array $params): void
{
    Csrf::verifyOrFail();
    if (roi_scenario_find((int)$params['id'])) {
        db()->prepare('DELETE FROM roi_scenarios WHERE id = ?')->execute([(int)$params['id']]);
        Flash::success(__('Scénario supprimé.'));
    }
    redirect('/roi');
}

function roi_scenario_find(int $id): array|false
{
    $stmt = db()->prepare('SELECT * FROM roi_scenarios WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([$id, current_vehicule_id()]);
    return $stmt->fetch();
}

function roi_scenario_save(?int $id): void
{
    $nom = post_str('nom');
    $vehiculeId = current_vehicule_id();
    if (!$nom || !$vehiculeId) {
        Flash::error(__('Le nom du scénario est obligatoire.'));
        redirect($id ? "/roi/scenarios/{$id}/edit" : '/roi');
    }

    $data = [
        'nom' => $nom,
        'mult_valeur_revente' => post_float('mult_valeur_revente', 1),
        'mult_cout_total' => post_float('mult_cout_total', 1),
        'ordre' => max(0, post_int('ordre', 0)),
    ];

    if ($id === null) {
        $data['vehicule_id'] = $vehiculeId;
        db()->prepare('INSERT INTO roi_scenarios (vehicule_id, nom, mult_valeur_revente, mult_cout_total, ordre)
            VALUES (:vehicule_id, :nom, :mult_valeur_revente, :mult_cout_total, :ordre)')->execute($data);
        Flash::success(__('Scénario ajouté.'));
    } else {
        $data['id'] = $id;
        db()->prepare('UPDATE roi_scenarios SET nom = :nom, mult_valeur_revente = :mult_valeur_revente,
                mult_cout_total = :mult_cout_total, ordre = :ordre
            WHERE id = :id')->execute($data);
        Flash::success(__('Scénario mis à jour.'));
    }
}
