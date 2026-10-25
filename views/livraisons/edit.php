<div class="toolbar">
    <h1><?= icon('package') ?> <?= __h('Modifier la livraison') ?></h1>
</div>
<div class="card">
    <?php View::partial('livraisons/_form', [
        'livraison' => $livraison, 'pieces' => $pieces, 'pieceLiees' => $pieceLiees, 'statuts' => $statuts, 'action' => '/livraisons/' . $livraison['id'],
    ]); ?>
</div>
