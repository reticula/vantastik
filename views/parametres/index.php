<div class="toolbar">
    <h1><?= icon('settings') ?> <?= __h('Paramètres') ?></h1>
</div>

<div class="tabs">
    <?php foreach (parametres_onglets() as $ongletId => [$ongletLabel, $ongletIcone]): ?>
    <a href="#<?= h($ongletId) ?>" data-tab="<?= h($ongletId) ?>"><?= icon($ongletIcone) ?> <span class="tab-label"><?= h($ongletLabel) ?></span><?= $ongletId === 'maj' && ($updateInfo || !empty($githubCheck['plus_recent'])) ? ' <span class="tab-badge"></span>' : '' ?></a>
    <?php endforeach; ?>
</div>

<div data-tab-panel="categories">
  <form id="form-listes" method="post" action="/parametres/enregistrer-listes"><?= Csrf::field() ?></form>
  <div class="layout parametres-cols">
    <div class="card parametres-cats">
        <h3 class="mt-0 sec-titre"><span class="sec-titre-icone"><?= icon('tag') ?></span> <?= __h('Postes / catégories budgétaires') ?></h3>
        <p class="text-muted"><?= __h('Utilisées à la fois par « Pièces & coûts » et pour classer les tâches dans la vue liste. Communes à tous les véhicules.') ?></p>

        <div class="table-scroll">
        <table>
            <thead><tr><th class="drag-col"></th><th><?= __h('Nom') ?></th><th class="couleur-col"><?= __h('Couleur') ?></th><th class="num"><?= __h('Pièces liées') ?></th><th></th></tr></thead>
            <tbody data-reorder-url="/parametres/categories/reordonner">
            <?php foreach ($categories as $c): $fid = 'cat-' . $c['id']; ?>
                <tr data-id="<?= $c['id'] ?>">
                    <td class="drag-handle" title="<?= __h('Glisser pour réordonner') ?>"><?= icon('grip-vertical') ?></td>
                    <?php $couleurCat = couleur_hex_valide($c['couleur'] ?? null) ?? CATEGORIE_COULEUR_NEUTRE; ?>
                    <td><input type="text" name="cat[<?= $c['id'] ?>][nom]" form="form-listes" value="<?= h($c['nom']) ?>" required></td>
                    <td class="couleur-col"><div class="color-field">
                        <input type="color" name="cat[<?= $c['id'] ?>][couleur]" form="form-listes" value="<?= h($couleurCat) ?>" aria-label="<?= h(__f('Couleur de « %s »', $c['nom'])) ?>">
                        <input type="text" class="color-hex-input" value="<?= h($couleurCat) ?>" maxlength="7" spellcheck="false" aria-label="<?= h(__f('Code hexadécimal — couleur de « %s »', $c['nom'])) ?>">
                    </div></td>
                    <td class="num"><?= (int)$c['nb_pieces'] ?></td>
                    <td class="row-actions">
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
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

        <details class="card ajout-carte mt-4">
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
        <h3 class="mt-0 sec-titre"><span class="sec-titre-icone"><?= icon(['priorite' => 'list-checks', 'statut_piece' => 'shopping-cart', 'statut_livraison' => 'package'][$type] ?? 'list') ?></span> <?= __h($label) ?></h3>
        <div class="table-scroll">
        <table>
            <thead><tr><th class="drag-col"></th><th><?= __h('Valeur') ?></th><th><?= __h('Couleur') ?></th><th></th></tr></thead>
            <tbody data-reorder-url="/parametres/listes/reordonner">
            <?php foreach ($listesParType[$type] as $v): $fid = 'lv-' . $v['id']; ?>
                <tr data-id="<?= $v['id'] ?>">
                    <td class="drag-handle" title="<?= __h('Glisser pour réordonner') ?>"><?= icon('grip-vertical') ?></td>
                    <td><input type="text" name="liste[<?= $v['id'] ?>][valeur]" form="form-listes" value="<?= h($v['valeur']) ?>" required></td>
                    <td class="couleur-col"><div class="color-field">
                        <input type="color" name="liste[<?= $v['id'] ?>][couleur]" form="form-listes" value="<?= h($v['couleur']) ?>" aria-label="<?= h(__f('Couleur de « %s »', $v['valeur'])) ?>">
                        <input type="text" class="color-hex-input" value="<?= h($v['couleur']) ?>" maxlength="7" spellcheck="false" aria-label="<?= h(__f('Code hexadécimal — couleur de « %s »', $v['valeur'])) ?>">
                    </div></td>
                    <td class="row-actions">
                        <div class="kebab">
                            <button type="button" class="kebab-btn" aria-haspopup="true" aria-expanded="false" title="<?= __h('Actions') ?>"><?= icon('more-vertical') ?></button>
                            <div class="kebab-menu">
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
        <details class="card ajout-carte mt-4">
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
  <div class="parametres-enregistrer">
    <button type="submit" form="form-listes" class="btn btn-primary"><?= icon('save') ?> <?= __h('Enregistrer') ?></button>
  </div>
</div>

<div data-tab-panel="personnalisation" class="perso">
  <div class="perso-bloc perso-langue">
    <div class="card card-cell">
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
    <div class="demo-tuile perso-tuile">
        <h3 class="tile-label"><?= icon('globe') ?> <?= __h('Langue et formats') ?></h3>
        <strong class="stat stat-xl"><?= h(I18n::LANGS[I18n::lang()] ?? '') ?></strong>
        <div class="perso-puces">
            <?php foreach ($groupes as [$nomGroupe, $titreGroupe, $actuelGroupe, $optionsGroupe]): ?>
                <span class="demo-statut"><?= h(preg_replace('/\s*\(.*$/', '', (string)($optionsGroupe[$actuelGroupe] ?? ''))) ?></span>
            <?php endforeach; ?>
        </div>
        <p class="demo-texte"><?= __h('S\'applique à toute l\'application. Les données restent enregistrées en unités métriques : seuls l\'affichage et la saisie changent.') ?></p>
    </div>
  </div>

  <div class="perso-bloc perso-couleurs">
        <form method="post" action="/parametres/personnalisation" class="perso-form">
            <?= Csrf::field() ?>
            <div class="demo-tuile perso-tuile perso-tuile-couleurs">
                <h3 class="tile-label"><?= icon('paint-roller') ?> <?= __h('Couleurs du site') ?></h3>
                <p class="perso-intro"><?= __h('S\'applique à toute l\'application (boutons, liens actifs, fond de page…).') ?></p>
                <p class="demo-texte perso-aide"><?= __h('Aperçu en direct de chaque palette — rien n\'est enregistré tant que vous n\'avez pas cliqué sur « Enregistrer ». Passez la souris sur le bouton principal pour voir sa couleur sombre, et le fond des lignes de tableau : tous deux sont dérivés automatiquement des couleurs principale et de fond.') ?></p>
                <div class="perso-actions">
                    <button type="submit" class="btn btn-primary"><?= __h('Enregistrer') ?></button>
                    <button type="submit" formaction="/parametres/personnalisation/reinitialiser" class="btn"><?= __h('Réinitialiser les couleurs par défaut') ?></button>
                </div>
            </div>
            <div class="theme-palette-columns">
                <div class="theme-palette-col">
                    <h3 class="mt-0 sec-titre"><span class="sec-titre-icone"><?= icon('sun') ?></span> <?= __h('Palette claire') ?></h3>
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
                        <?php $previewMode = 'light'; include __DIR__ . '/_theme_preview.php'; ?>
                    </div>
                </div>

                <div class="theme-palette-col">
                    <h3 class="mt-0 sec-titre"><span class="sec-titre-icone"><?= icon('moon') ?></span> <?= __h('Palette sombre') ?></h3>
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
                        <?php $previewMode = 'dark'; include __DIR__ . '/_theme_preview.php'; ?>
                    </div>
                </div>
            </div>
        </form>
  </div>
</div>

<div data-tab-panel="maj" class="maj">
  <div class="maj-gauche">
    <div class="maj-tuile">
        <div class="maj-bloc">
            <h3 class="tile-label"><?= icon('package') ?> <?= __h('Version installée') ?></h3>
            <strong class="stat stat-xl">v<?= h(APP_VERSION) ?></strong>
        </div>
        <?php if ($updateInfo): ?>
            <div class="maj-bloc maj-bloc-etat">
                <h3 class="tile-label"><?= icon('arrow-up-circle') ?> <?= h(__f('Mise à jour disponible : v%s', $updateInfo['version'])) ?></h3>
                <span class="maj-tuile-sous"><?= __f('Archive détectée à la racine du site : <code>%s</code>', h($updateInfo['filename'])) ?></span>
            </div>
        <?php else: ?>
            <div class="maj-bloc maj-bloc-etat">
                <h3 class="tile-label"><?= icon('check-circle') ?> <?= __h('Aucune mise à jour en attente') ?></h3>
                <span class="maj-tuile-sous"><?= __h('Aucune archive de mise à jour valide n\'a été détectée à la racine du site.') ?></span>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($updateInfo): ?>
        <div class="card card-cell">
            <h3 class="maj-titre sec-titre"><span class="sec-titre-icone"><?= icon('refresh-cw') ?></span> <?= __h('Mise à jour de l\'application') ?></h3>
            <p class="maj-note">
                <?= __h('Cette opération remplace les fichiers de l\'application et applique les éventuels ajustements de structure de base de données. Les mises à jour sont conçues pour ne jamais supprimer ni modifier vos données existantes (véhicules, tâches, pièces, livraisons, photos…) — mais en cas d\'incompatibilité imprévue avec une version très différente, une sauvegarde de votre base de données avant mise à jour reste recommandée par précaution. Seules les données d\'exemple (« Bertha »), si elles sont chargées, sont régénérées automatiquement pour rester à jour.') ?>
            </p>
            <div class="maj-actions-duo">
                <form method="post" action="/parametres/maj/appliquer"
                      data-confirm="<?= h(__f('Lancer la mise à jour vers la v%s ? L\'application sera brièvement indisponible pendant l\'opération.', $updateInfo['version'])) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-primary"><?= icon('arrow-up-circle') ?> <?= h(__f('Mettre à jour vers la v%s', $updateInfo['version'])) ?></button>
                </form>
                <form method="post" action="/parametres/maj/supprimer"
                      data-confirm="<?= h(__f('Supprimer l\'archive de la v%s sans l\'appliquer ?', $updateInfo['version'])) ?>">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-danger"><?= icon('trash-2') ?> <?= __h('Supprimer la mise à jour') ?></button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <?php /* Dernière version publiée sur GitHub (voir update_github_check() dans UpdateManager.php) : information seulement, l'archive se récupère sur la page de la Release puis se dépose ci-dessous. */
        $ghErreurs = [
            'reseau' => __('GitHub n\'a pas pu être joint depuis ce serveur.'),
            'indisponible' => __('Ce serveur ne peut pas faire de requêtes sortantes (extension curl absente).'),
            'introuvable' => __('Aucune version publiée n\'est accessible. Si le dépôt GitHub est privé, ajoutez un jeton de lecture dans le fichier .env (UPDATE_GITHUB_TOKEN).'),
            'refuse' => __('GitHub a refusé la requête (jeton invalide ou limite de requêtes atteinte).'),
            'reponse' => __('Réponse inattendue de GitHub.'),
        ]; ?>
        <div class="card card-cell">
            <h3 class="maj-titre sec-titre"><span class="sec-titre-icone"><?= icon('globe') ?></span> <?= __h('Rechercher une nouvelle version') ?></h3>
            <?php if (!$githubCheck['ok']): ?>
                <p class="maj-note"><?= h($ghErreurs[$githubCheck['erreur'] ?? ''] ?? $ghErreurs['reponse']) ?></p>
            <?php elseif ($githubCheck['plus_recent']):
                $ghAsset = $githubCheck['release']['asset'] ?? null;
                $ghEtat = update_auto_state();
                $ghEchec = ($ghEtat['version'] ?? '') === $githubCheck['release']['version'] && empty($ghEtat['ok']) ? (string)($ghEtat['erreur'] ?? '') : ''; ?>
                <p><strong><?= h(__f('Mise à jour disponible : v%s', $githubCheck['release']['version'])) ?></strong>
                    <span class="text-muted">— <?= h(__f('publiée le %s', format_date($githubCheck['release']['date']))) ?></span></p>
                <?php if ($ghEchec !== ''): ?>
                    <p class="maj-note"><?= h(__f('Échec de l\'installation automatique : %s', $ghEchec)) ?></p>
                <?php elseif (!$ghAsset): ?>
                    <p class="maj-note"><?= __h('Aucune archive n\'est jointe à cette version : récupérez-la sur GitHub, puis déposez-la ci-dessous.') ?></p>
                <?php elseif (update_auto_enabled()): ?>
                    <p class="maj-note"><?= __h('Cette version s\'installera automatiquement à l\'ouverture d\'une prochaine page, ou tout de suite avec le bouton ci-dessous.') ?></p>
                <?php endif; ?>
                <?php if ($ghAsset): ?>
                    <form method="post" action="/parametres/maj/installer" class="maj-actions"
                          data-confirm="<?= h(__f('Lancer la mise à jour vers la v%s ? L\'application sera brièvement indisponible pendant l\'opération.', $githubCheck['release']['version'])) ?>">
                        <?= Csrf::field() ?>
                        <button type="submit" class="btn btn-primary"><?= icon('arrow-up-circle') ?> <?= h(__f('Installer la v%s', $githubCheck['release']['version'])) ?></button>
                    </form>
                <?php endif; ?>
            <?php elseif (version_compare($githubCheck['release']['version'], APP_VERSION, '<')): ?>
                <p><?= icon('check-circle') ?> <?= h(__f('La version installée (v%1$s) est plus récente que la dernière version publiée (v%2$s).', APP_VERSION, $githubCheck['release']['version'])) ?></p>
            <?php else: ?>
                <p><?= icon('check-circle') ?> <?= h(__f('Vous utilisez la dernière version publiée (v%s).', $githubCheck['release']['version'])) ?></p>
                <?php $ghEtat = update_auto_state(); ?>
                <?php if (!empty($ghEtat['ok']) && ($ghEtat['version'] ?? '') === APP_VERSION): ?>
                    <p class="text-muted"><?= h(__f('Dernière installation : v%1$s le %2$s', APP_VERSION, format_datetime((int)$ghEtat['at']))) ?></p>
                <?php endif; ?>
            <?php endif; ?>
            <form method="post" action="/parametres/maj/verifier" class="maj-actions">
                <?= Csrf::field() ?>
                <button type="submit" class="btn"><?= icon('refresh-cw') ?> <?= __h('Vérifier maintenant') ?></button>
            </form>
            <p class="text-muted"><?= h(__f('Dernière vérification : %s', format_datetime($githubCheck['checked_at']))) ?></p>
            <p class="sep-ou"><?= __h('ou') ?></p>
            <h3 class="maj-titre sec-titre"><span class="sec-titre-icone"><?= icon('archive') ?></span> <?= __h('Envoyer une archive (.zip)') ?></h3>
            <form method="post" action="/parametres/maj/uploader" enctype="multipart/form-data" class="maj-envoi">
                <?= Csrf::field() ?>
                <label class="maj-depot" for="maj_zip">
                    <span class="maj-depot-icone"><?= icon('upload') ?></span>
                    <span class="maj-depot-texte"><?= __h('Déposez ici le fichier .zip fourni pour la nouvelle version.') ?></span>
                    <span class="maj-depot-fichier" data-maj-fichier data-vide="<?= __h('Aucun fichier choisi') ?>"><?= __h('Aucun fichier choisi') ?></span>
                    <input type="file" id="maj_zip" name="zip" accept=".zip,application/zip" required>
                </label>
                <button type="submit" class="btn btn-primary maj-envoyer"><?= icon('upload') ?> <?= __h('Envoyer') ?></button>
            </form>
        </div>
    <?php endif; ?>
  </div>

    <div class="card card-cell">
        <h3 class="maj-titre sec-titre"><span class="sec-titre-icone"><?= icon('list-checks') ?></span> <?= __h('Journal des modifications') ?></h3>
        <?php
        $journal = $updateInfo && $updateInfo['changelog'] ? $updateInfo['changelog'] : $changelog;
        // Pas d'archive déposée mais une version plus récente sur GitHub : ses nouveautés passent en tête.
        if (!$updateInfo && !empty($githubCheck['plus_recent'])) {
            $journal = array_merge(update_github_changelog($githubCheck['release']), $journal);
        }
        ?>
        <div class="maj-journal"><?= changelog_html($journal) ?></div>
    </div>
</div>

<div data-tab-panel="donnees" class="demo">
    <?php $demoActif = $demoDataExists && current_vehicule_id() === $demoDataId; ?>
    <div class="demo-gauche">
        <div class="demo-tuile">
            <h3 class="tile-label"><?= icon('van') ?> <?= __h('Van d\'exemple') ?></h3>
            <strong class="stat stat-xl">Bertha</strong>
            <span class="demo-statut<?= $demoDataExists ? ' est-charge' : '' ?>"><?= $demoDataExists ? h(__f('Chargé le %s', format_date($demoDataCreeLe))) : __h('Non chargé') ?></span>
            <p class="demo-texte"><?= __h('Un van d\'exemple « Bertha » peut être chargé pour découvrir l\'application. Il reste totalement séparé de vos propres véhicules.') ?></p>
            <?php if ($demoDataExists): ?>
                <a href="/vehicule/activer/<?= (int)$demoDataId ?>" class="btn demo-btn-clair demo-actions"><?= icon('van') ?> <?= $demoActif ? __h('Tableau de bord de Bertha') : __h('Voir Bertha') ?></a>
            <?php else: ?>
                <form method="post" action="/parametres/demo/charger" class="demo-actions" data-chargement="<?= __h("Chargement du van d'exemple…") ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="retour" value="/parametres">
                    <button type="submit" class="btn demo-btn-clair"><?= icon('sparkles') ?> <?= __h('Charger le van d\'exemple') ?></button>
                </form>
            <?php endif; ?>
        </div>
        <?php if ($demoDataExists): ?>
            <div class="card demo-danger">
                <form method="post" action="/parametres/demo/recharger" class="demo-gestion" data-chargement="<?= __h("Rechargement du van d'exemple…") ?>"
                      data-confirm="<?= __h('Recharger le van d\'exemple ? Les modifications faites dans Bertha seront perdues.') ?>">
                    <?= Csrf::field() ?>
                    <p class="demo-danger-texte"><?= __h('Remet Bertha dans son état d\'origine : vos modifications dessus sont perdues.') ?></p>
                    <button type="submit" class="btn"><?= icon('refresh-cw') ?> <?= __h('Recharger le van d\'exemple') ?></button>
                </form>
                <form method="post" action="/parametres/demo/supprimer" class="demo-gestion demo-gestion-danger" data-chargement="<?= __h("Suppression du van d'exemple…") ?>"
                      data-confirm="<?= __h('Supprimer le van d\'exemple et tout son chantier ? Cette action est irréversible.') ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="retour" value="/parametres">
                    <p class="demo-danger-texte"><?= __h('Supprimer le van d\'exemple et tout son chantier ? Cette action est irréversible.') ?></p>
                    <button type="submit" class="btn btn-danger"><?= __h('Supprimer le van d\'exemple') ?></button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="card card-cell<?= $demoDataExists ? '' : ' est-apercu' ?>">
        <h3 class="maj-titre sec-titre"><span class="sec-titre-icone"><?= icon('package') ?></span> <?= $demoDataExists ? __h('Contenu du van d\'exemple') : __h('Ce que contiendra le van d\'exemple') ?></h3>
        <div class="demo-compteurs">
            <?php foreach ([
                ['phases', 'layers', 'Phases', '/phases'],
                ['tasks', 'list-checks', 'Tâches', '/taches'],
                ['pieces', 'shopping-cart', 'Pièces', '/pieces'],
                ['livraisons', 'package', 'Livraisons', '/livraisons'],
                ['photos', 'image', 'Photos', '/galerie'],
                ['signets', 'bookmark', 'Signets', '/signets'],
            ] as [$cle, $pictogramme, $libelle, $page]):
                $valeur = $demoDataExists ? (int)($demoDataCounts[$cle] ?? 0) : (isset($demoDataPrevus[$cle]) ? (int)$demoDataPrevus[$cle] : '–');
                $contenu = '<span class="demo-compteur-etiq">' . icon($pictogramme) . ' ' . __h($libelle) . '</span>'
                    . '<strong class="stat stat-xl">' . $valeur . '</strong>'; ?>
                <?php if ($demoDataExists): ?>
                    <a class="demo-compteur est-lien" href="/vehicule/activer/<?= (int)$demoDataId ?>?vers=<?= h($page) ?>" title="<?= __h('Ouvrir dans Bertha') ?>"><?= $contenu ?><span class="demo-compteur-ouvrir"><?= __h('Ouvrir') ?> &rarr;</span></a>
                <?php else: ?>
                    <div class="demo-compteur"><?= $contenu ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <p class="demo-vide"><?= $demoDataExists ? __h('Un clic sur une tuile ouvre la page correspondante, avec Bertha comme véhicule actif.') : __h('Aperçu des volumes créés au chargement. Le van d\'exemple n\'est pas chargé actuellement.') ?></p>
    </div>
</div>

<div data-tab-panel="securite" class="sec">
    <div class="demo-tuile sec-tuile">
        <div class="maj-bloc">
            <h3 class="tile-label"><?= icon('shield-check') ?> <?= __h('Compte de connexion') ?></h3>
            <strong class="stat stat-lg sec-email"><?= h($adminEmail) ?></strong>
        </div>
    </div>
    <div class="sec-colonne">
    <div class="card card-cell sec-carte-email">
        <h3 class="sec-titre"><span class="sec-titre-icone"><?= icon('mail') ?></span> <?= __h('Changez votre adresse e-mail') ?></h3>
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
        <div class="sec-validation">
            <span class="tile-label"><?= icon(Mailer::isAvailable() ? 'mail' : 'alert-triangle') ?> <?= Mailer::isAvailable() ? __h('Validation par code e-mail active') : __h('Validation par code e-mail indisponible') ?></span>
            <span class="sec-validation-sous"><?= Mailer::isAvailable()
                ? __h('Un code à 6 chiffres est envoyé à la nouvelle adresse pour valider tout changement d\'e-mail.')
                : __h('Aucun serveur d\'e-mails n\'est disponible : le changement d\'adresse est appliqué directement, sans code de validation.') ?></span>
        </div>
    </div>
    </div>

    <div class="card card-cell">
        <h3 class="sec-titre"><span class="sec-titre-icone"><?= icon('lock') ?></span> <?= __h('Changez votre mot de passe') ?></h3>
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
