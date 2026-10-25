<div class="toolbar">
    <h1><?= icon('list-checks') ?> <?= __f('Modifier la tâche %s', h($task['numero'])) ?></h1>
</div>
<div class="card">
    <?php View::partial('taches/_form', [
        'task' => $task, 'statuts' => $statuts, 'priorites' => $priorites,
        'phases' => $phases, 'categories' => $categories, 'action' => '/taches/' . $task['id'],
    ]); ?>
</div>
