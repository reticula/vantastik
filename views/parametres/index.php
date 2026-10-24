<div class="toolbar">
    <h1><?= icon('settings') ?> Paramètres</h1>
</div>

<div class="tabs settings-tabs">
    <a href="#categories" data-tab="categories">Catégories</a>
    <a href="#listes" data-tab="listes">Listes de valeurs</a>
    <a href="#personnalisation" data-tab="personnalisation">Personnalisation</a>
    <a href="#maj" data-tab="maj">Mise à jour<?= $updateInfo ? ' <span class="tab-badge"></span>' : '' ?></a>
    <a href="#donnees" data-tab="donnees">Données d'exemple</a>
    <a href="#securite" data-tab="securite">Sécurité</a>
</div>

<div data-tab-panel="categories">
    <div class="card">
        <h3 class="mt-0">Postes / catégories budgétaires</h3>
        <p class="text-muted">Utilisées à la fois par « Pièces & coûts » et pour classer les tâches dans la vue liste. Communes à tous les véhicules.</p>

        <div class="table-scroll">
        <table>
            <thead><tr><th class="drag-col"></th><th class="couleur-col">Couleur</th><th>Nom</th><th>Notes</th><th class="num">Pièces liées</th><th></th></tr></thead>
            <tbody data-reorder-url="/parametres/categories/reordonner">
            <?php foreach ($categories as $c): $fid = 'cat-' . $c['id']; ?>
                <tr data-id="<?= $c['id'] ?>">
                    <td class="drag-handle" title="Glisser pour réordonner"><?= icon('grip-vertical') ?></td>
                    <td class="couleur-col"><input type="color" name="couleur" form="<?= $fid ?>" value="<?= h(couleur_hex_valide($c['couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE) ?>" aria-label="Couleur de « <?= h($c['nom']) ?> »"></td>
                    <td><input type="text" name="nom" form="<?= $fid ?>" value="<?= h($c['nom']) ?>"></td>
                    <td><input type="text" name="notes" form="<?= $fid ?>" value="<?= h($c['notes'] ?? '') ?>"></td>
                    <td class="num"><?= (int)$c['nb_pieces'] ?></td>
                    <td class="row-actions">
                        <form id="<?= $fid ?>" method="post" action="/parametres/categories/<?= $c['id'] ?>" style="display:contents">
                            <?= Csrf::field() ?>
                        </form>
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="submit" form="<?= $fid ?>" class="kebab-item"><?= icon('save') ?> Enregistrer</button>
                                <form method="post" action="/parametres/categories/<?= $c['id'] ?>/delete" data-confirm="Supprimer la catégorie « <?= h($c['nom']) ?> » ?">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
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
            <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> Ajouter une catégorie</summary>
            <form method="post" action="/parametres/categories" class="form-grid cols-3 ajout-carte-form">
                <?= Csrf::field() ?>
                <div class="field"><label for="new_cat_nom">Nom</label><input type="text" id="new_cat_nom" name="nom" required></div>
                <div class="field"><label for="new_cat_notes">Notes</label><input type="text" id="new_cat_notes" name="notes"></div>
                <div class="field"><label for="new_cat_couleur">Couleur</label><input type="color" id="new_cat_couleur" name="couleur" value="<?= h(categorie_couleur_suivante('', array_filter(array_column($categories, 'couleur')))) ?>"></div>
                <div class="form-actions span-all"><button type="submit" class="btn btn-primary">Ajouter</button></div>
            </form>
        </details>
    </div>
</div>

<div data-tab-panel="listes">
    <div class="cards-grid-2">
    <?php foreach ($listeTypes as $type => $label): ?>
    <div class="card">
        <h3 class="mt-0"><?= h($label) ?></h3>
        <div class="table-scroll">
        <table>
            <thead><tr><th class="drag-col"></th><th>Valeur</th><th>Couleur</th><th></th></tr></thead>
            <tbody data-reorder-url="/parametres/listes/reordonner">
            <?php foreach ($listesParType[$type] as $v): $fid = 'lv-' . $v['id']; ?>
                <tr data-id="<?= $v['id'] ?>">
                    <td class="drag-handle" title="Glisser pour réordonner"><?= icon('grip-vertical') ?></td>
                    <td><input type="text" name="valeur" form="<?= $fid ?>" value="<?= h($v['valeur']) ?>"></td>
                    <td class="couleur-col"><input type="color" name="couleur" form="<?= $fid ?>" value="<?= h($v['couleur']) ?>"></td>
                    <td class="row-actions">
                        <form id="<?= $fid ?>" method="post" action="/parametres/listes/<?= $v['id'] ?>" style="display:contents">
                            <?= Csrf::field() ?>
                        </form>
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="Actions"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
                                <button type="submit" form="<?= $fid ?>" class="kebab-item"><?= icon('save') ?> Enregistrer</button>
                                <form method="post" action="/parametres/listes/<?= $v['id'] ?>/delete" data-confirm="Supprimer « <?= h($v['valeur']) ?> » ?">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="kebab-item kebab-item-danger"><?= icon('trash-2') ?> Supprimer</button>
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
            <summary><span class="ajout-carte-plus" aria-hidden="true"><?= icon('plus') ?></span> Ajouter une valeur</summary>
            <form method="post" action="/parametres/listes" class="form-grid cols-3 ajout-carte-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="type" value="<?= h($type) ?>">
                <div class="field"><label>Valeur</label><input type="text" name="valeur" required></div>
                <div class="field"><label>Couleur</label><input type="color" name="couleur" value="#64748b"></div>
                <div class="form-actions span-all"><button type="submit" class="btn btn-primary">Ajouter</button></div>
            </form>
        </details>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<div data-tab-panel="personnalisation">
    <div class="card">
        <h3 class="mt-0">Couleurs du site</h3>
        <p class="text-muted">S'applique à toute l'application (boutons, liens actifs, fond de page…).</p>
        <form method="post" action="/parametres/personnalisation" class="form-grid">
            <?= Csrf::field() ?>
            <div class="theme-palette-columns">
                <div class="theme-palette-col">
                    <h4 class="mt-0">Palette claire</h4>
                    <div class="theme-palette-body">
                        <div class="theme-palette-fields">
                            <div class="field">
                                <label for="couleur_primaire">Couleur principale <span class="field-hint">(boutons, accents)</span></label>
                                <div class="color-field">
                                    <input type="color" id="couleur_primaire" name="couleur_primaire" value="<?= h($themeColors['primary']) ?>" data-theme-preview="--primary" data-preview-mode="light">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['primary']) ?>" maxlength="7" spellcheck="false" aria-label="Code hexadécimal — couleur principale (claire)">
                                </div>
                            </div>
                            <div class="field">
                                <label for="couleur_fond">Couleur de fond</label>
                                <div class="color-field">
                                    <input type="color" id="couleur_fond" name="couleur_fond" value="<?= h($themeColors['bg']) ?>" data-theme-preview="--bg" data-preview-mode="light">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['bg']) ?>" maxlength="7" spellcheck="false" aria-label="Code hexadécimal — couleur de fond (claire)">
                                </div>
                            </div>
                        </div>
                        <div class="theme-preview-card" data-preview-mode="light">
                            <div class="theme-preview-topbar">
                                <span class="brand"><?= app_logo('horizontal') ?></span>
                            </div>
                            <div class="card mb-0">
                                <div class="theme-preview-row">
                                    <button type="button" class="btn btn-primary">Bouton principal</button>
                                    <button type="button" class="btn">Bouton secondaire</button>
                                    <button type="button" class="btn btn-danger">Bouton danger</button>
                                    <span class="badge" style="--badge-color:#2563eb">Exemple de badge</span>
                                </div>
                                <div class="table-scroll">
                                <table>
                                    <thead><tr><th>Colonne</th><th>Valeur</th></tr></thead>
                                    <tbody>
                                        <tr><td>Ligne 1</td><td>Impaire</td></tr>
                                        <tr><td>Ligne 2</td><td>Paire</td></tr>
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="theme-palette-col">
                    <h4 class="mt-0">Palette sombre</h4>
                    <div class="theme-palette-body">
                        <div class="theme-palette-fields">
                            <div class="field">
                                <label for="couleur_primaire_dark">Couleur principale <span class="field-hint">(boutons, accents)</span></label>
                                <div class="color-field">
                                    <input type="color" id="couleur_primaire_dark" name="couleur_primaire_dark" value="<?= h($themeColors['dark_primary']) ?>" data-theme-preview="--primary" data-preview-mode="dark">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['dark_primary']) ?>" maxlength="7" spellcheck="false" aria-label="Code hexadécimal — couleur principale (sombre)">
                                </div>
                            </div>
                            <div class="field">
                                <label for="couleur_fond_dark">Couleur de fond</label>
                                <div class="color-field">
                                    <input type="color" id="couleur_fond_dark" name="couleur_fond_dark" value="<?= h($themeColors['dark_bg']) ?>" data-theme-preview="--bg" data-preview-mode="dark">
                                    <input type="text" class="color-hex-input" value="<?= h($themeColors['dark_bg']) ?>" maxlength="7" spellcheck="false" aria-label="Code hexadécimal — couleur de fond (sombre)">
                                </div>
                            </div>
                        </div>
                        <div class="theme-preview-card" data-preview-mode="dark">
                            <div class="theme-preview-topbar">
                                <span class="brand"><?= app_logo('horizontal') ?></span>
                            </div>
                            <div class="card mb-0">
                                <div class="theme-preview-row">
                                    <button type="button" class="btn btn-primary">Bouton principal</button>
                                    <button type="button" class="btn">Bouton secondaire</button>
                                    <button type="button" class="btn btn-danger">Bouton danger</button>
                                    <span class="badge" style="--badge-color:#2563eb">Exemple de badge</span>
                                </div>
                                <div class="table-scroll">
                                <table>
                                    <thead><tr><th>Colonne</th><th>Valeur</th></tr></thead>
                                    <tbody>
                                        <tr><td>Ligne 1</td><td>Impaire</td></tr>
                                        <tr><td>Ligne 2</td><td>Paire</td></tr>
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <p class="field-hint">Aperçu en direct de chaque palette — rien n'est enregistré tant que vous n'avez pas cliqué sur « Enregistrer ». Passez la souris sur le bouton principal pour voir sa couleur sombre, et le fond des lignes de tableau : tous deux sont dérivés automatiquement des couleurs principale et de fond.</p>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <button type="submit" formaction="/parametres/personnalisation/reinitialiser" class="btn">Réinitialiser les couleurs par défaut</button>
            </div>
        </form>
    </div>
</div>

<div data-tab-panel="maj">
    <div class="card">
        <h3 class="mt-0">Mise à jour de l'application</h3>
        <p class="text-muted">Version installée : <strong>v<?= h(APP_VERSION) ?></strong></p>

        <?php if ($updateInfo): ?>
            <div class="update-banner">
                <?= icon('arrow-up-circle') ?>
                <div>
                    <strong>Mise à jour disponible : v<?= h($updateInfo['version']) ?></strong>
                    <p class="mb-0">Archive détectée à la racine du site : <code><?= h($updateInfo['filename']) ?></code></p>
                    <?php if ($updateInfo['changelog']): ?>
                        <div class="update-banner-changelog"><?= changelog_html($updateInfo['changelog']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <p class="text-muted">
                Cette opération remplace les fichiers de l'application et applique les éventuels ajustements
                de structure de base de données. Les mises à jour sont conçues pour ne jamais supprimer ni
                modifier vos données existantes (véhicules, tâches, pièces, livraisons, photos…) — mais en cas
                d'incompatibilité imprévue avec une version très différente, une sauvegarde de votre base de
                données avant mise à jour reste recommandée par précaution. Seules les données d'exemple
                (« Bertha »), si elles sont chargées, sont régénérées automatiquement pour rester à jour.
            </p>
            <form method="post" action="/parametres/maj/appliquer"
                  data-confirm="Lancer la mise à jour vers la v<?= h($updateInfo['version']) ?> ? L'application sera brièvement indisponible pendant l'opération.">
                <?= Csrf::field() ?>
                <button type="submit" class="btn btn-primary"><?= icon('arrow-up-circle') ?> Mettre à jour vers la v<?= h($updateInfo['version']) ?></button>
            </form>
        <?php else: ?>
            <p class="text-muted">
                Aucune archive de mise à jour valide n'a été détectée à la racine du site.
                Dépose ici le fichier .zip fourni pour la nouvelle version.
            </p>
            <form method="post" action="/parametres/maj/uploader" enctype="multipart/form-data" class="form-grid cols-2">
                <?= Csrf::field() ?>
                <div class="field span-2">
                    <label for="maj_zip">Archive de mise à jour (.zip)</label>
                    <input type="file" id="maj_zip" name="zip" accept=".zip,application/zip" required>
                </div>
                <div class="form-actions span-2">
                    <button type="submit" class="btn btn-primary"><?= icon('upload') ?> Envoyer</button>
                </div>
            </form>

            <h3>Journal des modifications</h3>
            <?= changelog_html($changelog) ?>
        <?php endif; ?>
    </div>
</div>

<div data-tab-panel="donnees">
    <div class="card">
        <h3 class="mt-0">Van d'exemple</h3>
        <p class="text-muted">
            Un van d'exemple « Bertha » peut être chargé pour découvrir l'application. Il reste
            totalement séparé de vos propres véhicules.
        </p>
        <p class="text-muted">
            <?php if ($demoDataExists): ?>
                Actuellement chargé : <?= (int)$demoDataCounts['phases'] ?> phase(s),
                <?= (int)$demoDataCounts['tasks'] ?> tâche(s), <?= (int)$demoDataCounts['pieces'] ?> pièce(s),
                <?= (int)$demoDataCounts['livraisons'] ?> livraison(s), <?= (int)($demoDataCounts['photos'] ?? 0) ?> photo(s),
                <?= (int)($demoDataCounts['signets'] ?? 0) ?> signet(s).
            <?php else: ?>
                Le van d'exemple n'est pas chargé actuellement.
            <?php endif; ?>
        </p>
        <div class="form-actions">
            <?php if (!$demoDataExists): ?>
                <form method="post" action="/parametres/demo/charger">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="retour" value="/parametres">
                    <button type="submit" class="btn btn-primary">Charger le van d'exemple</button>
                </form>
            <?php else: ?>
                <form method="post" action="/parametres/demo/supprimer"
                      data-confirm="Supprimer le van d'exemple et tout son chantier ? Cette action est irréversible.">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="retour" value="/parametres">
                    <button type="submit" class="btn btn-danger">Supprimer le van d'exemple</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div data-tab-panel="securite">
    <div class="cards-grid-2">
    <div class="card">
        <h3 class="mt-0">Adresse email</h3>
        <p class="text-muted">Compte de connexion actuel : <strong><?= h($adminEmail) ?></strong></p>
        <form method="post" action="/parametres/email" class="form-grid cols-2">
            <?= Csrf::field() ?>
            <div class="field span-2">
                <label for="nouvel_email">Nouvelle adresse email</label>
                <input type="email" id="nouvel_email" name="nouvel_email" required value="<?= h($adminEmail) ?>">
            </div>
            <div class="field span-2">
                <label for="mot_de_passe_actuel_email">Mot de passe (pour confirmer)</label>
                <div class="password-field">
                    <input type="password" id="mot_de_passe_actuel_email" name="mot_de_passe_actuel_email" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="Afficher le mot de passe"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary">Changer l'email</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3 class="mt-0">Mot de passe</h3>
        <form method="post" action="/parametres/mot-de-passe" class="form-grid cols-2">
            <?= Csrf::field() ?>
            <div class="field span-2">
                <label for="mot_de_passe_actuel">Mot de passe actuel</label>
                <div class="password-field">
                    <input type="password" id="mot_de_passe_actuel" name="mot_de_passe_actuel" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="Afficher le mot de passe"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="field">
                <label for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                <div class="password-field">
                    <input type="password" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="Afficher le mot de passe"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="field">
                <label for="confirmation_mot_de_passe">Confirmer le nouveau mot de passe</label>
                <div class="password-field">
                    <input type="password" id="confirmation_mot_de_passe" name="confirmation_mot_de_passe" required minlength="8" autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle aria-pressed="false" title="Afficher le mot de passe"><?= icon('eye', 'icon-eye') ?><?= icon('eye-off', 'icon-eye-off') ?></button>
                </div>
            </div>
            <div class="form-actions span-2">
                <button type="submit" class="btn btn-primary">Changer le mot de passe</button>
            </div>
        </form>
    </div>
    </div>
</div>
