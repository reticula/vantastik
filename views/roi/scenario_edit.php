<div class="toolbar">
    <h1><?= icon('trending-up') ?> <?= __h('Modifier le scénario') ?></h1>
</div>
<div class="card">
    <?php View::partial('roi/_scenario_form', ['scenario' => $scenario, 'action' => '/roi/scenarios/' . $scenario['id']]); ?>
</div>
