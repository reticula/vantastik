<?php
/** @var string $token */
?>
<div class="login-wrap">
    <div class="card login-card">
        <h1 class="login-brand"><?= app_logo('vertical') ?></h1>
        <p class="text-muted mt-0"><?= __h('Choisissez votre nouveau mot de passe.') ?></p>
        <form method="post" action="/reinitialiser-mot-de-passe" class="form-grid">
            <?= Csrf::field() ?>
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <div class="field">
                <label for="nouveau_mot_de_passe"><?= __h('Nouveau mot de passe') ?></label>
                <div class="password-field">
                    <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required minlength="8" autofocus autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="field">
                <label for="confirmation_mot_de_passe"><?= __h('Confirmer le nouveau mot de passe') ?></label>
                <div class="password-field">
                    <input type="password" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" style="width:100%"><?= __h('Changer le mot de passe') ?></button>
            </div>
        </form>
    </div>
</div>
