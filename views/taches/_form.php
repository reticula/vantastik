<?php
/** @var array|null $task */
/** @var array $statuts */
/** @var array $priorites */
/** @var array $phases */
/** @var array $categories */
/** @var string $action */
/** @var bool $cancelPopover */
$task = $task ?? [];
$cancelPopover = $cancelPopover ?? false;
$pct = (int)($task['pct_termine'] ?? 0);
$uid = 'task-' . ($task['id'] ?? 'new');
$editing = ctype_digit((string)($task['id'] ?? ''));
$statutCourant = $task['statut'] ?? Vocab::stored(db(), 'statut_tache', 'not_started');
$prioriteCourante = $task['priorite'] ?? Vocab::stored(db(), 'priorite', 'medium');
?>
<?php /* Formulaire tâche : les <select> statut/priorité restent la source de vérité (envoi du formulaire, couplage
         statut ↔ % dans assets/app.js) ; les pastilles .tf-chip les pilotent (initTacheForm()). */ ?>
<form method="post" action="<?= h($action) ?>" class="tache-form" data-tache-form style="--statut-couleur:<?= h($statuts[$statutCourant] ?? 'var(--primary)') ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">

    <div class="tf-titre">
        <label class="sr-only" for="titre-<?= $uid ?>"><?= __h('Titre de la tâche') ?></label>
        <input type="text" id="titre-<?= $uid ?>" name="titre" class="tf-titre-input" required <?= $editing ? '' : 'autofocus ' ?>autocomplete="off" placeholder="<?= __h('Que faut-il faire ?') ?>" value="<?= h($task['titre'] ?? '') ?>">
        <?php if ($editing && !empty($task['numero'])): ?><span class="tf-numero"><?= __h('N°') ?> <?= h($task['numero']) ?></span><?php endif; ?>
    </div>

    <div class="tf-panneaux">
        <section class="tf-panneau tf-planning">
            <div class="field" data-date-range data-placeholder="<?= __h('Choisir une période') ?>">
                <label class="tf-etiquette"><?= __h('Période (début / échéance)') ?></label>
                <div class="date-range-fields">
                    <input type="date" id="date_debut-<?= $uid ?>" name="date_debut" data-range-start value="<?= h($task['date_debut'] ?? '') ?>">
                    <input type="date" id="echeance-<?= $uid ?>" name="echeance" data-range-end value="<?= h($task['echeance'] ?? '') ?>">
                </div>
            </div>
            <p class="tf-delai" data-tf-delai aria-live="polite"></p>

            <label class="tf-alerte" for="alerte-<?= $uid ?>" title="<?= __h("Notification visible entre 48h avant l'échéance et l'échéance") ?>">
                <span class="tf-alerte-icone"><?= icon('bell') ?></span>
                <span class="tf-alerte-texte"><?= __h('Alerte avant échéance') ?></span>
                <span class="toggle-switch">
                    <input type="checkbox" id="alerte-<?= $uid ?>" name="alerte" value="1" <?= !empty($task['alerte_active']) ? 'checked' : '' ?>>
                    <span class="toggle-switch-track"><span class="toggle-switch-thumb"></span></span>
                </span>
            </label>

            <div class="tf-classement">
        <div class="field">
            <label class="tf-etiquette" for="phase_id-<?= $uid ?>"><?= __h('Phase') ?></label>
            <select id="phase_id-<?= $uid ?>" name="phase_id">
                <option value=""><?= __h('— Aucune —') ?></option>
                <?php foreach ($phases as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= (int)($task['phase_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="tf-etiquette" for="categorie_id-<?= $uid ?>"><?= __h('Poste') ?></label>
            <select id="categorie_id-<?= $uid ?>" name="categorie_id">
                <option value=""><?= __h('— Aucun —') ?></option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (int)($task['categorie_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= h(__($c['nom'])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
            </div>
        </section>

        <section class="tf-panneau tf-avancement">
            <div class="tf-etiquette"><?= __h('Statut') ?></div>
            <select id="statut-<?= $uid ?>" name="statut" hidden>
                <?php foreach (array_keys($statuts) as $valeur): ?>
                    <option value="<?= h($valeur) ?>" <?= $statutCourant === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="tf-chips" role="group" aria-label="<?= __h('Statut') ?>" data-tf-chips="statut">
                <?php foreach ($statuts as $valeur => $couleur): ?>
                    <button type="button" class="tf-chip" data-tf-valeur="<?= h($valeur) ?>" data-tf-couleur="<?= h($couleur) ?>" aria-pressed="<?= $statutCourant === $valeur ? 'true' : 'false' ?>" style="--chip-couleur:<?= h($couleur) ?>"><span class="tf-chip-point"></span><?= h(__($valeur)) ?></button>
                <?php endforeach; ?>
            </div>

    <div class="tf-priorite">
        <div class="tf-etiquette"><?= __h('Priorité') ?></div>
        <select id="priorite-<?= $uid ?>" name="priorite" hidden>
            <?php foreach (array_keys($priorites) as $valeur): ?>
                <option value="<?= h($valeur) ?>" <?= $prioriteCourante === $valeur ? 'selected' : '' ?>><?= h(__($valeur)) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="tf-chips tf-chips-priorite" role="group" aria-label="<?= __h('Priorité') ?>" data-tf-chips="priorite">
            <?php foreach ($priorites as $valeur => $couleur): ?>
                <button type="button" class="tf-chip" data-tf-valeur="<?= h($valeur) ?>" aria-pressed="<?= $prioriteCourante === $valeur ? 'true' : 'false' ?>" style="--chip-couleur:<?= h($couleur) ?>"><span class="tf-chip-point"></span><?= h(__($valeur)) ?></button>
            <?php endforeach; ?>
        </div>
    </div>

            <div class="tf-pct-tete">
                <label class="tf-etiquette" for="pct_termine-<?= $uid ?>"><?= __h('Avancement') ?></label>
                <span class="tf-pct"><span id="pct_output-<?= $uid ?>"><?= pct($pct) ?></span></span>
            </div>
            <input type="range" id="pct_termine-<?= $uid ?>" name="pct_termine" min="0" max="100" step="5" value="<?= $pct ?>" data-pct-output="pct_output-<?= $uid ?>">
        </section>
    </div>

    <div class="field tf-notes">
        <label class="tf-etiquette" for="notes-<?= $uid ?>"><?= __h('Notes') ?></label>
        <textarea id="notes-<?= $uid ?>" name="notes" rows="3"><?= h($task['notes'] ?? '') ?></textarea>
    </div>

    <div class="tf-actions">
        <?php if ($editing): ?>
            <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
            <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger tf-supprimer"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php endif; ?>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/taches" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
    </div>
</form>
<?php if ($editing): ?>
<form id="delete-<?= $uid ?>" method="post" action="/taches/<?= (int)$task['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer la tâche « %s » ?', $task['titre'] ?? '')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="_retour" value="<?= h(current_path_with_query()) ?>">
</form>
<?php endif; ?>
