<?php
/** @var array $outil  ['id', 'icon', 'nom', 'sous_titre'] */
/** @var int|null $ptac */
/** @var int|null $poidsVide */
/** @var float $poidsAjoute */

// Page dédiée d'un calculateur (une par outil, /outils/{id}). Le formulaire ci-dessous n'est
// jamais soumis (pas d'action, pas de CSRF) : assets/outils.js recalcule tout à la saisie, et
// mémorise les champs marqués data-persist dans le navigateur pour les retrouver à la prochaine
// visite.
//
// wva et cable affichent leurs champs et leur résultat dans deux cartes séparées (voir
// .outil-wva/.wva-controls dans assets/style.css) plutôt que dans la carte unique des autres
// calculateurs : le résultat s'en détache visuellement au lieu d'être un encart interne.
$carteUnique = !in_array($outil['id'], ['wva', 'cable'], true);

// "Calculs enregistrés" (nommer et retrouver un instantané des champs, voir assets/outils.js) :
// sous le formulaire de saisie de chaque outil — dans la colonne de gauche pour wva/cable, qui en
// ont deux — sauf le convertisseur W↔A, où il n'a pas sa place.
$blocCalculsEnregistres = function () use ($outil): void { ?>
    <div class="outil-save" data-outil-save="<?= h($outil['id']) ?>">
        <span class="outil-save-title">Sauvegarder</span>
        <div class="outil-save-row">
            <input type="text" id="outil-save-nom" placeholder="Nommer ce calcul…" maxlength="60">
            <button type="button" class="btn btn-primary btn-sm" id="outil-save-btn"><?= icon('save') ?> Enregistrer</button>
        </div>
        <details class="outil-save-list">
            <summary>Calculs enregistrés (<span id="outil-save-count">0</span>)</summary>
            <div id="outil-save-items" class="outil-save-items"></div>
        </details>
    </div>
<?php };
?>
<div class="toolbar">
    <h1><?= icon($outil['icon']) ?> <?= h($outil['nom']) ?></h1>
    <div class="toolbar-actions">
        <a href="/outils" class="btn btn-primary btn-sm"><?= icon('chevron-left') ?> Tous les outils</a>
    </div>
</div>
<p class="text-muted outils-intro"><?= h($outil['sous_titre']) ?></p>

<?php if ($carteUnique): ?><div class="card"><?php endif; ?>
<?php switch ($outil['id']):
    case 'wva': ?>
        <form class="outil outil-wva" data-outil="wva" onsubmit="return false">
            <div class="wva-controls">
            <div class="field">
                <label for="wva-catalogue"><?= icon('search') ?> Choisissez un consommateur dans le catalogue</label>
                <span class="field-hint">Exemples à titre indicatif : les puissances varient selon la marque et le modèle, vérifiez la plaque signalétique ou la notice de votre appareil.</span>
                <select id="wva-catalogue">
                    <option value="">— Personnalisé —</option>
                    <optgroup label="Réfrigération">
                        <option value="55|12">Réfrigérateur à compresseur (55 W)</option>
                        <option value="45|12">Congélateur portable (45 W)</option>
                        <option value="130|230">Frigo à absorption, résistance (130 W)</option>
                    </optgroup>
                    <optgroup label="Éclairage & confort (12/24 V)">
                        <option value="12|12">Éclairage LED (12 W)</option>
                        <option value="60|12">Pompe à eau (60 W)</option>
                        <option value="30|12">Ventilateur de toit (30 W)</option>
                        <option value="15|12">Recharge téléphones, USB (15 W)</option>
                        <option value="60|12">Kit Internet satellite (60 W)</option>
                    </optgroup>
                    <optgroup label="Numérique">
                        <option value="65|230">Chargeur ordinateur portable (65 W)</option>
                        <option value="35|12">Téléviseur LED (35 W)</option>
                    </optgroup>
                    <optgroup label="Cuisine (230 V, via onduleur)">
                        <option value="2000|230">Plaque à induction (2000 W)</option>
                        <option value="1000|230">Micro-ondes (1000 W)</option>
                        <option value="2000|230">Bouilloire électrique (2000 W)</option>
                        <option value="900|230">Machine à café (900 W)</option>
                        <option value="800|230">Grille-pain (800 W)</option>
                    </optgroup>
                    <optgroup label="Électroménager (230 V, via onduleur)">
                        <option value="1500|230">Sèche-cheveux (1500 W)</option>
                        <option value="1200|230">Aspirateur (1200 W)</option>
                        <option value="400|230">Lave-linge portable (400 W)</option>
                        <option value="1500|230">Chauffage d'appoint (1500 W)</option>
                    </optgroup>
                </select>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Tension</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="wva">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                    <button type="button" class="wva-segment" data-value="120">120V</button>
                    <button type="button" class="wva-segment" data-value="230">230V</button>
                </div>
                <input type="hidden" id="wva-u" value="12" data-persist>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Convertir</span>
                </div>
                <div class="wva-segmented wva-segmented-mode" data-mode-group="wva">
                    <button type="button" class="wva-segment active" data-mode="p">Watts → Ampères</button>
                    <button type="button" class="wva-segment" data-mode="i">Ampères → Watts</button>
                </div>
            </div>

            <div class="wva-block" data-wva-input="p">
                <div class="wva-block-header">
                    <span class="wva-block-title">Watts</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="wva-p-display" value="100"> W</span>
                </div>
                <input type="range" id="wva-p" min="0" max="5000" step="1" value="100" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0W</span><span>5000W</span></div>
            </div>

            <div class="wva-block" data-wva-input="i" hidden>
                <div class="wva-block-header">
                    <span class="wva-block-title">Ampères</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="wva-i-display" value="10"> A</span>
                </div>
                <input type="range" id="wva-i" min="0" max="500" step="0.5" value="10" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0A</span><span>500A</span></div>
            </div>
            </div>

            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label" data-out="wva-out-label">Ampères</span>
                        <span class="wva-stat-value" data-out="wva-out-value">—</span>
                        <span class="wva-stat-sub" data-out="wva-out-sub"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Puissance apparente</span>
                        <span class="wva-stat-value" data-out="wva-va-value">—</span>
                        <span class="wva-stat-sub">V × I</span>
                    </div>
                </div>
                <div class="wva-formule" data-out="wva-formule"></div>
                <p class="field-hint">Pour le DC et les charges AC résistives : P = U × I. Pour l'AC avec moteurs ou onduleurs, P = U × I × facteur de puissance.</p>
                <div class="outil-result-detail" data-out="wva-autres"></div>
            </div>
        </form>
    <?php break;

    case 'cable': ?>
        <div class="outil outil-wva" data-outil="cable">
            <div class="wva-controls">
            <p class="field-hint">Câble cuivre. La longueur est celle d'un seul conducteur : l'aller-retour est calculé automatiquement.</p>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Tension</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="cable">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                    <button type="button" class="wva-segment" data-value="230">230V</button>
                </div>
                <input type="hidden" id="cable-u" value="12" data-persist>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Courant</span>
                </div>
                <div class="wva-block-header wva-block-header-split">
                    <div class="wva-segmented wva-segmented-mode wva-segmented-compact" data-mode-group="cable">
                        <button type="button" class="wva-segment active" data-mode="a">Ampères</button>
                        <button type="button" class="wva-segment" data-mode="w">Watts</button>
                    </div>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cable-courant-display" value="20"> <span data-out="cable-courant-unit">A</span></span>
                </div>
                <div class="wva-block" data-cable-input="a">
                    <input type="range" id="cable-i" min="0" max="300" step="0.5" value="20" data-persist class="wva-slider">
                    <div class="wva-slider-scale"><span>0A</span><span>300A</span></div>
                </div>
                <div class="wva-block" data-cable-input="w" hidden>
                    <input type="range" id="cable-w" min="0" max="5000" step="10" value="240" data-persist class="wva-slider">
                    <div class="wva-slider-scale"><span>0W</span><span>5000W</span></div>
                </div>
                <span class="wva-stat-sub" data-out="cable-courant-equiv"></span>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Longueur de câble</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cable-l-display" value="3"> m</span>
                </div>
                <input type="range" id="cable-l" min="0" max="30" step="0.5" value="3" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 m</span><span>30 m</span></div>
            </div>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div class="wva-block" style="margin-top:.75rem">
                    <div class="wva-block-header">
                        <span class="wva-block-title">Chute de tension max.</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cable-chute-display" value="3"> %</span>
                    </div>
                    <input type="range" id="cable-chute" min="0.5" max="10" step="0.5" value="3" data-persist class="wva-slider">
                    <span class="field-hint">3 % pour les circuits sensibles (réfrigérateur, électronique), jusqu'à 5 % pour l'éclairage.</span>
                </div>
                <div class="wva-block" style="margin-top:.85rem">
                    <div class="wva-block-header">
                        <span class="wva-block-title">Température ambiante</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cable-temp-display" value="20"> °C</span>
                    </div>
                    <input type="range" id="cable-temp" min="-20" max="60" step="1" value="20" data-persist class="wva-slider">
                    <span class="field-hint">La résistance du cuivre augmente avec la température (moteur, soleil sur le toit…) : la section conseillée en tient compte.</span>
                </div>
                <div class="field-checkbox" style="margin-top:.85rem">
                    <label class="toggle-switch">
                        <input type="checkbox" id="cable-aller-retour" checked data-persist>
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </label>
                    <label for="cable-aller-retour">Aller-retour (positif + négatif)</label>
                </div>
                <span class="field-hint">Activé : la longueur ci-dessus est un aller simple, doublée automatiquement pour le retour par un câble négatif dédié. Désactivé : longueur prise telle quelle (retour par la carrosserie/le châssis).</span>
            </details>
            <?php $blocCalculsEnregistres(); ?>
            </div>

            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-banniere" data-out="cable-banniere"></div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Section recommandée</span>
                        <span class="wva-stat-value" data-out="cable-section">—</span>
                        <span class="wva-stat-sub" data-out="cable-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Chute de tension</span>
                        <span class="wva-stat-value" data-out="cable-chute-v">—</span>
                        <span class="wva-stat-sub" data-out="cable-chute-pct"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Perte en puissance</span>
                        <span class="wva-stat-value" data-out="cable-perte">—</span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Résistance</span>
                        <span class="wva-stat-value" data-out="cable-resistance">—</span>
                    </div>
                </div>
                <div class="wva-fusible" data-wva-fusible>
                    <div class="wva-fusible-header"><?= icon('alert-triangle') ?> Calibre du fusible</div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat">
                            <span class="wva-stat-label">Calibre</span>
                            <span class="wva-stat-value wva-stat-value-warn" data-out="cable-fusible-calibre">—</span>
                        </div>
                        <div class="wva-stat">
                            <span class="wva-stat-label">Type</span>
                            <span class="wva-stat-value" data-out="cable-fusible-type">—</span>
                        </div>
                    </div>
                    <p class="field-hint">Placez toujours le fusible au plus près de la source (batterie) : il protège le câble, pas le récepteur.</p>
                </div>

                <?php if ($categorieDefautId): ?>
                <div class="wva-materiel">
                    <div class="wva-materiel-header"><?= icon('shopping-cart') ?> Ajouter aux pièces</div>
                    <div class="wva-materiel-groups">
                        <div class="wva-materiel-group">
                            <span class="wva-materiel-label">Câble de batterie</span>
                            <span class="wva-materiel-detail" data-out="materiel-cable-detail">—</span>
                            <div class="wva-materiel-buttons">
                                <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="ajax" value="1">
                                    <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                    <input type="hidden" name="nom" data-materiel="cable-rouge-nom">
                                    <input type="hidden" name="quantite" data-materiel="cable-rouge-quantite">
                                    <button type="submit" class="wva-materiel-btn wva-materiel-btn-rouge" data-materiel-submit="cable-rouge" disabled><?= icon('plus') ?> <span data-out="materiel-rouge-label">Rouge</span></button>
                                </form>
                                <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="ajax" value="1">
                                    <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                    <input type="hidden" name="nom" data-materiel="cable-noir-nom">
                                    <input type="hidden" name="quantite" data-materiel="cable-noir-quantite">
                                    <button type="submit" class="wva-materiel-btn wva-materiel-btn-noir" data-materiel-submit="cable-noir" disabled><?= icon('plus') ?> <span data-out="materiel-noir-label">Noir</span></button>
                                </form>
                            </div>
                        </div>
                        <div class="wva-materiel-group">
                            <span class="wva-materiel-label">Fusible</span>
                            <span class="wva-materiel-detail" data-out="materiel-fusible-detail">—</span>
                            <div class="wva-materiel-buttons">
                                <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="ajax" value="1">
                                    <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                    <input type="hidden" name="nom" data-materiel="fusible-nom">
                                    <button type="submit" class="wva-materiel-btn" data-materiel-submit="fusible" disabled><?= icon('plus') ?> Ajouter</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <p class="field-hint">Créez une catégorie « Électricité » dans <a href="/parametres">Paramètres</a> pour pouvoir ajouter ce matériel à vos pièces.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php break;

    case 'bilan': ?>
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
            <?php $blocCalculsEnregistres(); ?>
        </form>
    <?php break;

    case 'batterie': ?>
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
            <?php $blocCalculsEnregistres(); ?>
        </form>
    <?php break;

    case 'solaire': ?>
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
            <?php $blocCalculsEnregistres(); ?>
        </form>
    <?php break;

    case 'charge': ?>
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
            <?php $blocCalculsEnregistres(); ?>
        </form>
    <?php break;

    case 'aeration': ?>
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
            <?php $blocCalculsEnregistres(); ?>
        </form>
    <?php break;

    case 'diametre': ?>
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
            <?php $blocCalculsEnregistres(); ?>
        </form>
    <?php break;
endswitch; ?>
<?php if ($carteUnique): ?></div><?php endif; ?>

<datalist id="outils-tensions">
    <option value="12"></option>
    <option value="24"></option>
    <option value="48"></option>
    <option value="230"></option>
</datalist>

<script src="/assets/outils.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/outils.js') ?: time() ?>" defer></script>
