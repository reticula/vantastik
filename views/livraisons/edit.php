<div class="toolbar">
    <h1><?= icon('package') ?> Modifier la livraison</h1>
</div>
<div class="card">
    <?php View::partial('livraisons/_form', [
        'livraison' => $livraison, 'pieces' => $pieces, 'statuts' => $statuts, 'action' => '/livraisons/' . $livraison['id'],
    ]); ?>
</div>
