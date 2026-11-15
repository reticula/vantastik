<?php
/** @var array $listes */
/** @var array $statutsTache */
/** @var array $priorites */
/** @var array $statutsPiece */
/** @var array $phases */
/** @var array $categories */
/** @var string $vue */
/** @var int $nbArchives */
/** @var list<string> $libellesConnus */
?>
<div class="toolbar">
    <h1><?= icon('notepad-text') ?> <?= __h('Bloc-notes') ?></h1>
</div>

<div class="tabs">
    <a href="/bloc-notes?vue=listes" class="<?= $vue !== 'archives' ? 'active' : '' ?>"><?= icon('layout-grid') ?> <span class="tab-label"><?= __h('En cours') ?></span></a>
    <a href="/bloc-notes?vue=archives" class="<?= $vue === 'archives' ? 'active' : '' ?>"><?= icon('archive') ?> <span class="tab-label"><?= __h('Archives') ?><?= $nbArchives ? ' (' . (int)$nbArchives . ')' : '' ?></span></a>
</div>

<?php if ($libellesConnus): ?>
<div class="form-chips pb-filtres" data-pb-filtres>
    <?php foreach ($libellesConnus as $l): ?>
        <button type="button" class="chip chip-pick" data-pb-filtre="<?= h(mb_strtolower($l)) ?>" aria-pressed="false"><?= icon('tag') ?> <?= h($l) ?></button>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!$listes): ?>
    <div class="card empty-state"><?= __h($vue === 'archives' ? 'Aucune liste archivée.' : 'Aucune liste pour le moment. Créez-en une pour noter ce qu\'il ne faut pas oublier.') ?></div>
<?php else:
    $epinglees = array_values(array_filter($listes, static fn($l) => !empty($l['epinglee'])));
    $autres = array_values(array_filter($listes, static fn($l) => empty($l['epinglee'])));
    foreach ([[__('Épinglées'), $epinglees], [__('Autres'), $autres]] as [$titreGroupe, $groupe]):
        if (!$groupe) continue; ?>
    <section class="pb-groupe" data-pb>
        <?php if ($epinglees && $autres): ?><p class="eyebrow"><?= h($titreGroupe) ?></p><?php endif; ?>
        <div class="pb-grille">
            <?php foreach ($groupe as $liste): View::partial('bloc-notes/_liste', ['liste' => $liste]); endforeach; ?>
        </div>
    </section>
    <?php endforeach; ?>
<?php endif; ?>

<?php View::partial('_ajout_flottant', ['id' => 'pb-nouvelle-liste', 'label' => __('Nouvelle liste'), 'bulle' => __("Créez une liste d'un clic, ici")]); ?>
<dialog id="pb-nouvelle-liste" class="popover popover-etroit">
    <div class="popover-header">
        <h3><?= __h('Nouvelle liste') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <form method="post" action="/bloc-notes/listes" class="form-sheet">
            <?= Csrf::field() ?>
            <div class="form-title">
                <label class="sr-only" for="pb-nouvelle-titre"><?= __h('Titre de la liste') ?></label>
                <input type="text" id="pb-nouvelle-titre" name="titre" class="form-title-input" maxlength="255" autofocus autocomplete="off" placeholder="<?= __h('Titre de la liste') ?>">
            </div>
            <div class="form-actions form-actions-end">
                <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
                <button type="submit" class="btn btn-primary"><?= __h('Créer la liste') ?></button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="pb-image-zoom" class="popover popover-lightbox lightbox-dark">
    <div class="popover-header">
        <h3><?= __h('Image') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="lightbox-body">
        <div class="lightbox-image-wrap"><img class="lightbox-image" src="" alt=""></div>
    </div>
</dialog>

<dialog id="pb-rappel" class="popover popover-etroit">
    <div class="popover-header">
        <h3><?= __h('Programmer un rappel') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <form class="form-sheet" data-pb-rappel-form>
            <div class="field">
                <label class="form-label" for="pb-rappel-quand"><?= __h('Date et heure') ?></label>
                <input type="datetime-local" id="pb-rappel-quand" required>
                <p class="field-hint"><?= __h('Le rappel s\'affiche en haut de l\'écran à cette date, tant que vous ne l\'avez pas marqué comme terminé.') ?></p>
            </div>
            <div class="form-actions form-actions-end">
                <button type="button" class="btn btn-danger form-actions-lead" data-pb-rappel-effacer><?= __h('Effacer le rappel') ?></button>
                <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
                <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="pb-libelles" class="popover popover-etroit">
    <div class="popover-header">
        <h3><?= __h('Libellés') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <form class="form-sheet" data-pb-libelles-form>
            <div class="form-chips" data-pb-libelles-choix></div>
            <div class="field">
                <label class="form-label" for="pb-libelle-nouveau"><?= __h('Nouveau libellé') ?></label>
                <input type="text" id="pb-libelle-nouveau" maxlength="40" autocomplete="off" placeholder="<?= __h('Courses, Atelier, Électricité…') ?>">
            </div>
            <div class="form-actions form-actions-end">
                <button type="button" class="btn" data-close-popover><?= __h('Annuler') ?></button>
                <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
            </div>
        </form>
    </div>
</dialog>

<?php /* Fenêtres de conversion : les mêmes formulaires que Tâches et Pièces & coûts ; assets/bloc-notes.js en règle l'adresse d'envoi (l'élément converti) et préremplit le titre. */ ?>
<dialog id="pb-vers-tache" class="popover" data-pb-action="/bloc-notes/items/%d/vers-tache">
    <div class="popover-header">
        <h3><?= __h('Convertir en tâche') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('taches/_form', [
            'task' => null, 'statuts' => $statutsTache, 'priorites' => $priorites,
            'phases' => $phases, 'categories' => $categories, 'action' => '/bloc-notes/items/0/vers-tache', 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>
<dialog id="pb-vers-piece" class="popover" data-pb-action="/bloc-notes/items/%d/vers-piece">
    <div class="popover-header">
        <h3><?= __h('Convertir en pièce') ?></h3>
        <button type="button" class="popover-close" data-close-popover title="<?= __h('Fermer') ?>"><?= icon('x-circle') ?></button>
    </div>
    <div class="popover-body">
        <?php View::partial('pieces/_form', [
            'piece' => null, 'categories' => $categories, 'statuts' => $statutsPiece,
            'action' => '/bloc-notes/items/0/vers-piece', 'cancelPopover' => true,
        ]); ?>
    </div>
</dialog>

<script src="/assets/bloc-notes.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/bloc-notes.js') ?: time() ?>" defer></script>
