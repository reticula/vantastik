<div class="toolbar">
    <h1><?= icon('layers') ?> <?= __h('Modifier la phase') ?></h1>
</div>
<div class="card">
    <?php View::partial('phases/_form', [
        'phase' => $phase, 'statuts' => $statuts, 'action' => '/phases/' . $phase['id'],
        'datesCalculees' => $datesCalculees,
    ]); ?>
</div>
