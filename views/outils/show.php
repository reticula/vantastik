<?php
/** @var array $outil  ['id', 'icon', 'nom', 'sous_titre'] */
/** @var string $theme  thématique de l'outil (ancre du catalogue) : sa couleur habille la page, voir .outil-page dans style.css */
/** @var int|null $ptac */
/** @var int|null $poidsVide */
/** @var float|null $longueurHorsTout */
/** @var float|null $largeurHorsTout */
/** @var string $vehiculeNom */
/** @var array|null $dimensionsUtiles  zone de chargement du gabarit (longueur_m, largeur_m, hauteur_m...), null si inconnue */
/** @var float $poidsAjoute */
/** @var int|null $categorieDefautId */
/** @var string $categorieAttendue  catégorie de pièces visée par « Ajouter aux pièces » (Électricité, Finitions, Isolation) */
/** @var array<int, array{id:int, nom:string, qte:float, w:float}> $consoPieces */
/** @var array $sauvegardes  calculs nommés de cet outil pour le véhicule actif (bloc « Sauvegarder ») */
/** @var array{pieces?:array, categories?:array, statuts?:array} $edition  bilan uniquement */

// Page dédiée d'un calculateur (une par outil, /outils/{id}). Le formulaire ci-dessous n'est
// jamais soumis (pas d'action, pas de CSRF) : assets/outils.js recalcule tout à la saisie, et
// mémorise les champs marqués data-persist dans le navigateur pour les retrouver à la prochaine
// visite.
//
// Tous les outils affichent leurs champs et leur résultat dans deux cartes séparées (voir
// .outil-wva/.wva-controls/.wva-resultat dans assets/style.css) : le résultat s'en détache
// visuellement au lieu d'être un encart interne. Pour bilan, la colonne de gauche est plus étroite
// que le tableau ne le voudrait — .table-scroll (déjà utilisé partout ailleurs dans l'appli) prend
// le relais avec un défilement horizontal.

// "Calculs enregistrés" (nommer et retrouver un instantané des champs, voir assets/outils.js) :
// dans la colonne de droite (.wva-resultat-col), sous le résultat qu'il permet de retrouver —
// sauf le convertisseur W↔A, où il n'a pas sa place.
$blocCalculsEnregistres = function () use ($outil): void { ?>
    <div class="outil-save" data-outil-save="<?= h($outil['id']) ?>">
        <span class="outil-save-title">Sauvegarder</span>
        <div class="outil-save-row">
            <input type="text" id="outil-save-nom" placeholder="Nommer ce calcul…" maxlength="60">
            <button type="button" class="btn btn-primary btn-sm" id="outil-save-btn"><?= icon('save') ?> Enregistrer</button>
        </div>
        <details class="outil-save-list">
            <?php /* Libellé dans un seul <span> : summary est en display:flex (voir details > summary
                     dans style.css), qui sinon sépare texte, compteur et parenthèses en éléments distincts. */ ?>
            <summary><span>Calculs enregistrés (<span id="outil-save-count">0</span>)</span></summary>
            <div id="outil-save-items" class="outil-save-items"></div>
        </details>
    </div>
<?php };

// Catalogue de consommateurs (valeur "puissance|tension"), partagé entre le convertisseur W ↔ A
// et la section de câble (voir le câblage de wva-catalogue/cable-catalogue dans assets/outils.js).
// En tête, les pièces de l'utilisateur dont la consommation est renseignée (puissance totale
// installée = quantité × W ; tension laissée vide, inconnue : celle choisie dans l'outil reste en
// place), puis, clairement séparés, les consommateurs types.
$catalogueConsommateurs = function (string $id) use ($consoPieces): void {
    $fmtW = fn(float $v) => rtrim(rtrim(number_format($v, 1, ',', ' '), '0'), ',');
    ?>
                <select id="<?= h($id) ?>">
                    <option value="">— Personnalisé —</option>
                    <?php if ($consoPieces): ?>
                    <optgroup label="Vos pièces (Pièces &amp; coûts)">
                        <?php foreach ($consoPieces as $p):
                            $total = $p['qte'] * $p['w'];
                            $qteTxt = $p['qte'] != 1 ? ' ×' . $fmtW($p['qte']) : ''; ?>
                        <option value="<?= h((string)$total) ?>|"><?= h($p['nom'] . $qteTxt) ?> (<?= $fmtW($total) ?> W)</option>
                        <?php endforeach; ?>
                    </optgroup>
                    <option disabled>──────── Consommateurs types ────────</option>
                    <?php endif; ?>
                    <optgroup label="Types · Réfrigération">
                        <option value="55|12">Réfrigérateur à compresseur (55 W)</option>
                        <option value="45|12">Congélateur portable (45 W)</option>
                        <option value="130|230">Frigo à absorption, résistance (130 W)</option>
                    </optgroup>
                    <optgroup label="Types · Éclairage &amp; confort (12/24 V)">
                        <option value="12|12">Éclairage LED (12 W)</option>
                        <option value="60|12">Pompe à eau (60 W)</option>
                        <option value="30|12">Ventilateur de toit (30 W)</option>
                        <option value="15|12">Recharge téléphones, USB (15 W)</option>
                        <option value="60|12">Kit Internet satellite (60 W)</option>
                    </optgroup>
                    <optgroup label="Types · Numérique">
                        <option value="65|230">Chargeur ordinateur portable (65 W)</option>
                        <option value="35|12">Téléviseur LED (35 W)</option>
                    </optgroup>
                    <optgroup label="Types · Cuisine (230 V, via onduleur)">
                        <option value="2000|230">Plaque à induction (2000 W)</option>
                        <option value="1000|230">Micro-ondes (1000 W)</option>
                        <option value="2000|230">Bouilloire électrique (2000 W)</option>
                        <option value="900|230">Machine à café (900 W)</option>
                        <option value="800|230">Grille-pain (800 W)</option>
                    </optgroup>
                    <optgroup label="Types · Électroménager (230 V, via onduleur)">
                        <option value="1500|230">Sèche-cheveux (1500 W)</option>
                        <option value="1200|230">Aspirateur (1200 W)</option>
                        <option value="400|230">Lave-linge portable (400 W)</option>
                        <option value="1500|230">Chauffage d'appoint (1500 W)</option>
                    </optgroup>
                </select>
<?php };

// Un élément de "Ajouter aux pièces" (recharge, convertisseur, fusible — les outils plus anciens
// écrivent encore le leur en dur) : mini-formulaire POST /pieces soumis en AJAX (data-ajax-piece,
// voir assets/outils.js), nom et quantité remplis par le script selon le calcul
// (data-materiel="<clé>-nom" / "<clé>-quantite"), bouton désactivé tant qu'il n'y a rien à ajouter.
$materielGroupe = function (string $cle, string $libelle) use ($categorieDefautId): void { ?>
                            <div class="wva-materiel-group" data-materiel-groupe="<?= h($cle) ?>">
                                <span class="wva-materiel-label"><?= h($libelle) ?></span>
                                <span class="wva-materiel-detail" data-out="materiel-<?= h($cle) ?>-detail">—</span>
                                <div class="wva-materiel-buttons">
                                    <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="ajax" value="1">
                                        <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                        <input type="hidden" name="nom" data-materiel="<?= h($cle) ?>-nom">
                                        <input type="hidden" name="quantite" value="1" data-materiel="<?= h($cle) ?>-quantite">
                                        <button type="submit" class="wva-materiel-btn" data-materiel-submit="<?= h($cle) ?>" disabled><?= icon('plus') ?> Ajouter</button>
                                    </form>
                                </div>
                            </div>
<?php };

// Bloc "Ajouter aux pièces" complet autour d'un ou plusieurs $materielGroupe ([clé => libellé]),
// ou l'invitation à créer la catégorie visée (Électricité, Finitions ou Isolation) si aucune n'a pu être déduite.
$blocMateriel = function (array $groupes, bool $surUneLigne = false) use ($categorieDefautId, $categorieAttendue, $materielGroupe): void {
    if (!$categorieDefautId): ?>
                    <p class="field-hint">Créez une catégorie « <?= h($categorieAttendue) ?> » dans <a href="/parametres">Paramètres</a> pour pouvoir ajouter ce matériel à vos pièces.</p>
    <?php return; endif; ?>
                    <div class="wva-materiel">
                        <div class="wva-materiel-header"><?= icon('shopping-cart') ?> Ajouter aux pièces</div>
                        <div class="wva-materiel-groups<?= $surUneLigne ? ' wva-materiel-groups-ligne' : '' ?>">
                            <?php foreach ($groupes as $cle => $libelle) { $materielGroupe($cle, $libelle); } ?>
                        </div>
                    </div>
<?php };
?>
<div class="outil-page outils-theme-<?= h($theme) ?>">
<div class="toolbar">
    <h1><span class="outils-section-icon outil-page-icon"><?= icon($outil['icon']) ?></span> <?= h($outil['nom']) ?></h1>
    <div class="toolbar-actions">
        <a href="/outils" class="btn btn-primary btn-sm"><?= icon('chevron-left') ?> Tous les outils</a>
    </div>
</div>
<p class="text-muted outils-intro"><?= h($outil['sous_titre']) ?></p>

<?php /* Curseur éditable (champ + glissière) partagé par Feutrine & colle et Revêtement isolant. */
$curseurSurface = function (string $id, string $titre, string $unite, float $max, float $step, float $valeur, bool $vehicule = false, float $min = 0): void { ?>
    <div class="wva-block">
        <div class="wva-block-header">
            <span class="wva-block-title"><?= h($titre) ?></span>
            <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="<?= h($id) ?>-display" value="<?= h((string)$valeur) ?>"> <?= h($unite) ?></span>
        </div>
        <input type="range" id="<?= h($id) ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= h((string)$valeur) ?>"<?= $vehicule ? ' data-vehicule-value="' . h((string)$valeur) . '"' : '' ?> data-persist class="wva-slider">
        <div class="wva-slider-scale"><span><?= h((string)$min) ?> <?= h($unite) ?></span><span><?= h((string)$max) ?> <?= h($unite) ?></span></div>
    </div>
<?php };
?>
<?php
// Dimensions intérieures du véhicule (Éclairage, Chauffage, Ventilation) : longueur, largeur et
// hauteur (facultative) préremplies d'après la fiche constructeur — voir $dimensionsUtiles dans
// OutilsController::outils_show() — avec le bouton de retour aux données du véhicule.
$dimsVehicule = function (string $p, bool $hauteur = true) use ($curseurSurface, $dimensionsUtiles, $vehiculeNom): void {
    $l = (float)($dimensionsUtiles['longueur_m'] ?? 0);
    $w = (float)($dimensionsUtiles['largeur_m'] ?? 0);
    $h = (float)($dimensionsUtiles['hauteur_m'] ?? 0);
    $ids = $p . '-l,' . $p . '-w' . ($hauteur ? ',' . $p . '-h' : ''); ?>
    <p class="field-hint"><?php if ($dimensionsUtiles): ?>Dimensions intérieures de la zone de chargement de <?= h($vehiculeNom) ?> (fiche constructeur) : ajustez-les à la zone concernée.<?php else: ?>Les dimensions intérieures de <?= h($vehiculeNom) ?> ne sont pas connues : mesurez la zone concernée.<?php endif; ?></p>
    <div class="wva-block-row fe-dims<?= $hauteur ? '' : ' fe-dims-duo' ?>">
        <?php $curseurSurface($p . '-l', 'Longueur', 'm', 7, 0.01, $l, true); ?>
        <?php $curseurSurface($p . '-w', 'Largeur', 'm', 3, 0.01, $w, true); ?>
        <?php if ($hauteur) { $curseurSurface($p . '-h', 'Hauteur', 'm', 3, 0.01, $h, true); } ?>
    </div>
    <?php if ($dimensionsUtiles): ?>
    <button type="button" class="btn btn-sm" data-sync-vehicule="<?= h($ids) ?>"><?= icon('refresh-cw') ?> Reprendre les données techniques de <?= h($vehiculeNom) ?></button>
    <?php endif;
};

// Résistance thermique de l'isolant déjà posé (Chauffage, Ventilation) : curseur et raccourcis vers les
// valeurs de l'outil Revêtement isolant (R = épaisseur / λ).
$blocIsolationR = function (string $p) use ($curseurSurface): void { ?>
    <?php $curseurSurface($p . '-r', 'Résistance thermique de l\'isolant', 'm²·K/W', 3, 0.05, 0.58); ?>
    <div class="wva-segmented wva-segmented-cloches" data-set-slider="<?= h($p) ?>-r">
        <?php foreach ([['0', 'Aucun'], ['0.58', 'Armaflex 19 mm'], ['0.63', 'XPS 20 mm'], ['0.75', 'Liège 30 mm'], ['1', 'Laine de mouton 40 mm']] as [$r, $lib]): ?>
            <button type="button" class="wva-segment" data-value="<?= $r ?>"><?= h($lib) ?></button>
        <?php endforeach; ?>
    </div>
    <span class="field-hint">Valeurs de l'outil <a href="/outils/isolant">Revêtement isolant</a> pour l'épaisseur indiquée ; saisissez la vôtre si besoin. Sans isolant, la tôle d'un van ne retient presque rien.</span>
<?php };
?>

<?php switch ($outil['id']):
    case 'wva': ?>
        <form class="outil outil-wva" data-outil="wva" onsubmit="return false">
            <div class="wva-controls">
            <div class="field">
                <label for="wva-catalogue"><?= icon('search') ?> Choisissez un consommateur dans le catalogue</label>
                <span class="field-hint">Exemples à titre indicatif : les puissances varient selon la marque et le modèle, vérifiez la plaque signalétique ou la notice de votre appareil.</span>
                <?php $catalogueConsommateurs('wva-catalogue'); ?>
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

            <div class="field">
                <label for="cable-catalogue"><?= icon('search') ?> Choisissez un consommateur dans le catalogue</label>
                <span class="field-hint">Reprend la puissance de l'appareil, la tension reste celle de votre circuit : pour un appareil 230 V branché sur un convertisseur, c'est le câble batterie → convertisseur qui est dimensionné. Puissances indicatives, vérifiez la plaque signalétique.</span>
                <?php $catalogueConsommateurs('cable-catalogue'); ?>
            </div>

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
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header">
                    <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                    <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                    Résultat
                </div>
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
                    <div class="wva-materiel-groups<?= $surUneLigne ? ' wva-materiel-groups-ligne' : '' ?>">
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
                <p class="field-hint">Créez une catégorie « <?= h($categorieAttendue) ?> » dans <a href="/parametres">Paramètres</a> pour pouvoir ajouter ce matériel à vos pièces.</p>
                <?php endif; ?>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </div>
    <?php break;

    case 'bilan': ?>
        <form class="outil outil-wva" data-outil="bilan" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint">Les appareils dont la consommation est renseignée dans Pièces &amp; coûts sont repris automatiquement : indiquez leurs heures d'utilisation. Ajoutez ici les autres. Le cycle est la part du temps où l'appareil consomme vraiment sa puissance : 100 % pour une lampe allumée, mais un réfrigérateur à compresseur branché 24 h/24 ne fait tourner son compresseur qu'environ 25 à 40 % du temps selon la chaleur et l'isolation. La fiche technique du fabricant donne souvent sa consommation réelle en Wh/24 h, plus fiable.</p>
            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Tension batterie</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="bilan-u">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                </div>
                <input type="hidden" id="bilan-u" value="12" data-persist>
            </div>
            <?php /* Rien à afficher (aucune pièce avec consommation, aucun appareil ajouté ici) : un
                     simple message à la place du tableau, affiché/masqué par assets/outils.js. */ ?>
            <div class="bilan-vide" data-bilan-vide hidden>
                <?= icon('plug-zap') ?>
                <p>Aucun consommateur pour l'instant. Complétez le bilan ici avec « Ajouter un appareil », ou renseignez la consommation (W) de vos appareils dans <a href="/pieces">Pièces &amp; coûts</a> : ils apparaîtront automatiquement dans ce bilan.</p>
            </div>
            <div class="table-scroll" data-bilan-table>
                <table class="outil-table">
                    <thead>
                    <tr><th>Appareil</th><th class="num">Qté</th><th class="num">Puissance (W)</th><th class="num">Heures / jour</th><th class="num">Cycle (%)</th><th class="num">Wh / jour</th><th></th></tr>
                    </thead>
                    <tbody data-rows="bilan-pieces"></tbody>
                    <tbody data-rows="bilan"></tbody>
                </table>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-sm btn-primary" data-add-row="bilan"><?= icon('plus') ?> Ajouter un appareil</button>
            </div>
            </div>

            <div class="wva-resultat-col">
                <div class="wva-resultat" data-wva-resultat>
                    <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat">
                            <span class="wva-stat-label">Consommation journalière</span>
                            <span class="wva-stat-value" data-out="bilan-wh">—</span>
                            <span class="wva-stat-sub" data-out="bilan-ah"></span>
                        </div>
                    </div>
                    <p class="field-hint">Ce total alimente aussi le calculateur Panneaux solaires.</p>
                </div>
                <?php $blocCalculsEnregistres(); ?>
                <a href="/outils/batterie?sync=batt-wh" class="outil-suggest">
                    <span class="outil-suggest-icon"><?= icon('battery-charging') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Estimer la capacité de batterie nécessaire</span>
                        <span class="outil-suggest-sub">Dimensionnez votre parc de batteries à partir de ce besoin journalier.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
                <a href="/outils/solaire?sync=sol-wh" class="outil-suggest">
                    <span class="outil-suggest-icon"><?= icon('sun') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Dimensionner les panneaux solaires</span>
                        <span class="outil-suggest-sub">Une fois la capacité de batterie estimée, calculez la puissance crête à installer.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
            </div>
        </form>
    <?php break;

    case 'batterie': ?>
        <?php /* <div> et non <form> (comme "cable") : le bloc "Ajouter aux pièces" contient son
                 propre <form> (POST /pieces), qu'un <form> englobant rendrait invalide — le
                 navigateur l'ignorerait et le bouton soumettrait le formulaire extérieur. */ ?>
        <div class="outil outil-wva" data-outil="batterie">
            <div class="wva-controls">
            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Besoin journalier</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="batt-wh-display" value="0"> Wh</span>
                </div>
                <input type="range" id="batt-wh" min="0" max="10000" step="1" value="0" data-persist data-from-bilan class="wva-slider">
                <div class="wva-slider-scale"><span>0 Wh</span><span>10 000 Wh</span></div>
                <button type="button" class="btn btn-sm" data-sync="batt-wh"><?= icon('refresh-cw') ?> Reprendre les données du bilan énergétique</button>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Autonomie visée</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="batt-jours-display" value="2"> j</span>
                </div>
                <input type="range" id="batt-jours" min="0.5" max="14" step="0.5" value="2" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0,5 j</span><span>14 j</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Tension</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="batt-u">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                </div>
                <input type="hidden" id="batt-u" value="12" data-persist>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Technologie</span>
                </div>
                <div class="wva-segmented wva-segmented-mode" data-tension-group="batt-techno">
                    <button type="button" class="wva-segment" data-value="0.5">Plomb, AGM ou gel<span class="wva-segment-sub">(décharge max. 50 %)</span></button>
                    <button type="button" class="wva-segment active" data-value="0.9">Lithium LiFePO4<span class="wva-segment-sub">(décharge max. 90 %)</span></button>
                </div>
                <input type="hidden" id="batt-techno" value="0.9" data-persist>
            </div>
            </div>

            <div class="wva-resultat-col">
                <div class="wva-resultat" data-wva-resultat>
                    <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat">
                            <span class="wva-stat-label">Capacité minimale</span>
                            <span class="wva-stat-value" data-out="batt-ah">—</span>
                        </div>
                    </div>
                    <p class="field-hint" data-out="batt-detail"></p>

                    <?php if ($categorieDefautId): ?>
                    <div class="wva-materiel">
                        <div class="wva-materiel-header"><?= icon('shopping-cart') ?> Ajouter aux pièces</div>
                        <div class="wva-materiel-groups<?= $surUneLigne ? ' wva-materiel-groups-ligne' : '' ?>">
                            <div class="wva-materiel-group">
                                <span class="wva-materiel-label">Batterie</span>
                                <span class="wva-materiel-detail" data-out="materiel-batterie-detail">—</span>
                                <div class="wva-materiel-buttons">
                                    <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="ajax" value="1">
                                        <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                        <input type="hidden" name="nom" data-materiel="batterie-nom">
                                        <input type="hidden" name="quantite" data-materiel="batterie-quantite">
                                        <button type="submit" class="wva-materiel-btn" data-materiel-submit="batterie" disabled><?= icon('plus') ?> Ajouter</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="field-hint">Créez une catégorie « <?= h($categorieAttendue) ?> » dans <a href="/parametres">Paramètres</a> pour pouvoir ajouter cette batterie à vos pièces.</p>
                    <?php endif; ?>
                </div>
                <?php $blocCalculsEnregistres(); ?>
                <a href="/outils/bilan" class="outil-suggest">
                    <span class="outil-suggest-icon"><?= icon('list-checks') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Voir le bilan énergétique</span>
                        <span class="outil-suggest-sub">Retrouvez le détail de vos appareils et de leur consommation journalière.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
            </div>
        </div>
    <?php break;

    case 'solaire': ?>
        <?php /* <div> et non <form> : contient les <form> "Ajouter aux pièces" (voir "batterie"). */ ?>
        <div class="outil outil-wva" data-outil="solaire">
            <div class="wva-controls">
            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Besoin journalier</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="sol-wh-display" value="0"> Wh</span>
                </div>
                <input type="range" id="sol-wh" min="0" max="10000" step="1" value="0" data-persist data-from-bilan class="wva-slider">
                <div class="wva-slider-scale"><span>0 Wh</span><span>10 000 Wh</span></div>
                <button type="button" class="btn btn-sm" data-sync="sol-wh"><?= icon('refresh-cw') ?> Reprendre les données du bilan énergétique</button>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Région d'ensoleillement</span>
                </div>
                <div class="wva-segmented wva-segmented-mode" data-tension-group="sol-region">
                    <button type="button" class="wva-segment" data-value="nord">Europe du Nord / Royaume-Uni</button>
                    <button type="button" class="wva-segment active" data-value="centre">Europe centrale</button>
                    <button type="button" class="wva-segment" data-value="sud">Europe du Sud</button>
                    <button type="button" class="wva-segment" data-value="medit">Méditerranée</button>
                    <button type="button" class="wva-segment" data-value="desert">Désert</button>
                    <button type="button" class="wva-segment" data-value="tropical">Tropical</button>
                    <button type="button" class="wva-segment" data-value="custom">Heures personnalisées</button>
                </div>
                <input type="hidden" id="sol-region" value="centre" data-persist>
            </div>

            <div class="wva-block" data-wva-saison-block>
                <div class="wva-block-header">
                    <span class="wva-block-title">Saison</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="sol-saison">
                    <button type="button" class="wva-segment active" data-value="ete">Été</button>
                    <button type="button" class="wva-segment" data-value="mi">Printemps / automne</button>
                    <button type="button" class="wva-segment" data-value="hiver">Hiver</button>
                </div>
                <input type="hidden" id="sol-saison" value="ete" data-persist>
            </div>

            <div class="wva-block" data-wva-custom-heures hidden>
                <div class="wva-block-header">
                    <span class="wva-block-title">Heures d'ensoleillement effectif</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="sol-heures-display" value="4"> h/j</span>
                </div>
                <input type="range" id="sol-heures" min="0" max="10" step="0.1" value="4" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 h</span><span>10 h</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Tension du système</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="sol-u">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                </div>
                <input type="hidden" id="sol-u" value="12" data-persist>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Puissance déjà installée</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="sol-wc-display" value="0"> Wc</span>
                </div>
                <input type="range" id="sol-wc" min="0" max="2000" step="10" value="0" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 Wc</span><span>2000 Wc</span></div>
                <span class="field-hint">0 = aucun panneau installé pour l'instant.</span>
            </div>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div class="wva-block" style="margin-top:.75rem">
                    <div class="wva-block-header">
                        <span class="wva-block-title">Taille de panneau préférée</span>
                    </div>
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="sol-taille">
                        <button type="button" class="wva-segment active" data-value="0">Auto</button>
                        <button type="button" class="wva-segment" data-value="50">50W</button>
                        <button type="button" class="wva-segment" data-value="100">100W</button>
                        <button type="button" class="wva-segment" data-value="150">150W</button>
                        <button type="button" class="wva-segment" data-value="200">200W</button>
                        <button type="button" class="wva-segment" data-value="300">300W</button>
                        <button type="button" class="wva-segment" data-value="400">400W</button>
                        <button type="button" class="wva-segment" data-value="450">450W</button>
                    </div>
                    <input type="hidden" id="sol-taille" value="0" data-persist>
                    <span class="field-hint">Exprime l'installation recommandée en nombre de panneaux de cette puissance plutôt qu'en Wc bruts.</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
                <div class="wva-resultat" data-wva-resultat>
                    <div class="wva-resultat-header">
                        <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                        <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                        Résultat
                    </div>
                    <div class="wva-banniere" data-out="sol-banniere"></div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat is-ok">
                            <span class="wva-stat-label">Installation recommandée</span>
                            <span class="wva-stat-value" data-out="sol-besoin">—</span>
                            <span class="wva-stat-sub" data-out="sol-detail"></span>
                        </div>
                        <div class="wva-stat is-ok">
                            <span class="wva-stat-label">Régulateur de charge</span>
                            <span class="wva-stat-value" data-out="sol-regulateur">—</span>
                            <span class="wva-stat-sub" data-out="sol-regulateur-detail"></span>
                        </div>
                        <div class="wva-stat is-ok">
                            <span class="wva-stat-label">Production quotidienne</span>
                            <span class="wva-stat-value" data-out="sol-prod-wh">—</span>
                            <span class="wva-stat-sub" data-out="sol-prod-detail"></span>
                        </div>
                        <div class="wva-stat" data-state-target="excedent">
                            <span class="wva-stat-label">Excédent</span>
                            <span class="wva-stat-value" data-out="sol-excedent">—</span>
                            <span class="wva-stat-sub">vs besoin journalier</span>
                        </div>
                    </div>
                    <p class="field-hint">Ensoleillement moyen pour des panneaux posés à plat sur le toit, avec environ 25 % de pertes (température, régulateur, câblage).</p>

                    <?php if ($categorieDefautId): ?>
                    <div class="wva-materiel">
                        <div class="wva-materiel-header"><?= icon('shopping-cart') ?> Ajouter aux pièces</div>
                        <div class="wva-materiel-groups<?= $surUneLigne ? ' wva-materiel-groups-ligne' : '' ?>">
                            <div class="wva-materiel-group">
                                <span class="wva-materiel-label">Panneaux solaires</span>
                                <span class="wva-materiel-detail" data-out="materiel-panneaux-detail">—</span>
                                <div class="wva-materiel-buttons">
                                    <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="ajax" value="1">
                                        <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                        <input type="hidden" name="nom" data-materiel="panneaux-nom">
                                        <input type="hidden" name="quantite" data-materiel="panneaux-quantite">
                                        <button type="submit" class="wva-materiel-btn" data-materiel-submit="panneaux" disabled><?= icon('plus') ?> Ajouter</button>
                                    </form>
                                </div>
                            </div>
                            <div class="wva-materiel-group">
                                <span class="wva-materiel-label">Régulateur de charge</span>
                                <span class="wva-materiel-detail" data-out="materiel-regulateur-detail">—</span>
                                <div class="wva-materiel-buttons">
                                    <form method="post" action="/pieces" class="wva-materiel-form" data-ajax-piece>
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="ajax" value="1">
                                        <input type="hidden" name="categorie_id" value="<?= (int)$categorieDefautId ?>">
                                        <input type="hidden" name="nom" data-materiel="regulateur-nom">
                                        <input type="hidden" name="quantite" value="1">
                                        <button type="submit" class="wva-materiel-btn" data-materiel-submit="regulateur" disabled><?= icon('plus') ?> Ajouter</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="field-hint">Créez une catégorie « <?= h($categorieAttendue) ?> » dans <a href="/parametres">Paramètres</a> pour pouvoir ajouter ce matériel à vos pièces.</p>
                    <?php endif; ?>
                </div>
                <?php $blocCalculsEnregistres(); ?>
                <a href="/outils/bilan" class="outil-suggest">
                    <span class="outil-suggest-icon"><?= icon('list-checks') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Voir le bilan énergétique</span>
                        <span class="outil-suggest-sub">Retrouvez le détail de vos appareils et de leur consommation journalière.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
            </div>
        </div>
    <?php break;

    case 'charge': ?>
        <form class="outil outil-wva" data-outil="charge" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint">PTAC, poids à vide et aménagements sont repris du véhicule actif et de vos pièces. Vous pouvez les modifier ici sans rien changer à la fiche.</p>

            <div class="wva-block-pair">
                <div class="field">
                    <label for="cu-ptac">PTAC (kg)</label>
                    <input type="number" id="cu-ptac" step="1" min="0" value="<?= h((string)($ptac ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="cu-vide">Poids à vide (kg)</label>
                    <input type="number" id="cu-vide" step="1" min="0" value="<?= h((string)($poidsVide ?? '')) ?>">
                </div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Aménagements</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cu-amenag-display" value="<?= h((string)$poidsAjoute) ?>"> kg</span>
                </div>
                <span class="field-hint">Total des pièces suivies sur la page <a href="/repartition-masses">Répartition des masses</a>.</span>
                <input type="range" id="cu-amenag" min="0" max="1500" step="5" value="<?= h((string)$poidsAjoute) ?>" class="wva-slider">
                <div class="wva-slider-scale"><span>0 kg</span><span>1 500 kg</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Passagers (hors conducteur)</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="cu-passagers">
                    <button type="button" class="wva-segment active" data-value="0">Aucun</button>
                    <button type="button" class="wva-segment" data-value="1">1 personne</button>
                    <button type="button" class="wva-segment" data-value="2">2 personnes</button>
                </div>
                <input type="hidden" id="cu-passagers" value="0" data-persist>
                <span class="field-hint">Estimé à 75 kg par passager.</span>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Eau propre</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cu-eau-display" value="0"> L</span>
                </div>
                <input type="range" id="cu-eau" min="0" max="300" step="5" value="0" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 L</span><span>300 L</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Gaz (bouteilles pleines)</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cu-gaz-display" value="0"> kg</span>
                </div>
                <input type="range" id="cu-gaz" min="0" max="30" step="0.5" value="0" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 kg</span><span>30 kg</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Bagages, vélos, matériel</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="cu-bagages-display" value="50"> kg</span>
                </div>
                <input type="range" id="cu-bagages" min="0" max="300" step="5" value="50" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 kg</span><span>300 kg</span></div>
            </div>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat data-state-target>
                <div class="wva-resultat-header">
                    <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                    <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                    Résultat
                </div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Marge restante</span>
                        <span class="wva-stat-value" data-out="cu-marge">—</span>
                    </div>
                </div>
                <p class="field-hint" data-out="cu-detail"></p>
                <p class="field-hint">Le poids à vide de la carte grise (champ G) inclut en principe déjà le conducteur (75 kg) et le carburant à 90 %.</p>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </form>
    <?php break;

    case 'aeration': ?>
        <form class="outil outil-wva" data-outil="aeration" onsubmit="return false">
            <div class="wva-controls aer-col-dims">
            <p class="field-hint">Les surfaces minimales d'aération permanente (non obturable) dépendent de la surface projetée au sol du véhicule : longueur hors tout × largeur hors tout, sans les rétroviseurs (norme NF EN 721). Ajoutez ensuite vos ouvertures pour vérifier qu'elles suffisent.</p>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Longueur hors tout</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="aer-longueur-display" value="0"> m</span>
                </div>
                <input type="range" id="aer-longueur" min="0" max="8" step="0.05" value="<?= h((string)($longueurHorsTout ?? 0)) ?>" data-vehicule-value="<?= h((string)($longueurHorsTout ?? 0)) ?>" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 m</span><span>8 m</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Largeur hors tout</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="aer-largeur-display" value="0"> m</span>
                </div>
                <input type="range" id="aer-largeur" min="0" max="3" step="0.05" value="<?= h((string)($largeurHorsTout ?? 0)) ?>" data-vehicule-value="<?= h((string)($largeurHorsTout ?? 0)) ?>" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 m</span><span>3 m</span></div>
            </div>
            <button type="button" class="btn btn-sm" data-sync-vehicule="aer-longueur,aer-largeur"><?= icon('refresh-cw') ?> Reprendre les données techniques de <?= h($vehiculeNom) ?></button>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Aération haute installée</span>
                </div>
                <div class="wva-segmented wva-segmented-mode" data-tension-group="aer-pos">
                    <button type="button" class="wva-segment active" data-value="toit">Sur le toit</button>
                    <button type="button" class="wva-segment" data-value="laterale">Sur une paroi latérale<span class="wva-segment-sub">(surface doublée)</span></button>
                </div>
                <input type="hidden" id="aer-haute-pos" value="toit" data-persist>
            </div>
            </div>

            <div class="wva-controls aer-col-form">
            <span class="aer-form-title">Ouvertures</span>
            <span class="field-hint">L'aération basse doit se situer à 10 cm maximum du plancher. Passage libre : part de la surface réellement ouverte d'une grille (souvent indiquée par le fabricant), 100 % pour un trou nu.</span>
            <div class="aer-list" data-aer-list></div>
            <button type="button" class="btn btn-primary btn-sm" data-aer-add><?= icon('plus') ?> Ajouter</button>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header">
                    <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                    <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                    Résultat
                </div>
                <p class="field-hint"><strong data-out="aer-exigence">—</strong><br><span data-out="aer-exigence-detail"></span></p>
                <div class="wva-resultat-cards">
                    <div class="wva-stat" data-state-target="basse">
                        <span class="wva-stat-label">Aération basse</span>
                        <span class="wva-stat-value" data-out="aer-basse">—</span>
                        <span class="wva-stat-sub" data-out="aer-basse-detail"></span>
                    </div>
                    <div class="wva-stat" data-state-target="haute">
                        <span class="wva-stat-label">Aération haute</span>
                        <span class="wva-stat-value" data-out="aer-haute">—</span>
                        <span class="wva-stat-sub" data-out="aer-haute-detail"></span>
                    </div>
                </div>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </form>
    <?php break;

    case 'diametre': ?>
        <form class="outil outil-wva" data-outil="diametre" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint">Pour percer la bonne taille de trou, ou savoir combien de trous d'un diamètre donné il faut pour atteindre une surface.</p>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Je connais</span>
                </div>
                <div class="wva-segmented wva-segmented-mode" data-mode-group="diametre">
                    <button type="button" class="wva-segment active" data-mode="s">La surface</button>
                    <button type="button" class="wva-segment" data-mode="d">Le diamètre</button>
                </div>
            </div>

            <div class="wva-block" data-dia-block-s>
                <div class="wva-block-header">
                    <span class="wva-block-title">Surface</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="dia-s-display" value="50"> cm²</span>
                </div>
                <input type="range" id="dia-s" min="0" max="500" step="1" value="50" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 cm²</span><span>500 cm²</span></div>
            </div>

            <div class="wva-block" data-dia-block-d hidden>
                <div class="wva-block-header">
                    <span class="wva-block-title">Diamètre</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="dia-d-display" value="0"> mm</span>
                </div>
                <input type="range" id="dia-d" min="0" max="200" step="1" value="0" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 mm</span><span>200 mm</span></div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Diamètre de trou disponible</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="dia-trou-display" value="40"> mm</span>
                </div>
                <input type="range" id="dia-trou" min="5" max="100" step="1" value="40" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>5 mm</span><span>100 mm</span></div>
                <div class="wva-segmented wva-segmented-cloches" data-dia-cloches>
                    <?php foreach ([22, 29, 35, 40, 51, 60, 68, 76, 83] as $cloche): ?>
                        <button type="button" class="wva-segment" data-value="<?= $cloche ?>"><?= $cloche ?> mm</button>
                    <?php endforeach; ?>
                </div>
                <span class="field-hint">Tailles de scies cloches courantes, ou toute autre grille ronde standard : saisissez sa valeur au curseur.</span>
            </div>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Nombre de trous</span>
                        <span class="wva-stat-value" data-out="dia-nb">—</span>
                    </div>
                </div>
                <p class="field-hint" data-out="dia-detail"></p>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </form>
    <?php break;

    case 'recharge': ?>
        <?php /* <div> et non <form> : contient les <form> "Ajouter aux pièces" (voir "batterie"). */ ?>
        <div class="outil outil-wva" data-outil="recharge">
            <div class="wva-controls">
            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Capacité de la batterie</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="rech-ah-display" value="100"> Ah</span>
                </div>
                <input type="range" id="rech-ah" min="0" max="1000" step="5" value="100" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 Ah</span><span>1 000 Ah</span></div>
                <button type="button" class="btn btn-sm" data-sync-batterie="rech-ah" hidden><?= icon('refresh-cw') ?> Reprendre la capacité de l'outil Capacité de batterie</button>
            </div>

            <div class="wva-block-pair">
                <div class="wva-block">
                    <div class="wva-block-header"><span class="wva-block-title">Tension</span></div>
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="rech-u">
                        <button type="button" class="wva-segment active" data-value="12">12V</button>
                        <button type="button" class="wva-segment" data-value="24">24V</button>
                        <button type="button" class="wva-segment" data-value="48">48V</button>
                    </div>
                    <input type="hidden" id="rech-u" value="12" data-persist>
                </div>
                <div class="wva-block">
                    <div class="wva-block-header"><span class="wva-block-title">Technologie</span></div>
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="rech-techno">
                        <button type="button" class="wva-segment" data-value="plomb">Plomb / AGM</button>
                        <button type="button" class="wva-segment active" data-value="lithium">Lithium</button>
                    </div>
                    <input type="hidden" id="rech-techno" value="lithium" data-persist>
                </div>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">État de charge au départ</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="rech-soc-display" value="20"> %</span>
                </div>
                <input type="range" id="rech-soc" min="0" max="95" step="5" value="20" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 % (vide)</span><span>95 %</span></div>
            </div>

            <span class="aer-form-title">Sources de recharge</span>

            <div class="wva-block rech-source">
                <div class="field-checkbox">
                    <label class="toggle-switch">
                        <input type="checkbox" id="rech-booster-on" checked data-persist>
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </label>
                    <label for="rech-booster-on"><strong>Booster DC-DC</strong> (alternateur, en roulant)</label>
                </div>
                <div data-rech-reglages="booster">
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="rech-booster-a">
                        <?php foreach ([20, 30, 40, 50, 60] as $a): ?>
                            <button type="button" class="wva-segment<?= $a === 30 ? ' active' : '' ?>" data-value="<?= $a ?>"><?= $a ?> A</button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="rech-booster-a" value="30" data-persist>
                    <div class="wva-block-header" style="margin-top:.6rem">
                        <span class="field-hint">Temps de route par jour</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="rech-route-display" value="2"> h</span>
                    </div>
                    <input type="range" id="rech-route" min="0.5" max="10" step="0.5" value="2" data-persist class="wva-slider">
                </div>
            </div>

            <div class="wva-block rech-source">
                <div class="field-checkbox">
                    <label class="toggle-switch">
                        <input type="checkbox" id="rech-chargeur-on" checked data-persist>
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </label>
                    <label for="rech-chargeur-on"><strong>Chargeur 230 V</strong> (branchement secteur, camping)</label>
                </div>
                <div data-rech-reglages="chargeur">
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="rech-chargeur-a">
                        <?php foreach ([10, 15, 20, 25, 30, 40, 50] as $a): ?>
                            <button type="button" class="wva-segment<?= $a === 20 ? ' active' : '' ?>" data-value="<?= $a ?>"><?= $a ?> A</button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="rech-chargeur-a" value="20" data-persist>
                </div>
            </div>

            <div class="wva-block rech-source">
                <div class="field-checkbox">
                    <label class="toggle-switch">
                        <input type="checkbox" id="rech-sol-on" checked data-persist>
                        <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                    </label>
                    <label for="rech-sol-on"><strong>Panneaux solaires</strong></label>
                </div>
                <div data-rech-reglages="sol">
                    <div class="wva-block-header">
                        <span class="field-hint">Puissance installée</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="rech-sol-wc-display" value="200"> Wc</span>
                    </div>
                    <input type="range" id="rech-sol-wc" min="0" max="1500" step="10" value="200" data-persist class="wva-slider">
                    <div class="wva-block-header" style="margin-top:.6rem">
                        <span class="field-hint">Ensoleillement (heures équivalent plein soleil)</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="rech-sol-h-display" value="4"> h/j</span>
                    </div>
                    <input type="range" id="rech-sol-h" min="0.5" max="8" step="0.5" value="4" data-persist class="wva-slider">
                    <span class="field-hint">Environ 5 h en été, 3 h à la mi-saison, 1 h en hiver en France (voir l'outil Panneaux solaires).</span>
                </div>
            </div>
            </div>

            <div class="wva-resultat-col">
                <div class="wva-resultat" data-wva-resultat>
                    <div class="wva-resultat-header">
                        <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                        <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                        Résultat
                    </div>
                    <div class="wva-banniere" data-out="rech-banniere"></div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat">
                            <span class="wva-stat-label">À recharger</span>
                            <span class="wva-stat-value" data-out="rech-a-charger">—</span>
                            <span class="wva-stat-sub" data-out="rech-a-charger-detail"></span>
                        </div>
                        <div class="wva-stat" data-rech-carte="booster">
                            <span class="wva-stat-label">Booster DC-DC</span>
                            <span class="wva-stat-value" data-out="rech-t-booster">—</span>
                            <span class="wva-stat-sub" data-out="rech-t-booster-detail"></span>
                        </div>
                        <div class="wva-stat" data-rech-carte="chargeur">
                            <span class="wva-stat-label">Chargeur 230 V</span>
                            <span class="wva-stat-value" data-out="rech-t-chargeur">—</span>
                            <span class="wva-stat-sub" data-out="rech-t-chargeur-detail"></span>
                        </div>
                        <div class="wva-stat" data-rech-carte="sol">
                            <span class="wva-stat-label">Solaire</span>
                            <span class="wva-stat-value" data-out="rech-t-sol">—</span>
                            <span class="wva-stat-sub" data-out="rech-t-sol-detail"></span>
                        </div>
                    </div>
                    <p class="field-hint">Estimation : rendement de charge 95 % en lithium, 85 % en plomb. Le courant est plafonné à ce que la batterie accepte (0,5 C en lithium, 0,2 C en plomb). En plomb, les derniers 20 % se chargent lentement (phase d'absorption). La consommation pendant la recharge n'est pas déduite.</p>
                    <?php $blocMateriel(['booster' => 'Booster DC-DC', 'chargeur' => 'Chargeur 230 V']); ?>
                </div>
                <?php $blocCalculsEnregistres(); ?>
                <a href="/outils/batterie" class="outil-suggest">
                    <span class="outil-suggest-icon"><?= icon('battery-charging') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Dimensionner la batterie</span>
                        <span class="outil-suggest-sub">Capacité nécessaire selon votre bilan énergétique et l'autonomie visée.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
                <a href="/outils/solaire" class="outil-suggest">
                    <span class="outil-suggest-icon"><?= icon('sun') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Dimensionner les panneaux solaires</span>
                        <span class="outil-suggest-sub">Puissance crête nécessaire selon la région et la saison.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
            </div>
        </div>
    <?php break;

    case 'onduleur': ?>
        <?php /* <div> et non <form> : contient les <form> "Ajouter aux pièces" (voir "batterie"). */ ?>
        <div class="outil outil-wva" data-outil="onduleur">
            <div class="wva-controls">
            <p class="field-hint">Listez les appareils 230 V que vous utiliserez <strong>en même temps</strong> : c'est leur somme qui dimensionne le convertisseur, pas le total de tous vos appareils. Le démarrage indique la pointe de puissance à l'allumage : ×1 pour un appareil résistif (bouilloire, plaque, chauffage), ×2 pour l'électronique (ordinateur, téléviseur, micro-ondes), ×3 pour un moteur ou un compresseur (réfrigérateur, aspirateur, lave-linge, outillage).</p>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Tension batterie</span></div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="ond-u">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                </div>
                <input type="hidden" id="ond-u" value="12" data-persist>
            </div>

            <div class="field">
                <label for="ond-catalogue"><?= icon('search') ?> Ajouter un appareil du catalogue</label>
                <?php $catalogueConsommateurs('ond-catalogue'); ?>
            </div>

            <div class="bilan-vide" data-ond-vide hidden>
                <?= icon('power') ?>
                <p>Aucun appareil pour l'instant. Choisissez-en un dans le catalogue ci-dessus, ou ajoutez-le à la main.</p>
            </div>
            <div class="table-scroll" data-ond-table>
                <table class="outil-table">
                    <thead>
                    <tr><th>Appareil</th><th class="num">Qté</th><th class="num">Puissance (W)</th><th>Démarrage</th><th class="num">Total (W)</th><th></th></tr>
                    </thead>
                    <tbody data-rows="onduleur"></tbody>
                </table>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-sm btn-primary" data-add-row="onduleur"><?= icon('plus') ?> Ajouter un appareil</button>
            </div>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div class="wva-block" style="margin-top:.75rem">
                    <div class="wva-block-header">
                        <span class="wva-block-title">Rendement du convertisseur</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="ond-rendement-display" value="90"> %</span>
                    </div>
                    <input type="range" id="ond-rendement" min="80" max="98" step="1" value="90" data-persist class="wva-slider">
                    <span class="field-hint">Un convertisseur pur sinus de qualité tourne autour de 88 à 94 % à pleine charge.</span>
                </div>
                <div class="wva-block" style="margin-top:.85rem">
                    <div class="wva-block-header">
                        <span class="wva-block-title">Marge de sécurité</span>
                        <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="ond-marge-display" value="25"> %</span>
                    </div>
                    <input type="range" id="ond-marge" min="0" max="50" step="5" value="25" data-persist class="wva-slider">
                    <span class="field-hint">Évite de faire tourner le convertisseur en permanence à sa limite (échauffement, coupures).</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
                <div class="wva-resultat" data-wva-resultat>
                    <div class="wva-resultat-header">
                        <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                        <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                        Résultat
                    </div>
                    <div class="wva-banniere" data-out="ond-banniere"></div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat">
                            <span class="wva-stat-label">Convertisseur conseillé</span>
                            <span class="wva-stat-value" data-out="ond-taille">—</span>
                            <span class="wva-stat-sub" data-out="ond-taille-detail"></span>
                        </div>
                        <div class="wva-stat">
                            <span class="wva-stat-label">Puissance continue</span>
                            <span class="wva-stat-value" data-out="ond-continu">—</span>
                            <span class="wva-stat-sub" data-out="ond-continu-detail"></span>
                        </div>
                        <div class="wva-stat">
                            <span class="wva-stat-label">Pointe au démarrage</span>
                            <span class="wva-stat-value" data-out="ond-pointe">—</span>
                            <span class="wva-stat-sub" data-out="ond-pointe-detail"></span>
                        </div>
                        <div class="wva-stat">
                            <span class="wva-stat-label">Courant côté batterie</span>
                            <span class="wva-stat-value" data-out="ond-courant">—</span>
                            <span class="wva-stat-sub" data-out="ond-courant-detail"></span>
                        </div>
                    </div>
                    <p class="field-hint">Préférez un convertisseur <strong>pur sinus</strong> : indispensable pour les moteurs, compresseurs et l'électronique sensible. La pointe admise est supposée égale à 2 fois la puissance nominale (valeur courante, à vérifier sur la fiche technique).</p>
                    <?php $blocMateriel(['onduleur' => 'Convertisseur', 'ond-fusible' => 'Fusible batterie']); ?>
                </div>
                <?php $blocCalculsEnregistres(); ?>
                <a href="/outils/cable" class="outil-suggest" data-ond-lien-cable>
                    <span class="outil-suggest-icon"><?= icon('cable') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Dimensionner le câble batterie → convertisseur</span>
                        <span class="outil-suggest-sub" data-out="ond-lien-cable-sub">Section de câble pour le courant calculé ici.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
            </div>
        </div>
    <?php break;

    case 'fusible': ?>
        <?php /* <div> et non <form> : contient le <form> "Ajouter aux pièces" (voir "batterie"). */ ?>
        <div class="outil outil-wva" data-outil="fusible">
            <div class="wva-controls">
            <p class="field-hint">Le fusible protège le <strong>câble</strong>, pas l'appareil : son calibre doit dépasser le courant normal du circuit, sans jamais dépasser ce que le câble supporte.</p>

            <div class="field">
                <label for="fus-catalogue"><?= icon('search') ?> Choisissez un consommateur dans le catalogue</label>
                <span class="field-hint">Reprend sa puissance et la convertit en intensité à la tension du circuit choisie ci-dessous.</span>
                <?php $catalogueConsommateurs('fus-catalogue'); ?>
            </div>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Tension du circuit</span></div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="fus-u">
                    <button type="button" class="wva-segment active" data-value="12">12V</button>
                    <button type="button" class="wva-segment" data-value="24">24V</button>
                    <button type="button" class="wva-segment" data-value="48">48V</button>
                    <button type="button" class="wva-segment" data-value="230">230V</button>
                </div>
                <input type="hidden" id="fus-u" value="12" data-persist>
            </div>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Intensité du circuit</span>
                    <span class="wva-block-value"><input type="text" inputmode="decimal" class="wva-value-input" id="fus-i-display" value="20"> A</span>
                </div>
                <input type="range" id="fus-i" min="0" max="300" step="0.5" value="20" data-persist class="wva-slider">
                <div class="wva-slider-scale"><span>0 A</span><span>300 A</span></div>
                <span class="wva-stat-sub" data-out="fus-i-equiv"></span>
            </div>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Section du câble en place</span></div>
                <div class="wva-segmented wva-segmented-cloches" data-tension-group="fus-section">
                    <button type="button" class="wva-segment" data-value="0">Inconnue</button>
                    <?php foreach (['0.75', '1', '1.5', '2.5', '4', '6', '10', '16', '25', '35', '50', '70', '95', '120'] as $s): ?>
                        <button type="button" class="wva-segment<?= $s === '6' ? ' active' : '' ?>" data-value="<?= $s ?>"><?= str_replace('.', ',', $s) ?> mm²</button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="fus-section" value="6" data-persist>
                <span class="field-hint">« Inconnue » : seul le calibre est calculé, avec la section minimale qu'il impose.</span>
            </div>
            </div>

            <div class="wva-resultat-col">
                <div class="wva-resultat" data-wva-resultat>
                    <div class="wva-resultat-header">
                        <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                        <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                        Résultat
                    </div>
                    <div class="wva-banniere" data-out="fus-banniere"></div>
                    <div class="wva-resultat-cards">
                        <div class="wva-stat">
                            <span class="wva-stat-label">Calibre conseillé</span>
                            <span class="wva-stat-value wva-stat-value-warn" data-out="fus-calibre">—</span>
                            <span class="wva-stat-sub" data-out="fus-calibre-detail"></span>
                        </div>
                        <div class="wva-stat">
                            <span class="wva-stat-label">Type</span>
                            <span class="wva-stat-value" data-out="fus-type">—</span>
                        </div>
                        <div class="wva-stat" data-state-target="fus-cable">
                            <span class="wva-stat-label">Câble</span>
                            <span class="wva-stat-value" data-out="fus-cable">—</span>
                            <span class="wva-stat-sub" data-out="fus-cable-detail"></span>
                        </div>
                        <div class="wva-stat">
                            <span class="wva-stat-label">Section minimale</span>
                            <span class="wva-stat-value" data-out="fus-section-min">—</span>
                            <span class="wva-stat-sub">pour ce calibre</span>
                        </div>
                    </div>
                    <p class="field-hint">Calibre = intensité × 1,25, arrondi au calibre courant supérieur. Intensités admissibles indicatives, câble souple isolé PVC à l'air libre (plus faibles en gaine ou en faisceau). Placez toujours le fusible au plus près de la batterie.</p>
                    <?php $blocMateriel(['fus' => 'Fusible']); ?>
                </div>
                <?php $blocCalculsEnregistres(); ?>
                <a href="/outils/cable" class="outil-suggest" data-fus-lien-cable>
                    <span class="outil-suggest-icon"><?= icon('cable') ?></span>
                    <span class="outil-suggest-body">
                        <span class="outil-suggest-title">Dimensionner un nouveau câble</span>
                        <span class="outil-suggest-sub">Section selon l'intensité, la longueur et la chute de tension admise.</span>
                    </span>
                    <?= icon('chevron-right', 'outil-suggest-chevron') ?>
                </a>
            </div>
        </div>
    <?php break;

    case 'feutrine':
        $feL = (float)($dimensionsUtiles['longueur_m'] ?? 0);
        $feW = (float)($dimensionsUtiles['largeur_m'] ?? 0);
        $feH = (float)($dimensionsUtiles['hauteur_m'] ?? 0); ?>
        <form class="outil outil-wva" data-outil="feutrine" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint"><?php if ($dimensionsUtiles): ?>Dimensions intérieures de la zone de chargement de <?= h($vehiculeNom) ?> (fiche constructeur) : ajustez-les si votre aménagement recouvre plus ou moins que cette zone.<?php else: ?>Les dimensions intérieures de <?= h($vehiculeNom) ?> ne sont pas connues : mesurez la zone à recouvrir (longueur, largeur et hauteur sous plafond).<?php endif; ?></p>

            <div class="wva-block-row fe-dims">
                <?php $curseurSurface('fe-l', 'Longueur', 'm', 7, 0.01, $feL, true); ?>
                <?php $curseurSurface('fe-w', 'Largeur', 'm', 3, 0.01, $feW, true); ?>
                <?php $curseurSurface('fe-h', 'Hauteur', 'm', 3, 0.01, $feH, true); ?>
            </div>
            <?php if ($dimensionsUtiles): ?>
            <button type="button" class="btn btn-sm" data-sync-vehicule="fe-l,fe-w,fe-h"><?= icon('refresh-cw') ?> Reprendre les données techniques de <?= h($vehiculeNom) ?></button>
            <?php endif; ?>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Zones à recouvrir</span>
                </div>
                <div class="wva-toggles">
                    <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="fe-z-parois" checked data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Parois latérales</label>
                    <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="fe-z-plafond" checked data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Plafond</label>
                    <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="fe-z-portes" checked data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Portes</label>
                    <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="fe-z-cloison" data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Cloison cabine</label>
                </div>
            </div>

            <?php $curseurSurface('fe-deduit', 'Surface à ne pas recouvrir', 'm²', 6, 0.1, 0); ?>
            <span class="field-hint" style="margin-top:-.4rem">Fenêtres et autres ouvertures, à déduire de la surface. Ordre de grandeur : une fenêtre de van fait en moyenne environ 0,3 m² (par exemple 70 × 40 cm), à mesurer sur la vôtre.</span>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <?php $curseurSurface('fe-nervures', 'Nervures, courbures, passages de roue', '%', 40, 1, 23); ?>
                    <?php $curseurSurface('fe-marge', 'Marge de sécurité', '%', 30, 1, 11); ?>
                    <?php $curseurSurface('fe-rouleau', 'Largeur du rouleau de feutrine', 'm', 2.5, 0.05, 2); ?>
                    <div class="wva-block">
                        <div class="wva-block-header">
                            <span class="wva-block-title">Feutrine vendue par multiple de</span>
                        </div>
                        <div class="wva-segmented wva-segmented-tension" data-tension-group="fe-pas">
                            <button type="button" class="wva-segment" data-value="1">1 m²</button>
                            <button type="button" class="wva-segment active" data-value="2">2 m²</button>
                        </div>
                        <input type="hidden" id="fe-pas" value="2" data-persist>
                    </div>
                    <div class="wva-block">
                        <div class="wva-block-header">
                            <span class="wva-block-title">Contenance d'une bombe ou boîte de colle</span>
                        </div>
                        <div class="wva-segmented wva-segmented-tension" data-tension-group="fe-boite">
                            <button type="button" class="wva-segment active" data-value="0.5">0,5 L</button>
                            <button type="button" class="wva-segment" data-value="0.75">0,75 L</button>
                            <button type="button" class="wva-segment" data-value="1">1 L</button>
                            <button type="button" class="wva-segment" data-value="5">5 L</button>
                        </div>
                        <input type="hidden" id="fe-boite" value="0.5" data-persist>
                    </div>
                    <?php $curseurSurface('fe-rendement', 'Rendement d\'une bombe ou boîte (double encollage)', 'm²', 25, 0.5, 2); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Valeur indicative : 2 m² pour une bombe de 0,5 L, en double encollage (colle appliquée sur le support et sur la feutrine). Reprenez le rendement de la fiche de votre colle néoprène, et adaptez-le si vous changez de conditionnement.</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Surface à recouvrir</span>
                        <span class="wva-stat-value" data-out="fe-surface">—</span>
                        <span class="wva-stat-sub" data-out="fe-surface-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Feutrine à commander</span>
                        <span class="wva-stat-value" data-out="fe-felt">—</span>
                        <span class="wva-stat-sub" data-out="fe-felt-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Colle néoprène</span>
                        <span class="wva-stat-value" data-out="fe-glue">—</span>
                        <span class="wva-stat-sub" data-out="fe-glue-detail"></span>
                    </div>
                </div>
                <div class="fe-calc">
                    <span class="wva-stat-label">Détail du calcul</span>
                    <dl class="fe-calc-list">
                        <div><dt>Surface de base</dt><dd data-out="fe-d-base">—</dd></div>
                        <div><dt>+ Nervures et courbures (<span data-out="fe-d-nerv-pct">23</span> %)</dt><dd data-out="fe-d-nerv">—</dd></div>
                        <div><dt>+ Marge de sécurité (<span data-out="fe-d-marge-pct">11</span> %)</dt><dd data-out="fe-d-marge">—</dd></div>
                        <div class="is-total"><dt>= Surface nécessaire</dt><dd data-out="fe-d-total">—</dd></div>
                        <div><dt>Arrondi (vente par <span data-out="fe-d-pas">2</span> m²)</dt><dd data-out="fe-d-arrondi">—</dd></div>
                    </dl>
                </div>
                <p class="field-hint">Estimation indicative : parois = 2 × longueur × hauteur, plafond = longueur × largeur, portes estimées à la moitié de la cloison arrière, cloison cabine = largeur × hauteur. La colle est calculée sur la surface avec nervures et marge.</p>
                <?php $blocMateriel(['fe-feutrine' => 'Feutrine', 'fe-colle' => 'Colle néoprène'], true); ?>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </form>
    <?php break;

    case 'gaz': ?>
        <form class="outil outil-wva" data-outil="gaz" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint">Renseignez votre bouteille et ce que vous utilisez chaque jour : l'outil en déduit la consommation de gaz et la durée avant de la changer.</p>

            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('gz-kg', 'Contenance d\'une bouteille', 'kg', 35, 0.01, 2.75); ?>
                <?php $curseurSurface('gz-nb', 'Nombre de bouteilles', '', 4, 1, 1); ?>
            </div>
            <div class="wva-segmented wva-segmented-cloches" data-gz-bouteilles>
                <?php foreach ([['0.22', 'Cartouche CP250 · 220 g'], ['0.4', 'Bouteille R901 · 0,4 kg'], ['1.8', 'Bouteille R904 · 1,8 kg'], ['2.75', 'Bouteille R907 · 2,75 kg'], ['5', 'Bouteille 5 kg'], ['6', 'Bouteille 6 kg'], ['11', 'Bouteille 11 kg'], ['13', 'Bouteille propane 13 kg']] as [$kg, $lib]): ?>
                    <button type="button" class="wva-segment" data-value="<?= $kg ?>"><?= h($lib) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Usages quotidiens</span></div>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('gz-cuis-min', 'Cuisine', 'min/jour', 180, 5, 30); ?>
                <?php $curseurSurface('gz-cuis-kw', 'Puissance des feux', 'kW', 5, 0.1, 1.5); ?>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('gz-eau', 'Eau chaude', 'L/jour', 100, 1, 10); ?>
                <?php $curseurSurface('gz-chauf-h', 'Chauffage', 'h/jour', 24, 0.5, 3); ?>
            </div>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <?php $curseurSurface('gz-frigo-h', 'Frigo à absorption en mode gaz', 'h/jour', 24, 1, 0); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Laissez 0 si votre frigo fonctionne à l'électricité (compresseur 12 V). Un frigo trimixte réglé sur le gaz tourne jusqu'à 24 h par jour.</span>
                    <?php $curseurSurface('gz-reste', 'Gaz restant dans la bouteille', '%', 100, 5, 100); ?>
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('gz-cuis-gkw', 'Gaz par kW de feu', 'g/h', 150, 1, 75); ?>
                        <?php $curseurSurface('gz-chauf-gh', 'Consommation du chauffage', 'g/h', 600, 10, 200); ?>
                    </div>
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('gz-eau-gl', 'Gaz par litre d\'eau chaude', 'g/L', 30, 1, 10); ?>
                        <?php $curseurSurface('gz-frigo-gj', 'Consommation du frigo', 'g/jour', 250, 5, 105); ?>
                    </div>
                    <span class="field-hint" style="margin-top:-.4rem">Valeurs courantes : un feu de 1 kW consomme environ 75 g/h de propane ; chauffer 10 L d'eau de 10 à 40 °C demande environ 100 g ; un chauffage Truma Combi 4 consomme de 160 à 320 g/h ; un frigo à absorption au gaz, de 80 à 130 g par jour. Reprenez les chiffres de vos appareils si vous les connaissez.</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Autonomie</span>
                        <span class="wva-stat-value" data-out="gz-jours">—</span>
                        <span class="wva-stat-sub" data-out="gz-jours-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Consommation</span>
                        <span class="wva-stat-value" data-out="gz-conso">—</span>
                        <span class="wva-stat-sub" data-out="gz-conso-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Bouteilles par mois</span>
                        <span class="wva-stat-value" data-out="gz-mois">—</span>
                        <span class="wva-stat-sub" data-out="gz-mois-detail"></span>
                    </div>
                </div>
                <div class="fe-calc">
                    <span class="wva-stat-label">Détail de la consommation journalière</span>
                    <dl class="fe-calc-list">
                        <div><dt>Cuisine</dt><dd data-out="gz-d-cuis">—</dd></div>
                        <div><dt>Eau chaude</dt><dd data-out="gz-d-eau">—</dd></div>
                        <div><dt>Chauffage</dt><dd data-out="gz-d-chauf">—</dd></div>
                        <div><dt>Frigo</dt><dd data-out="gz-d-frigo">—</dd></div>
                        <div class="is-total"><dt>= Total</dt><dd data-out="gz-d-total">—</dd></div>
                    </dl>
                </div>
                <p class="field-hint">Estimation indicative pour du propane ou du butane, à consommation constante : l'hiver, le chauffage pèse très lourd. Prévoyez une bouteille de rechange.</p>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </form>
    <?php break;
    case 'eclairage': ?>
        <form class="outil outil-wva" data-outil="eclairage" onsubmit="return false">
            <div class="wva-controls">
            <?php $dimsVehicule('ecl', false); ?>

            <?php $curseurSurface('ecl-lux', 'Éclairement visé', 'lux', 600, 10, 150); ?>
            <div class="wva-segmented wva-segmented-cloches" data-set-slider="ecl-lux">
                <?php foreach ([['100', 'Ambiance · 100'], ['150', 'Séjour · 150'], ['300', 'Cuisine · 300'], ['400', 'Lecture, bureau · 400']] as [$lux, $lib]): ?>
                    <button type="button" class="wva-segment" data-value="<?= $lux ?>"><?= h($lib) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Type de luminaire</span></div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="ecl-type">
                    <button type="button" class="wva-segment active" data-value="spot">Spots</button>
                    <button type="button" class="wva-segment" data-value="bandeau">Bandeau LED</button>
                </div>
                <input type="hidden" id="ecl-type" value="spot" data-persist>
            </div>

            <div class="wva-block-row fe-dims fe-dims-duo" data-ecl-pour="spot">
                <?php $curseurSurface('ecl-spot', 'Flux d\'un spot', 'lm', 1000, 10, 250); ?>
                <?php $curseurSurface('ecl-spotw', 'Puissance d\'un spot', 'W', 15, 0.1, 3); ?>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo" data-ecl-pour="bandeau" hidden>
                <?php $curseurSurface('ecl-bflux', 'Flux du bandeau', 'lm/m', 2000, 50, 900); ?>
                <?php $curseurSurface('ecl-bpuis', 'Puissance du bandeau', 'W/m', 24, 0.1, 9.6); ?>
            </div>
            <span class="field-hint" style="margin-top:-.4rem" data-out="ecl-type-hint"></span>

            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('ecl-heures', 'Allumage', 'h/jour', 12, 0.5, 4); ?>
                <div class="wva-block">
                    <div class="wva-block-header"><span class="wva-block-title">Tension du réseau</span></div>
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="ecl-u">
                        <button type="button" class="wva-segment active" data-value="12">12 V</button>
                        <button type="button" class="wva-segment" data-value="24">24 V</button>
                    </div>
                    <input type="hidden" id="ecl-u" value="12" data-persist>
                </div>
            </div>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <?php $curseurSurface('ecl-cu', 'Facteur d\'utilisation', '%', 100, 5, 50); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Part du flux lumineux qui atteint réellement la zone (pertes sur les parois et le plafond) : environ 50 % dans un petit volume, davantage avec des parois claires.</span>
                    <div data-ecl-pour="bandeau" hidden>
                        <?php $curseurSurface('ecl-broul', 'Longueur d\'un rouleau de bandeau', 'm', 30, 0.5, 5); ?>
                    </div>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Flux lumineux</span>
                        <span class="wva-stat-value" data-out="ecl-flux">—</span>
                        <span class="wva-stat-sub" data-out="ecl-flux-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label" data-out="ecl-lum-label">Spots</span>
                        <span class="wva-stat-value" data-out="ecl-spots">—</span>
                        <span class="wva-stat-sub" data-out="ecl-spots-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Consommation</span>
                        <span class="wva-stat-value" data-out="ecl-w">—</span>
                        <span class="wva-stat-sub" data-out="ecl-w-detail"></span>
                    </div>
                </div>
                <p class="field-hint">Méthode du flux : flux = éclairement × surface ÷ facteur d'utilisation. Surface = longueur × largeur de la zone. Spots : nombre = flux nécessaire ÷ flux d'un spot. Bandeau : longueur = flux nécessaire ÷ flux par mètre, vendu en rouleaux ; en 12 V, alimentez un bandeau par tronçons de 5 m au plus pour éviter la chute de luminosité. Valeurs indicatives : répartissez les luminaires de façon homogène et prévoyez un éclairage d'appoint au poste de lecture ou de cuisine.</p>
                <?php $blocMateriel(['ecl-spots' => 'Luminaires LED']); ?>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            <a href="/outils/bilan" class="outil-suggest">
                <span class="outil-suggest-icon"><?= icon('plug-zap') ?></span>
                <span class="outil-suggest-body">
                    <span class="outil-suggest-title">Reporter dans le bilan énergétique</span>
                    <span class="outil-suggest-sub">Ajoutez cette consommation à celle de vos autres appareils pour dimensionner la batterie.</span>
                </span>
                <?= icon('chevron-right', 'outil-suggest-chevron') ?>
            </a>
            </div>
        </form>
    <?php break;

    case 'chauffage': ?>
        <form class="outil outil-wva" data-outil="chauffage" onsubmit="return false">
            <div class="wva-controls">
            <?php $dimsVehicule('cha'); ?>
            <?php $blocIsolationR('cha'); ?>

            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('cha-tint', 'Température intérieure', '°C', 28, 0.5, 20, false, 10); ?>
                <?php $curseurSurface('cha-text', 'Température extérieure mini', '°C', 20, 0.5, -5, false, -25); ?>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('cha-fen', 'Surface vitrée', 'm²', 6, 0.1, 0.6); ?>
                <?php $curseurSurface('cha-heures', 'Chauffage', 'h/jour', 24, 0.5, 6); ?>
            </div>
            <span class="field-hint" style="margin-top:-.4rem">Une fenêtre de van fait en moyenne environ 0,3 m². La température extérieure est la plus basse que vous voulez affronter : le chauffage est dimensionné pour elle.</span>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('cha-pont', 'Ponts thermiques', '%', 60, 5, 20); ?>
                        <?php $curseurSurface('cha-n', 'Renouvellement d\'air', 'vol/h', 4, 0.1, 1); ?>
                    </div>
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('cha-ufen', 'U des vitrages', 'W/m²·K', 6, 0.1, 4); ?>
                        <?php $curseurSurface('cha-charge', 'Charge moyenne', '%', 100, 5, 60); ?>
                    </div>
                    <?php $curseurSurface('cha-marge', 'Marge de puissance', '%', 50, 5, 15); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Les ponts thermiques (nervures, montants) majorent les pertes des parois. Un van moyennement étanche se renouvelle environ une fois par heure. Les vitrages simples d'un van ont un U d'environ 4 à 5. La charge moyenne est la part de sa puissance maximale que le chauffage fournit en régime établi (thermostat).</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Pertes thermiques</span>
                        <span class="wva-stat-value" data-out="cha-pertes">—</span>
                        <span class="wva-stat-sub" data-out="cha-pertes-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Chauffage conseillé</span>
                        <span class="wva-stat-value" data-out="cha-conseil">—</span>
                        <span class="wva-stat-sub" data-out="cha-conseil-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Consommation</span>
                        <span class="wva-stat-value" data-out="cha-conso">—</span>
                        <span class="wva-stat-sub" data-out="cha-conso-detail"></span>
                    </div>
                </div>
                <div class="fe-calc">
                    <span class="wva-stat-label">Détail des pertes</span>
                    <dl class="fe-calc-list">
                        <div><dt>Parois, plafond et plancher</dt><dd data-out="cha-d-env">—</dd></div>
                        <div><dt>Vitrages</dt><dd data-out="cha-d-fen">—</dd></div>
                        <div><dt>Renouvellement d'air</dt><dd data-out="cha-d-air">—</dd></div>
                        <div class="is-total"><dt>= Pertes totales</dt><dd data-out="cha-d-total">—</dd></div>
                        <div><dt>+ Marge de puissance (<span data-out="cha-d-marge-pct">15</span> %)</dt><dd data-out="cha-d-marge">—</dd></div>
                        <div class="is-total"><dt>= Puissance à installer</dt><dd data-out="cha-d-puissance">—</dd></div>
                    </dl>
                </div>
                <p class="field-hint">Estimation indicative : pertes = (U × surface × (1 + ponts) + U vitrage × surface vitrée + 0,34 × volume × renouvellement) × écart de température, avec U = 1 ÷ (R de l'isolant + 0,17). L'énergie est celle du chauffage : diesel à 9,96 kWh/L et gaz à 12,8 kWh/kg, rendement de 85 %. Elle ne compte ni la production d'eau chaude ni l'électricité du ventilateur.</p>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            <a href="/outils/isolant" class="outil-suggest">
                <span class="outil-suggest-icon"><?= icon('thermometer') ?></span>
                <span class="outil-suggest-body">
                    <span class="outil-suggest-title">Calculer l'isolant à poser</span>
                    <span class="outil-suggest-sub">Rouleaux, accessoires et résistance thermique selon l'isolant choisi.</span>
                </span>
                <?= icon('chevron-right', 'outil-suggest-chevron') ?>
            </a>
            <a href="/outils/gaz" class="outil-suggest">
                <span class="outil-suggest-icon"><?= icon('flame') ?></span>
                <span class="outil-suggest-body">
                    <span class="outil-suggest-title">Calculer l'autonomie gaz</span>
                    <span class="outil-suggest-sub">Durée de vos bouteilles avec un chauffage au gaz.</span>
                </span>
                <?= icon('chevron-right', 'outil-suggest-chevron') ?>
            </a>
            </div>
        </form>
    <?php break;

    case 'ventilation': ?>
        <form class="outil outil-wva" data-outil="ventilation" onsubmit="return false">
            <div class="wva-controls">
            <?php $dimsVehicule('ven'); ?>
            <?php $blocIsolationR('ven'); ?>

            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('ven-pers', 'Personnes à bord', '', 6, 1, 2); ?>
                <div class="wva-block">
                    <div class="wva-block-header"><span class="wva-block-title">Situation</span></div>
                    <div class="wva-segmented wva-segmented-tension" data-tension-group="ven-sit">
                        <button type="button" class="wva-segment active" data-value="nuit">Nuit</button>
                        <button type="button" class="wva-segment" data-value="jour">Journée</button>
                    </div>
                    <input type="hidden" id="ven-sit" value="nuit" data-persist>
                </div>
            </div>
            <div class="wva-toggles">
                <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="ven-cuis" data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Cuisine au gaz</label>
                <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="ven-linge" data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Linge qui sèche</label>
            </div>

            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('ven-tint', 'Température intérieure', '°C', 28, 0.5, 18, false, 5); ?>
                <?php $curseurSurface('ven-hr', 'Humidité intérieure visée', '%', 90, 1, 60, false, 30); ?>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('ven-text', 'Température extérieure', '°C', 30, 0.5, 5, false, -20); ?>
                <?php $curseurSurface('ven-hrext', 'Humidité extérieure', '%', 100, 1, 85, false, 20); ?>
            </div>
            <?php $curseurSurface('ven-dispo', 'Débit de votre ventilation', 'm³/h', 600, 5, 0); ?>
            <span class="field-hint" style="margin-top:-.4rem">Facultatif : le débit de votre extracteur de toit ou de vos aérations, d'après leur fiche technique. Laissez 0 pour seulement connaître le besoin.</span>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header">
                    <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                    <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                    Résultat
                </div>
                <div class="wva-banniere" data-out="ven-banniere"></div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat" data-ven-carte-debit>
                        <span class="wva-stat-label">Débit d'air à renouveler</span>
                        <span class="wva-stat-value" data-out="ven-debit">—</span>
                        <span class="wva-stat-sub" data-out="ven-debit-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Vapeur produite</span>
                        <span class="wva-stat-value" data-out="ven-vapeur">—</span>
                        <span class="wva-stat-sub" data-out="ven-vapeur-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Point de rosée</span>
                        <span class="wva-stat-value" data-out="ven-rosee">—</span>
                        <span class="wva-stat-sub" data-out="ven-rosee-detail"></span>
                    </div>
                    <div class="wva-stat" data-ven-carte-paroi>
                        <span class="wva-stat-label">Température des parois</span>
                        <span class="wva-stat-value" data-out="ven-paroi">—</span>
                        <span class="wva-stat-sub" data-out="ven-paroi-detail"></span>
                    </div>
                </div>
                <p class="field-hint">Estimation indicative. Vapeur : environ 40 g/h par personne la nuit, 55 g/h le jour, 180 g/h pour une cuisson au gaz, 250 g/h pour du linge qui sèche. Débit = vapeur ÷ (humidité absolue visée − humidité absolue extérieure). Les nervures et les montants métalliques sont plus froids que les parois : la condensation y apparaît en premier.</p>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            <a href="/outils/isolant" class="outil-suggest">
                <span class="outil-suggest-icon"><?= icon('thermometer') ?></span>
                <span class="outil-suggest-body">
                    <span class="outil-suggest-title">Calculer l'isolant à poser</span>
                    <span class="outil-suggest-sub">Une paroi mieux isolée reste plus chaude et condense moins.</span>
                </span>
                <?= icon('chevron-right', 'outil-suggest-chevron') ?>
            </a>
            </div>
        </form>
    <?php break;

    case 'eau': ?>
        <form class="outil outil-wva" data-outil="eau" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint">Estimez la consommation quotidienne de l'équipage : l'outil en déduit le volume d'eau propre à emporter, celui des eaux grises à stocker et le poids de l'eau.</p>

            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('eau-pers', 'Personnes à bord', '', 8, 1, 2); ?>
                <?php $curseurSurface('eau-jours', 'Autonomie souhaitée', 'jours', 14, 1, 3); ?>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('eau-boire', 'Boisson et cuisine', 'L/pers/jour', 10, 0.5, 3); ?>
                <?php $curseurSurface('eau-hyg', 'Toilette et vaisselle', 'L/pers/jour', 20, 0.5, 6); ?>
            </div>
            <div class="wva-block-row fe-dims fe-dims-duo">
                <?php $curseurSurface('eau-douches', 'Douches', 'par pers/jour', 3, 0.1, 0.5); ?>
                <?php $curseurSurface('eau-ldouche', 'Eau par douche', 'L', 60, 1, 10); ?>
            </div>
            <span class="field-hint" style="margin-top:-.4rem">Quelques repères : 2 à 4 L par personne et par jour pour boire et cuisiner, 5 à 10 L pour la toilette et la vaisselle, 6 à 10 L pour une douche économe (pommeau de van, eau coupée pendant le savonnage).</span>

            <?php $curseurSurface('eau-cap', 'Réservoir d\'eau propre existant', 'L', 200, 5, 0); ?>
            <span class="field-hint" style="margin-top:-.4rem">Facultatif : la capacité de votre réservoir, pour connaître son autonomie. Laissez 0 pour seulement dimensionner.</span>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('eau-marge', 'Réserve de sécurité', '%', 50, 5, 15); ?>
                        <?php $curseurSurface('eau-wc', 'Chasse des WC', 'L/pers/jour', 10, 0.5, 0); ?>
                    </div>
                    <?php $curseurSurface('eau-grises', 'Part rejetée en eaux grises', '%', 100, 5, 90); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Les WC à cassette ont leur propre réservoir : laissez 0 si votre chasse est sèche. Les eaux grises ne comptent que la toilette, la vaisselle et les douches (l'eau bue ou cuisinée n'y retourne pas).</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Consommation</span>
                        <span class="wva-stat-value" data-out="eau-conso">—</span>
                        <span class="wva-stat-sub" data-out="eau-conso-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Eau propre à emporter</span>
                        <span class="wva-stat-value" data-out="eau-propre">—</span>
                        <span class="wva-stat-sub" data-out="eau-propre-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Eaux grises</span>
                        <span class="wva-stat-value" data-out="eau-grises">—</span>
                        <span class="wva-stat-sub" data-out="eau-grises-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Poids de l'eau propre</span>
                        <span class="wva-stat-value" data-out="eau-poids">—</span>
                        <span class="wva-stat-sub" data-out="eau-poids-detail"></span>
                    </div>
                </div>
                <p class="field-hint">Estimation indicative. Volume d'eau propre = consommation quotidienne × jours × (1 + réserve de sécurité) ; 1 litre d'eau pèse 1 kg. Réservoirs proposés dans les formats courants (10 à 200 L) : prenez le palier juste au-dessus.</p>
                <?php $blocMateriel(['eau-propre' => 'Réservoir d\'eau propre', 'eau-grises' => 'Réservoir d\'eaux grises'], true); ?>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            <a href="/outils/charge" class="outil-suggest">
                <span class="outil-suggest-icon"><?= icon('weight') ?></span>
                <span class="outil-suggest-body">
                    <span class="outil-suggest-title">Vérifier la charge utile</span>
                    <span class="outil-suggest-sub">L'eau pèse lourd : voyez ce qu'il reste une fois le réservoir plein.</span>
                </span>
                <?= icon('chevron-right', 'outil-suggest-chevron') ?>
            </a>
            </div>
        </form>
    <?php break;

    case 'differentiel': ?>
        <form class="outil outil-wva" data-outil="differentiel" onsubmit="return false">
            <div class="wva-controls">
            <p class="field-hint">Cochez les appareils 230 V que vous utiliserez en même temps : l'outil en déduit le courant, le calibre du disjoncteur et du différentiel à installer pour la partie 230 V.</p>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Appareils utilisés simultanément</span></div>
                <div class="wva-toggles wva-toggles-colonne">
                    <?php foreach ([
                        ['dif-a-charge', 'Chargeur de batterie 230 V', 600, true],
                        ['dif-a-prises', 'Prises : ordinateur, téléphones', 300, true],
                        ['dif-a-frigo', 'Frigo 230 V', 150, false],
                        ['dif-a-bouilloire', 'Bouilloire ou cafetière', 2000, false],
                        ['dif-a-micro', 'Micro-ondes', 1000, false],
                        ['dif-a-induction', 'Plaque à induction', 2000, false],
                        ['dif-a-chauffage', 'Chauffage électrique d\'appoint', 1500, false],
                        ['dif-a-clim', 'Climatisation', 1000, false],
                    ] as [$id, $lib, $w, $coche]): ?>
                    <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="<?= h($id) ?>" data-dif-w="<?= $w ?>"<?= $coche ? ' checked' : '' ?> data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> <?= h($lib) ?> <span class="text-muted">(≈ <?= number_format($w, 0, ',', ' ') ?> W)</span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php $curseurSurface('dif-autres', 'Autres appareils', 'W', 3000, 50, 0); ?>

            <div class="wva-block">
                <div class="wva-block-header"><span class="wva-block-title">Prise de quai (borne de camping)</span></div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="dif-quai">
                    <button type="button" class="wva-segment" data-value="6">6 A</button>
                    <button type="button" class="wva-segment active" data-value="10">10 A</button>
                    <button type="button" class="wva-segment" data-value="16">16 A</button>
                </div>
                <input type="hidden" id="dif-quai" value="10" data-persist>
                <span class="field-hint">Courant maximal fourni par la borne : de 6 à 16 A selon le camping ou l'aire.</span>
            </div>
            <div class="wva-toggles">
                <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="dif-ond" data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> Réseau alimenté par un convertisseur 12 → 230 V</label>
            </div>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <?php $curseurSurface('dif-simult', 'Simultanéité des appareils', '%', 100, 5, 100); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Part de la puissance cochée réellement utilisée au même moment. 100 % pour le pire cas.</span>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header">
                    <?= icon('check-circle', 'wva-resultat-icon-ok') ?>
                    <?= icon('alert-triangle', 'wva-resultat-icon-danger') ?>
                    Résultat
                </div>
                <div class="wva-banniere" data-out="dif-banniere"></div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Puissance et courant</span>
                        <span class="wva-stat-value" data-out="dif-courant">—</span>
                        <span class="wva-stat-sub" data-out="dif-courant-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Disjoncteur</span>
                        <span class="wva-stat-value" data-out="dif-mcb">—</span>
                        <span class="wva-stat-sub" data-out="dif-mcb-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Différentiel</span>
                        <span class="wva-stat-value" data-out="dif-diff">—</span>
                        <span class="wva-stat-sub" data-out="dif-diff-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Câble du circuit</span>
                        <span class="wva-stat-value" data-out="dif-cable">—</span>
                        <span class="wva-stat-sub" data-out="dif-cable-detail"></span>
                    </div>
                </div>
                <p class="field-hint">Courant = puissance ÷ 230 V. Disjoncteur : plus petit calibre normalisé (6, 10, 16, 20, 25 ou 32 A) supérieur ou égal au courant ; section minimale associée d'après la NF C 15-100 (1,5 mm² jusqu'à 16 A, 2,5 mm² à 20 A, 4 mm² à 25 A, 6 mm² à 32 A). Le différentiel 30 mA protège les personnes. Ces repères ne remplacent pas l'avis d'un électricien : l'installation 230 V d'un van doit être réalisée dans les règles.</p>
                <?php $blocMateriel(['dif-disj' => 'Disjoncteur différentiel'], true); ?>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            <a href="/outils/cable" class="outil-suggest">
                <span class="outil-suggest-icon"><?= icon('cable') ?></span>
                <span class="outil-suggest-body">
                    <span class="outil-suggest-title">Dimensionner le câble</span>
                    <span class="outil-suggest-sub">Section selon le courant, la longueur et la chute de tension admise.</span>
                </span>
                <?= icon('chevron-right', 'outil-suggest-chevron') ?>
            </a>
            </div>
        </form>
    <?php break;

    case 'isolant':
        $isoL = (float)($dimensionsUtiles['longueur_m'] ?? 0);
        $isoW = (float)($dimensionsUtiles['largeur_m'] ?? 0);
        $isoH = (float)($dimensionsUtiles['hauteur_m'] ?? 0);
        $toggleZone = function (string $id, string $libelle, bool $coche): void { ?>
            <label class="wva-toggle-line"><span class="toggle-switch"><input type="checkbox" id="<?= h($id) ?>"<?= $coche ? ' checked' : '' ?> data-persist><span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span></span> <?= h($libelle) ?></label>
        <?php }; ?>
        <form class="outil outil-wva" data-outil="isolant" onsubmit="return false">
            <div class="wva-controls">
            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Isolant</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="iso-mat">
                    <button type="button" class="wva-segment active" data-value="armaflex">Armaflex</button>
                    <button type="button" class="wva-segment" data-value="liege">Liège</button>
                    <button type="button" class="wva-segment" data-value="mouton">Laine de mouton</button>
                    <button type="button" class="wva-segment" data-value="xps">XPS</button>
                    <button type="button" class="wva-segment" data-value="projete">Liège projeté</button>
                </div>
                <input type="hidden" id="iso-mat" value="armaflex" data-persist>
                <span class="field-hint" data-out="iso-mat-hint"></span>
            </div>

            <div class="wva-block" data-iso-arma>
                <div class="wva-block-header">
                    <span class="wva-block-title">Épaisseur sur les parois</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="iso-ep-a">
                    <?php foreach ([6, 10, 13, 16, 19, 25, 32] as $ep): ?>
                    <button type="button" class="wva-segment<?= $ep === 19 ? ' active' : '' ?>" data-value="<?= $ep ?>"><?= $ep ?> mm</button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="iso-ep-a" value="19" data-persist>
                <span class="field-hint">19 mm est l'épaisseur de référence pour les parois, le plafond et les portes d'un van. Rouleaux de 1 m de large, auto-adhésifs.</span>
            </div>
            <div class="wva-block" data-iso-arma>
                <div class="wva-block-header">
                    <span class="wva-block-title">Épaisseur sur les renforts</span>
                </div>
                <div class="wva-segmented wva-segmented-tension" data-tension-group="iso-ep-r">
                    <?php foreach ([6, 10, 13] as $ep): ?>
                    <button type="button" class="wva-segment<?= $ep === 6 ? ' active' : '' ?>" data-value="<?= $ep ?>"><?= $ep ?> mm</button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="iso-ep-r" value="6" data-persist>
            </div>
            <div data-iso-projete hidden>
                <div style="display:flex; flex-direction:column; gap:.6rem">
                    <div class="wva-block">
                        <div class="wva-block-header">
                            <span class="wva-block-title">Nombre de couches</span>
                        </div>
                        <div class="wva-segmented wva-segmented-tension" data-tension-group="iso-couches">
                            <button type="button" class="wva-segment" data-value="2">2</button>
                            <button type="button" class="wva-segment active" data-value="3">3</button>
                            <button type="button" class="wva-segment" data-value="4">4</button>
                        </div>
                        <input type="hidden" id="iso-couches" value="3" data-persist>
                    </div>
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('iso-conso', 'Conso. par couche', 'kg/m²', 2, 0.1, 1); ?>
                        <?php $curseurSurface('iso-pot', 'Contenance du pot', 'kg', 25, 1, 12); ?>
                    </div>
                    <span class="field-hint">Environ 1 mm d'épaisseur et 1 kg/m² par couche ; 2 couches au minimum, 3 idéalement. Pot de 12 kg usuel (Seacork, par exemple) ; adaptez la consommation à la fiche de votre produit.</span>
                </div>
            </div>
            <div data-iso-autre hidden>
                <div style="display:flex; flex-direction:column; gap:.6rem">
                    <div class="wva-block-row fe-dims fe-dims-duo">
                        <?php $curseurSurface('iso-ep', 'Épaisseur', 'mm', 100, 5, 30); ?>
                        <?php $curseurSurface('iso-cond', 'Surface unitaire', 'm²', 12, 0.25, 3); ?>
                    </div>
                    <span class="field-hint">L'épaisseur n'influe pas sur la quantité à commander, seulement sur la résistance thermique (R) du résultat. <span data-out="iso-cond-hint"></span></span>
                </div>
            </div>

            <p class="field-hint"><?php if ($dimensionsUtiles): ?>Dimensions intérieures de la zone de chargement de <?= h($vehiculeNom) ?> (fiche constructeur) : ajustez-les si votre aménagement isole plus ou moins que cette zone.<?php else: ?>Les dimensions intérieures de <?= h($vehiculeNom) ?> ne sont pas connues : mesurez la zone à isoler (longueur, largeur et hauteur sous plafond).<?php endif; ?></p>
            <div class="wva-block-row fe-dims">
                <?php $curseurSurface('iso-l', 'Longueur', 'm', 7, 0.01, $isoL, true); ?>
                <?php $curseurSurface('iso-w', 'Largeur', 'm', 3, 0.01, $isoW, true); ?>
                <?php $curseurSurface('iso-h', 'Hauteur', 'm', 3, 0.01, $isoH, true); ?>
            </div>
            <?php if ($dimensionsUtiles): ?>
            <button type="button" class="btn btn-sm" data-sync-vehicule="iso-l,iso-w,iso-h"><?= icon('refresh-cw') ?> Reprendre les données techniques de <?= h($vehiculeNom) ?></button>
            <?php endif; ?>

            <div class="wva-block">
                <div class="wva-block-header">
                    <span class="wva-block-title">Zones à isoler</span>
                </div>
                <div class="wva-toggles">
                    <?php $toggleZone('iso-z-parois', 'Parois latérales', true); ?>
                    <?php $toggleZone('iso-z-plafond', 'Plafond', true); ?>
                    <?php $toggleZone('iso-z-portes', 'Portes', true); ?>
                    <?php $toggleZone('iso-z-cloison', 'Cloison cabine', false); ?>
                    <?php $toggleZone('iso-z-plancher', 'Plancher', false); ?>
                </div>
            </div>

            <?php $curseurSurface('iso-deduit', 'Surface à ne pas isoler', 'm²', 6, 0.1, 0); ?>
            <span class="field-hint" style="margin-top:-.4rem">Fenêtres et autres ouvertures, à déduire de la surface (environ 0,3 m² pour une fenêtre de van moyenne, par exemple 70 × 40 cm).</span>

            <details class="outil-details">
                <summary>Paramètres avancés</summary>
                <div style="margin-top:.75rem; display:flex; flex-direction:column; gap:1.1rem">
                    <?php $curseurSurface('iso-chutes', 'Chutes et découpes', '%', 40, 1, 11); ?>
                    <span class="field-hint" style="margin-top:-.4rem">Autour de 10 % redonne les quantités recommandées par Heode pour l'Armaflex 19 mm (par exemple 3 rouleaux de 6 m² pour un L2H1). Prévoyez plus si vous découpez beaucoup de petites pièces.</span>
                    <div data-iso-arma>
                        <div style="display:flex; flex-direction:column; gap:.6rem">
                        <?php $curseurSurface('iso-renf', 'Part des renforts', '%', 40, 1, 15); ?>
                        <span class="field-hint">Renforts, nervures et traverses, isolés en fine épaisseur (6 ou 10 mm) pour épouser leur relief. Le reste, passages de roue compris, est isolé dans l'épaisseur « parois ». Mettez 0 % pour tout isoler dans la même épaisseur.</span>
                        </div>
                    </div>
                </div>
            </details>
            </div>

            <div class="wva-resultat-col">
            <div class="wva-resultat" data-wva-resultat>
                <div class="wva-resultat-header"><?= icon('check-circle') ?> Résultat</div>
                <div class="wva-resultat-cards">
                    <div class="wva-stat">
                        <span class="wva-stat-label">Surface à isoler</span>
                        <span class="wva-stat-value" data-out="iso-surface">—</span>
                        <span class="wva-stat-sub" data-out="iso-surface-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label" data-out="iso-prod-label">Isolant à commander</span>
                        <span class="wva-stat-value" data-out="iso-prod">—</span>
                        <span class="wva-stat-sub" data-out="iso-prod-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Accessoires</span>
                        <span class="wva-stat-value" data-out="iso-acc">—</span>
                        <span class="wva-stat-sub" data-out="iso-acc-detail"></span>
                    </div>
                    <div class="wva-stat">
                        <span class="wva-stat-label">Résistance thermique</span>
                        <span class="wva-stat-value" data-out="iso-r">—</span>
                        <span class="wva-stat-sub" data-out="iso-r-detail"></span>
                    </div>
                </div>
                <div class="fe-calc">
                    <span class="wva-stat-label">Détail du calcul</span>
                    <dl class="fe-calc-list">
                        <div><dt>Surface de base</dt><dd data-out="iso-d-base">—</dd></div>
                        <div><dt>+ Chutes et découpes (<span data-out="iso-d-chutes-pct">11</span> %)</dt><dd data-out="iso-d-chutes">—</dd></div>
                        <div class="is-total"><dt>= Surface nécessaire</dt><dd data-out="iso-d-total">—</dd></div>
                        <div class="is-sub" data-iso-d2 hidden><dt data-out="iso-d-parois-label">dont parois</dt><dd data-out="iso-d-parois">—</dd></div>
                        <div class="is-sub" data-iso-d2 hidden><dt data-out="iso-d-renf-label">dont renforts</dt><dd data-out="iso-d-renf">—</dd></div>
                        <div><dt data-out="iso-d-unites-label">Rouleaux</dt><dd data-out="iso-d-unites">—</dd></div>
                        <div data-iso-d2 hidden><dt data-out="iso-d-unites2-label">Renforts</dt><dd data-out="iso-d-unites2">—</dd></div>
                    </dl>
                </div>
                <p class="field-hint">Estimation indicative : parois = 2 × longueur × hauteur, plafond et plancher = longueur × largeur, portes estimées à la moitié de la cloison arrière, cloison cabine = largeur × hauteur. Armaflex : rouleaux de 1 m de large (surface par rouleau selon l'épaisseur), un rouleau de ruban adhésif de 15 m par rouleau commandé, 1 L de nettoyant pour les surfaces à coller (1 bidon pour environ 30 m²) — données Heode. Autres isolants : conductivités thermiques moyennes, à vérifier sur la fiche du produit choisi.</p>
                <?php $blocMateriel(['iso-isolant' => 'Isolant', 'iso-isolant2' => 'Isolant des renforts', 'iso-ruban' => 'Ruban adhésif', 'iso-nettoyant' => 'Nettoyant', 'iso-colle' => 'Colle néoprène'], true); ?>
            </div>
            <?php $blocCalculsEnregistres(); ?>
            </div>
        </form>
    <?php break;

endswitch; ?>
</div>

<datalist id="outils-tensions">
    <option value="12"></option>
    <option value="24"></option>
    <option value="48"></option>
    <option value="230"></option>
</datalist>

<?php /* Bilan : popovers d'édition des consommateurs issus des pièces (ouverts depuis leur nom dans
         le tableau, voir renderPieceRows() dans assets/outils.js). Hors du <form> du bilan : un
         formulaire ne peut pas en contenir un autre. Après enregistrement, retour sur cette page
         (_retour, voir piece_update()). */ ?>
<?php foreach ($edition['pieces'] ?? [] as $p): ?>
    <dialog id="edit-piece-<?= (int)$p['id'] ?>" class="popover">
        <div class="popover-header">
            <h3>Modifier la pièce</h3>
            <button type="button" class="popover-close" data-close-popover title="Fermer"><?= icon('x-circle') ?></button>
        </div>
        <div class="popover-body">
            <?php View::partial('pieces/_form', [
                'piece' => $p, 'categories' => $edition['categories'], 'statuts' => $edition['statuts'],
                'action' => '/pieces/' . $p['id'], 'cancelPopover' => true,
            ]); ?>
        </div>
    </dialog>
<?php endforeach; ?>

<?php /* Consommateurs issus de Pièces & coûts, pour le bilan énergétique (voir OutilsController::outils_show). */ ?>
<?php /* Calculs nommés du bloc « Sauvegarder », rattachés au véhicule actif (voir outils_sauvegarde_create()). */ ?>
<script type="application/json" id="outils-sauvegardes"><?= json_encode($sauvegardes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="outils-conso-pieces"><?= json_encode($consoPieces, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<script src="/assets/outils.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/outils.js') ?: time() ?>" defer></script>
