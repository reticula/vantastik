<?php

/** Colonnes triables de Pièces & coûts (clé GET « tri » => expression SQL ORDER BY). */
const PIECE_SORT_COLUMNS = [
    'categorie' => 'c.ordre',
    'nom' => 'p.nom',
    'total_prevu' => 'total_prevu',
    'total_reel' => 'total_reel',
    'statut' => 'lvs.ordre',
    'paye' => 'p.paye',
    'poids' => 'poids_total',
];

function piece_index(array $params): void
{
    $vehiculeId = current_vehicule_id();
    // Synthèse (mini tableau de bord) par défaut, puis catégorie, fournisseur et liste.
    $vueDemandee = (string)($_GET['vue'] ?? 'synthese');
    $vue = in_array($vueDemandee, ['liste', 'fournisseur', 'categorie', 'couts'], true) ? $vueDemandee : 'synthese';
    // La synthèse et les coûts par poste portent sur toutes les pièces du véhicule : ni filtres ni recherche.
    $sansFiltres = in_array($vue, ['synthese', 'couts'], true);
    $filtreCategories = $sansFiltres ? [] : get_filter_int_values('categorie_id');
    $filtreStatuts = $sansFiltres ? [] : get_filter_values('statut');
    $recherche = $sansFiltres ? '' : trim((string)($_GET['recherche'] ?? ''));
    $triDemande = (string)($_GET['tri'] ?? '');
    $tri = array_key_exists($triDemande, PIECE_SORT_COLUMNS) ? $triDemande : 'statut';
    $direction = ($_GET['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

    $where = ['p.vehicule_id = ?'];
    $args = [$vehiculeId];
    add_in_clause($where, $args, 'p.categorie_id', $filtreCategories);
    add_in_clause($where, $args, 'p.statut', $filtreStatuts);
    if ($recherche !== '') {
        $where[] = '(p.nom LIKE ? OR p.fournisseur LIKE ? OR p.notes LIKE ?)';
        $like = '%' . $recherche . '%';
        $args[] = $like;
        $args[] = $like;
        $args[] = $like;
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $sqlDirection = strtoupper($direction);
    if ($vue === 'categorie') {
        // Le regroupement par catégorie reste la clé de tri principale (une catégorie ne doit
        // jamais se retrouver éclatée en plusieurs blocs) ; $tri ne s'applique qu'au tri des
        // pièces à l'intérieur de chaque groupe — "categorie" n'y a alors aucun effet propre.
        $orderBy = "c.ordre, " . PIECE_SORT_COLUMNS[$tri] . " $sqlDirection, p.nom";
    } else {
        $orderBy = $tri === 'categorie'
            ? "c.ordre $sqlDirection, p.nom"
            : PIECE_SORT_COLUMNS[$tri] . " $sqlDirection, c.ordre, p.nom";
    }

    $sql = "SELECT p.*, c.nom AS categorie_nom, c.couleur AS categorie_couleur,
            (p.quantite * p.cout_unit_prevu) AS total_prevu,
            (p.quantite * p.cout_unit_reel) AS total_reel,
            (p.quantite * COALESCE(p.poids_unitaire_kg, 0)) AS poids_total,
            lv.id AS livraison_id
        FROM pieces p
        JOIN categories c ON c.id = p.categorie_id
        LEFT JOIN listes_valeurs lvs ON lvs.type = 'statut_piece' AND lvs.valeur = p.statut
        LEFT JOIN livraisons lv ON lv.id = (
            SELECT lp2.livraison_id FROM livraison_pieces lp2
            JOIN livraisons l2 ON l2.id = lp2.livraison_id
            WHERE lp2.piece_id = p.id
            ORDER BY l2.date_commande DESC, l2.id DESC LIMIT 1)
        $whereSql
        ORDER BY $orderBy";
    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    $pieces = $stmt->fetchAll();

    // Coûts par poste (catégorie) : budget prévu et dépense réelle, pour la synthèse et l'onglet « Coûts par poste ».
    $coutsRows = [];
    if ($sansFiltres) {
        $stmtP = db()->prepare("SELECT c.id, c.nom AS label, c.couleur,
                COALESCE(SUM(p.quantite * p.cout_unit_prevu), 0) AS prevu,
                COALESCE(SUM(p.quantite * p.cout_unit_reel), 0) AS reel,
                COALESCE(SUM(CASE WHEN p.cout_unit_reel IS NOT NULL THEN p.quantite * p.cout_unit_prevu END), 0) AS prevu_achete,
                COUNT(p.cout_unit_reel) AS reel_count,
                COUNT(p.id) AS nb
            FROM categories c
            LEFT JOIN pieces p ON p.categorie_id = c.id AND p.vehicule_id = ?
            GROUP BY c.id, c.nom, c.couleur
            HAVING prevu > 0 OR reel > 0
            ORDER BY prevu DESC");
        $stmtP->execute([$vehiculeId]);
        $coutsRows = $stmtP->fetchAll();
    }

    // Nombre de pièces par statut (catégories et recherche appliquées, pas le filtre de statut) pour les pastilles de statut des vues filtrables.
    $comptesStatut = [];
    if (!$sansFiltres) {
        $whereC = ['p.vehicule_id = ?'];
        $argsC = [$vehiculeId];
        add_in_clause($whereC, $argsC, 'p.categorie_id', $filtreCategories);
        if ($recherche !== '') {
            $whereC[] = '(p.nom LIKE ? OR p.fournisseur LIKE ? OR p.notes LIKE ?)';
            array_push($argsC, '%' . $recherche . '%', '%' . $recherche . '%', '%' . $recherche . '%');
        }
        $stmtC = db()->prepare('SELECT p.statut, COUNT(*) AS n FROM pieces p WHERE ' . implode(' AND ', $whereC) . ' GROUP BY p.statut');
        $stmtC->execute($argsC);
        foreach ($stmtC->fetchAll() as $ligne) {
            $comptesStatut[$ligne['statut']] = (int)$ligne['n'];
        }
    }

    $groupes = [];
    if ($vue === 'categorie') {
        foreach ($pieces as $p) {
            $groupes[$p['categorie_nom']][] = $p;
        }
    }

    // Vue par fournisseur : l'ordre des pièces dans chaque groupe reste celui de la requête (tri
    // demandé, puis catégorie/nom). Chaque groupe porte ses totaux (montant = coût réel si connu, sinon
    // prévu ; reste à payer = montant des pièces non payées) ; les groupes se trient par nom (« Sans
    // fournisseur » toujours en dernier), par montant ou par reste à payer, du plus grand au plus petit.
    $ordreDemande = (string)($_GET['ordre'] ?? '');
    $ordre = in_array($ordreDemande, ['montant', 'apayer'], true) ? $ordreDemande : 'nom';
    $groupesFournisseur = [];
    if ($vue === 'fournisseur') {
        foreach ($pieces as $p) {
            [$cle, $libelle] = fournisseur_groupe($p['fournisseur']);
            $groupesFournisseur[$cle] ??= ['libelle' => $libelle, 'pieces' => [], 'montant' => 0.0, 'a_payer' => 0.0, 'nb_payees' => 0];
            $montant = (float)($p['total_reel'] ?? $p['total_prevu'] ?? 0);
            $groupesFournisseur[$cle]['pieces'][] = $p;
            $groupesFournisseur[$cle]['montant'] += $montant;
            if ($p['paye']) {
                $groupesFournisseur[$cle]['nb_payees']++;
            } else {
                $groupesFournisseur[$cle]['a_payer'] += $montant;
            }
        }
        uksort($groupesFournisseur, static function (string $a, string $b) use ($groupesFournisseur, $ordre): int {
            if ($ordre === 'montant' || $ordre === 'apayer') {
                $champ = $ordre === 'montant' ? 'montant' : 'a_payer';
                $diff = $groupesFournisseur[$b][$champ] <=> $groupesFournisseur[$a][$champ];
                if ($diff !== 0) {
                    return $diff;
                }
            } elseif ($a === '' || $b === '') {
                return ($a === '') <=> ($b === '');
            }
            return strcmp(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $a) ?: $a, iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $b) ?: $b);
        });
    }

    $totaux = db()->prepare("SELECT
            COALESCE(SUM(p.quantite * p.cout_unit_prevu), 0) AS prevu,
            COALESCE(SUM(p.quantite * p.cout_unit_reel), 0) AS reel,
            COALESCE(SUM(p.quantite * COALESCE(p.poids_unitaire_kg, 0)), 0) AS poids
        FROM pieces p $whereSql");
    $totaux->execute($args);
    $totaux = $totaux->fetch();

    $categoriesStmt = db()->query('SELECT id, nom, couleur FROM categories ORDER BY ordre');

    View::render('pieces/index', [
        'pageTitle' => __('Pièces & coûts'),
        'vue' => $vue,
        'pieces' => $pieces,
        'groupes' => $groupes,
        'groupesFournisseur' => $groupesFournisseur,
        'ordre' => $ordre,
        'comptesStatut' => $comptesStatut,
        'coutsRows' => $coutsRows,
        'coutsEtat' => in_array((string)($_GET['etat'] ?? ''), ['depasse', 'en_cours', 'a_venir'], true) ? (string)$_GET['etat'] : '',
        'coutsTri' => in_array((string)($_GET['tri'] ?? ''), ['depense', 'ecart', 'nom'], true) ? (string)$_GET['tri'] : 'budget',
        'totaux' => $totaux,
        'categories' => $categoriesStmt->fetchAll(),
        'statuts' => listes_valeurs('statut_piece'),
        'filtreCategories' => $filtreCategories,
        'filtreStatuts' => $filtreStatuts,
        'recherche' => $recherche,
        'tri' => $tri,
        'direction' => $direction,
    ]);
}

function piece_create(array $params): void
{
    Csrf::verifyOrFail();
    $id = piece_save(null);

    // Ajout "Matériel" depuis Outils (voir views/outils/show.php) : reste sur la page au lieu de
    // rediriger vers /pieces, et répond en JSON pour que le script y affiche un toast avec un lien
    // "Modifier" — le Flash normal (destiné à la prochaine page chargée) ne servirait à rien ici.
    if (post_bool('ajax')) {
        Flash::pull();
        header('Content-Type: application/json');
        echo json_encode(['id' => $id, 'nom' => post_str('nom')]);
        return;
    }

    redirect(safe_retour('/pieces', '/pieces'));
}

function piece_edit(array $params): void
{
    $piece = piece_find((int)$params['id']);
    if (!$piece) {
        redirect('/pieces');
    }
    $categoriesStmt = db()->query('SELECT id, nom FROM categories ORDER BY ordre');

    View::render('pieces/edit', [
        'pageTitle' => __('Modifier une pièce'),
        'piece' => $piece,
        'categories' => $categoriesStmt->fetchAll(),
        'statuts' => listes_valeurs('statut_piece'),
    ]);
}

function piece_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = piece_find($id);
    if (!$existing) {
        redirect('/pieces');
    }
    piece_save($id, $existing);
    // Le formulaire complet (popover "Modifier") est aussi ouvert depuis /repartition-masses (les
    // trois onglets y ouvrent la même popover que /pieces pour assigner une zone) et depuis le
    // bilan énergétique (/outils/bilan, consommateurs issus des pièces) : ces préfixes sont
    // acceptés pour renvoyer sur la bonne page.
    redirect(safe_retour(['/pieces', '/repartition-masses', '/outils'], '/pieces'));
}

/**
 * Reconstruit un tableau $_POST complet à partir d'une pièce déjà enregistrée, pour les actions
 * d'édition rapide (statut, poids, exclusion du suivi de poids) qui ne doivent modifier qu'un
 * seul champ sans passer par le formulaire complet — piece_save() lit tout depuis $_POST, donc
 * chaque champ non concerné doit y réapparaître inchangé pour ne pas être écrasé.
 */
function piece_post_from_existing(array $existing): array
{
    return [
        'nom' => $existing['nom'],
        'categorie_id' => (string)$existing['categorie_id'],
        'quantite' => (string)$existing['quantite'],
        'cout_unit_prevu' => (string)$existing['cout_unit_prevu'],
        'cout_unit_reel' => $existing['cout_unit_reel'] !== null ? (string)$existing['cout_unit_reel'] : '',
        'poids_unitaire_kg' => $existing['poids_unitaire_kg'] !== null ? (string)$existing['poids_unitaire_kg'] : '',
        // Valeur déjà en kg (base de données) : piece_save() ne doit pas la reconvertir depuis les
        // unités affichées (livres en mode impérial), contrairement à un envoi de formulaire.
        '_poids_metrique' => '1',
        'conso_w' => $existing['conso_w'] !== null ? (string)$existing['conso_w'] : '',
        'zones_masse' => $existing['zones_masse'] !== null && $existing['zones_masse'] !== ''
            ? explode(',', $existing['zones_masse']) : [],
        // Inversé : le formulaire pièce présente un toggle "actif" (voir pieces/_form.php),
        // coché quand la pièce N'EST PAS exclue du suivi de poids.
        'poids_actif' => $existing['poids_exclu'] ? '' : '1',
        'fournisseur' => $existing['fournisseur'] ?? '',
        'statut' => $existing['statut'],
        'paye' => $existing['paye'] ? '1' : '',
        'notes' => $existing['notes'] ?? '',
    ];
}

/**
 * Change uniquement le statut d'une pièce depuis le <select> intégré au tableau (voir
 * badge_select() dans helpers.php) : recharge l'enregistrement existant, ne remplace que le
 * statut, puis rappelle piece_save() normalement — pour préserver tous ses effets de bord (auto-
 * création de livraison à "Commandé", synchronisation à "Livré"...) sans les dupliquer ici.
 */
function piece_update_statut(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = piece_find($id);
    if (!$existing) {
        redirect('/pieces');
    }
    // Lu avant d'écraser $_POST ci-dessous (safe_retour()/post_str() liraient sinon la
    // reconstitution de l'enregistrement plutôt que la vraie page d'origine).
    $retour = safe_retour('/pieces', '/pieces');
    $nouveauStatut = post_str('statut', $existing['statut']);
    $_POST = piece_post_from_existing($existing);
    $_POST['statut'] = $nouveauStatut;
    piece_save($id, $existing);
    redirect($retour);
}

/**
 * Marque une pièce payée / non payée depuis la vue par fournisseur — même principe que
 * piece_update_statut(). Comme la case du formulaire (assets/app.js), payer une pièce dont le coût
 * réel est vide reprend le coût prévu.
 */
function piece_update_paye(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = piece_find($id);
    if (!$existing) {
        redirect('/pieces');
    }
    $retour = safe_retour('/pieces', '/pieces');
    $paye = post_str('paye') === '1';
    $_POST = piece_post_from_existing($existing);
    $_POST['paye'] = $paye ? '1' : '';
    if ($paye && $existing['cout_unit_reel'] === null) {
        $_POST['cout_unit_reel'] = (string)$existing['cout_unit_prevu'];
    }
    piece_save($id, $existing);
    redirect($retour);
}

/**
 * Change uniquement le poids unitaire d'une pièce depuis le champ intégré au tableau (voir
 * poids_inline_input() dans helpers.php, utilisé par la page Répartition des masses) — même
 * principe que piece_update_statut().
 */
function piece_update_poids(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = piece_find($id);
    if (!$existing) {
        redirect('/pieces');
    }
    // Modifiable depuis /pieces (colonne Poids) comme depuis /repartition-masses (détail par zone,
    // onglet "À compléter") : les deux préfixes sont acceptés pour renvoyer sur la bonne page.
    $retour = safe_retour(['/pieces', '/repartition-masses'], '/pieces');
    $nouveauPoids = post_str('poids_unitaire_kg') ?? '';
    $_POST = piece_post_from_existing($existing);
    // Le champ en ligne (poids_inline_input()) poste le poids dans l'unité affichée : piece_save()
    // le convertit en kg avant de l'enregistrer.
    unset($_POST['_poids_metrique']);
    $_POST['poids_unitaire_kg'] = $nouveauPoids;
    piece_save($id, $existing);
    redirect($retour);
}

/**
 * Change uniquement l'exclusion du suivi de poids d'une pièce depuis la case à cocher intégrée au
 * tableau (voir poids_exclu_inline_toggle() dans helpers.php, utilisé par la page Répartition des
 * masses) — même principe que piece_update_statut().
 */
function piece_update_poids_exclu(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $existing = piece_find($id);
    if (!$existing) {
        redirect('/pieces');
    }
    $retour = safe_retour(['/pieces', '/repartition-masses'], '/pieces');
    $exclu = post_bool('poids_exclu');
    $_POST = piece_post_from_existing($existing);
    // Traduit vers le champ attendu par piece_save() (voir piece_post_from_existing()) : cette
    // case à cocher garde son sens "exclu" propre à la page Répartition des masses, inversé ici.
    $_POST['poids_actif'] = $exclu ? '' : '1';
    piece_save($id, $existing);
    redirect($retour);
}

function piece_delete(array $params): void
{
    Csrf::verifyOrFail();
    delete_owned('pieces', (int)$params['id'], __('Pièce supprimée.'));
    redirect(safe_retour('/pieces', '/pieces'));
}

/**
 * Poids unitaire posté, en kg : le formulaire pièce et le champ en ligne l'envoient dans l'unité
 * affichée (kg ou lb, voir unit_parse()) ; piece_post_from_existing() le fournit déjà en kg.
 */
function piece_poids_post_kg(): float
{
    $v = post_float('poids_unitaire_kg', 0);
    if (post_bool('_poids_metrique') || !Units::imperial()) {
        return $v;
    }
    return round(unit_parse('mass', $v), 4);
}

/** Quantité ou poids : nombre à 2 décimales au plus, sans zéros inutiles (« 1,5 » / « 1.5 »). */
function piece_nombre_fmt(float $v): string
{
    return rtrim(rtrim(format_number($v, 2), '0'), I18n::lang() === 'en' ? '.' : ',');
}

/** Poids affiché dans l'unité choisie (« 12,5 kg » / « 27.56 lb »), 2 décimales au plus. */
function piece_poids_fmt(float $kg): string
{
    return piece_nombre_fmt(unit_val('mass', $kg)) . ' ' . unit_label('mass');
}

function piece_find(int $id): array|false
{
    return find_owned('pieces', $id);
}

/** @param array|null $existing Pièce déjà chargée par l'appelant (piece_update), pour éviter de la relire. */
function piece_save(?int $id, ?array $existing = null): int
{
    $nom = post_str('nom');
    $categorieId = post_int('categorie_id');
    $vehiculeId = current_vehicule_id();
    if (!$nom || !$categorieId || !$vehiculeId) {
        Flash::error(__('Le nom et la catégorie sont obligatoires.'));
        redirect($id ? "/pieces/{$id}/edit" : '/pieces');
    }

    // Pour proposer le suivi de livraison seulement quand le statut VIENT de passer à
    // "Commandé" (pas à chaque enregistrement d'une pièce déjà commandée).
    $ancienStatut = $existing['statut'] ?? null;

    $zones = array_values(array_intersect((array)($_POST['zones_masse'] ?? []), zones_masse_ids()));
    // NULL (pas 0.00) quand le champ est laissé vide : un coût réel non renseigné signifie
    // "pas encore connu", pas "acheté gratuitement" — les deux ne doivent pas se confondre
    // dans le suivi budgétaire.
    $coutUnitReel = post_str('cout_unit_reel') !== null ? post_float('cout_unit_reel', 0) : null;
    $data = [
        'categorie_id' => $categorieId,
        'nom' => $nom,
        'quantite' => max(0, post_float('quantite', 1)),
        // Si aucun coût prévu n'est saisi, on reprend le coût réel : évite de faire apparaître
        // un "dépassement" artificiel quand seule une dépense a été enregistrée après coup.
        'cout_unit_prevu' => post_float('cout_unit_prevu', 0) ?: ($coutUnitReel ?? 0),
        'cout_unit_reel' => $coutUnitReel,
        // Posté dans l'unité affichée (kg ou lb) par le formulaire et le champ en ligne ; déjà en kg
        // quand il vient de piece_post_from_existing() ('_poids_metrique').
        'poids_unitaire_kg' => post_str('poids_unitaire_kg') !== null ? piece_poids_post_kg() : null,
        // Comme poids_unitaire_kg : NULL (pas 0) quand non renseigné — une consommation inconnue
        // ne doit pas être confondue avec un appareil qui ne consomme réellement rien.
        'conso_w' => post_str('conso_w') !== null ? post_float('conso_w', 0) : null,
        'zones_masse' => $zones ? implode(',', $zones) : null,
        // 'poids_actif' (pas 'poids_exclu') : nom du champ tel que posté par le toggle du
        // formulaire pièce (voir views/pieces/_form.php) — coché veut dire "suivi actif".
        'poids_exclu' => post_bool('poids_actif') ? 0 : 1,
        'fournisseur' => post_str('fournisseur'),
        'statut' => post_str('statut', Vocab::stored(db(), 'statut_piece', 'to_plan')),
        'paye' => post_bool('paye') ? 1 : 0,
        'notes' => post_str('notes'),
    ];

    if ($id === null) {
        $data['vehicule_id'] = $vehiculeId;
        db()->prepare('INSERT INTO pieces
            (vehicule_id, categorie_id, nom, quantite, cout_unit_prevu, cout_unit_reel, poids_unitaire_kg, conso_w, zones_masse, poids_exclu, fournisseur, statut, paye, notes)
            VALUES (:vehicule_id, :categorie_id, :nom, :quantite, :cout_unit_prevu, :cout_unit_reel, :poids_unitaire_kg, :conso_w, :zones_masse, :poids_exclu, :fournisseur, :statut, :paye, :notes)')
            ->execute($data);
        $savedId = (int)db()->lastInsertId();
        $message = __('Pièce ajoutée.');
    } else {
        $data['id'] = $id;
        db()->prepare('UPDATE pieces SET categorie_id = :categorie_id, nom = :nom, quantite = :quantite,
                cout_unit_prevu = :cout_unit_prevu, cout_unit_reel = :cout_unit_reel,
                poids_unitaire_kg = :poids_unitaire_kg, conso_w = :conso_w, zones_masse = :zones_masse, poids_exclu = :poids_exclu,
                fournisseur = :fournisseur, statut = :statut, paye = :paye, notes = :notes
            WHERE id = :id')->execute($data);
        $savedId = $id;
        $message = __('Pièce mise à jour.');
    }

    // La pièce vient de passer à "Commandé" : crée directement le suivi de livraison (article,
    // fournisseur repris tel quel comme point de départ, date de commande du jour) plutôt que de
    // simplement le suggérer — la date de livraison prévue et le lien de suivi restent à
    // compléter à la main, proposés via le lien du message de succès. Voir livraison_save() pour
    // le sens inverse (livraison marquée "Livré" → pièce marquée "Livré").
    if (Vocab::is($data['statut'], 'ordered') && !Vocab::is($ancienStatut, 'ordered')) {
        $livraisonId = livraison_creer_depuis_piece($savedId, $nom, $data['fournisseur']);
        Flash::success(__f('%s Livraison créée automatiquement pour son suivi.', $message), [
            'label' => __('Compléter la livraison'),
            'url' => '/livraisons/' . $livraisonId . '/edit',
        ]);
    } elseif (Vocab::is($data['statut'], 'delivered') && !Vocab::is($ancienStatut, 'delivered')) {
        // Pièce déjà liée à une livraison (suivie depuis "Commandé") : on la marque reçue. Sinon
        // (pièce ajoutée directement comme livrée, ou passée à "Livré" sans suivi préalable), on
        // crée la livraison, déjà reçue, pour qu'elle figure quand même dans le suivi.
        $stmt = db()->prepare('SELECT 1 FROM livraison_pieces WHERE piece_id = ? LIMIT 1');
        $stmt->execute([$savedId]);
        if ($stmt->fetch()) {
            livraisons_marquer_livrees($savedId);
            Flash::success($message);
        } else {
            $livraisonId = livraison_creer_depuis_piece($savedId, $nom, $data['fournisseur'], Vocab::stored(db(), 'statut_livraison', 'delivered'));
            Flash::success(__f('%s Livraison ajoutée automatiquement (reçue).', $message), [
                'label' => __('Voir la livraison'),
                'url' => '/livraisons/' . $livraisonId . '/edit',
            ]);
        }
    } else {
        Flash::success($message);
    }

    return $savedId;
}

/**
 * Marque une pièce "Livré" quand la livraison qui lui est liée est (ou vient d'être) "Livré" (voir
 * livraison_save() dans LivraisonController.php) — mise à jour directe plutôt que via
 * piece_save(), pour ne pas redéclencher la création automatique d'une livraison ci-dessus (qui
 * ne réagit qu'à une transition vers "Commandé", pas vers "Livré", mais autant rester explicite).
 * La clause WHERE statut <> 'Livré' rend l'appel sans effet si la pièce l'est déjà ; le booléen
 * retourné (a-t-elle été modifiée ?) permet à l'appelant de n'afficher un message que si quelque
 * chose a réellement changé.
 */
function piece_marquer_livree(int $pieceId): bool
{
    $stmt = db()->prepare('UPDATE pieces SET statut = ? WHERE id = ? AND ' . Vocab::sqlIn('statut', ['delivered'], true));
    $stmt->execute([Vocab::stored(db(), 'statut_piece', 'delivered'), $pieceId]);
    return $stmt->rowCount() > 0;
}

/**
 * Repasse une pièce "À prévoir" quand la livraison qui lui est liée est (ou vient d'être)
 * remboursée (voir livraison_save() dans LivraisonController.php) : la pièce n'est plus possédée,
 * autant refléter qu'elle reste à commander plutôt que de la laisser affichée "Commandé"/"Livré" à
 * tort.
 */
function piece_marquer_a_prevoir(int $pieceId): bool
{
    $stmt = db()->prepare('UPDATE pieces SET statut = ? WHERE id = ? AND ' . Vocab::sqlIn('statut', ['to_plan'], true));
    $stmt->execute([Vocab::stored(db(), 'statut_piece', 'to_plan'), $pieceId]);
    return $stmt->rowCount() > 0;
}

/**
 * Marque une pièce "Commandé" quand une livraison qui lui est liée est (ou vient de passer) dans
 * un statut "en cours d'acquisition" (voir LIVRAISON_STATUTS_EN_COURS et livraison_save() dans
 * LivraisonController.php) — sens inverse de la création automatique dans piece_save() : là, une
 * pièce passée "Commandé" crée sa livraison ; ici, une pièce simplement liée à une livraison déjà
 * commandée (ex. ajoutée après coup à une livraison existante) reflète le même statut.
 */
function piece_marquer_commandee(int $pieceId): bool
{
    $stmt = db()->prepare('UPDATE pieces SET statut = ? WHERE id = ? AND ' . Vocab::sqlIn('statut', ['ordered'], true));
    $stmt->execute([Vocab::stored(db(), 'statut_piece', 'ordered'), $pieceId]);
    return $stmt->rowCount() > 0;
}

/* --------------------------------------------------------------------------------------------
 * Auto-complétion depuis une fiche produit : quand le champ "Fournisseur" reçoit une URL,
 * assets/app.js appelle cet endpoint pour tenter de préremplir nom/catégorie/poids/coût prévu.
 * Réutilise le fetch et les garde-fous SSRF de SignetController.php (signet_is_safe_url(),
 * signet_http_get()) plutôt que de les dupliquer ; l'analyse HTML elle-même est spécifique aux
 * pièces (prix/poids/catégorie plutôt que titre/description/illustrations).
 * ------------------------------------------------------------------------------------------ */

function piece_extraire(array $params): void
{
    Csrf::verifyOrFail();
    header('Content-Type: application/json');

    $url = trim((string)($_POST['url'] ?? ''));
    if ($url !== '' && !preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL) || !signet_is_safe_url($url)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreur' => __("Cette adresse n'est pas valide ou n'est pas accessible.")]);
        return;
    }

    $html = signet_http_get($url, 3 * 1024 * 1024);
    if ($html === null) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'erreur' => __('Impossible de récupérer cette page.')]);
        return;
    }

    $categories = db()->query('SELECT id, nom FROM categories ORDER BY ordre')->fetchAll();
    echo json_encode(['ok' => true] + piece_parse_html($html, $url, $categories));
}

/**
 * Extrait nom/catégorie/poids/coût prévu du HTML d'une fiche produit. Priorité aux données
 * structurées (JSON-LD schema.org/Product, largement utilisées par les sites marchands pour le
 * référencement), repli sur les balises meta puis sur une lecture heuristique du texte (tableau
 * de caractéristiques "Poids : 1,2 kg", fil d'ariane) — chaque champ reste indépendant, une page
 * qui n'expose que le prix ne bloque pas la détection du poids ailleurs. "pauvre" signale qu'
 * aucun champ n'a pu être détecté (mur anti-robot probable, voir signet_parse_html() pour le même
 * principe côté Signets) : le client propose alors le bookmarklet plutôt qu'un formulaire vide.
 */
function piece_parse_html(string $html, string $baseUrl, array $categories): array
{
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $xpath = new DOMXPath($doc);

    $meta = function (string $name) use ($xpath): ?string {
        $node = $xpath->query("//meta[@property='$name']/@content | //meta[@name='$name']/@content")->item(0);
        $value = $node ? trim($node->nodeValue) : '';
        return $value !== '' ? $value : null;
    };

    $produit = piece_jsonld_product($xpath);

    // Le <title> brut sert de dernier repli d'affichage, mais ne compte pas comme un signal
    // fiable pour "pauvre" ci-dessous : une page bloquée par un mur anti-robot (Amazon, DataDome…)
    // a quand même presque toujours un <title>, ce qui masquerait un vrai blocage (voir la même
    // remarque sur $ogTitre dans signet_parse_html()).
    $nomStructure = $produit['nom'] ?? $meta('og:title') ?? $meta('twitter:title');
    $nom = $nomStructure;
    if (!$nom) {
        $titleNode = $xpath->query('//title')->item(0);
        $nom = $titleNode ? trim((string)preg_replace('/\s+/', ' ', $titleNode->nodeValue)) : null;
    }

    $prix = $produit['prix'] ?? null;
    if ($prix === null) {
        $prix = piece_price_from_string((string)(
            $meta('product:price:amount') ?? $meta('og:price:amount') ?? ''
        ));
    }

    $poids = $produit['poids'] ?? piece_weight_from_specs($xpath);

    // Plusieurs candidats (du plus large au plus précis) plutôt qu'un seul intitulé : nos
    // catégories restent volontairement peu nombreuses et généralistes (Isolation, Plomberie…),
    // donc le maillon le plus large d'un fil d'ariane ("Quincaillerie") y correspond souvent mieux
    // que le plus précis ("Vis inox M5") — piece_match_categorie() les essaie dans cet ordre.
    $categorieCandidats = $produit['categorie_candidats']
        ?? piece_split_categorie($meta('product:category'))
        ?? piece_breadcrumb_labels($xpath);
    $categorieId = $categorieCandidats ? piece_match_categorie($categorieCandidats, $categories) : null;

    return [
        'nom' => $nom,
        'categorie_id' => $categorieId,
        'poids_unitaire_kg' => $poids,
        'cout_unit_prevu' => $prix,
        'pauvre' => $nomStructure === null && $prix === null && $poids === null && $categorieId === null,
    ];
}

/**
 * Cherche un bloc JSON-LD schema.org de type Product (parfois enveloppé dans un @graph, ou une
 * liste de plusieurs entités) et en extrait nom/prix/poids/catégorie. Retourne un tableau partiel
 * (clés absentes si non trouvées) ou [] si aucun JSON-LD Product exploitable n'est présent — très
 * répandu chez les sites marchands (référencement Google Shopping) mais absent chez certains
 * (ex. Amazon), d'où les replis meta/heuristiques qui suivent en l'absence de résultat ici.
 */
function piece_jsonld_product(DOMXPath $xpath): array
{
    foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
        $data = json_decode(trim($node->nodeValue), true);
        if (!is_array($data)) {
            continue;
        }
        $candidats = $data['@graph'] ?? (array_is_list($data) ? $data : [$data]);
        foreach ($candidats as $item) {
            if (!is_array($item)) {
                continue;
            }
            $types = (array)($item['@type'] ?? []);
            if (!in_array('Product', $types, true)) {
                continue;
            }

            $resultat = [];
            if (!empty($item['name']) && is_string($item['name'])) {
                $resultat['nom'] = trim($item['name']);
            }
            $offre = $item['offers'] ?? null;
            if (is_array($offre) && array_is_list($offre)) {
                $offre = $offre[0] ?? null;
            }
            if (is_array($offre) && isset($offre['price'])) {
                $resultat['prix'] = piece_price_from_string((string)$offre['price']);
            }
            if (!empty($item['category']) && is_string($item['category'])) {
                $segments = piece_split_categorie($item['category']);
                if ($segments) {
                    $resultat['categorie_candidats'] = $segments;
                }
            }
            $poids = piece_jsonld_weight($item);
            if ($poids !== null) {
                $resultat['poids'] = $poids;
            }
            if ($resultat) {
                return $resultat;
            }
        }
    }
    return [];
}

/** Cherche un poids dans les emplacements schema.org les plus courants (weight, additionalProperty). */
function piece_jsonld_weight(array $item): ?float
{
    if (isset($item['weight'])) {
        $w = $item['weight'];
        if (is_array($w) && isset($w['value'])) {
            $unite = $w['unitText'] ?? $w['unitCode'] ?? 'kg';
            return piece_weight_from_string($w['value'] . ' ' . $unite);
        }
        if (is_scalar($w)) {
            return piece_weight_from_string((string)$w);
        }
    }
    foreach ((array)($item['additionalProperty'] ?? []) as $prop) {
        if (!is_array($prop) || empty($prop['name']) || !preg_match('/poids|weight|masse/i', (string)$prop['name'])) {
            continue;
        }
        $valeur = piece_weight_from_string((string)($prop['value'] ?? ''));
        if ($valeur !== null) {
            return $valeur;
        }
    }
    return null;
}

/**
 * Cherche un poids dans le HTML "classique" (pas de JSON-LD exploitable) : beaucoup de fiches
 * produit affichent leurs caractéristiques sous forme de tableau ou de liste de définitions
 * (ex. <tr><th>Poids</th><td>1,2 kg</td></tr>, <dt>Poids</dt><dd>1,2 kg</dd>) — on cherche un
 * élément court dont le texte commence par "poids"/"weight"/"masse" puis on lit la valeur dans
 * l'élément voisin (frère suivant, ou à défaut le reste du texte du parent).
 */
function piece_weight_from_specs(DOMXPath $xpath): ?float
{
    $labels = $xpath->query('//th | //dt | //label | //strong | //b | //span');
    foreach ($labels as $label) {
        $texte = trim((string)preg_replace('/\s+/', ' ', $label->textContent));
        if ($texte === '' || mb_strlen($texte) > 40 || !preg_match('/^(poids|masse|weight)\b/i', $texte)) {
            continue;
        }

        $valeurTexte = '';
        for ($sibling = $label->nextSibling; $sibling !== null; $sibling = $sibling->nextSibling) {
            if ($sibling->nodeType === XML_ELEMENT_NODE || $sibling->nodeType === XML_TEXT_NODE) {
                $valeurTexte .= ' ' . $sibling->textContent;
            }
        }
        if (trim($valeurTexte) === '' && $label->parentNode) {
            $valeurTexte = $label->parentNode->textContent;
        }

        $poids = piece_weight_from_string($valeurTexte);
        if ($poids !== null) {
            return $poids;
        }
    }
    return null;
}

/**
 * Fil d'ariane de la page (nav[aria-label="breadcrumb"], ou classe "breadcrumb" usuelle), du plus
 * large au plus précis ("Accueil" écarté) : voir piece_match_categorie() pour pourquoi l'ordre
 * compte.
 */
function piece_breadcrumb_labels(DOMXPath $xpath): array
{
    $noeuds = $xpath->query(
        '//nav[contains(translate(@aria-label,"BREADCRUMB","breadcrumb"),"breadcrumb")]//a | ' .
        '//*[contains(concat(" ", normalize-space(@class), " "), " breadcrumb ")]//a'
    );
    $items = [];
    foreach ($noeuds as $node) {
        $texte = trim((string)preg_replace('/\s+/', ' ', $node->textContent));
        if ($texte !== '' && !preg_match('/^(accueil|home)$/i', $texte)) {
            $items[] = $texte;
        }
    }
    return $items;
}

/** Découpe une chaîne "Isolation > Panneaux" (meta product:category, JSON-LD category) en segments. */
function piece_split_categorie(?string $raw): ?array
{
    if (!$raw) {
        return null;
    }
    $segments = array_values(array_filter(array_map('trim', preg_split('/[>\/]/', $raw) ?: [])));
    return $segments ?: null;
}

/**
 * Rapproche un ou plusieurs intitulés de catégorie extraits d'une fiche produit (fil d'ariane ou
 * chaîne "A > B > C") d'une catégorie existante de l'application (liste libre, gérée dans
 * Paramètres — voir database/schema.sql). $candidats est ordonné du plus large au plus précis :
 * nos catégories restent volontairement peu nombreuses et généralistes, donc on essaie d'abord une
 * correspondance exacte sur chaque candidat dans cet ordre (le maillon large "Quincaillerie"
 * correspond mieux que le précis "Vis inox M5x40"), puis seulement en dernier recours une
 * inclusion partielle ; retourne null sans forcer de choix hasardeux si rien de probant ne ressort
 * — la liste déroulante reste modifiable.
 */
function piece_match_categorie(array $candidats, array $categories): ?int
{
    $normalise = static function (string $s): string {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $translit = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        return $translit !== false ? $translit : $s;
    };

    $cibles = array_values(array_filter(array_map($normalise, $candidats), static fn($c) => $c !== ''));
    if (!$cibles) {
        return null;
    }

    foreach ($cibles as $cible) {
        foreach ($categories as $categorie) {
            if ($normalise($categorie['nom']) === $cible) {
                return (int)$categorie['id'];
            }
        }
    }
    foreach ($cibles as $cible) {
        foreach ($categories as $categorie) {
            $nom = $normalise($categorie['nom']);
            if ($nom !== '' && (str_contains($cible, $nom) || str_contains($nom, $cible))) {
                return (int)$categorie['id'];
            }
        }
    }
    return null;
}

/** Convertit une chaîne de prix (ex. "1 234,56 €", "$19.99") en float, ou null si rien d'exploitable. */
function piece_price_from_string(string $raw): ?float
{
    $raw = str_replace("\xc2\xa0", ' ', $raw); // espace insécable
    if (!preg_match('/(\d[\d ]*)(?:[.,](\d{1,2}))?/', $raw, $m)) {
        return null;
    }
    $entier = str_replace(' ', '', $m[1]);
    $decimal = $m[2] ?? '';
    $valeur = (float)($entier . ($decimal !== '' ? '.' . $decimal : ''));
    return $valeur > 0 ? $valeur : null;
}

/** Convertit une chaîne de poids (ex. "1,2 kg", "800 g", "1200") en kilogrammes, ou null. */
function piece_weight_from_string(string $raw): ?float
{
    $raw = str_replace("\xc2\xa0", ' ', $raw);
    if (!preg_match('/(\d+(?:[.,]\d+)?)\s*(kilogrammes?|kg|grammes?|g)?\b/i', trim($raw), $m)) {
        return null;
    }
    $valeur = (float)str_replace(',', '.', $m[1]);
    if ($valeur <= 0) {
        return null;
    }
    $unite = strtolower($m[2] ?? '');
    if (str_starts_with($unite, 'g') && !str_starts_with($unite, 'kg') && $unite !== '') {
        $valeur /= 1000;
    }
    return round($valeur, 2);
}

/**
 * Bookmarklet "+ Coller les infos d'une fiche produit" : contourne les sites qui bloquent la
 * récupération automatique côté serveur (protection anti-robot type Amazon/DataDome/Cloudflare —
 * voir signet_http_get(), qui ne peut pas franchir un défi JS) en lisant nom/prix/poids/catégorie
 * directement dans la page réelle ouverte dans le navigateur de l'utilisateur, avec quelques
 * repères spécifiques à Amazon (très utilisé pour la petite quincaillerie) en plus des génériques
 * JSON-LD/meta/tableau de caractéristiques déjà utilisés côté serveur. Les infos sont transmises
 * au navigateur en rouvrant /pieces avec un fragment d'URL (#piece-fournisseur=...) — jamais
 * envoyé au serveur — lu par assets/app.js pour préremplir le formulaire "+ Ajouter une pièce",
 * exactement comme signet_bookmarklet_href() le fait pour les Signets.
 */
function piece_bookmarklet_href(): string
{
    $target = json_encode(absolute_base_url() . '/pieces');
    $js = <<<JS
        (function () {
            function texte(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
            function meta(p) {
                var e = document.querySelector('meta[property="' + p + '"]') || document.querySelector('meta[name="' + p + '"]');
                var v = e ? (e.getAttribute('content') || '').trim() : '';
                return v || null;
            }
            function essayer(selecteurs) {
                for (var i = 0; i < selecteurs.length; i++) {
                    var t = texte(document.querySelector(selecteurs[i]));
                    if (t) return t;
                }
                return null;
            }

            var nom = null, prix = null, poids = null, categorie = null;

            var scripts = document.querySelectorAll('script[type="application/ld+json"]');
            for (var i = 0; i < scripts.length && !nom; i++) {
                try {
                    var data = JSON.parse(scripts[i].textContent);
                    var items = data['@graph'] || (Array.isArray(data) ? data : [data]);
                    for (var j = 0; j < items.length; j++) {
                        var item = items[j];
                        var types = [].concat(item && item['@type'] || []);
                        if (types.indexOf('Product') === -1) continue;
                        nom = item.name || nom;
                        var offre = Array.isArray(item.offers) ? item.offers[0] : item.offers;
                        if (offre && offre.price) prix = String(offre.price);
                        if (item.category) categorie = String(item.category).split(/[>\/]/).pop().trim();
                        if (item.weight) {
                            poids = (item.weight && item.weight.value !== undefined)
                                ? (item.weight.value + ' ' + (item.weight.unitText || item.weight.unitCode || 'kg'))
                                : String(item.weight);
                        }
                        break;
                    }
                } catch (e) {}
            }

            nom = nom || essayer(['#productTitle']);
            prix = prix || essayer(['#corePrice_feature_div .a-price .a-offscreen', '.a-price .a-offscreen', '#priceblock_ourprice', '#priceblock_dealprice']);

            nom = nom || meta('og:title') || meta('twitter:title') || document.title;
            prix = prix || meta('product:price:amount') || meta('og:price:amount');

            if (!poids) {
                var candidats = document.querySelectorAll('th, dt, td, dd, li, span, div, strong, b');
                for (var k = 0; k < candidats.length && !poids; k++) {
                    var t = texte(candidats[k]);
                    if (!t || t.length > 40 || !/^(poids|masse|weight)\b/i.test(t)) continue;
                    var valeur = t.replace(/^(poids|masse|weight)[^:0-9]*:?/i, '').trim();
                    if (!valeur) {
                        var frere = candidats[k].nextElementSibling;
                        valeur = frere ? texte(frere) : texte(candidats[k].parentElement);
                    }
                    if (/\d/.test(valeur)) poids = valeur;
                }
            }

            if (!categorie) {
                var miettes = document.querySelectorAll('nav[aria-label*="readcrumb"] a, .breadcrumb a, #wayfinding-breadcrumbs_feature_div a');
                if (miettes.length) categorie = texte(miettes[miettes.length - 1]);
            }

            var payload = { url: location.href, nom: nom, prix: prix, poids: poids, categorie: categorie };
            window.open({$target} + '#piece-fournisseur=' + encodeURIComponent(JSON.stringify(payload)), '_blank');
        })();
        JS;
    $js = trim((string)preg_replace('/\s+/', ' ', $js));
    return 'javascript:' . $js;
}
