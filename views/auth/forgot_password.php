<?php
/** @var bool $sent */
$sent = $sent ?? false;
?>
<div class="login-wrap">
    <div class="card login-card">
        <h1 class="login-brand"><?= app_logo('vertical') ?></h1>
        <?php if ($sent): ?>
            <div class="login-inline-message login-inline-success">
                <?= icon('check-circle') ?>
                <p><?= __h('Si cette adresse correspond à un compte, un email de réinitialisation vient d\'être envoyé.') ?></p>
            </div>
        <?php else: ?>
            <p class="text-muted mt-0"><?= __h('Saisissez votre adresse email : si elle correspond à un compte, un lien de réinitialisation vous sera envoyé.') ?></p>
            <form method="post" action="/mot-de-passe-oublie" class="form-grid">
                <?= Csrf::field() ?>
                <div class="field">
                    <label for="email"><?= __h('Email') ?></label>
                    <input type="text" inputmode="email" id="email" name="email" autofocus
                           pattern="[^\s@]+@[^\s@]+\.[^\s@]+" title="<?= __h('Adresse email au format aa@bbb.cc') ?>">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" style="width:100%"><?= __h('Envoyer le lien de réinitialisation') ?></button>
                </div>
            </form>
        <?php endif; ?>
        <p class="text-muted" style="text-align:center;margin-top:1rem">
            <a href="/login">&larr; <?= __h('Retour à la connexion') ?></a>
        </p>
    </div>
</div>
