<?php
/** @var array $photo */
/** @var array $phases */
/** @var array $tasks */
/** @var string $action */
/** @var bool $cancelPopover */
$cancelPopover = $cancelPopover ?? false;
$uid = 'photo-' . $photo['id'];
?>
<form method="post" action="<?= h($action) ?>" class="form-grid cols-2">
    <?= Csrf::field() ?>
    <div class="field span-2">
        <img src="<?= h($photo['chemin']) ?>" alt="" style="max-width:100%;max-height:220px;border-radius:8px;display:block;margin:0 auto .5rem;object-fit:contain">
    </div>
    <div class="field">
        <label for="phase_id-<?= $uid ?>"><?= __h('Phase') ?></label>
        <select id="phase_id-<?= $uid ?>" name="phase_id">
            <option value="">—</option>
            <?php foreach ($phases as $p): ?>
                <option value="<?= $p['id'] ?>" <?= (int)($photo['phase_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field" data-autocomplete-field>
        <label for="task_id-<?= $uid ?>"><?= __h('Tâche') ?></label>
        <select id="task_id-<?= $uid ?>" name="task_id" data-placeholder="<?= __h('Rechercher une tâche…') ?>">
            <option value="">—</option>
            <?php foreach ($tasks as $t): ?>
                <option value="<?= $t['id'] ?>" <?= (int)($photo['task_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="date_prise-<?= $uid ?>"><?= __h('Date de prise de vue') ?></label>
        <input type="date" id="date_prise-<?= $uid ?>" name="date_prise" value="<?= h($photo['date_prise']) ?>">
    </div>
    <div class="field">
        <label for="legende-<?= $uid ?>"><?= __h('Légende') ?></label>
        <input type="text" id="legende-<?= $uid ?>" name="legende" value="<?= h($photo['legende'] ?? '') ?>">
    </div>
    <div class="form-actions span-2">
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/galerie" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
    </div>
</form>
