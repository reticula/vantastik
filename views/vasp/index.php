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
        <p class="vasp-intro"><?= h(__f('Liste indicative des points couramment vérifiés pour une réception VASP « autocaravane ». Les exigences précises (dimensions, documents à fournir) varient d\'une DREAL à l\'autre : renseignez-vous auprès de la vôtre et ajoutez vos propres points si besoin. L\'avancement est enregistré pour %s et retrouvé sur tous vos appareils.', $vehiculeNom)) ?></p>

        <div class="card vasp-dreal" data-vasp-dreal>
            <div class="vasp-dreal-corps">
                <h3 class="mt-0" data-vasp-dreal-titre><?= __h('Votre DREAL') ?></h3>
                <p class="vasp-dreal-adresse" data-dreal-adresse hidden><?= icon("map-pin") ?> <span></span></p>
                <div class="vasp-dreal-fiche" data-vasp-dreal-fiche hidden>
                    <button type="button" class="vasp-dreal-changer" data-vasp-dreal-changer><?= __h('Changer de DREAL') ?></button>
                </div>
                <div class="vasp-dreal-choix" data-vasp-dreal-choix>
                    <select id="vasp-dreal-region" aria-label="<?= __h('Région') ?>">
                        <option value=""><?= __h('Choisir ma région…') ?></option>
                        <?php foreach (vasp_dreal() as $code => [$region]): ?>
                            <option value="<?= h($code) ?>"><?= h($region) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-hint"><?= __h('La réception se demande auprès de la DREAL de votre région (DEAL en outre-mer).') ?></span>
                </div>
            </div>
            <ul class="vasp-dreal-infos" data-vasp-dreal-infos hidden>
                <li data-dreal-tel><?= icon('phone') ?> <a></a></li>
                <li data-dreal-email><?= icon('mail') ?> <a></a></li>
                <li data-dreal-contact><?= icon('globe') ?> <a target="_blank" rel="noopener noreferrer"><?= __h('Page de contact') ?></a></li>
            </ul>
            <a class="btn btn-primary vasp-dreal-lien" data-vasp-dreal-lien target="_blank" rel="noopener noreferrer" hidden><?= icon('external-link') ?> <?= __h('Site de la DREAL') ?></a>
        </div>

        <div class="vasp-liste" data-vasp-liste></div>

    </div>

    <aside class="vasp-side-col">
            <section class="card vasp-side">
                <div class="card-head"><h3><?= __h('Avancement') ?></h3></div>
                <div class="vasp-avancement">
                    <div class="vasp-anneau" aria-hidden="true">
                        <svg viewBox="0 0 120 120">
                            <circle class="vasp-anneau-fond" cx="60" cy="60" r="52"/>
                            <circle class="vasp-anneau-val" data-vasp-anneau cx="60" cy="60" r="52" transform="rotate(-90 60 60)"/>
                        </svg>
                        <span class="vasp-pct" data-out="vasp-pct">—</span>
                    </div>
                    <div class="vasp-avancement-texte">
                        <span class="vasp-compte" data-out="vasp-compte"></span>
                        <p class="vasp-humeur" data-out="vasp-humeur" aria-live="polite"></p>
                        <div class="vasp-tampon" data-vasp-tampon hidden aria-hidden="true"><?= __('Homologué&nbsp;!') ?></div>
                    </div>
                </div>
                <div class="vasp-pied">
                    <span class="field-hint" data-out="vasp-etat"></span>
                    <button type="button" class="btn btn-primary vasp-imprimer" data-vasp-imprimer title="<?= __h('Ouvre une version de la liste prête à imprimer ou à enregistrer en PDF') ?>"><?= icon('printer') ?> <?= __h('Imprimer la check-list') ?></button>
                </div>
            </section>

            <section class="card vasp-prochaine">
                <div class="vasp-reste" data-vasp-reste-bloc>
                    <h3><?= __h('Prochaine étape') ?> <span class="vasp-reste-nb" data-out="vasp-reste-nb"></span></h3>
                    <ul data-vasp-reste></ul>
                </div>
            </section>

            <section class="card vasp-cats-carte">
                <div class="card-head"><h3><?= __h('Par catégorie') ?></h3></div>
                <ul class="vasp-cats" data-vasp-cats></ul>
            </section>
    </aside>




</div>

<?php View::partial('_ajout_flottant', ['id' => 'ajouter-point', 'label' => __('Ajouter un point'), 'bulle' => __("Ajoutez un point d'un clic, ici")]); ?>
<dialog id="ajouter-point" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter un point') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php /* Mêmes briques que la fenêtre de livraison (.tache-form : titre en grand, panneaux, pastilles) ; jamais soumis :
                 assets/vasp.js ajoute le point et l'enregistre (Entrée dans le libellé incluse). Le <select> catégorie reste la source
                 de vérité, piloté par les pastilles (data-tf-chips, assets/app.js). */ ?>
        <form class="tache-form vasp-point-form" data-tache-form onsubmit="return false" style="--statut-couleur: var(--primary)">
            <div class="tf-titre">
                <label class="sr-only" for="vasp-ajout-libelle"><?= __h('Libellé') ?></label>
                <input type="text" id="vasp-ajout-libelle" class="tf-titre-input" maxlength="200" autocomplete="off" autofocus placeholder="<?= __h('Libellé') ?>">
            </div>
            <p class="field-hint tf-aide-titre"><?= __h('Ex. Attestation de l\'installateur du chauffage') ?></p>

            <section class="tf-panneau tf-avancement">
                <div class="tf-etiquette"><?= __h('Catégorie') ?></div>
                <?php $categoriesVasp = vasp_checklist(); $premiereCat = array_key_first($categoriesVasp); ?>
                <select id="vasp-ajout-cat" name="categorie" hidden>
                    <?php foreach ($categoriesVasp as $cle => [$libelle]): ?>
                        <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="tf-chips" role="group" aria-label="<?= __h('Catégorie') ?>" data-tf-chips="categorie">
                    <?php foreach ($categoriesVasp as $cle => [$libelle]): ?>
                        <button type="button" class="tf-chip" data-tf-valeur="<?= h($cle) ?>" aria-pressed="<?= $cle === $premiereCat ? 'true' : 'false' ?>" style="--chip-couleur: var(--primary)"><span class="tf-chip-point"></span><?= h($libelle) ?></button>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="tf-actions">
                <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
                <button type="button" class="btn btn-primary" data-vasp-ajouter><?= __h('Ajouter le point') ?></button>
            </div>
        </form>
    </div>
</dialog>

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
