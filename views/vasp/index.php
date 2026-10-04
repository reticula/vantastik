<?php
/** @var array $donnees  état enregistré (voir vasp_donnees_nettoyer()) */
/** @var string $vehiculeNom */

// Homologation (check-list VASP) : même mise en page que Répartition des masses / Coûts par poste — une carte
// blanche de synthèse (avancement) à côté de la liste, collante au défilement (voir .vasp-layout
// dans style.css). La liste elle-même est rendue par assets/vasp.js à partir de #vasp-donnees
// (liste par défaut + état enregistré).
?>
<div class="toolbar">
    <h1><?= icon('clipboard-check') ?> Homologation</h1>
</div>

<div class="vasp-layout">
    <div class="vasp-list-col">
        <p class="text-muted vasp-intro">Liste indicative des points couramment vérifiés pour une réception VASP « autocaravane ». Les exigences précises (dimensions, documents à fournir) varient d'une DREAL à l'autre : renseignez-vous auprès de la vôtre et ajoutez vos propres points si besoin. L'avancement est enregistré pour <?= h($vehiculeNom) ?> et retrouvé sur tous vos appareils.</p>
        <div class="vasp-liste" data-vasp-liste></div>

        <div class="card vasp-ajout">
            <h3 class="mt-0">Ajouter un point</h3>
            <div class="form-grid cols-3">
                <div class="field">
                    <label for="vasp-ajout-cat">Catégorie</label>
                    <select id="vasp-ajout-cat">
                        <?php foreach (VASP_CHECKLIST as $cle => [$libelle]): ?>
                            <option value="<?= h($cle) ?>"><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field span-2">
                    <label for="vasp-ajout-libelle">Libellé</label>
                    <input type="text" id="vasp-ajout-libelle" maxlength="200" placeholder="Ex. Attestation de l'installateur du chauffage">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-sm btn-primary" data-vasp-ajouter><?= icon('plus') ?> Ajouter le point</button>
            </div>
        </div>
    </div>

    <div class="card vasp-side">
        <h3 class="mt-0">Avancement</h3>
        <div class="vasp-avancement">
            <span class="vasp-pct" data-out="vasp-pct">—</span>
            <div class="capacity-bar" aria-hidden="true"><div class="capacity-fill" data-vasp-barre style="width:0"></div></div>
            <span class="field-hint" data-out="vasp-compte"></span>
        </div>

        <ul class="vasp-cats" data-vasp-cats></ul>

        <div class="vasp-reste" data-vasp-reste-bloc>
            <h4>Reste à faire</h4>
            <ul data-vasp-reste></ul>
        </div>

        <div class="vasp-pied">
            <span class="field-hint" data-out="vasp-etat"></span>
            <button type="button" class="btn btn-sm" data-vasp-imprimer><?= icon('printer') ?> Imprimer</button>
        </div>
    </div>
</div>

<script type="application/json" id="vasp-donnees"><?= json_encode([
    'liste' => VASP_CHECKLIST,
    'donnees' => $donnees,
    'icones' => ['note' => icon('pencil'), 'lien' => icon('external-link'), 'supprimer' => icon('trash-2')],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="/assets/vasp.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/vasp.js') ?: time() ?>" defer></script>
