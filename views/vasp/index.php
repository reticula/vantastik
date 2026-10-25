<?php
/** @var array $donnees  état enregistré (voir vasp_donnees_nettoyer()) */
/** @var string $vehiculeNom */

// Homologation (check-list VASP) : même mise en page que Répartition des masses / Coûts par poste — une carte
// blanche de synthèse (avancement) à côté de la liste, collante au défilement (voir .vasp-layout
// dans style.css). La liste elle-même est rendue par assets/vasp.js à partir de #vasp-donnees
// (liste par défaut + état enregistré).
?>
<div class="toolbar">
    <h1><?= icon('clipboard-check') ?> <?= __h('Homologation') ?></h1>
</div>

<div class="vasp-layout">
    <div class="vasp-list-col">
        <div class="vasp-haut">
        <p class="text-muted vasp-intro"><?= h(__f('Liste indicative des points couramment vérifiés pour une réception VASP « autocaravane ». Les exigences précises (dimensions, documents à fournir) varient d\'une DREAL à l\'autre : renseignez-vous auprès de la vôtre et ajoutez vos propres points si besoin. L\'avancement est enregistré pour %s et retrouvé sur tous vos appareils.', $vehiculeNom)) ?></p>
        <div class="card vasp-dreal">
            <span class="vasp-dreal-pastille"><?= icon('map-pin') ?></span>
            <div class="vasp-dreal-corps">
                <h3 class="mt-0"><?= __h('Votre DREAL') ?></h3>
                <div class="vasp-dreal-choix">
                    <select id="vasp-dreal-region" aria-label="<?= __h('Région') ?>">
                        <option value=""><?= __h('Choisir ma région…') ?></option>
                        <?php foreach (vasp_dreal() as $code => [$region]): ?>
                            <option value="<?= h($code) ?>"><?= h($region) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-hint"><?= __h('La réception se demande auprès de la DREAL de votre région (DEAL en outre-mer).') ?></span>
                </div>
            </div>
            <a class="btn btn-sm btn-primary vasp-dreal-lien" data-vasp-dreal-lien target="_blank" rel="noopener noreferrer" hidden><?= icon('external-link') ?> <?= __h('Site de la DREAL') ?></a>
        </div>

        </div>
        <div class="vasp-liste" data-vasp-liste></div>

        <div class="card vasp-ajout">
            <h3 class="mt-0"><?= __h('Ajouter un point') ?></h3>
            <div class="form-grid cols-3">
                <div class="field">
                    <label for="vasp-ajout-cat"><?= __h('Catégorie') ?></label>
                    <select id="vasp-ajout-cat">
                        <?php foreach (vasp_checklist() as $cle => [$libelle]): ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-hint"><?= __h('La réception se demande auprès de la DREAL de votre région (DEAL en outre-mer).') ?></span>
                </div>
                <div class="field span-2">
                    <label for="vasp-ajout-libelle"><?= __h('Libellé') ?></label>
                    <input type="text" id="vasp-ajout-libelle" maxlength="200" placeholder="<?= __h('Ex. Attestation de l\'installateur du chauffage') ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-sm btn-primary" data-vasp-ajouter><?= icon('plus') ?> <?= __h('Ajouter le point') ?></button>
            </div>
        </div>
    </div>

    <div class="card vasp-side">
        <h3 class="mt-0"><?= __h('Avancement') ?></h3>
        <div class="vasp-avancement">
            <div class="vasp-anneau" aria-hidden="true">
                <svg viewBox="0 0 120 120">
                    <circle class="vasp-anneau-fond" cx="60" cy="60" r="52"/>
                    <circle class="vasp-anneau-val" data-vasp-anneau cx="60" cy="60" r="52" transform="rotate(-90 60 60)"/>
                </svg>
                <span class="vasp-pct" data-out="vasp-pct">—</span>
            </div>
            <span class="field-hint" data-out="vasp-compte"></span>
            <p class="vasp-humeur" data-out="vasp-humeur" aria-live="polite"></p>
            <div class="vasp-tampon" data-vasp-tampon hidden aria-hidden="true"><?= __('Homologué&nbsp;!') ?></div>
        </div>

        <ul class="vasp-cats" data-vasp-cats></ul>

        <div class="vasp-reste" data-vasp-reste-bloc>
            <h4><?= __h('Prochaine étape') ?> <span class="vasp-reste-nb" data-out="vasp-reste-nb"></span></h4>
            <ul data-vasp-reste></ul>
        </div>

        <div class="vasp-pied">
            <span class="field-hint" data-out="vasp-etat"></span>
            <button type="button" class="btn btn-primary vasp-imprimer" data-vasp-imprimer title="<?= __h('Ouvre une version de la liste prête à imprimer ou à enregistrer en PDF') ?>"><?= icon('printer') ?> <?= __h('Imprimer la check-list') ?></button>
        </div>
    </div>
</div>

<div class="vasp-impression" data-vasp-impression aria-hidden="true"></div>

<script type="application/json" id="vasp-donnees"><?= json_encode([
    'liste' => vasp_checklist(),
    'donnees' => $donnees,
    'dreal' => vasp_dreal(),
    'vehicule' => $vehiculeNom,
    'icones' => [
        'note' => icon('pencil'), 'lien' => icon('external-link'), 'supprimer' => icon('trash-2'),
        'statuts' => ['' => icon('circle'), 'fait' => icon('check'), 'nc' => icon('ban')],
        'cats' => [
            'dossier' => icon('folder'), 'amenagement' => icon('bed-double'), 'gaz' => icon('flame'),
            'electricite' => icon('zap'), 'securite' => icon('shield-check'), 'masses' => icon('weight'),
        ],
        'defaut' => icon('list-checks'), 'suivant' => icon('chevron-right'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="/assets/vasp.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/vasp.js') ?: time() ?>" defer></script>
