<div class="toolbar">
    <h1><?= icon('settings') ?> <?= __h('Paramètres') ?></h1>
</div>

<div class="tabs settings-tabs">
    <a href="#personnalisation" data-tab="personnalisation"><?= __h('Personnalisation') ?></a>
    <a href="#categories" data-tab="categories"><?= __h('Catégories et listes') ?></a>
    <a href="#securite" data-tab="securite"><?= h(_x('Sécurité', 'onglet des paramètres')) ?></a>
    <a href="#donnees" data-tab="donnees"><?= __h('Données d\'exemple') ?></a>
    <a href="#maj" data-tab="maj"><?= __h('Mise à jour') ?><?= $updateInfo ? ' <span class="tab-badge"></span>' : '' ?></a>
</div>

<div data-tab-panel="categories">
  <div class="parametres-cols">
    <div class="card parametres-cats">
        <h3 class="mt-0"><?= __h('Postes / catégories budgétaires') ?></h3>
        <p class="text-muted"><?= __h('Utilisées à la fois par « Pièces & coûts » et pour classer les tâches dans la vue liste. Communes à tous les véhicules.') ?></p>

        <div class="table-scroll">
        <table>
            <thead><tr><th class="drag-col"></th><th><?= __h('Nom') ?></th><th class="couleur-col"><?= __h('Couleur') ?></th><th class="num"><?= __h('Pièces liées') ?></th><th></th></tr></thead>
            <tbody data-reorder-url="/parametres/categories/reordonner">
            <?php foreach ($categories as $c): $fid = 'cat-' . $c['id']; ?>
                <tr data-id="<?= $c['id'] ?>">
                    <td class="drag-handle" title="<?= __h('Glisser pour réordonner') ?>"><?= icon('grip-vertical') ?></td>
                    <?php $couleurCat = couleur_hex_valide($c['couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE; ?>
                    <td><input type="text" name="nom" form="<?= $fid ?>" value="<?= h($c['nom']) ?>"></td>
                    <td class="couleur-col"><div class="color-field">
                        <input type="color" name="couleur" form="<?= $fid ?>" value="<?= h($couleurCat) ?>" aria-label="<?= h(__f('Couleur de « %s »', $c['nom'])) ?>">
                        <input type="text" class="color-hex-input" value="<?= h($couleurCat) ?>" maxlength="7" spellcheck="false" aria-label="<?= h(__f('Code hexadécimal — couleur de « %s »', $c['nom'])) ?>">
                    </div></td>
                    <td class="num"><?= (int)$c['nb_pieces'] ?></td>
                    <td class="row-actions">
                        <form id="<?= $fid ?>" method="post" action="/parametres/categories/<?= $c['id'] ?>" style="display:contents">
                            <?= Csrf::field() ?>
                        </form>
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="submit" form="<?= $fid ?>" class="kebab-item"><?= icon('save') ?> <?= __h('Enregistrer') ?></button>
                                <form method="post" action="/parametres/categories/<?= $c['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer la catégorie « %s » ?', $c['nom'])) ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <details class="card ajout-carte" style="margin-top:1rem">
            <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> <?= __h('Ajouter une catégorie') ?></summary>
            <form method="post" action="/parametres/categories" class="form-grid cols-2 ajout-carte-form">
                <?= Csrf::field() ?>
                <div class="field"><label for="new_cat_nom"><?= __h('Nom') ?></label><input type="text" id="new_cat_nom" name="nom" required></div>
                <?php $couleurNouvelleCat = categorie_couleur_suivante('', array_filter(array_column($categories, 'couleur'))); ?>
                <div class="field"><label for="new_cat_couleur"><?= __h('Couleur') ?></label><div class="color-field">
                    <input type="color" id="new_cat_couleur" name="couleur" value="<?= h($couleurNouvelleCat) ?>">
                    <input type="text" class="color-hex-input" value="<?= h($couleurNouvelleCat) ?>" maxlength="7" spellcheck="false" aria-label="<?= __h('Code hexadécimal — couleur de la nouvelle catégorie') ?>">
                </div></div>
                <div class="form-actions span-all"><button type="submit" class="btn btn-primary"><?= __h('Ajouter') ?></button></div>
            </form>
        </details>
    </div>

    <div class="parametres-listes">
    <div class="cards-grid-2 listes-grid">
    <?php foreach ($listeTypes as $type => $label): ?>
    <div class="card">
        <h3 class="mt-0"><?= __h($label) ?></h3>
        <div class="table-scroll">
        <table>
            <thead><tr><th class="drag-col"></th><th><?= __h('Valeur') ?></th><th><?= __h('Couleur') ?></th><th></th></tr></thead>
            <tbody data-reorder-url="/parametres/listes/reordonner">
            <?php foreach ($listesParType[$type] as $v): $fid = 'lv-' . $v['id']; ?>
                <tr data-id="<?= $v['id'] ?>">
                    <td class="drag-handle" title="<?= __h('Glisser pour réordonner') ?>"><?= icon('grip-vertical') ?></td>
                    <td><input type="text" name="valeur" form="<?= $fid ?>" value="<?= h($v['valeur']) ?>"></td>
                    <td class="couleur-col"><div class="color-field">
                        <input type="color" name="couleur" form="<?= $fid ?>" value="<?= h($v['couleur']) ?>" aria-label="<?= h(__f('Couleur de « %s »', $v['valeur'])) ?>">
                        <input type="text" class="color-hex-input" value="<?= h($v['couleur']) ?>" maxlength="7" spellcheck="false" aria-label="<?= h(__f('Code hexadécimal — couleur de « %s »', $v['valeur'])) ?>">
                    </div></td>
                    <td class="row-actions">
                        <form id="<?= $fid ?>" method="post" action="/parametres/listes/<?= $v['id'] ?>" style="display:contents">
                            <?= Csrf::field() ?>
                        </form>
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="submit" form="<?= $fid ?>" class="kebab-item"><?= icon('save') ?> <?= __h('Enregistrer') ?></button>
                                <form method="post" action="/parametres/listes/<?= $v['id'] ?>/delete" data-confirm="<?= h(__f('Supprimer « %s » ?', $v['valeur'])) ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> <?= __h('Supprimer') ?></button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <details class="card ajout-carte" style="margin-top:1rem">
            <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> <?= __h('Ajouter une valeur') ?></summary>
            <form method="post" action="/parametres/listes" class="form-grid cols-3 ajout-carte-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="type" value="<?= h($type) ?>">
                <div class="field"><label><?= __h('Valeur') ?></label><input type="text" name="valeur" required></div>
                <div class="field"><label><?= __h('Couleur') ?></label><div class="color-field">
                    <input type="color" name="couleur" value="#64748b" aria-label="<?= __h('Couleur de la nouvelle valeur') ?>">
                    <input type="text" class="color-hex-input" value="#64748b" maxlength="7" spellcheck="false" aria-label="<?= __h('Code hexadécimal — couleur de la nouvelle valeur') ?>">
                </div></div>
                <div class="form-actions span-all"><button type="submit" class="btn btn-primary"><?= __h('Ajouter') ?></button></div>
            </form>
        </details>
    </div>
    <?php endforeach; ?>
    </div>
    </div>
  </div>
</div>

<div data-tab-panel="personnalisation">
    <div class="card">
        <h3 class="mt-0"><?= __h('Langue et formats') ?></h3>
        <p class="text-muted"><?= __h('S\'applique à toute l\'application. Les données restent enregistrées en unités métriques : seuls l\'affichage et la saisie changent.') ?></p>
        <form method="post" action="/parametres/regional" class="form-grid cols-2 regional-grid" data-regional-form>
            <?= Csrf::field() ?>
            <?php
            $flags = [
                'fr' => '<svg class="lang-flag" viewBox="0 0 30 20" aria-hidden="true"><rect width="10" height="20" fill="#0055a4"/><rect x="10" width="10" height="20" fill="#fff"/><rect x="20" width="10" height="20" fill="#ef4135"/></svg>',
                'en' => '<svg class="lang-flag" viewBox="0 0 60 40" aria-hidden="true"><rect width="60" height="40" fill="#012169"/><path d="M0 0l60 40M60 0L0 40" stroke="#fff" stroke-width="8"/><path d="M0 0l60 40M60 0L0 40" stroke="#c8102e" stroke-width="3"/><path d="M30 0v40M0 20h60" stroke="#fff" stroke-width="13"/><path d="M30 0v40M0 20h60" stroke="#c8102e" stroke-width="8"/></svg>',
            ];
            ?>
            <div class="field">
                <span class="field-label" id="regional_langue_label"><?= __h('Langue') ?></span>
                <div class="lang-radios" role="radiogroup" aria-labelledby="regional_langue_label">
                    <?php foreach (I18n::LANGS as $code => $nomLangue): ?>
                        <label class="lang-radio">
                            <input type="radio" name="langue" value="<?= h($code) ?>" <?= I18n::lang() === $code ? 'checked' : '' ?>>
                            <?= $flags[$code] ?? '' ?>
                            <span><?= h($nomLangue) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php
            $dateOpts = [
                'dmy' => __('jj/mm/aaaa'),
                'mdy' => __('mm/jj/aaaa'),
                'ymd' => __('aaaa-mm-jj'),
                'dmy-dot' => __('jj.mm.aaaa'),
            ];
            $groupes = [
                ['unites', __('Unités de mesure'), I18n::units(), [
                    'metric' => __('Métrique (kg, km, m, L, °C)'),
                    'imperial' => __('Impérial / US (lb, mi, ft, gal, °F)'),
                ]],
                ['heure', __('Format de l\'heure'), I18n::timeFormat(), [
                    '24h' => __f('24 heures (%s)', '14:30'),
                    '12h' => __f('12 heures (%s)', '2:30 PM'),
                ]],
                ['date', __('Format de date'), I18n::dateFormat(), $dateOpts],
            ];
            foreach ($groupes as [$name, $titre, $actuel, $options]): ?>
            <div class="field">
                <span class="field-label" id="regional_<?= $name ?>_label"><?= h($titre) ?></span>
                <div class="lang-radios" role="radiogroup" aria-labelledby="regional_<?= $name ?>_label">
                    <?php foreach ($options as $code => $libelle): ?>
                        <label class="lang-radio">
                            <input type="radio" name="<?= $name ?>" value="<?= h($code) ?>" <?= (string)$actuel === (string)$code ? 'checked' : '' ?>>
                            <span><?= h($libelle) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="form-actions span-all">
                <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3 class="mt-0"><?= __h('Couleurs du site') ?></h3>
        <p class="text-muted"><?= __h('S\'applique à toute l\'application (boutons, liens actifs, fond de page…).') ?></p>
        <form method="post" action="/parametres/personnalisation" class="form-grid">
            <?= Csrf::field() ?>
            <div class="theme-palette-columns">
                <div class="theme-palette-col">
                    <h4 class="mt-0"><?= __h('Palette claire') ?></h4>
                    <div class="theme-palette-body">
                        <div class="theme-palette-fields">
                            <div class="field">
                                <label for="couleur_primaire"><?= __('Couleur principale <span class="field-hint">(boutons, accents)</span>') ?></label>
                                <div class="color-field">
                                    <input type="color" id="couleur_primaire" name="couleur_primaire" value="<?= h($themeColors['primary']) ?>" data-theme-preview="--primary" data-preview-mode="light">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['primary']) ?>" maxlength="7" spellcheck="false" aria-label="<?= __h('Code hexadécimal — couleur principale (claire)') ?>">
                                </div>
                            </div>
                            <div class="field">
                                <label for="couleur_fond"><?= __h('Couleur de fond') ?></label>
                                <div class="color-field">
                                    <input type="color" id="couleur_fond" name="couleur_fond" value="<?= h($themeColors['bg']) ?>" data-theme-preview="--bg" data-preview-mode="light">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['bg']) ?>" maxlength="7" spellcheck="false" aria-label="<?= __h('Code hexadécimal — couleur de fond (claire)') ?>">
                                </div>
                            </div>
                        </div>
                        <div class="theme-preview-card" data-preview-mode="light">
                            <div class="theme-preview-topbar">
                                <span class="brand"><?= app_logo('horizontal') ?></span>
                            </div>
                            <div class="card mb-0">
                                <div class="theme-preview-row">
                                    <button type="button" class="btn btn-primary"><?= __h('Bouton principal') ?></button>
                                    <button type="button" class="btn"><?= __h('Bouton secondaire') ?></button>
                                    <button type="button" class="btn btn-danger"><?= __h('Bouton danger') ?></button>
                                    <span class="badge" style="--badge-color:#2563eb"><?= __h('Exemple de badge') ?></span>
                                </div>
                                <div class="table-scroll">
                                <table>
                                    <thead><tr><th><?= __h('Colonne') ?></th><th><?= __h('Valeur') ?></th></tr></thead>
                                    <tbody>
                                        <tr><td><?= __h('Ligne 1') ?></td><td><?= __h('Impaire') ?></td></tr>
                                        <tr><td><?= __h('Ligne 2') ?></td><td><?= __h('Paire') ?></td></tr>
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="theme-palette-col">
                    <h4 class="mt-0"><?= __h('Palette sombre') ?></h4>
                    <div class="theme-palette-body">
                        <div class="theme-palette-fields">
                            <div class="field">
                                <label for="couleur_primaire_dark"><?= __('Couleur principale <span class="field-hint">(boutons, accents)</span>') ?></label>
                                <div class="color-field">
                                    <input type="color" id="couleur_primaire_dark" name="couleur_primaire_dark" value="<?= h($themeColors['dark_primary']) ?>" data-theme-preview="--primary" data-preview-mode="dark">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['dark_primary']) ?>" maxlength="7" spellcheck="false" aria-label="<?= __h('Code hexadécimal — couleur principale (sombre)') ?>">
                                </div>
                            </div>
                            <div class="field">
                                <label for="couleur_fond_dark"><?= __h('Couleur de fond') ?></label>
                                <div class="color-field">
                                    <input type="color" id="couleur_fond_dark" name="couleur_fond_dark" value="<?= h($themeColors['dark_bg']) ?>" data-theme-preview="--bg" data-preview-mode="dark">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['dark_bg']) ?>" maxlength="7" spellcheck="false" aria-label="<?= __h('Code hexadécimal — couleur de fond (sombre)') ?>">
                                </div>
                            </div>
                        </div>
                        <div class="theme-preview-card" data-preview-mode="dark">
                            <div class="theme-preview-topbar">
                                <span class="brand"><?= app_logo('horizontal') ?></span>
                            </div>
                            <div class="card mb-0">
                                <div class="theme-preview-row">
                                    <button type="button" class="btn btn-primary"><?= __h('Bouton principal') ?></button>
                                    <button type="button" class="btn"><?= __h('Bouton secondaire') ?></button>
                                    <button type="button" class="btn btn-danger"><?= __h('Bouton danger') ?></button>
                                    <span class="badge" style="--badge-color:#2563eb"><?= __h('Exemple de badge') ?></span>
                                </div>
                                <div class="table-scroll">
                                <table>
                                    <thead><tr><th><?= __h('Colonne') ?></th><th><?= __h('Valeur') ?></th></tr></thead>
                                    <tbody>
                                        <tr><td><?= __h('Ligne 1') ?></td><td><?= __h('Impaire') ?></td></tr>
                                        <tr><td><?= __h('Ligne 2') ?></td><td><?= __h('Paire') ?></td></tr>
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <p class="field-hint"><?= __h('Aperçu en direct de chaque palette — rien n\'est enregistré tant que vous n\'avez pas cliqué sur « Enregistrer ». Passez la souris sur le bouton principal pour voir sa couleur sombre, et le fond des lignes de tableau : tous deux sont dérivés automatiquement des couleurs principale et de fond.') ?></p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
                <button type="submit" formaction="/parametres/personnalisation/reinitialiser" class="btn"><?= __h('Réinitialiser les couleurs par défaut') ?></button>
            </div>
        </form>
    </div>
</div>

<div data-tab-panel="maj">
    <div class="card">
        <h3 class="mt-0"><?= __h('Mise à jour de l\'application') ?></h3>
        <p class="text-muted"><?= __f('Version installée : <strong>v%s</strong>', h(APP_VERSION)) ?></p>

        <?php if ($updateInfo): ?>
            <div class="update-banner">
                <?= icon('arrow-up-circle') ?>
                <div>
                    <strong><?= h(__f('Mise à jour disponible : v%s', $updateInfo['version'])) ?></strong>
                    <p class="mb-0"><?= __f('Archive détectée à la racine du site : <code>%s</code>', h($updateInfo['filename'])) ?></p>
                    <?php if ($updateInfo['changelog']): ?>
                        <div class="update-banner-changelog"><?= changelog_html($updateInfo['changelog']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <p class="text-muted">
                <?= __h('Cette opération remplace les fichiers de l\'application et applique les éventuels ajustements de structure de base de données. Les mises à jour sont conçues pour ne jamais supprimer ni modifier vos données existantes (véhicules, tâches, pièces, livraisons, photos…) — mais en cas d\'incompatibilité imprévue avec une version très différente, une sauvegarde de votre base de données avant mise à jour reste recommandée par précaution. Seules les données d\'exemple (« Bertha »), si elles sont chargées, sont régénérées automatiquement pour rester à jour.') ?>
            </p>
            <form method="post" action="/parametres/maj/appliquer"
                  data-confirm="<?= h(__f('Lancer la mise à jour vers la v%s ? L\'application sera brièvement indisponible pendant l\'opération.', $updateInfo['version'])) ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-primary"><?= icon('arrow-up-circle') ?> <?= h(__f('Mettre à jour vers la v%s', $updateInfo['version'])) ?></button>
            </form>
        <?php else: ?>
            <p class="text-muted">
                <?= __h('Aucune archive de mise à jour valide n\'a été détectée à la racine du site.') ?>
                <?= __h('Dépose ici le fichier .zip fourni pour la nouvelle version.') ?>
            </p>
            <form method="post" action="/parametres/maj/uploader" enctype="multipart/form-data" class="form-grid cols-2">
                <?= Csrf::field() ?>
                <div class="field span-2">
                    <label for="maj_zip"><?= __h('Archive de mise à jour (.zip)') ?></label>
                    <input type="file" id="maj_zip" name="zip" accept=".zip,application/zip" required>
                </div>
                <div class="form-actions span-2">
                    <button type="submit" class="btn btn-primary"><?= icon('upload') ?> <?= __h('Envoyer') ?></button>
                </div>
            </form>

            <h3><?= __h('Journal des modifications') ?></h3>
            <?= changelog_html($changelog) ?>
        <?php endif; ?>
    </div>
</div>

<div data-tab-panel="donnees">
    <div class="card">
        <h3 class="mt-0"><?= __h('Van d\'exemple') ?></h3>
        <p class="text-muted">
            <?= __h('Un van d\'exemple « Bertha » peut être chargé pour découvrir l\'application. Il reste totalement séparé de vos propres véhicules.') ?>
        </p>
        <p class="text-muted">
            <?php if ($demoDataExists): ?>
                <?= h(__f('Actuellement chargé : %1$s, %2$s, %3$s, %4$s, %5$s, %6$s.',
                    _nf('%d phase', '%d phases', (int)$demoDataCounts['phases']),
                    _nf('%d tâche', '%d tâches', (int)$demoDataCounts['tasks']),
                    _nf('%d pièce', '%d pièces', (int)$demoDataCounts['pieces']),
                    _nf('%d livraison', '%d livraisons', (int)$demoDataCounts['livraisons']),
                    _nf('%d photo', '%d photos', (int)($demoDataCounts['photos'] ?? 0)),
                    _nf('%d signet', '%d signets', (int)($demoDataCounts['signets'] ?? 0)))) ?>
            <?php else: ?>
                <?= __h('Le van d\'exemple n\'est pas chargé actuellement.') ?>
            <?php endif; ?>
        </p>
        <div class="form-actions">
            <?php if (!$demoDataExists): ?>
                <form method="post" action="/parametres/demo/charger">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="retour" value="/parametres">
                    <button type="submit" class="btn btn-primary"><?= __h('Charger le van d\'exemple') ?></button>
                </form>
            <?php else: ?>
                <form method="post" action="/parametres/demo/supprimer"
                      data-confirm="<?= __h('Supprimer le van d\'exemple et tout son chantier ? Cette action est irréversible.') ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="retour" value="/parametres">
                    <button type="submit" class="btn btn-danger"><?= __h('Supprimer le van d\'exemple') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div data-tab-panel="securite">
    <div class="cards-grid-2">
    <div class="card">
        <h3 class="mt-0"><?= __h('Changez votre adresse e-mail') ?></h3>
        <p class="text-muted"><?= __f('Compte de connexion actuel : <strong>%s</strong>', h($adminEmail)) ?></p>
        <?php $emailEnAttente = $_SESSION['email_change'] ?? null; if ($emailEnAttente && $emailEnAttente['expires'] < time()) { $emailEnAttente = null; } ?>
        <?php if ($emailEnAttente): ?>
        <form method="post" action="/parametres/email/confirmer" class="form-grid cols-2">
            <?= Csrf::field() ?>
            <p class="text-muted span-2"><?= __f('Un code à 6 chiffres a été envoyé à <strong>%s</strong> (valable 15 minutes). Saisissez-le pour valider le changement.', h($emailEnAttente['email'])) ?></p>
            <div class="field span-2">
                <label for="code_email"><?= __h('Code de validation') ?></label>
                <input type="text" id="code_email" name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus>
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary"><?= __h('Valider le changement') ?></button>
                <button type="submit" class="btn" formaction="/parametres/email/annuler" formnovalidate><?= __h('Annuler') ?></button>
            </div>
        </form>
        <?php else: ?>
        <?php if (!Mailer::isAvailable()): ?>
        <p class="field-hint"><?= __h('Aucun serveur d\'e-mails n\'est disponible : le changement d\'adresse est appliqué directement, sans code de validation.') ?></p>
        <?php endif; ?>
        <form method="post" action="/parametres/email" class="form-grid cols-2">
            <?= Csrf::field() ?>
            <div class="field span-2">
                <label for="nouvel_email"><?= __h('Nouvelle adresse e-mail') ?></label>
                <input type="email" id="nouvel_email" name="nouvel_email" required value="<?= h($adminEmail) ?>">
            </div>
            <div class="field span-2">
                <label for="mot_de_passe_actuel_email"><?= __h('Mot de passe (pour confirmer)') ?></label>
                <div class="password-field">
                    <input type="password" id="mot_de_passe_actuel_email" name="mot_de_passe_actuel_email" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary"><?= __h('Changer l\'e-mail') ?></button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3 class="mt-0"><?= __h('Changez votre mot de passe') ?></h3>
        <form method="post" action="/parametres/mot-de-passe" class="form-grid cols-2">
            <?= Csrf::field() ?>
            <div class="field span-2">
                <label for="mot_de_passe_actuel"><?= __h('Mot de passe actuel') ?></label>
                <div class="password-field">
                    <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="field">
                <label for="nouveau_mot_de_passe"><?= __h('Nouveau mot de passe') ?></label>
                <div class="password-field">
                    <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
                <?= password_strength_block('nouveau_mot_de_passe') ?>
            </div>
            <div class="field">
                <label for="confirmation_mot_de_passe"><?= __h('Confirmer le nouveau mot de passe') ?></label>
                <div class="password-field">
                    <input type="password" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="<?= __h('Afficher le mot de passe') ?>"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary"><?= __h('Changer le mot de passe') ?></button>
            </div>
        </form>
    </div>
    </div>
</div>
