<?php

/** Colonnes triables du suivi des livraisons (clé GET « tri » => expression SQL ORDER BY). */
const LIVRAISON_SORT_COLUMNS = [
    'article' => 'l.article',
    'fournisseur' => 'l.fournisseur',
    'date_commande' => 'l.date_commande',
    'date_prevue' => 'l.date_livraison_prevue',
    'date_reelle' => 'l.date_livraison_reelle',
    'statut' => 'lvs.ordre',
    'retard' => 'jours_retard',
    'delai' => 'delai_jours',
];

function livraison_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    livraisons_marquer_en_retard($vehiculeId);
    $filtreStatuts = get_filter_values('statut');
    $recherche = trim((string)($_GET['recherche'] ?? ''));
    $triDemande = (string)($_GET['tri'] ?? '');
    $tri = array_key_exists($triDemande, LIVRAISON_SORT_COLUMNS) ? $triDemande : 'statut';
    $direction = ($_GET['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

    $where = ['l.vehicule_id = ?'];
    $args = [$vehiculeId];
    add_in_clause($where, $args, 'l.statut', $filtreStatuts);
    if ($recherche !== '') {
        $where[] = '(l.article LIKE ? OR l.fournisseur LIKE ? OR l.notes LIKE ?)';
        $like = '%' . $recherche . '%';
        $args[] = $like;
        $args[] = $like;
        $args[] = $like;
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $sqlDirection = strtoupper($direction);
    $orderBy = LIVRAISON_SORT_COLUMNS[$tri] . " $sqlDirection";

    $sql = "SELECT l.*,
            GREATEST(DATEDIFF(COALESCE(l.date_livraison_reelle, CURDATE()), l.date_livraison_prevue), 0) AS jours_retard,
            DATEDIFF(COALESCE(l.date_livraison_reelle, l.date_livraison_prevue), l.date_commande) AS delai_jours
        FROM livraisons l
        LEFT JOIN listes_valeurs lvs ON lvs.type = 'statut_livraison' AND lvs.valeur = l.statut
        $whereSql
        ORDER BY $orderBy";
    $stmt = db()->prepare($sql);
    $stmt->execute($args);

    $piecesStmt = db()->prepare('SELECT id, nom, fournisseur FROM pieces WHERE vehicule_id = ? ORDER BY nom');
    $piecesStmt->execute([$vehiculeId]);
    $pieces = $piecesStmt->fetchAll();

    View::render('livraisons/index', [
        'pageTitle' => 'Suivi des livraisons',
        'livraisons' => $stmt->fetchAll(),
        'pieces' => $pieces,
        'statuts' => listes_valeurs('statut_livraison'),
        'filtreStatuts' => $filtreStatuts,
        'recherche' => $recherche,
        'tri' => $tri,
        'direction' => $direction,
    ]);
}

function livraison_create(array $params): void
{
    Csrf::verifyOrFail();
    livraison_save(null);
    redirect(safe_retour('/livraisons', '/livraisons'));
}

function livraison_edit(array $params): void
{
    $livraison = livraison_find((int)$params['id']);
    if (!$livraison) {
        redirect('/livraisons');
    }
    $piecesStmt = db()->prepare('SELECT id, nom, fournisseur FROM pieces WHERE vehicule_id = ? ORDER BY nom');
    $piecesStmt->execute([current_vehicule_id()]);

    View::render('livraisons/edit', [
        'pageTitle' => 'Modifier une livraison',
        'livraison' => $livraison,
        'pieces' => $piecesStmt->fetchAll(),
        'statuts' => listes_valeurs('statut_livraison'),
    ]);
}

function livraison_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!livraison_find($id)) {
        redirect('/livraisons');
    }
    livraison_save($id);
    redirect(safe_retour('/livraisons', '/livraisons'));
}

/**
 * Change uniquement le statut d'une livraison depuis le <select> intégré au tableau (voir
 * badge_select() dans helpers.php) : recharge l'enregistrement existant, ne remplace que le
 * statut, puis rappelle livraison_save() normalement — pour préserver ses effets de bord
 * (synchronisation de la pièce liée à "Livré"/"Remboursé"...) sans les dupliquer ici.
 */
function livraison_update_statut(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = livraison_find($id);
    if (!$existing) {
        redirect('/livraisons');
    }

    $nouveauStatut = post_str('statut', $existing['statut']);
    $dateReelle = $existing['date_livraison_reelle'];
    if ($nouveauStatut === 'Livré' && !$dateReelle) {
        // Même convention que la déduction statut/dates du formulaire complet (voir
        // assets/app.js) : passer directement à "Livré" fixe la date de réception si absente.
        $dateReelle = date('Y-m-d');
    }
    // Lu avant d'écraser $_POST ci-dessous (safe_retour() lirait sinon la reconstitution de
    // l'enregistrement plutôt que la vraie page d'origine).
    $retour = safe_retour('/livraisons', '/livraisons');

    $_POST = [
        'article' => $existing['article'],
        'piece_id' => $existing['piece_id'] !== null ? (string)$existing['piece_id'] : '',
        'fournisseur' => $existing['fournisseur'] ?? '',
        'date_commande' => $existing['date_commande'] ?? '',
        'date_livraison_prevue' => $existing['date_livraison_prevue'] ?? '',
        'date_livraison_reelle' => $dateReelle ?? '',
        'statut' => $nouveauStatut,
        'notes' => $existing['notes'] ?? '',
    ];
    livraison_save($id);
    redirect($retour);
}

function livraison_delete(array $params): void
{
    Csrf::verifyOrFail();
    delete_owned('livraisons', (int)$params['id'], 'Livraison supprimée.');
    redirect(safe_retour('/livraisons', '/livraisons'));
}

function livraison_find(int $id): array|false
{
    return find_owned('livraisons', $id);
}

function livraison_save(?int $id): void
{
    $article = post_str('article');
    $pieceId = post_int('piece_id') ?: null;
    $vehiculeId = current_vehicule_id();
    if ((!$article && !$pieceId) || !$vehiculeId) {
        Flash::error('Renseigne un article, ou choisis une pièce liée.');
        redirect($id ? "/livraisons/{$id}/edit" : '/livraisons');
    }
    if (!$article && $pieceId) {
        $pieceStmt = db()->prepare('SELECT nom FROM pieces WHERE id = ? AND vehicule_id = ?');
        $pieceStmt->execute([$pieceId, $vehiculeId]);
        $article = $pieceStmt->fetchColumn() ?: 'Article';
    }

    // Pour ne répercuter le passage à "Livré" sur la pièce liée (ci-dessous) que lors de la
    // transition elle-même, pas à chaque enregistrement d'une livraison déjà livrée.
    $ancienStatut = $id !== null ? (livraison_find($id)['statut'] ?? null) : null;

    $data = [
        'piece_id' => $pieceId,
        'article' => $article,
        'fournisseur' => post_str('fournisseur'),
        'date_commande' => post_str('date_commande'),
        'date_livraison_prevue' => post_str('date_livraison_prevue'),
        'date_livraison_reelle' => post_str('date_livraison_reelle'),
        'statut' => post_str('statut', 'Commandé'),
        'notes' => post_str('notes'),
    ];

    if ($id === null) {
        $data['vehicule_id'] = $vehiculeId;
        db()->prepare('INSERT INTO livraisons
            (vehicule_id, piece_id, article, fournisseur, date_commande, date_livraison_prevue, date_livraison_reelle, statut, notes)
            VALUES (:vehicule_id, :piece_id, :article, :fournisseur, :date_commande, :date_livraison_prevue, :date_livraison_reelle, :statut, :notes)')
            ->execute($data);
        Flash::success('Livraison ajoutée.');
    } else {
        $data['id'] = $id;
        db()->prepare('UPDATE livraisons SET piece_id = :piece_id, article = :article, fournisseur = :fournisseur,
                date_commande = :date_commande, date_livraison_prevue = :date_livraison_prevue,
                date_livraison_reelle = :date_livraison_reelle, statut = :statut, notes = :notes
            WHERE id = :id')->execute($data);
        Flash::success('Livraison mise à jour.');
    }

    // La livraison vient de passer à "Livré" et est liée à une pièce suivie : répercute le
    // statut sur celle-ci (voir piece_marquer_livree() dans PieceController.php) — sens inverse
    // de la création automatique dans piece_save().
    if ($pieceId && $data['statut'] === 'Livré' && $ancienStatut !== 'Livré') {
        piece_marquer_livree($pieceId);
    } elseif ($pieceId && $data['statut'] === 'Remboursé' && $ancienStatut !== 'Remboursé') {
        // Remboursement : la pièce n'est plus en cours d'acquisition, elle redevient "à
        // commander" plutôt que de rester figée "Commandé"/"Livré" alors qu'elle n'est plus
        // possédée. Toast séparé (les deux s'empilent, voir Flash::set()) pour que ce changement
        // ne passe pas inaperçu derrière le message de sauvegarde de la livraison elle-même.
        piece_marquer_a_prevoir($pieceId);
        Flash::success('La pièce liée a été repassée en « À prévoir » suite au remboursement.');
    }
}

/**
 * Bascule automatiquement "En retard" les livraisons dont la date prévue est dépassée sans avoir
 * été reçues — un statut qui resterait sinon figé au dernier choix manuel de l'utilisateur
 * (Commandé, En transit…) tant que personne ne pense à venir le corriger. Appelée à chaque
 * affichage de la liste (voir livraison_index()) : cette application n'a pas de tâche planifiée.
 */
function livraisons_marquer_en_retard(int $vehiculeId): void
{
    db()->prepare("UPDATE livraisons SET statut = 'En retard'
            WHERE vehicule_id = ?
              AND date_livraison_prevue IS NOT NULL
              AND date_livraison_prevue < CURDATE()
              AND date_livraison_reelle IS NULL
              AND statut NOT IN ('Livré', 'En retard', 'Remb. en cours', 'Remboursé')")
        ->execute([$vehiculeId]);
}

/**
 * Crée automatiquement une livraison quand une pièce passe au statut "Commandé" (voir
 * piece_save()) : reprend l'article et le fournisseur de la pièce comme point de départ, avec la
 * date de commande du jour — la date de livraison prévue et le lien de suivi (champ "Suivi",
 * toujours la colonne "fournisseur" en base) restent à compléter à la main, via le lien du
 * message de succès affiché à l'utilisateur.
 */
function livraison_creer_depuis_piece(int $pieceId, string $nom, ?string $fournisseur): int
{
    db()->prepare('INSERT INTO livraisons (vehicule_id, piece_id, article, fournisseur, date_commande, statut)
        VALUES (:vehicule_id, :piece_id, :article, :fournisseur, :date_commande, :statut)')
        ->execute([
            'vehicule_id' => current_vehicule_id(),
            'piece_id' => $pieceId,
            'article' => $nom,
            'fournisseur' => $fournisseur,
            'date_commande' => date('Y-m-d'),
            'statut' => 'Commandé',
        ]);
    return (int)db()->lastInsertId();
}

/**
 * Marque "Livré" les livraisons liées à une pièce qui vient de l'être (voir piece_save() dans
 * PieceController.php). Une pièce n'a normalement qu'une livraison active à la fois, mais la
 * mise à jour porte sur toutes celles pas déjà "Livré" plutôt que de supposer laquelle est la
 * bonne. La date de réception est renseignée si absente (même convention que la déduction
 * statut/dates côté client, voir assets/app.js).
 */
function livraisons_marquer_livrees(int $pieceId): void
{
    db()->prepare("UPDATE livraisons SET statut = 'Livré',
            date_livraison_reelle = COALESCE(date_livraison_reelle, CURDATE())
        WHERE piece_id = ? AND statut <> 'Livré'")
        ->execute([$pieceId]);
}
