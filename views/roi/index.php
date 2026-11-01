<div class="toolbar">
    <h1><?= icon('trending-up') ?> <?= __h('Prévision ROI & revente') ?></h1>
</div>

<div class="card">
    <h3 class="mt-0"><?= __h('Hypothèses de base') ?></h3>
    <form method="post" action="/roi/hypotheses" class="form-grid cols-2">
        <?= Csrf::field() ?>
        <div class="field-pair">
        <div class="field">
            <label for="valeur_revente_estimee"><?= __h('Valeur de revente estimée (€)') ?></label>
            <input type="number" step="0.01" id="valeur_revente_estimee" name="valeur_revente_estimee" value="<?= h((string)$hypotheses['valeur_revente_estimee']) ?>">
        </div>
        <div class="field">
            <label for="mois_possession"><?= __h('Mois de possession envisagés') ?></label>
            <input type="number" id="mois_possession" name="mois_possession" value="<?= h((string)$hypotheses['mois_possession']) ?>">
        </div>
        </div>
        <div class="field span-2">
            <label for="notes"><?= __h('Notes / hypothèses') ?></label>
            <textarea id="notes" name="notes"><?= h($hypotheses['notes'] ?? '') ?></textarea>
        </div>
        <div class="field-pair">
        <div class="field">
            <label><?= __h('Coût total prévu (auto)') ?></label>
            <input type="text" value="<?= euros($coutTotalPrevu) ?>" disabled>
        </div>
        <div class="field">
            <label><?= __h('Coût total réel (auto)') ?></label>
            <input type="text" value="<?= euros($coutTotalReel) ?>" disabled>
        </div>
        </div>
        <div class="form-actions span-2">
            <button type="submit" class="btn btn-primary"><?= __h('Enregistrer les hypothèses') ?></button>
        </div>
    </form>
</div>

<?php View::partial('_ajout_flottant', ['id' => 'ajouter-scenario', 'label' => __('Ajouter un scénario'), 'bulle' => __("Ajoutez un scénario d'un clic, ici")]); ?>
<dialog id="ajouter-scenario" class="popover">
    <div class="popover-header">
        <h3><?= __h('Ajouter un scénario') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('roi/_scenario_form', ['scenario' => null, 'action' => '/roi/scenarios', 'cancelPopover' => true]); ?>
    </div>
</dialog>

<div class="card">
    <div class="table-scroll">
    <table>
        <thead>
        <tr>
            <th><?= __h('Scénario') ?></th><th class="num"><?= __h('Mult. revente') ?></th><th class="num"><?= __h('Mult. coût') ?></th>
            <th class="num"><?= __h('Valeur de revente') ?></th><th class="num"><?= __h('Coût total') ?></th>
            <th class="num"><?= __h('Profit') ?></th><th class="num">ROI</th><th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($scenarios as $s): ?>
            <tr>
                <td><?= h($s['nom']) ?></td>
                <td class="num">×<?= rtrim(rtrim(format_number((float)$s['mult_valeur_revente'], 3), '0'), ',.') ?></td>
                <td class="num">×<?= rtrim(rtrim(format_number((float)$s['mult_cout_total'], 3), '0'), ',.') ?></td>
                <td class="num"><?= euros($s['valeur_revente']) ?></td>
                <td class="num"><?= euros($s['cout_total']) ?></td>
                <td class="num" style="color:<?= $s['profit'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>"><?= euros($s['profit']) ?></td>
                <td class="num" style="color:<?= $s['roi'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>"><?= pct($s['roi'], 1) ?></td>
                <td class="row-actions">
                    <div class="kebab">
                        <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                        <div class="kebab-menu">
                            <button type="button" class="kebab-item" data-open-popover="edit-scenario-<?= $s['id'] ?>"><?= icon('pencil') ?> <?= __h('Modifier') ?></button>
                            <form method="post" action="/roi/scenarios/<?= $s['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer le scénario « %s » ?', $s['nom'])) ?>">
                                <?= Csrf::field() ?>
                                <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                            </form>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php foreach ($scenarios as $s): ?>
<dialog id="edit-scenario-<?= $s['id'] ?>" class="popover">
    <div class="popover-header">
        <h3><?= __h('Modifier le scénario') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('roi/_scenario_form', [
            'scenario' => $s, 'action' => '/roi/scenarios/' . $s['id'], 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>
<?php endforeach; ?>

<p class="text-muted"><?= __h('Valeur de revente = valeur de base × multiplicateur. Coût total = coût réel actuel × multiplicateur. Profit = valeur de revente − coût total. ROI = profit / coût total.') ?></p>
