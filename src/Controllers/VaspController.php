<?php

/**
 * Check-list d'homologation VASP (/homologation) : points à préparer pour la réception du
 * véhicule en "autocaravane", avec un statut (à faire / fait / non concerné) et une note par point,
 * plus des points ajoutés par l'utilisateur. D'abord un calculateur de la page Outils, devenu une
 * fonctionnalité à part : contrairement aux outils, son état est enregistré côté serveur pour
 * chaque véhicule (table vasp_checklist), pour être retrouvé sur tous les appareils.
 */

/**
 * DREAL par région : code INSEE de la région (celui renvoyé par geo.api.gouv.fr) => [région, site, adresse, téléphone, page de contact].
 * Coordonnées relevées sur les sites officiels (à revérifier avant tout courrier : elles changent) ; null = non trouvé.
 * Sites des services régionaux de l'État (DEAL en outre-mer) ; la réception à titre isolé se
 * demande auprès de celui de la région du demandeur.
 */
const VASP_DREAL = [
    '84' => ['Auvergne-Rhône-Alpes', 'https://www.auvergne-rhone-alpes.developpement-durable.gouv.fr', '5 place Jules Ferry, 69453 Lyon Cedex 06', '04 26 28 60 00', 'https://www.auvergne-rhone-alpes.developpement-durable.gouv.fr/coordonnees-et-plans-d-acces-des-implantations-a9122.html'],
    '27' => ['Bourgogne-Franche-Comté', 'https://www.bourgogne-franche-comte.developpement-durable.gouv.fr', '17E rue Alain Savary, Temis Center 3, CS 31269, 25005 Besançon Cedex', '03 81 21 67 00', 'https://www.bourgogne-franche-comte.developpement-durable.gouv.fr/contacter-la-dreal-a6092.html?lang=fr'],
    '53' => ['Bretagne', 'https://www.bretagne.developpement-durable.gouv.fr', 'L\'Armorique, 10 rue Maurice Fabre, CS 96515, 35065 Rennes Cedex', '02 99 33 45 55', 'https://www.bretagne.developpement-durable.gouv.fr/contacts-a5047.html?lang=fr'],
    '24' => ['Centre-Val de Loire', 'https://www.centre-val-de-loire.developpement-durable.gouv.fr', '5 avenue Buffon, CS 96407, 45064 Orléans Cedex 2', '02 36 17 41 41', 'https://www.centre-val-de-loire.developpement-durable.gouv.fr/contact-a433.html?lang=fr'],
    '94' => ['Corse', 'https://www.corse.developpement-durable.gouv.fr', 'Centre administratif Paglia Orba, route d\'Alata, 20090 Ajaccio', '04 20 61 96 00', 'https://www.corse.developpement-durable.gouv.fr/contacts-a2155.html?lang=fr'],
    '44' => ['Grand Est', 'https://www.grand-est.developpement-durable.gouv.fr', 'Le Polygone, bâtiment GH, 5 rue Charles Le Payen, CS 50551, 57009 Metz Cedex', '03 87 62 81 00', 'https://www.grand-est.developpement-durable.gouv.fr/contacts-et-accueil-des-usagers-a18654.html'],
    '32' => ['Hauts-de-France', 'https://www.hauts-de-france.developpement-durable.gouv.fr', '44 rue de Tournai, CS 40259, 59019 Lille Cedex', '03 20 13 48 48', 'https://www.hauts-de-france.developpement-durable.gouv.fr/coordonnees-contact-a16288.html'],
    '11' => ['Île-de-France (DRIEAT)', 'https://www.drieat.ile-de-france.developpement-durable.gouv.fr', '21-23 rue Miollis, 75732 Paris Cedex 15', '01 40 61 80 80', null],
    '28' => ['Normandie', 'https://www.normandie.developpement-durable.gouv.fr', 'Cité administrative Saint-Sever, 2 rue Saint-Sever, BP 86002, 76032 Rouen Cedex', '02 78 26 19 00', null],
    '75' => ['Nouvelle-Aquitaine', 'https://www.nouvelle-aquitaine.developpement-durable.gouv.fr', '15 rue Arthur Ranc, CS 60539, 86020 Poitiers Cedex', '05 49 55 63 63', 'https://www.nouvelle-aquitaine.developpement-durable.gouv.fr/nous-contacter-a6.html'],
    '76' => ['Occitanie', 'https://www.occitanie.developpement-durable.gouv.fr', 'Cité administrative, 1 place Émile Blouin, CS 10008, 31952 Toulouse Cedex 9', '05 67 63 23 00', null],
    '52' => ['Pays de la Loire', 'https://www.pays-de-la-loire.developpement-durable.gouv.fr', '5 rue Françoise Giroud, CS 16326, 44263 Nantes Cedex 2', '02 72 74 73 00', 'https://www.pays-de-la-loire.developpement-durable.gouv.fr/coordonnees-de-la-dreal-a274.html?lang=fr'],
    '93' => ['Provence-Alpes-Côte d\'Azur', 'https://www.paca.developpement-durable.gouv.fr', '16 rue Zattara, CS 70248, 13331 Marseille Cedex 3', '04 88 22 61 00', 'https://www.paca.developpement-durable.gouv.fr/plans-d-acces-et-coordonnees-a1.html'],
    '01' => ['Guadeloupe (DEAL)', 'https://www.guadeloupe.developpement-durable.gouv.fr', 'ZAC de Dothémare, 97139 Les Abymes', '0590 98 20 55', 'https://www.guadeloupe.developpement-durable.gouv.fr/adresses-et-implantations-de-la-deal-guadeloupe-a1090.html'],
    '02' => ['Martinique (DEAL)', 'https://www.martinique.developpement-durable.gouv.fr', 'Pointe de Jaham, BP 7212, 97274 Schœlcher Cedex', '05 96 59 57 00', 'https://www.martinique.developpement-durable.gouv.fr/nous-contacter-par-telephone-a1737.html'],
    '03' => ['Guyane (DGTM)', 'https://www.guyane.developpement-durable.gouv.fr', 'Route du Vieux-Port, CS 76003, 97306 Cayenne Cedex', '05 94 39 80 00', 'https://www.guyane.developpement-durable.gouv.fr/nous-contacter-a1841.html'],
    '04' => ['La Réunion (DEAL)', 'https://www.reunion.developpement-durable.gouv.fr', '2 rue Juliette Dodu, CS 41009, 97743 Saint-Denis Cedex 9', '02 62 40 26 26', 'https://www.reunion.developpement-durable.gouv.fr/nous-contacter-a3.html?lang=fr'],
    '06' => ['Mayotte (DEAL)', 'https://www.mayotte.developpement-durable.gouv.fr', 'Terre-plein de M\'tsapéré, BP 109, 97600 Mamoudzou', '02 69 61 12 54', null],
];

/**
 * Check-list VASP par défaut : catégorie => [libellé, [points...]]. Chaque
 * point a une clé stable (l'état enregistré y fait référence, voir vasp_checklist), un libellé,
 * une aide facultative et un lien facultatif vers l'outil ou la page qui aide à le traiter.
 * Liste indicative des points couramment vérifiés pour une réception "autocaravane" : les
 * exigences précises (dimensions, documents) varient d'une DREAL à l'autre. Ne jamais renommer
 * une clé existante (l'état enregistré serait perdu) ; en ajouter ou en retirer est sans risque.
 */
const VASP_CHECKLIST = [
    'dossier' => ['Dossier & démarches', [
        ['cle' => 'd-carte-grise', 'libelle' => 'Certificat d\'immatriculation (carte grise) original'],
        ['cle' => 'd-conformite', 'libelle' => 'Certificat de conformité européen ou fiche technique du véhicule de base', 'aide' => 'À demander au constructeur si vous ne l\'avez pas.'],
        ['cle' => 'd-descriptif', 'libelle' => 'Descriptif de l\'aménagement avec photos', 'aide' => 'Plan, liste des équipements et photos de chaque élément : couchage, table, cuisine, rangements, gaz, électricité.'],
        ['cle' => 'd-factures', 'libelle' => 'Factures des équipements et matériaux', 'aide' => 'Utiles pour justifier les équipements certifiés (gaz, fenêtres, sièges…).', 'lien' => '/pieces'],
        ['cle' => 'd-demande', 'libelle' => 'Demande de réception à titre isolé déposée auprès de la DREAL', 'aide' => 'Formulaire de demande et prise de rendez-vous auprès du service de la DREAL de votre région.'],
    ]],
    'amenagement' => ['Aménagement intérieur', [
        ['cle' => 'a-couchage', 'libelle' => 'Couchage(s) fixe(s) ou convertible(s)', 'aide' => 'Vérifiez les dimensions minimales demandées par votre DREAL.'],
        ['cle' => 'a-table', 'libelle' => 'Table, fixe ou démontable, utilisable à l\'arrêt'],
        ['cle' => 'a-assises', 'libelle' => 'Places assises autour de la table'],
        ['cle' => 'a-cuisine', 'libelle' => 'Équipement de cuisson'],
        ['cle' => 'a-eau', 'libelle' => 'Point d\'eau (évier ou lavabo) avec réserve d\'eau propre'],
        ['cle' => 'a-rangements', 'libelle' => 'Rangements (placards, coffres)'],
        ['cle' => 'a-fixation', 'libelle' => 'Meubles et équipements solidement fixés à la structure', 'aide' => 'Rien ne doit pouvoir se déplacer en cas de choc ou de freinage brusque.'],
    ]],
    'gaz' => ['Gaz & aération', [
        ['cle' => 'g-certificat', 'libelle' => 'Certificat de conformité de l\'installation gaz', 'aide' => 'Établi par un professionnel qualifié après contrôle de l\'installation.'],
        ['cle' => 'g-coffre', 'libelle' => 'Bouteille fixée dans un logement étanche, ventilé vers l\'extérieur'],
        ['cle' => 'g-appareils', 'libelle' => 'Appareils à gaz conformes et flexibles dans leur date de validité'],
        ['cle' => 'g-aerations', 'libelle' => 'Aérations permanentes haute et basse suffisantes', 'lien' => '/outils/aeration'],
        ['cle' => 'g-detecteurs', 'libelle' => 'Détecteurs de monoxyde de carbone et de fumée (recommandés)'],
    ]],
    'electricite' => ['Électricité', [
        ['cle' => 'e-batterie', 'libelle' => 'Batterie auxiliaire fixée et protégée par un fusible au plus près', 'lien' => '/outils/fusible'],
        ['cle' => 'e-cablage', 'libelle' => 'Câblage dimensionné, protégé et fixé (gaines, passe-fils)', 'lien' => '/outils/cable'],
        ['cle' => 'e-230', 'libelle' => 'Installation 230 V conforme, si présente (protection différentielle, prise extérieure)', 'aide' => 'Une attestation d\'électricien peut être demandée.'],
    ]],
    'securite' => ['Sécurité & places', [
        ['cle' => 's-places', 'libelle' => 'Places assises en marche avec ceintures, dans la limite de la carte grise', 'aide' => 'Toute place ajoutée doit avoir des ancrages et des sièges homologués.'],
        ['cle' => 's-fenetres', 'libelle' => 'Fenêtres et lanterneaux homologués (marquage E)'],
        ['cle' => 's-extincteur', 'libelle' => 'Extincteur (recommandé)'],
    ]],
    'masses' => ['Masses', [
        ['cle' => 'm-pesee', 'libelle' => 'Pesée du véhicule aménagé (ticket de pesée)', 'aide' => 'Le poids en charge ne doit pas dépasser le PTAC.', 'lien' => '/outils/charge'],
        ['cle' => 'm-essieux', 'libelle' => 'Charges par essieu dans les limites de la carte grise', 'lien' => '/repartition-masses'],
    ]],
];

/**
 * Check-list par défaut dans la langue courante : même structure que VASP_CHECKLIST, libellés et aides
 * traduits (les clés ne changent jamais). Textes déclarés dans src/i18n-declare/vasp_roi.php.
 */
function vasp_checklist(): array
{
    $liste = [];
    foreach (VASP_CHECKLIST as $cat => [$libelle, $points]) {
        foreach ($points as &$p) {
            $p['libelle'] = __($p['libelle']);
            if (isset($p['aide'])) {
                $p['aide'] = __($p['aide']);
            }
        }
        unset($p);
        $liste[$cat] = [__($libelle), $points];
    }
    return $liste;
}

/** DREAL par région, noms de région traduits. */
function vasp_dreal(): array
{
    $dreal = [];
    foreach (VASP_DREAL as $code => [$region, $site, $adresse, $tel, $contact]) {
        $dreal[$code] = [__($region), $site, $adresse, $tel, $contact, null];
    }
    return $dreal;
}

/**
 * Avancement de la check-list VASP (même règle que assets/vasp.js, resume()) : points faits /
 * points concernés, les "non concernés" étant exclus du total, global et par catégorie (points
 * ajoutés par l'utilisateur inclus).
 * @param array{statuts:array,notes:array,perso:array} $donnees état nettoyé (vasp_donnees_nettoyer())
 * @return array{pct:int, faits:int, concernes:int, nc:int, categories:array<int,array{cle:string,libelle:string,faits:int,concernes:int}>}
 */
function vasp_resume(array $donnees): array
{
    $categories = [];
    $faits = 0;
    $nc = 0;
    $total = 0;
    foreach (VASP_CHECKLIST as $cat => [$libelle, $points]) {
        $cles = array_column($points, 'cle');
        foreach ($donnees['perso'] as $p) {
            if ($p['cat'] === $cat) {
                $cles[] = $p['id'];
            }
        }
        $f = 0;
        $n = 0;
        foreach ($cles as $cle) {
            $statut = $donnees['statuts'][$cle] ?? '';
            if ($statut === 'fait') {
                $f++;
            } elseif ($statut === 'nc') {
                $n++;
            }
        }
        $categories[] = ['cle' => $cat, 'libelle' => __($libelle), 'faits' => $f, 'concernes' => count($cles) - $n];
        $faits += $f;
        $nc += $n;
        $total += count($cles);
    }
    $concernes = $total - $nc;
    return [
        'pct' => $concernes > 0 ? (int)round($faits / $concernes * 100) : 100,
        'faits' => $faits,
        'concernes' => $concernes,
        'nc' => $nc,
        'categories' => $categories,
    ];
}

/** État vide d'une check-list VASP : statuts ('fait'/'nc', absent = à faire), notes, points ajoutés. */
function vasp_donnees_vides(): array
{
    return ['statuts' => (object)[], 'notes' => (object)[], 'perso' => [], 'dreal' => ''];
}

/**
 * Nettoie l'état envoyé par le navigateur avant enregistrement (voir vasp_save()) : clés,
 * statuts et catégories limités aux valeurs connues, textes tronqués, nombre de points ajoutés
 * plafonné — rien d'autre n'est conservé.
 */
function vasp_donnees_nettoyer(mixed $brut): array
{
    $propre = ['statuts' => [], 'notes' => [], 'perso' => [], 'dreal' => ''];
    if (!is_array($brut)) {
        return $propre;
    }
    $cleValide = fn($k) => is_string($k) && preg_match('/^[a-z0-9-]{1,40}$/', $k);

    foreach (array_slice((array)($brut['perso'] ?? []), 0, 100) as $p) {
        $libelle = trim((string)($p['libelle'] ?? ''));
        $id = (string)($p['id'] ?? '');
        $cat = (string)($p['cat'] ?? '');
        if ($libelle !== '' && $cleValide($id) && str_starts_with($id, 'p-') && isset(VASP_CHECKLIST[$cat])) {
            $propre['perso'][] = ['id' => $id, 'cat' => $cat, 'libelle' => mb_substr($libelle, 0, 200)];
        }
    }
    foreach ((array)($brut['statuts'] ?? []) as $k => $v) {
        if ($cleValide($k) && in_array($v, ['fait', 'nc'], true)) {
            $propre['statuts'][$k] = $v;
        }
    }
    foreach ((array)($brut['notes'] ?? []) as $k => $v) {
        $note = trim((string)$v);
        if ($cleValide($k) && $note !== '') {
            $propre['notes'][$k] = mb_substr($note, 0, 1000);
        }
    }
    $dreal = (string)($brut['dreal'] ?? '');
    $propre['dreal'] = isset(VASP_DREAL[$dreal]) ? $dreal : '';
    return $propre;
}

/**
 * Applique UNE modification à la check-list VASP du véhicule actif (AJAX, voir assets/vasp.js)
 * plutôt que de remplacer l'état complet : la même check-list peut être ouverte sur plusieurs appareils ou onglets, et un envoi de l'état entier
 * écraserait ce qui a été coché ailleurs entre-temps. Lecture verrouillée (FOR UPDATE) dans une
 * transaction, pour que deux modifications simultanées ne se perdent pas non plus.
 *
 * op = statut (cle, valeur : '' | fait | nc), note (cle, valeur), ajout (id, cat, libelle),
 * dreal (valeur : code région de VASP_DREAL, '' pour effacer), suppression (id d'un point ajouté par l'utilisateur).
 */
function vasp_save(array $params): void
{
    if (!homologation_active()) {
        http_response_code(403);
        echo json_encode(['ok' => false]);
        return;
    }
    Csrf::verifyOrFail();
    $vehiculeId = current_vehicule_id();
    header('Content-Type: application/json');
    if (!$vehiculeId) {
        http_response_code(400);
        echo json_encode(['ok' => false]);
        return;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT donnees FROM vasp_checklist WHERE vehicule_id = ? FOR UPDATE');
        $stmt->execute([$vehiculeId]);
        $brut = $stmt->fetchColumn();
        $d = $brut !== false ? vasp_donnees_nettoyer(json_decode((string)$brut, true)) : vasp_donnees_nettoyer([]);

        $cle = (string)($_POST['cle'] ?? '');
        $valeur = (string)($_POST['valeur'] ?? '');
        switch ((string)($_POST['op'] ?? '')) {
            case 'statut':
                unset($d['statuts'][$cle]);
                if ($valeur !== '') {
                    $d['statuts'][$cle] = $valeur;
                }
                break;
            case 'note':
                unset($d['notes'][$cle]);
                if (trim($valeur) !== '') {
                    $d['notes'][$cle] = $valeur;
                }
                break;
            case 'ajout':
                // Même envoi répété (réseau instable) : pas de doublon.
                if (!in_array($cle, array_column($d['perso'], 'id'), true)) {
                    $d['perso'][] = ['id' => $cle, 'cat' => (string)($_POST['cat'] ?? ''), 'libelle' => (string)($_POST['libelle'] ?? '')];
                }
                break;
            case 'dreal':
                $d['dreal'] = $valeur;
                break;
            case 'suppression':
                $d['perso'] = array_values(array_filter($d['perso'], fn($p) => $p['id'] !== $cle));
                unset($d['statuts'][$cle], $d['notes'][$cle]);
                break;
            default:
                throw new InvalidArgumentException('Opération inconnue');
        }

        // Re-nettoyage après application : clés, statuts, catégories et longueurs invalides
        // envoyés par le navigateur sont écartés ici.
        $d = vasp_donnees_nettoyer($d);
        $pdo->prepare('INSERT INTO vasp_checklist (vehicule_id, donnees) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE donnees = VALUES(donnees)')
            ->execute([$vehiculeId, json_encode($d, JSON_UNESCAPED_UNICODE)]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['ok' => false]);
        return;
    }
    echo json_encode(['ok' => true]);
}

function vasp_index(array $params): void
{
    if (!homologation_active()) {
        redirect('/');
    }
    $vehiculeId = current_vehicule_id();

    $stmt = db()->prepare('SELECT donnees FROM vasp_checklist WHERE vehicule_id = ?');
    $stmt->execute([$vehiculeId]);
    $brut = $stmt->fetchColumn();
    $donnees = $brut !== false ? vasp_donnees_nettoyer(json_decode((string)$brut, true)) : vasp_donnees_vides();

    $vehiculeStmt = db()->prepare('SELECT nom_van, marque, modele FROM vehicules WHERE id = ?');
    $vehiculeStmt->execute([$vehiculeId]);
    $vehicule = $vehiculeStmt->fetch() ?: [];

    View::render('vasp/index', [
        'pageTitle' => __('Homologation'),
        'donnees' => $donnees,
        'vehiculeNom' => $vehicule ? vehicule_label($vehicule) : __('votre véhicule'),
    ]);
}
