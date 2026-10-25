<?php

const GALERIE_EXTENSIONS = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

function galerie_index(array $params): void
{
    $vehiculeId = current_vehicule_id();

    $sql = "SELECT g.*,
            t.titre AS task_titre,
            COALESCE(ph_direct.id, ph_task.id) AS phase_effective_id,
            COALESCE(ph_direct.nom, ph_task.nom) AS phase_effective_nom,
            COALESCE(ph_direct.ordre, ph_task.ordre) AS phase_effective_ordre
        FROM galerie_photos g
        LEFT JOIN phases ph_direct ON ph_direct.id = g.phase_id
        LEFT JOIN tasks t ON t.id = g.task_id
        LEFT JOIN phases ph_task ON ph_task.id = t.phase_id
        WHERE g.vehicule_id = ?
        ORDER BY (phase_effective_ordre IS NULL), phase_effective_ordre, (t.id IS NULL), t.ordre, g.date_prise, g.id";
    $stmt = db()->prepare($sql);
    $stmt->execute([$vehiculeId]);

    // Deux niveaux — phase puis tâche — plutôt qu'une simple liste de photos par phase : sur un
    // chantier avancé, une phase peut réunir des dizaines de photos de tâches très différentes,
    // les mélanger toutes rendait la recherche d'une photo précise pénible. "Sans tâche" (photos
    // rattachées directement à la phase) reste en dernier grâce au tri SQL ci-dessus.
    $groupes = [];
    foreach ($stmt->fetchAll() as $photo) {
        // Vignette affichée dans la grille si elle existe (photos uploadées avec GD disponible),
        // sinon repli sur la photo complète (voir galerie_upload()) — la visionneuse (lightbox)
        // continue elle de pointer vers $photo['chemin'], toujours la photo complète.
        $thumbChemin = galerie_thumb_chemin($photo['chemin']);
        $photo['chemin_miniature'] = is_file(dirname(__DIR__, 2) . $thumbChemin) ? $thumbChemin : $photo['chemin'];

        $phaseCle = $photo['phase_effective_nom'] ?? 'Sans phase';
        $tacheCle = $photo['task_titre'] ?? 'Sans tâche';
        $groupes[$phaseCle][$tacheCle][] = $photo;
    }

    $phasesStmt = db()->prepare('SELECT id, nom FROM phases WHERE vehicule_id = ? ORDER BY ordre');
    $phasesStmt->execute([$vehiculeId]);

    $tasksStmt = db()->prepare("SELECT t.id, t.titre, t.numero, ph.nom AS phase_nom
        FROM tasks t LEFT JOIN phases ph ON ph.id = t.phase_id
        WHERE t.vehicule_id = ? ORDER BY (ph.ordre IS NULL), ph.ordre, t.ordre");
    $tasksStmt->execute([$vehiculeId]);

    View::render('galerie/index', [
        'pageTitle' => __('Galerie photos'),
        'groupes' => $groupes,
        'phases' => $phasesStmt->fetchAll(),
        'tasks' => $tasksStmt->fetchAll(),
    ]);
}

function galerie_upload(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    if (!$vehiculeId) {
        redirect('/galerie');
    }

    // Un jeu de champs par photo (mêmes index que $_FILES['photos']).
    $phaseIds = $_POST['phase_id'] ?? [];
    $taskIds = $_POST['task_id'] ?? [];
    $legendes = $_POST['legende'] ?? [];
    $datesManuelles = $_POST['date_prise'] ?? [];

    $fichiers = $_FILES['photos'] ?? null;
    if (!$fichiers || empty($fichiers['name'][0])) {
        Flash::error(__('Choisissez au moins une photo à ajouter.'));
        redirect('/galerie');
    }

    $dir = galerie_photos_dir();
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    uploads_dir_protect($dir);

    $gdOk = extension_loaded('gd');
    $thumbsDir = $dir . '/thumbs';
    if ($gdOk && !is_dir($thumbsDir)) {
        mkdir($thumbsDir, 0775, true);
    }

    $ajoutees = 0;
    $count = count($fichiers['name']);
    for ($i = 0; $i < $count; $i++) {
        if (($fichiers['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        if ($fichiers['size'][$i] > 8 * 1024 * 1024) {
            Flash::error(__f('« %s » dépasse 8 Mo et a été ignorée.', $fichiers['name'][$i]));
            continue;
        }

        $tmpName = $fichiers['tmp_name'][$i];
        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false || !isset(GALERIE_EXTENSIONS[$imageInfo[2]])) {
            Flash::error(__f('« %s » n\'est pas une image JPEG, PNG ou WebP valide.', $fichiers['name'][$i]));
            continue;
        }

        // Date de prise de vue lue depuis le fichier temporaire d'origine : après conversion en
        // WebP l'EXIF n'est plus présent sur le fichier final.
        $dateManuelle = trim((string)($datesManuelles[$i] ?? '')) ?: null;
        $datePrise = galerie_date_prise($tmpName, $imageInfo[2]) ?? $dateManuelle ?? date('Y-m-d');

        // Convertit systématiquement en WebP (poids réduit, très grande qualité conservée) et
        // génère la vignette de la vue liste. Repli sur le fichier tel quel si GD est indisponible
        // ou si le décodage échoue (hébergement sans l'extension, image corrompue…) — la galerie
        // affiche alors la photo complète à la place de la vignette (voir galerie_index()).
        $img = $gdOk ? image_load_oriented($tmpName, $imageInfo[2]) : false;
        if ($img !== false) {
            $filename = 'photo-' . $vehiculeId . '-' . bin2hex(random_bytes(5)) . '.webp';
            $saved = image_save_webp($img, $dir . '/' . $filename, IMAGE_WEBP_QUALITY);
            $thumb = image_resized_copy($img, IMAGE_THUMB_MAX_DIM);
            image_save_webp($thumb, $thumbsDir . '/' . $filename, IMAGE_THUMB_QUALITY);
            if ($thumb !== $img) {
                imagedestroy($thumb);
            }
            imagedestroy($img);
            if (!$saved) {
                Flash::error(__f('« %s » n\'a pas pu être enregistrée.', $fichiers['name'][$i]));
                continue;
            }
        } else {
            $filename = 'photo-' . $vehiculeId . '-' . bin2hex(random_bytes(5)) . '.' . GALERIE_EXTENSIONS[$imageInfo[2]];
            if (!move_uploaded_file($tmpName, $dir . '/' . $filename)) {
                continue;
            }
        }

        $phaseId = ((int)($phaseIds[$i] ?? 0)) ?: null;
        $taskId = ((int)($taskIds[$i] ?? 0)) ?: null;
        $legende = trim((string)($legendes[$i] ?? '')) ?: null;

        db()->prepare('INSERT INTO galerie_photos (vehicule_id, phase_id, task_id, chemin, legende, date_prise)
            VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$vehiculeId, $phaseId, $taskId, '/uploads/galerie/' . $filename, $legende, $datePrise]);
        $ajoutees++;
    }

    if ($ajoutees > 0) {
        Flash::success(_nf('Photo ajoutée.', '%d photos ajoutées.', $ajoutees));
    }
    redirect('/galerie');
}

function galerie_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $photo = galerie_find($id);
    if (!$photo) {
        redirect('/galerie');
    }

    $data = [
        'id' => $id,
        'phase_id' => post_int('phase_id') ?: null,
        'task_id' => post_int('task_id') ?: null,
        'legende' => post_str('legende'),
        'date_prise' => post_str('date_prise') ?? $photo['date_prise'],
    ];
    db()->prepare('UPDATE galerie_photos SET phase_id = :phase_id, task_id = :task_id,
            legende = :legende, date_prise = :date_prise
        WHERE id = :id')->execute($data);
    Flash::success(__('Photo mise à jour.'));
    redirect('/galerie');
}

function galerie_delete_selection(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['photo_ids'] ?? []))));
    if (!$ids) {
        Flash::error(__('Aucune photo sélectionnée.'));
        redirect('/galerie');
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, chemin FROM galerie_photos WHERE vehicule_id = ? AND id IN ($placeholders)");
    $stmt->execute(array_merge([$vehiculeId], $ids));
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        $full = dirname(__DIR__, 2) . $row['chemin'];
        if (is_file($full)) {
            unlink($full);
        }
        $thumb = dirname(__DIR__, 2) . galerie_thumb_chemin($row['chemin']);
        if (is_file($thumb)) {
            unlink($thumb);
        }
    }

    $deleteStmt = db()->prepare("DELETE FROM galerie_photos WHERE vehicule_id = ? AND id IN ($placeholders)");
    $deleteStmt->execute(array_merge([$vehiculeId], $ids));

    $count = count($rows);
    Flash::success(_nf('Photo supprimée.', '%d photos supprimées.', $count));
    redirect('/galerie');
}

/**
 * Modifie en un seul aller la phase et/ou la tâche d'un lot de photos sélectionnées.
 * Un champ absent du POST (valeur "") n'est pas touché ; "0" efface la valeur (« — Aucune — »).
 */
function galerie_bulk_update(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    $ids = array_values(array_unique(array_map('intval', (array)($_POST['photo_ids'] ?? []))));
    if (!$ids) {
        Flash::error(__('Aucune photo sélectionnée.'));
        redirect('/galerie');
    }

    $sets = [];
    $args = [];
    $phaseRaw = trim((string)($_POST['phase_id'] ?? ''));
    if ($phaseRaw !== '') {
        $sets[] = 'phase_id = ?';
        $args[] = ((int)$phaseRaw) ?: null;
    }
    $taskRaw = trim((string)($_POST['task_id'] ?? ''));
    if ($taskRaw !== '') {
        $sets[] = 'task_id = ?';
        $args[] = ((int)$taskRaw) ?: null;
    }
    if (!$sets) {
        Flash::error(__('Choisissez au moins un champ à modifier (phase ou tâche).'));
        redirect('/galerie');
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = 'UPDATE galerie_photos SET ' . implode(', ', $sets) . " WHERE vehicule_id = ? AND id IN ($placeholders)";
    db()->prepare($sql)->execute(array_merge($args, [$vehiculeId], $ids));

    $count = count($ids);
    Flash::success(_nf('Photo mise à jour.', '%d photos mises à jour.', $count));
    redirect('/galerie');
}

function galerie_delete(array $params): void
{
    Csrf::verifyOrFail();
    $photo = galerie_find((int)$params['id']);
    if ($photo) {
        $full = dirname(__DIR__, 2) . $photo['chemin'];
        if (is_file($full)) {
            unlink($full);
        }
        $thumb = dirname(__DIR__, 2) . galerie_thumb_chemin($photo['chemin']);
        if (is_file($thumb)) {
            unlink($thumb);
        }
        db()->prepare('DELETE FROM galerie_photos WHERE id = ?')->execute([$photo['id']]);
        Flash::success(__('Photo supprimée.'));
    }
    redirect('/galerie');
}

function galerie_find(int $id): array|false
{
    $stmt = db()->prepare('SELECT * FROM galerie_photos WHERE id = ? AND vehicule_id = ?');
    $stmt->execute([$id, current_vehicule_id()]);
    return $stmt->fetch();
}

/** Dossier local de stockage des photos de galerie. */
function galerie_photos_dir(): string
{
    return dirname(__DIR__, 2) . '/uploads/galerie';
}

/** Chemin web de la vignette correspondant à une photo, par convention (sous-dossier thumbs/). */
function galerie_thumb_chemin(string $chemin): string
{
    return str_replace('/uploads/galerie/', '/uploads/galerie/thumbs/', $chemin);
}

/**
 * Date de prise de vue à partir de l'EXIF (DateTimeOriginal en priorité), si l'extension
 * exif est disponible et que le fichier en contient. Retourne null sinon (repli côté appelant
 * sur la date saisie manuellement, ou la date du jour).
 */
function galerie_date_prise(string $chemin, int $imageType): ?string
{
    if ($imageType !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return null;
    }
    $exif = @exif_read_data($chemin);
    if ($exif === false) {
        return null;
    }
    $brut = $exif['DateTimeOriginal'] ?? $exif['DateTimeDigitized'] ?? $exif['DateTime'] ?? null;
    if (!$brut) {
        return null;
    }
    $dt = DateTime::createFromFormat('Y:m:d H:i:s', $brut);
    return $dt ? $dt->format('Y-m-d') : null;
}

/** Pose/retire le cœur d'une photo (appelé en AJAX depuis la galerie, répond en JSON). */
function galerie_favori(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');
    $photo = galerie_find((int)$params['id']);
    if (!$photo) {
        http_response_code(404);
        echo json_encode(['ok' => false]);
        return;
    }
    $favori = $photo['favori'] ? 0 : 1;
    db()->prepare('UPDATE galerie_photos SET favori = ? WHERE id = ?')->execute([$favori, $photo['id']]);
    echo json_encode(['ok' => true, 'favori' => (bool)$favori]);
}
