<?php
/** @var int|null $ptac */
/** @var int|null $poidsVide */
/** @var float $poidsAjoute */

// Toutes les valeurs sont calculées en direct par assets/outils.js : les formulaires ci-dessous
// ne sont jamais soumis (pas d'action, pas de CSRF), seules les saisies sont mémorisées dans le
// navigateur (data-persist) pour les retrouver à la visite suivante.
//
// Mise en page : onglets (ancres vers chaque thématique), puis une grille de vignettes de taille
// identique par thématique ; chaque vignette ouvre son calculateur dans une popover (<dialog>,
// ouverture/fermeture gérées par assets/app.js via data-open-popover). Les popovers restent
// toutes dans le DOM, fermées : les calculs chaînés (bilan → batterie/solaire) continuent donc
// de fonctionner quelle que soit la popover ouverte.
$thematiques = [
    'electricite' => ['Électricité', 'zap', [
        ['id' => 'wva', 'icon' => 'zap', 'nom' => 'Convertisseur W ↔ A', 'sous_titre' => 'Passer de la puissance à l\'intensité, en 12, 24 ou 230 V.'],
        ['id' => 'cable', 'icon' => 'cable', 'nom' => 'Section de câble', 'sous_titre' => 'Section conseillée selon l\'intensité et la longueur, avec le fusible adapté.'],
        ['id' => 'bilan', 'icon' => 'plug-zap', 'nom' => 'Bilan énergétique', 'sous_titre' => 'Consommation journalière de vos appareils, en Wh et en Ah.'],
        ['id' => 'batterie', 'icon' => 'battery-charging', 'nom' => 'Capacité de batterie', 'sous_titre' => 'Capacité minimale selon votre besoin et l\'autonomie visée.'],
        ['id' => 'solaire', 'icon' => 'sun', 'nom' => 'Panneaux solaires', 'sous_titre' => 'Puissance crête nécessaire selon la région et la saison.'],
    ]],
    'masses' => ['Masses', 'weight', [
        ['id' => 'charge', 'icon' => 'weight', 'nom' => 'Charge utile restante', 'sous_titre' => 'Marge disponible une fois chargé : passagers, eau, gaz, bagages.'],
    ]],
    'aeration' => ['Gaz & aération', 'wind', [
        ['id' => 'aeration', 'icon' => 'wind', 'nom' => 'Aérations (VASP)', 'sous_titre' => 'Surfaces minimales NF EN 721 et vérification de vos ouvertures.'],
        ['id' => 'diametre', 'icon' => 'diameter', 'nom' => 'Surface ↔ diamètre', 'sous_titre' => 'Taille de trou ou nombre de trous pour une surface donnée.'],
    ]],
];

$ouvrirPopover = function (string $id, string $titre, string $icone, string $taille = ''): void {
    ?>
    <dialog id="outil-<?= h($id) ?>" class="popover popover-outil <?= h($taille) ?>" aria-labelledby="outil-<?= h($id) ?>-titre">
        <div class="popover-header">
            <h3 id="outil-<?= h($id) ?>-titre" class="outil-popover-title"><?= icon($icone) ?> <?= h($titre) ?></h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
    <?php
};
$fermerPopover = function (): void {
    ?>
        </div>
    </dialog>
    <?php
};
?>
<div class="toolbar">
    <h1><?= icon('wrench') ?> Outils</h1>
</div>
<p class="text-muted outils-intro">Calculateurs d'aide à l'aménagement. Les résultats se mettent à jour à la saisie et vos valeurs sont mémorisées sur cet appareil. Les résultats sont indicatifs : vérifiez-les avec les notices des fabricants et la réglementation en vigueur.</p>

<nav class="tabs outils-tabs" aria-label="Thématiques">
    <?php $premier = true; foreach ($thematiques as $ancre => [$libelle, $icone]): ?>
        <a href="#<?= h($ancre) ?>" class="<?= $premier ? 'active' : '' ?>" data-outils-tab><?= icon($icone) ?> <?= h($libelle) ?></a>
    <?php $premier = false; endforeach; ?>
</nav>

<?php foreach ($thematiques as $ancre => [$libelle, $icone, $outils]): ?>
<section class="outils-section" id="<?= h($ancre) ?>">
    <h2 class="outils-section-title"><?= icon($icone) ?> <?= h($libelle) ?></h2>
    <div class="outils-grid">
        <?php foreach ($outils as $o): ?>
        <div class="card outil-tile">
            <span class="outil-tile-icon"><?= icon($o['icon']) ?></span>
            <h3 class="outil-tile-title"><?= h($o['nom']) ?></h3>
            <p class="outil-tile-sub"><?= h($o['sous_titre']) ?></p>
            <button type="button" class="btn btn-sm btn-primary outil-tile-btn" data-open-popover="outil-<?= h($o['id']) ?>">Ouvrir</button>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>

<!-- ============================ Popovers : Électricité ============================ -->

<?php $ouvrirPopover('wva', 'Convertisseur W ↔ A', 'zap', 'popover-md'); ?>
<form class="outil" data-outil="wva" onsubmit="return false">
    <p class="field-hint">Puissance = tension × intensité. Modifiez la puissance ou l'intensité, l'autre valeur suit.</p>
    <div class="form-grid cols-3">
        <div class="field">
            <label for="wva-u">Tension (V)</label>
            <input type="number" id="wva-u" step="0.1" min="0" value="12" list="outils-tensions" data-persist>
        </div>
        <div class="field">
            <label for="wva-p">Puissance (W)</label>
            <input type="number" id="wva-p" step="any" min="0" value="100" data-persist>
        </div>
        <div class="field">
            <label for="wva-i">Intensité (A)</label>
            <input type="number" id="wva-i" step="any" min="0" data-persist>
        </div>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Même appareil, autres tensions</span>
        <span class="outil-result-detail" data-out="wva-autres">—</span>
    </div>
</form>
<?php $fermerPopover(); ?>

<?php $ouvrirPopover('cable', 'Section de câble', 'cable', 'popover-md'); ?>
<form class="outil" data-outil="cable" onsubmit="return false">
    <p class="field-hint">Câble cuivre. La longueur est celle d'un seul conducteur : l'aller-retour est compté automatiquement.</p>
    <div class="form-grid cols-2">
        <div class="field-pair">
            <div class="field">
                <label for="cable-i">Intensité (A)</label>
                <input type="number" id="cable-i" step="any" min="0" value="20" data-persist>
            </div>
            <div class="field">
                <label for="cable-l">Longueur (m)</label>
                <input type="number" id="cable-l" step="0.1" min="0" value="3" data-persist>
            </div>
        </div>
        <div class="field-pair">
            <div class="field">
                <label for="cable-u">Tension (V)</label>
                <input type="number" id="cable-u" step="0.1" min="0" value="12" list="outils-tensions" data-persist>
            </div>
            <div class="field">
                <label for="cable-chute">Chute admise (%)</label>
                <input type="number" id="cable-chute" step="0.5" min="0.5" value="3" data-persist>
            </div>
        </div>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Section conseillée</span>
        <span class="outil-result-value" data-out="cable-section">—</span>
        <span class="outil-result-detail" data-out="cable-detail"></span>
        <span class="outil-result-detail" data-out="cable-fusible"></span>
    </div>
    <p class="field-hint">3 % pour les circuits sensibles (réfrigérateur, électronique), jusqu'à 5 % pour l'éclairage. Intensités admissibles indicatives, câble isolé PVC à l'air libre.</p>
</form>
<?php $fermerPopover(); ?>

<?php $ouvrirPopover('bilan', 'Bilan énergétique journalier', 'plug-zap'); ?>
<form class="outil" data-outil="bilan" onsubmit="return false">
    <p class="field-hint">Listez vos appareils. Le cycle est la part du temps où l'appareil consomme vraiment sa puissance : 100 % pour une lampe allumée, mais un réfrigérateur à compresseur branché 24 h/24 ne fait tourner son compresseur qu'environ 25 à 40 % du temps selon la chaleur et l'isolation. La fiche technique du fabricant donne souvent sa consommation réelle en Wh/24 h, plus fiable.</p>
    <div class="form-grid cols-4">
        <div class="field">
            <label for="bilan-u">Tension batterie (V)</label>
            <input type="number" id="bilan-u" step="0.1" min="0" value="12" list="outils-tensions" data-persist>
        </div>
    </div>
    <div class="table-scroll">
        <table class="outil-table">
            <thead>
            <tr><th>Appareil</th><th class="num">Qté</th><th class="num">Puissance (W)</th><th class="num">Heures / jour</th><th class="num">Cycle (%)</th><th class="num">Wh / jour</th><th></th></tr>
            </thead>
            <tbody data-rows="bilan"></tbody>
        </table>
    </div>
    <div class="form-actions">
        <button type="button" class="btn btn-sm" data-add-row="bilan"><?= icon('plus') ?> Ajouter un appareil</button>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Consommation journalière</span>
        <span class="outil-result-value" data-out="bilan-wh">—</span>
        <span class="outil-result-detail" data-out="bilan-ah"></span>
    </div>
    <p class="field-hint">Ce total alimente les calculateurs Capacité de batterie et Panneaux solaires.</p>
</form>
<?php $fermerPopover(); ?>

<?php $ouvrirPopover('batterie', 'Capacité de batterie', 'battery-charging', 'popover-md'); ?>
<form class="outil" data-outil="batterie" onsubmit="return false">
    <div class="form-grid cols-2">
        <div class="field span-2">
            <div class="field-label-row">
                <label for="batt-wh">Besoin journalier (Wh)</label>
                <button type="button" class="outil-link" data-sync="batt-wh">Reprendre le bilan</button>
            </div>
            <input type="number" id="batt-wh" step="any" min="0" data-persist data-from-bilan autofocus>
        </div>
        <div class="field-pair">
            <div class="field">
                <label for="batt-jours">Autonomie visée (jours)</label>
                <input type="number" id="batt-jours" step="0.5" min="0.5" value="2" data-persist>
            </div>
            <div class="field">
                <label for="batt-u">Tension (V)</label>
                <input type="number" id="batt-u" step="0.1" min="0" value="12" list="outils-tensions" data-persist>
            </div>
        </div>
        <div class="field span-2">
            <label for="batt-techno">Technologie</label>
            <select id="batt-techno" data-persist>
                <option value="0.5">Plomb, AGM ou gel (décharge max. 50 %)</option>
                <option value="0.9" selected>Lithium LiFePO4 (décharge max. 90 %)</option>
            </select>
        </div>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Capacité minimale</span>
        <span class="outil-result-value" data-out="batt-ah">—</span>
        <span class="outil-result-detail" data-out="batt-detail"></span>
    </div>
</form>
<?php $fermerPopover(); ?>

<?php $ouvrirPopover('solaire', 'Panneaux solaires', 'sun', 'popover-md'); ?>
<form class="outil" data-outil="solaire" onsubmit="return false">
    <div class="form-grid cols-2">
        <div class="field span-2">
            <div class="field-label-row">
                <label for="sol-wh">Besoin journalier (Wh)</label>
                <button type="button" class="outil-link" data-sync="sol-wh">Reprendre le bilan</button>
            </div>
            <input type="number" id="sol-wh" step="any" min="0" data-persist data-from-bilan autofocus>
        </div>
        <div class="field-pair">
            <div class="field">
                <label for="sol-region">Région</label>
                <select id="sol-region" data-persist>
                    <option value="nord">Nord de la France</option>
                    <option value="centre" selected>Centre / Ouest</option>
                    <option value="sud">Sud</option>
                </select>
            </div>
            <div class="field">
                <label for="sol-saison">Saison</label>
                <select id="sol-saison" data-persist>
                    <option value="ete" selected>Été</option>
                    <option value="mi">Printemps / automne</option>
                    <option value="hiver">Hiver</option>
                </select>
            </div>
        </div>
        <div class="field span-2">
            <label for="sol-wc">Puissance déjà installée ou envisagée (Wc)</label>
            <input type="number" id="sol-wc" step="10" min="0" placeholder="facultatif" data-persist>
        </div>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Puissance crête nécessaire</span>
        <span class="outil-result-value" data-out="sol-besoin">—</span>
        <span class="outil-result-detail" data-out="sol-detail"></span>
        <span class="outil-result-detail" data-out="sol-prod"></span>
    </div>
    <p class="field-hint">Ensoleillement moyen pour des panneaux posés à plat sur le toit, avec environ 25 % de pertes (température, régulateur, câblage).</p>
</form>
<?php $fermerPopover(); ?>

<!-- ============================ Popovers : Masses ============================ -->

<?php $ouvrirPopover('charge', 'Charge utile restante', 'weight', 'popover-md'); ?>
<form class="outil" data-outil="charge" onsubmit="return false">
    <p class="field-hint">PTAC, poids à vide et aménagements sont repris du véhicule actif et de vos pièces. Vous pouvez les modifier ici sans rien changer à la fiche.</p>
    <div class="form-grid cols-2">
        <div class="field-pair">
            <div class="field">
                <label for="cu-ptac">PTAC (kg)</label>
                <input type="number" id="cu-ptac" step="1" min="0" value="<?= h((string)($ptac ?? '')) ?>">
            </div>
            <div class="field">
                <label for="cu-vide">Poids à vide (kg)</label>
                <input type="number" id="cu-vide" step="1" min="0" value="<?= h((string)($poidsVide ?? '')) ?>">
            </div>
        </div>
        <div class="field span-2">
            <label for="cu-amenag">Aménagements (kg)</label>
            <input type="number" id="cu-amenag" step="0.1" min="0" value="<?= h((string)$poidsAjoute) ?>">
            <span class="field-hint">Total des pièces suivies sur la page <a href="/repartition-masses">Répartition des masses</a>.</span>
        </div>
        <div class="field-pair">
            <div class="field">
                <label for="cu-passagers">Passagers (hors conducteur)</label>
                <input type="number" id="cu-passagers" step="1" min="0" value="1" data-persist>
            </div>
            <div class="field">
                <label for="cu-kg-pers">kg par personne</label>
                <input type="number" id="cu-kg-pers" step="1" min="0" value="75" data-persist>
            </div>
        </div>
        <div class="field-pair">
            <div class="field">
                <label for="cu-eau">Eau propre (L)</label>
                <input type="number" id="cu-eau" step="1" min="0" value="0" data-persist>
            </div>
            <div class="field">
                <label for="cu-gaz">Gaz (kg, bouteilles pleines)</label>
                <input type="number" id="cu-gaz" step="0.5" min="0" value="0" data-persist>
            </div>
        </div>
        <div class="field span-2">
            <label for="cu-bagages">Bagages, vélos, matériel (kg)</label>
            <input type="number" id="cu-bagages" step="1" min="0" value="50" data-persist>
        </div>
    </div>
    <div class="outil-result" data-state-target>
        <span class="outil-result-label">Marge restante</span>
        <span class="outil-result-value" data-out="cu-marge">—</span>
        <span class="outil-result-detail" data-out="cu-detail"></span>
    </div>
    <p class="field-hint">Le poids à vide de la carte grise (champ G) inclut en principe déjà le conducteur (75 kg) et le carburant à 90 %.</p>
</form>
<?php $fermerPopover(); ?>

<!-- ============================ Popovers : Gaz & aération ============================ -->

<?php $ouvrirPopover('aeration', 'Aérations (VASP)', 'wind'); ?>
<form class="outil" data-outil="aeration" onsubmit="return false">
    <p class="field-hint">Les surfaces minimales d'aération permanente (non obturable) dépendent de la surface projetée au sol du véhicule : longueur hors tout × largeur hors tout, sans les rétroviseurs (norme NF EN 721). Listez ensuite vos ouvertures pour vérifier qu'elles suffisent.</p>
    <div class="form-grid cols-4">
        <div class="field">
            <label for="aer-longueur">Longueur hors tout (m)</label>
            <input type="number" id="aer-longueur" step="0.01" min="0" placeholder="ex. 5,99" data-persist>
        </div>
        <div class="field">
            <label for="aer-largeur">Largeur hors tout (m)</label>
            <input type="number" id="aer-largeur" step="0.01" min="0" placeholder="ex. 2,05" data-persist>
        </div>
        <div class="field span-2">
            <label for="aer-haute-pos">Aération haute installée</label>
            <select id="aer-haute-pos" data-persist>
                <option value="toit" selected>Sur le toit</option>
                <option value="laterale">Sur une paroi latérale (surface doublée)</option>
            </select>
        </div>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Surfaces minimales exigées</span>
        <span class="outil-result-value" data-out="aer-exigence">—</span>
        <span class="outil-result-detail" data-out="aer-exigence-detail"></span>
    </div>
    <div class="table-scroll">
        <table class="outil-table">
            <thead>
            <tr><th>Ouverture</th><th>Position</th><th class="num">Qté</th><th class="num">Ø ou longueur (mm)</th><th class="num">Largeur (mm)</th><th class="num">Passage libre (%)</th><th class="num">Surface (cm²)</th><th></th></tr>
            </thead>
            <tbody data-rows="aeration"></tbody>
        </table>
    </div>
    <div class="form-actions">
        <button type="button" class="btn btn-sm" data-add-row="aeration"><?= icon('plus') ?> Ajouter une ouverture</button>
    </div>
    <div class="outils-result-pair">
        <div class="outil-result" data-state-target="basse">
            <span class="outil-result-label">Aération basse</span>
            <span class="outil-result-value" data-out="aer-basse">—</span>
            <span class="outil-result-detail" data-out="aer-basse-detail"></span>
        </div>
        <div class="outil-result" data-state-target="haute">
            <span class="outil-result-label">Aération haute</span>
            <span class="outil-result-value" data-out="aer-haute">—</span>
            <span class="outil-result-detail" data-out="aer-haute-detail"></span>
        </div>
    </div>
    <p class="field-hint">L'aération basse doit se situer à 10 cm maximum du plancher. Laissez la largeur vide pour une ouverture ronde. Le passage libre correspond à la surface réellement ouverte d'une grille (souvent indiquée par le fabricant). Mettez 100 % pour un trou nu.</p>
</form>
<?php $fermerPopover(); ?>

<?php $ouvrirPopover('diametre', 'Surface ↔ diamètre', 'diameter', 'popover-md'); ?>
<form class="outil" data-outil="diametre" onsubmit="return false">
    <p class="field-hint">Pour percer la bonne taille de trou, ou savoir combien de trous d'un diamètre donné il faut pour atteindre une surface.</p>
    <div class="form-grid cols-2">
        <div class="field-pair">
            <div class="field">
                <label for="dia-s">Surface (cm²)</label>
                <input type="number" id="dia-s" step="any" min="0" value="50" data-persist>
            </div>
            <div class="field">
                <label for="dia-d">Diamètre (mm)</label>
                <input type="number" id="dia-d" step="any" min="0" data-persist>
            </div>
        </div>
        <div class="field span-2">
            <label for="dia-trou">Diamètre de trou disponible (mm)</label>
            <input type="number" id="dia-trou" step="any" min="0" value="40" data-persist>
            <span class="field-hint">Scie cloche, grille ronde standard…</span>
        </div>
    </div>
    <div class="outil-result">
        <span class="outil-result-label">Nombre de trous</span>
        <span class="outil-result-value" data-out="dia-nb">—</span>
        <span class="outil-result-detail" data-out="dia-detail"></span>
    </div>
</form>
<?php $fermerPopover(); ?>

<datalist id="outils-tensions">
    <option value="12"></option>
    <option value="24"></option>
    <option value="48"></option>
    <option value="230"></option>
</datalist>

<script src="/assets/outils.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/outils.js') ?: time() ?>" defer></script>
