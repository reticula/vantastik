<div class="login-wrap">
    <div class="card login-card">
        <h1 class="login-brand"><?= app_logo('vertical') ?></h1>
        <form method="post" action="/login" class="form-grid">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="email"><?= __h('Email') ?></label>
                <input type="text" inputmode="email" id="email" name="email" autofocus
                       pattern="[^\s@]+@[^\s@]+\.[^\s@]+" title="<?= __h('Adresse email au format aa@bbb.cc') ?>"
                       value="<?= h($old['email'] ?? '') ?>">
            </div>
            <div class="field">
                <div class="field-label-row">
                    <label for="password"><?= __h('Mot de passe') ?></label>
                    <a href="/mot-de-passe-oublie" class="field-hint"><?= __h('Mot de passe oublié ?') ?></a>
                </div>
                <div class="password-field">
                    <input type="password" id="password" name="password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="field field-checkbox">
                <label for="remember">
                    <input type="checkbox" id="remember" name="remember">
                    <?= __h('Se souvenir de moi sur cet ordinateur') ?>
                </label>
                <span class="field-hint"><?= __h('À réserver aux ordinateurs de confiance : reste connecté jusqu\'à 30 jours sans nouvelle visite.') ?></span>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" style="width:100%"><?= __h('Se connecter') ?></button>
            </div>
        </form>
    </div>
</div>
