<?php
/** @var array|null $phase */
/** @var array $statuts */
/** @var string $action */
/** @var bool $cancelPopover */
$phase = $phase ?? [];
$cancelPopover = $cancelPopover ?? false;
$datesCalculees = $datesCalculees ?? false;
$uid = 'phase-' . ($phase['id'] ?? 'new');
$statutCourant = $phase['statut'] ?? Vocab::stored(db(), 'statut_tache', 'not_started');
$avecAvancement = isset($phase['pct_moyen'], $phase['nb_taches']);
$pct = $avecAvancement ? (int)round((float)$phase['pct_moyen']) : 0;
?>
<?php /* Même mise en page que le formulaire de tâche (taches/_form.php) : styles .form-sheet / .form-* et comportement
         d'initTacheForm() (pastilles de statut, couleur, délai) partagés — voir assets/style.css et assets/app.js. */ ?>
<form method="post" action="<?= h($action) ?>" class="form-sheet" data-tache-form style="--statut-couleur:<?= h($statuts[$statutCourant] ?? 'var(--primary)') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">

    <div class="form-title">
        <label class="sr-only" for="nom-<?= $uid ?>"><?= __h('Nom de la phase') ?></label>
        <input type="text" id="nom-<?= $uid ?>" name="nom" class="form-title-input" required <?= isset($phase['id']) ? '' : 'autofocus ' ?>autocomplete="off" placeholder="<?= __h('Nom de la phase') ?>" value="<?= h($phase['nom'] ?? '') ?>">
        <?php if ($avecAvancement): ?><span class="form-number"><?= h(__f('%d / %d tâches', (int)$phase['nb_terminees'], (int)$phase['nb_taches'])) ?></span><?php endif; ?>
    </div>

    <div class="form-panels">
        <section class="form-panel">
            <?php if ($datesCalculees): ?>
                <div class="field">
                    <div class="form-label"><?= __h('Période (début / fin)') ?></div>
                    <p class="form-period"><?= h(french_date($phase['date_debut'] ?? null)) ?> → <?= h(french_date($phase['date_fin'] ?? null)) ?></p>
                    <p class="form-delay"><span><?= __h('Calculée automatiquement à partir des tâches liées.') ?></span></p>
                </div>
            <?php else: ?>
                <div class="field" data-date-range data-placeholder="<?= __h('Choisir une période') ?>">
                    <label class="form-label"><?= __h('Période (début / fin)') ?></label>
                    <div class="date-range-fields">
                        <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($phase['date_debut'] ?? '') ?>">
                        <input type="date" id="date_fin-<?= $uid ?>" name="date_fin" data-range-end value="<?= h($phase['date_fin'] ?? '') ?>">
                    </div>
                </div>
                <p class="form-delay" data-tf-delai aria-live="polite"></p>
            <?php endif; ?>
        </section>

        <section class="form-panel form-panel-progress">
            <div class="form-label"><?= __h('Statut') ?></div>
            <select id="statut-<?= $uid ?>" name="statut" hidden>
                <?php foreach (array_keys($statuts) as $valeur): ?>
                    <option value="<?= h($valeur) ?>" <?= $statutCourant === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-chips" role="group" aria-label="<?= __h('Statut') ?>" data-tf-chips="statut">
                <?php foreach ($statuts as $valeur => $couleur): ?>
                    <button type="button" class="chip chip-pick" data-tf-valeur="<?= h($valeur) ?>" data-tf-couleur="<?= h($couleur) ?>" aria-pressed="<?= $statutCourant === $valeur ? 'true' : 'false' ?>" style="--chip-couleur:<?= h($couleur) ?>"><span class="chip-dot"></span><?= h(__($valeur)) ?></button>
                <?php endforeach; ?>
            </div>
            <?php if ($avecAvancement): ?>
                <?php /* Lecture seule : l'avancement d'une phase est la moyenne de celui de ses tâches. */ ?>
                <div class="form-pct-head">
                    <div class="form-label"><?= __h('Avancement') ?></div>
                    <span class="form-pct"><?= pct($pct) ?></span>
                </div>
                <div class="bar bar-lg" role="img" aria-label="<?= h(pct($pct)) ?>"><span class="bar-fill" style="width:<?= $pct ?>%"></span></div>
            <?php endif; ?>
        </section>
    </div>

    <div class="field form-notes">
        <label class="form-label" for="notes-<?= $uid ?>"><?= __h('Notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes" rows="3"><?= h($phase['notes'] ?? '') ?></textarea>
    </div>

    <div class="form-actions form-actions-end">
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/phases" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
    </div>
</form>
