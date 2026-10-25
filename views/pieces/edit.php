<div class="toolbar">
    <h1><?= icon('shopping-cart') ?> <?= __h('Modifier la pièce') ?></h1>
</div>
<div class="card">
    <?php View::partial('pieces/_form', [
        'piece' => $piece, 'categories' => $categories, 'statuts' => $statuts,
        'action' => '/pieces/' . $piece['id'],
    ]); ?>
</div>
