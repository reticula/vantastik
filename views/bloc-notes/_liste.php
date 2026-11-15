<?php
/** Une liste du Bloc-notes. @var array $liste (id, titre, items) */
$aFaire = array_filter($liste['items'], static fn($i) => empty($i['fait']));
$faits = array_filter($liste['items'], static fn($i) => !empty($i['fait']));
$id = (int)$liste['id'];
?>
<?php
$couleur = (int)$liste['couleur'];
$libelles = pb_libelles_liste((string)$liste['libelles']);
$epinglee = !empty($liste['epinglee']);
$archivee = !empty($liste['archivee']);
$rappel = $liste['rappel_at'] ?? null;
$rappelEchu = $rappel && empty($liste['rappel_vu']) && strtotime($rappel) <= time();
?>
<article class="card card-cell pb-liste" data-pb-liste="<?= $id ?>" data-couleur="<?= $couleur ?>" data-libelles="<?= h(mb_strtolower(implode('|', $libelles))) ?>" data-libelles-liste="<?= h(implode('|', $libelles)) ?>" data-rappel="<?= $rappel ? h(date('Y-m-d\TH:i', strtotime($rappel))) : '' ?>">
    <div class="pb-images" data-pb-images<?= empty($liste['images']) ? ' hidden' : '' ?>>
        <?php foreach ($liste['images'] ?? [] as $image) { View::partial('bloc-notes/_image', ['image' => $image]); } ?>
    </div>
    <header class="pb-liste-tete">
        <label class="sr-only" for="pb-titre-<?= $id ?>"><?= __h('Titre de la liste') ?></label>
        <input type="text" id="pb-titre-<?= $id ?>" class="pb-titre" data-pb-titre value="<?= h($liste['titre']) ?>" maxlength="255" autocomplete="off" placeholder="<?= __h('Titre') ?>">
        <?php if ($epinglee): ?>
        <button type="button" class="btn btn-sm btn-icon pb-epingle" data-pb-option="epinglee" data-valeur="0" title="<?= __h('Désépingler') ?>" aria-label="<?= __h('Désépingler') ?>" aria-pressed="true"><?= icon('pin') ?></button>
        <?php endif; ?>
    </header>
    <?php if ($libelles || $rappel): ?>
    <div class="pb-meta">
        <?php if ($rappel): ?><span class="chip<?= $rappelEchu ? ' chip-danger' : '' ?>"><?= icon('bell') ?> <?= h(format_datetime($rappel)) ?></span><?php endif; ?>
        <?php foreach ($libelles as $l): ?><span class="chip"><?= h($l) ?></span><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <ul class="pb-items" data-pb-items>
        <?php foreach ($aFaire as $item): View::partial('bloc-notes/_item', ['item' => $item]); endforeach; ?>
    </ul>

    <form class="pb-ajout" data-pb-ajout autocomplete="off">
        <?= icon('plus') ?>
        <label class="sr-only" for="pb-ajout-<?= $id ?>"><?= __h('Ajouter un élément') ?></label>
        <input type="text" id="pb-ajout-<?= $id ?>" class="pb-ajout-champ" maxlength="500" placeholder="<?= __h('Ajouter un élément') ?>">
    </form>

    <details class="pb-faits" data-pb-faits open<?= $faits ? '' : ' hidden' ?>>
        <summary><span data-pb-faits-compte><?= count($faits) ?></span> <?= __h('terminés') ?></summary>
        <ul class="pb-items" data-pb-items-faits>
            <?php foreach ($faits as $item): View::partial('bloc-notes/_item', ['item' => $item]); endforeach; ?>
        </ul>
    </details>
    <div class="pb-barre">
        <button type="button" class="btn btn-sm btn-icon" data-pb-option="epinglee" data-valeur="<?= $epinglee ? 0 : 1 ?>" title="<?= __h($epinglee ? 'Désépingler' : 'Épingler') ?>" aria-label="<?= __h($epinglee ? 'Désépingler' : 'Épingler') ?>"><?= icon('pin') ?></button>
        <div class="kebab">
            <button type="button" class="kebab-btn btn btn-sm btn-icon" aria-haspopup="true" aria-expanded="false" title="<?= __h('Couleur') ?>" aria-label="<?= __h('Couleur') ?>"><?= icon('palette') ?></button>
            <div class="kebab-menu pb-couleurs">
                <button type="button" class="pb-pastille" data-pb-option="couleur" data-valeur="0" title="<?= __h('Aucune couleur') ?>" aria-label="<?= __h('Aucune couleur') ?>"<?= $couleur === 0 ? ' aria-pressed="true"' : '' ?>><?= icon('x') ?></button>
                <?php for ($c = 1; $c <= 6; $c++): ?>
                <button type="button" class="pb-pastille" data-couleur="<?= $c ?>" data-pb-option="couleur" data-valeur="<?= $c ?>" aria-label="<?= __h('Couleur') ?> <?= $c ?>"<?= $couleur === $c ? ' aria-pressed="true"' : '' ?>></button>
                <?php endfor; ?>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-icon" data-pb-libelles title="<?= __h('Ajouter un libellé') ?>" aria-label="<?= __h('Ajouter un libellé') ?>"><?= icon('tag') ?></button>
        <button type="button" class="btn btn-sm btn-icon" data-pb-image-ajouter title="<?= __h('Ajouter une image') ?>" aria-label="<?= __h('Ajouter une image') ?>"><?= icon('image') ?></button>
        <input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp" multiple data-pb-image-fichier tabindex="-1" aria-hidden="true">
        <button type="button" class="btn btn-sm btn-icon" data-pb-rappel title="<?= __h('Programmer un rappel') ?>" aria-label="<?= __h('Programmer un rappel') ?>"><?= icon('bell') ?></button>
        <button type="button" class="btn btn-sm btn-icon pb-barre-fin" data-pb-dupliquer title="<?= __h('Dupliquer') ?>" aria-label="<?= __h('Dupliquer') ?>"><?= icon('copy') ?></button>
        <button type="button" class="btn btn-sm btn-icon" data-pb-option="archivee" data-valeur="<?= $archivee ? 0 : 1 ?>" title="<?= __h($archivee ? 'Désarchiver' : 'Archiver') ?>" aria-label="<?= __h($archivee ? 'Désarchiver' : 'Archiver') ?>"><?= icon('archive') ?></button>
        <button type="button" class="btn btn-sm btn-icon" data-pb-liste-supprimer title="<?= __h('Supprimer la liste') ?>" aria-label="<?= __h('Supprimer la liste') ?>"><?= icon('trash-2') ?></button>
    </div>
</article>
