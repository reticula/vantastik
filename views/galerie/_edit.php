<?php
/** @var array $photo */
/** @var array $phases */
/** @var array $tasks */
/** @var string $action */
/** @var bool $cancelPopover */
$cancelPopover = $cancelPopover ?? false;
$uid = 'photo-' . $photo['id'];
?>
<?php /* Formulaire photo, mêmes briques que les fenêtres de pièce et de livraison (.tache-form, voir livraisons/_form.php) : la légende tient lieu de titre, phase et tâche vont dans leurs panneaux (les <select> sont remplacés par la liste déroulante des formulaires, voir assets/app.js). */ ?>
<form method="post" action="<?= h($action) ?>" class="tache-form galerie-form" data-tache-form>
    <?= Csrf::field() ?>

    <div class="galerie-apercu"><img src="<?= h($photo['chemin']) ?>" alt="<?= h($photo['legende'] ?? '') ?>"></div>

    <div class="tf-titre">
        <label class="sr-only" for="legende-<?= $uid ?>"><?= __h('Légende') ?></label>
        <input type="text" id="legende-<?= $uid ?>" name="legende" class="tf-titre-input" autocomplete="off" placeholder="<?= __h('Légende') ?>" value="<?= h($photo['legende'] ?? '') ?>">
    </div>

    <div class="tf-panneaux">
        <section class="tf-panneau">
            <label class="tf-etiquette" for="phase_id-<?= $uid ?>"><?= __h('Phase') ?></label>
            <select id="phase_id-<?= $uid ?>" name="phase_id">
                <option value="">—</option>
                <?php foreach ($phases as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= (int)($photo['phase_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= h($p['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </section>
        <section class="tf-panneau">
            <div class="field" data-autocomplete-field>
                <label class="tf-etiquette" for="task_id-<?= $uid ?>"><?= __h('Tâche') ?></label>
                <select id="task_id-<?= $uid ?>" name="task_id" data-placeholder="<?= __h('Rechercher une tâche…') ?>">
                    <option value="">—</option>
                    <?php foreach ($tasks as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= (int)($photo['task_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>><?= h(($t['phase_nom'] ? $t['phase_nom'] . ' · ' : '') . $t['titre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </section>
    </div>

    <section class="tf-panneau tf-dates">
        <div class="field">
            <label class="tf-etiquette" for="date_prise-<?= $uid ?>"><?= __h('Date de prise de vue') ?></label>
            <input type="date" id="date_prise-<?= $uid ?>" name="date_prise" value="<?= h($photo['date_prise']) ?>">
        </div>
    </section>

    <div class="tf-actions">
        <?php /* Formulaire de suppression séparé (pas de <form> imbriqué) : le bouton s'y rattache par l'attribut form. */ ?>
        <button type="submit" form="delete-<?= $uid ?>" class="btn btn-sm btn-danger tf-supprimer"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
        <?php if ($cancelPopover): ?>
            <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
        <?php else: ?>
            <a href="/galerie" class="btn"><?= __h('Annuler') ?></a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
    </div>
</form>
<form id="delete-<?= $uid ?>" method="post" action="/galerie/<?= (int)$photo['id'] ?>/delete" data-confirm="<?= __h('Supprimer cette photo ?') ?>">
    <?= Csrf::field() ?>
</form>
