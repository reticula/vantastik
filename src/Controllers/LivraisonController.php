<?php

/**
 * Statuts de livraison représentant une pièce en cours d'acquisition mais pas encore reçue (voir
 * livraison_save()) : une pièce liée à une livraison dans l'un de ces statuts est marquée
 * "Commandé" (piece_marquer_commandee() dans PieceController.php), qu'elle vienne d'être créée
 * commandée ou simplement ajoutée après coup à une livraison déjà dans cet état.
 */
const LIVRAISON_STATUTS_EN_COURS = ['Commandé', 'En transit', 'En attente', 'En retard'];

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
    // Tri par statut : à statut égal, la livraison la plus récente (date reçue, à défaut prévue)
    // d'abord, quel que soit le sens du tri sur le statut.
    if ($tri === 'statut') {
        $orderBy .= ', COALESCE(l.date_livraison_reelle, l.date_livraison_prevue) DESC, l.id DESC';
    }

    $sql = "SELECT l.*,
            GREATEST(DATEDIFF(COALESCE(l.date_livraison_reelle, CURDATE()), l.date_livraison_prevue), 0) AS jours_retard,
            DATEDIFF(COALESCE(l.date_livraison_reelle, l.date_livraison_prevue), l.date_commande) AS delai_jours
        FROM livraisons l
        LEFT JOIN listes_valeurs lvs ON lvs.type = 'statut_livraison' AND lvs.valeur = l.statut
        $whereSql
        ORDER BY $orderBy";
    $stmt = db()->prepare($sql);
    $stmt->execute($args);

    $piecesStmt = db()->prepare('SELECT id, nom, fournisseur, cout_unit_reel FROM pieces WHERE vehicule_id = ? ORDER BY nom');
    $piecesStmt->execute([$vehiculeId]);
    $pieces = $piecesStmt->fetchAll();

    $livraisons = $stmt->fetchAll();

    View::render('livraisons/index', [
        'pageTitle' => 'Suivi des livraisons',
        'livraisons' => $livraisons,
        'pieces' => $pieces,
        'pieceLieesParLivraison' => livraisons_pieces_map(array_column($livraisons, 'id')),
        'statuts' => listes_valeurs('statut_livraison'),
        'filtreStatuts' => $filtreStatuts,
        'recherche' => $recherche,
        'tri' => $tri,
        'direction' => $direction,
        'fieldError' => pull_field_error(),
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
    $piecesStmt = db()->prepare('SELECT id, nom, fournisseur, cout_unit_reel FROM pieces WHERE vehicule_id = ? ORDER BY nom');
    $piecesStmt->execute([current_vehicule_id()]);

    View::render('livraisons/edit', [
        'pageTitle' => 'Modifier une livraison',
        'livraison' => $livraison,
        'pieces' => $piecesStmt->fetchAll(),
        'pieceLiees' => livraison_pieces($livraison['id']),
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
        'piece_ids' => array_map('strval', array_column(livraison_pieces($id), 'id')),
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

/**
 * Ne change qu'une des trois dates d'une livraison (commande/prévue/réelle) depuis l'édition
 * directe dans le tableau (voir date_inline_input() dans helpers.php) : même principe que
 * livraison_update_statut(), recharge l'enregistrement existant, ne remplace que les dates, puis
 * rappelle livraison_save() normalement. Les trois dates sont soumises ensemble (les deux non
 * modifiées en champs cachés côté vue) pour qu'éditer une seule colonne n'efface pas les autres.
 */
function livraison_update_dates(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = livraison_find($id);
    if (!$existing) {
        redirect('/livraisons');
    }
    // Lu avant d'écraser $_POST ci-dessous (safe_retour() lirait sinon la reconstitution de
    // l'enregistrement plutôt que la vraie page d'origine).
    $retour = safe_retour('/livraisons', '/livraisons');
    $dateReelle = post_str('date_livraison_reelle');

    // Même déduction que le formulaire complet (voir assets/app.js, qui ne s'applique pas ici :
    // cette mini-form n'a pas de <select name="statut">) : une date de réception saisie marque la
    // livraison reçue, sans attendre un changement de statut manuel séparé.
    $statut = $dateReelle ? 'Livré' : $existing['statut'];

    $_POST = [
        'article' => $existing['article'],
        'piece_ids' => array_map('strval', array_column(livraison_pieces($id), 'id')),
        'fournisseur' => $existing['fournisseur'] ?? '',
        'date_commande' => post_str('date_commande'),
        'date_livraison_prevue' => post_str('date_livraison_prevue'),
        'date_livraison_reelle' => $dateReelle,
        'statut' => $statut,
        'notes' => $existing['notes'] ?? '',
        // Repris tel quel (déjà lu dans $retour ci-dessus) : livraison_save() en a besoin pour son
        // propre safe_retour() en cas d'erreur de validation des dates, sinon perdu comme $retour
        // l'aurait été sans la lecture anticipée plus haut.
        '_retour' => $retour,
    ];
    livraison_save($id);
    redirect($retour);
}

function livraison_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    // Lu avant la suppression : la ligne de jonction livraison_pieces disparaît avec elle (ON
    // DELETE CASCADE), donc les pièces concernées ne seraient plus retrouvables après coup.
    $pieceIds = array_column(livraison_pieces($id), 'id');
    delete_owned('livraisons', $id, 'Livraison supprimée.');
    foreach ($pieceIds as $pieceId) {
        piece_resynchroniser_statut_depuis_livraisons($pieceId);
    }
    redirect(safe_retour('/livraisons', '/livraisons'));
}

function livraison_find(int $id): array|false
{
    return find_owned('livraisons', $id);
}

/** Pièces liées à une livraison (voir table de jonction livraison_pieces). */
function livraison_pieces(int $livraisonId): array
{
    $stmt = db()->prepare('SELECT p.id, p.nom, p.cout_unit_reel FROM livraison_pieces lp
        JOIN pieces p ON p.id = lp.piece_id WHERE lp.livraison_id = ? ORDER BY p.nom');
    $stmt->execute([$livraisonId]);
    return $stmt->fetchAll();
}

/**
 * Même chose que livraison_pieces(), pour plusieurs livraisons à la fois (voir livraison_index()) :
 * évite une requête par ligne du tableau pour pré-remplir chaque popover de modification.
 * @param list<int> $livraisonIds
 * @return array<int,array> pièces liées, groupées par livraison_id
 */
function livraisons_pieces_map(array $livraisonIds): array
{
    if (!$livraisonIds) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($livraisonIds), '?'));
    $stmt = db()->prepare("SELECT lp.livraison_id, p.id, p.nom, p.cout_unit_reel
        FROM livraison_pieces lp JOIN pieces p ON p.id = lp.piece_id
        WHERE lp.livraison_id IN ($placeholders) ORDER BY p.nom");
    $stmt->execute($livraisonIds);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int)$row['livraison_id']][] = ['id' => (int)$row['id'], 'nom' => $row['nom'], 'cout_unit_reel' => $row['cout_unit_reel']];
    }
    return $map;
}

/**
 * Recalcule le statut d'une pièce à partir de ses livraisons restantes (voir livraison_delete()) :
 * "Livré" si au moins une est livrée, "Commandé" si au moins une est encore en cours d'acquisition
 * (voir LIVRAISON_STATUTS_EN_COURS), sinon "À prévoir" (plus aucune livraison, ou seulement des
 * remboursées) — recalculé sur l'ensemble plutôt que rétrogradé inconditionnellement, pour ne pas
 * faire régresser à tort une pièce qui reste liée à une autre livraison plus avancée.
 */
function piece_resynchroniser_statut_depuis_livraisons(int $pieceId): void
{
    $stmt = db()->prepare('SELECT l.statut FROM livraisons l
        JOIN livraison_pieces lp ON lp.livraison_id = l.id
        WHERE lp.piece_id = ?');
    $stmt->execute([$pieceId]);
    $statuts = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (in_array('Livré', $statuts, true)) {
        piece_marquer_livree($pieceId);
    } elseif (array_intersect($statuts, LIVRAISON_STATUTS_EN_COURS)) {
        piece_marquer_commandee($pieceId);
    } else {
        piece_marquer_a_prevoir($pieceId);
    }
}

/** Remplace l'ensemble des pièces liées à une livraison par $pieceIds. */
function livraison_sync_pieces(int $livraisonId, array $pieceIds): void
{
    db()->prepare('DELETE FROM livraison_pieces WHERE livraison_id = ?')->execute([$livraisonId]);
    if (!$pieceIds) {
        return;
    }
    $stmt = db()->prepare('INSERT INTO livraison_pieces (livraison_id, piece_id) VALUES (?, ?)');
    foreach ($pieceIds as $pieceId) {
        $stmt->execute([$livraisonId, $pieceId]);
    }
}

/**
 * Complète le coût réel des pièces liées à une livraison qui vient d'être créée : si une pièce
 * n'a pas encore de coût réel renseigné, reprend son coût prévu comme valeur de départ (même
 * logique que le toggle "payé" côté client, voir assets/app.js) plutôt que de le laisser inconnu
 * alors qu'une livraison est désormais en cours.
 */
function livraison_completer_couts_reels(array $pieceIds): void
{
    if (!$pieceIds) {
        return;
    }
    $placeholders = implode(',', array_fill(0, count($pieceIds), '?'));
    db()->prepare("UPDATE pieces SET cout_unit_reel = cout_unit_prevu
            WHERE id IN ($placeholders) AND cout_unit_reel IS NULL")
        ->execute($pieceIds);
}

function livraison_save(?int $id): void
{
    $estCreation = $id === null;
    $article = post_str('article');
    $vehiculeId = current_vehicule_id();

    // Ne garde que les pièces cochées qui appartiennent bien au véhicule courant, pour empêcher
    // qu'un identifiant manipulé ne lie une livraison à la pièce d'un autre véhicule.
    $pieceIds = array_values(array_unique(array_map('intval', (array)($_POST['piece_ids'] ?? []))));
    if ($pieceIds && $vehiculeId) {
        $placeholders = implode(',', array_fill(0, count($pieceIds), '?'));
        $stmt = db()->prepare("SELECT id FROM pieces WHERE vehicule_id = ? AND id IN ($placeholders)");
        $stmt->execute([$vehiculeId, ...$pieceIds]);
        $pieceIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    if ((!$article && !$pieceIds) || !$vehiculeId) {
        Flash::error('Renseignez un article, ou choisissez au moins une pièce liée.');
        redirect($id ? "/livraisons/{$id}/edit" : '/livraisons');
    }
    if (!$article && $pieceIds) {
        $placeholders = implode(',', array_fill(0, count($pieceIds), '?'));
        $nomsStmt = db()->prepare("SELECT nom FROM pieces WHERE id IN ($placeholders) ORDER BY nom");
        $nomsStmt->execute($pieceIds);
        $article = implode(', ', $nomsStmt->fetchAll(PDO::FETCH_COLUMN)) ?: 'Article';
    }

    // Lu avant livraison_sync_pieces() ci-dessous (qui remplace les lignes de jonction) : sert à
    // resynchroniser le statut d'une pièce retirée de cette livraison (voir plus bas), pas
    // seulement celles qui y restent liées.
    $previousPieceIds = $id !== null ? array_column(livraison_pieces($id), 'id') : [];

    $data = [
        'article' => $article,
        'fournisseur' => post_str('fournisseur'),
        'date_commande' => post_str('date_commande'),
        'date_livraison_prevue' => post_str('date_livraison_prevue'),
        'date_livraison_reelle' => post_str('date_livraison_reelle'),
        'statut' => post_str('statut', 'Commandé'),
        'notes' => post_str('notes'),
    ];

    // Ni la date prévue ni la date reçue ne peuvent précéder la date de commande, quand les deux
    // sont renseignées (l'une des deux absente = rien à comparer). En revanche une livraison peut
    // arriver avant la date prévue : reçue < prévue est donc volontairement accepté. Vérifié ici plutôt que côté client seul : ce contrôleur est aussi le point de
    // passage de l'édition en ligne des dates (voir livraison_update_dates()), sans formulaire
    // complet pour porter une validation HTML/JS.
    // Redirige vers la page d'origine (pas la fiche d'édition complète) et signale le champ en
    // cause via set_field_error(), pour le surligner sur place plutôt que de forcer l'ouverture
    // d'un formulaire pour corriger une simple date (retour utilisateur).
    if ($data['date_commande'] && $data['date_livraison_prevue'] && $data['date_livraison_prevue'] < $data['date_commande']) {
        Flash::error('La date de livraison prévue ne peut pas être antérieure à la date de commande.');
        if ($id !== null) {
            set_field_error('livraison', $id, 'date_livraison_prevue');
        }
        redirect(safe_retour('/livraisons', '/livraisons'));
    }
    if ($data['date_commande'] && $data['date_livraison_reelle'] && $data['date_livraison_reelle'] < $data['date_commande']) {
        Flash::error('La date de livraison reçue ne peut pas être antérieure à la date de commande.');
        if ($id !== null) {
            set_field_error('livraison', $id, 'date_livraison_reelle');
        }
        redirect(safe_retour('/livraisons', '/livraisons'));
    }

    if ($id === null) {
        $data['vehicule_id'] = $vehiculeId;
        db()->prepare('INSERT INTO livraisons
            (vehicule_id, article, fournisseur, date_commande, date_livraison_prevue, date_livraison_reelle, statut, notes)
            VALUES (:vehicule_id, :article, :fournisseur, :date_commande, :date_livraison_prevue, :date_livraison_reelle, :statut, :notes)')
            ->execute($data);
        $id = (int)db()->lastInsertId();
        Flash::success('Livraison ajoutée.');
    } else {
        $data['id'] = $id;
        db()->prepare('UPDATE livraisons SET article = :article, fournisseur = :fournisseur,
                date_commande = :date_commande, date_livraison_prevue = :date_livraison_prevue,
                date_livraison_reelle = :date_livraison_reelle, statut = :statut, notes = :notes
            WHERE id = :id')->execute($data);
        Flash::success('Livraison mise à jour.');
    }

    livraison_sync_pieces($id, $pieceIds);

    // Pièce retirée de cette livraison (décochée) : son statut ne doit plus dépendre de celle-ci,
    // recalculé à partir de ses autres livraisons éventuelles (voir
    // piece_resynchroniser_statut_depuis_livraisons()) plutôt que rétrogradée sans condition.
    foreach (array_diff($previousPieceIds, $pieceIds) as $pieceId) {
        piece_resynchroniser_statut_depuis_livraisons($pieceId);
    }

    // Coût réel saisi pour une pièce liée (voir data-livraison-pieces dans _form.php) : met à jour
    // directement la pièce, comme piece_save() dans PieceController.php (vide = "inconnu", pas 0€,
    // donc ignoré ici plutôt que d'écraser un coût déjà renseigné avec du vide).
    $coutsReels = (array)($_POST['cout_reel'] ?? []);
    foreach ($pieceIds as $pieceId) {
        $cout = $coutsReels[$pieceId] ?? null;
        if ($cout === null || $cout === '') {
            continue;
        }
        db()->prepare('UPDATE pieces SET cout_unit_reel = ? WHERE id = ? AND vehicule_id = ?')
            ->execute([(float)str_replace(',', '.', (string)$cout), $pieceId, $vehiculeId]);
    }

    // Livraison qui vient d'être créée : les pièces liées sans coût réel encore renseigné
    // reprennent leur coût prévu (voir livraison_completer_couts_reels() ci-dessus).
    if ($estCreation) {
        livraison_completer_couts_reels($pieceIds);
    }

    // La livraison est (ou vient de passer) dans un statut donné : répercute-le sur chacune des
    // pièces liées (voir piece_marquer_livree()/piece_marquer_commandee()/piece_marquer_a_prevoir()
    // dans PieceController.php) — sens inverse de la création automatique dans piece_save().
    // Appliqué à chaque enregistrement (pas seulement lors de la transition de statut) pour couvrir
    // aussi une pièce ajoutée après coup à une livraison déjà dans cet état ; les fonctions
    // appelées sont sans effet (donc bon marché) sur une pièce déjà dans le bon statut.
    if ($data['statut'] === 'Livré') {
        foreach ($pieceIds as $pieceId) {
            piece_marquer_livree($pieceId);
        }
    } elseif (in_array($data['statut'], LIVRAISON_STATUTS_EN_COURS, true)) {
        foreach ($pieceIds as $pieceId) {
            piece_marquer_commandee($pieceId);
        }
    } elseif ($pieceIds && in_array($data['statut'], ['Remb. en cours', 'Remboursé'], true)) {
        // Toast séparé (les deux s'empilent, voir Flash::set()) pour que ce changement ne passe
        // pas inaperçu derrière le message de sauvegarde de la livraison elle-même — affiché
        // seulement si une pièce a réellement changé de statut, pas à chaque simple modification
        // (notes, dates…) d'une livraison déjà remboursée/en cours de remboursement.
        $changed = false;
        foreach ($pieceIds as $pieceId) {
            if (piece_marquer_a_prevoir($pieceId)) {
                $changed = true;
            }
        }
        if ($changed) {
            Flash::success('La ou les pièces liées ont été repassées en « À prévoir » suite au remboursement (en cours ou effectué).');
        }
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
 * message de succès affiché à l'utilisateur. Avec $statut = 'Livré' (pièce ajoutée directement
 * comme déjà reçue), la livraison est créée reçue le jour même.
 */
function livraison_creer_depuis_piece(int $pieceId, string $nom, ?string $fournisseur, string $statut = 'Commandé'): int
{
    db()->prepare('INSERT INTO livraisons (vehicule_id, article, fournisseur, date_commande, date_livraison_reelle, statut)
        VALUES (:vehicule_id, :article, :fournisseur, :date_commande, :date_livraison_reelle, :statut)')
        ->execute([
            'vehicule_id' => current_vehicule_id(),
            'article' => $nom,
            'fournisseur' => $fournisseur,
            'date_commande' => date('Y-m-d'),
            'date_livraison_reelle' => $statut === 'Livré' ? date('Y-m-d') : null,
            'statut' => $statut,
        ]);
    $livraisonId = (int)db()->lastInsertId();
    livraison_sync_pieces($livraisonId, [$pieceId]);
    livraison_completer_couts_reels([$pieceId]);
    return $livraisonId;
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
    db()->prepare("UPDATE livraisons l
            JOIN livraison_pieces lp ON lp.livraison_id = l.id
            SET l.statut = 'Livré', l.date_livraison_reelle = COALESCE(l.date_livraison_reelle, CURDATE())
        WHERE lp.piece_id = ? AND l.statut <> 'Livré'")
        ->execute([$pieceId]);
}
