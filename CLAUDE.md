# Vantastik : règles pour toute modification

## Design system (obligatoire pour toute interface)

Toute modification ou création qui touche à l'interface (CSS, vue PHP, JavaScript qui pose des classes, des couleurs ou des tailles, page, composant, état vide, message) applique **[DESIGN.md](DESIGN.md)**. Le contexte produit est dans [PRODUCT.md](PRODUCT.md). Lire DESIGN.md avant d'écrire, pas après.

1. **Jetons uniquement.** Couleurs, tailles et interlignage de texte, espacements, rayons, ombres, durées, courbes et `z-index` viennent des variables de `:root` dans `assets/style.css` (`--fs-*`, `--lh-*`, `--ls-*`, `--sp-*`, `--radius*`, `--shadow*`, `--ring-*`, `--dur-*`, `--ease*`, `--z-*`, `--scrim-*`, `--glass-*`). Aucune valeur en dur, ni dans le CSS ni dans un attribut `style=""` (seule exception : une valeur calculée côté serveur, par exemple `width: <?= $pct ?>%` ou `--couleur`).
2. **Quatre points de rupture** : 700, 900, 1180, 1440 px (largeur max = min − 1). Aucun autre.
3. **Réutiliser avant de créer.** Chercher d'abord une classe partagée (boutons, cartes, badges, champs, onglets, tuiles, tableaux, fenêtres). Si une nouvelle primitive est nécessaire, l'ajouter à `assets/style.css` **et** à DESIGN.md dans la même modification, sans doublonner un composant existant ni une variante très proche.
4. **Pas de `!important`**, pas de nom de classe construit par concaténation hors des préfixes déclarés (`kpi-`, `badge-`, `is-`…), pas de seconde famille de caractères. Statut jamais porté par la seule couleur. **Pas de capitales** pour un surtitre ou une étiquette (`.eyebrow` est en casse normale) ; `text-transform: uppercase` reste réservé aux identifiants (VIN, plaque, code, tampon).
5. **Nouvelle couleur ou nouveau jeton** : le définir une fois dans `:root` (clair et sombre) avec son usage, jamais à l'emplacement d'utilisation.
6. **Vérifier avant de rendre la main** : l'écran en clair et en sombre, à 375 px et à 1280 px (serveur de test, voir ci-dessous), puis `php scripts/design-check.php`, qui doit passer. Après un nettoyage, resserrer ses limites avec `--update-baseline` : elles ne remontent jamais.
7. **Un changement transversal du design system** (échelle, jeton, fusion de classes) se vérifie par captures avant/après : `scripts/ds-capture.js` (outil Playwright) et `php scripts/ds-diff.php`.

Les skills `impeccable` (critique, audit, polish, document) peuvent aider à concevoir un écran ou à contrôler un résultat ; ils ne dispensent pas de DESIGN.md.

## Autres règles du projet

- **Textes** : tout texte d'interface passe par `__()` et `locale/en.po` (voir la section « Internationalisation » du README). Ne jamais comparer un libellé métier (statut, priorité, catégorie par défaut) à un littéral : passer par `src/Vocab.php`.
- **Sous-dossier** : l'appli tourne aussi sous un préfixe (`https://exemple.fr/van/`). Aucune URL absolue qui échappe au préfixe. En PHP : `base_path()` ; seuls les attributs `href`, `action`, `src`, `data-reorder-url` et `data-photo` sont réécrits automatiquement (`rewrite_base_path()`), pas les autres `data-*` (attention : la réécriture n'est pas ancrée, donc un attribut dont le nom se termine par `action`, `href` ou `src`, comme `data-x-action`, est réécrit aussi : ne pas y remettre `APP_BASE`, ou le nommer autrement). En JavaScript : `(window.APP_BASE || '') + '/chemin'` pour tout `fetch`, `location` ou `action` posé par script. Tester avec un préfixe avant de livrer toute route ou tout appel `fetch` nouveau.
- **Jamais de perte silencieuse de données** ; la refonte visuelle change l'apparence, jamais le comportement : le JavaScript est couplé aux classes et aux attributs `data-*` (voir PRODUCT.md).
- **Vérification visuelle** sur le serveur de test (`http://localhost:8000`, ou une base isolée via `scripts/make-test-db.php`), pas seulement par lecture du code.
- **Un seul serveur de test : `http://localhost:8000/`**, dans tous les chats. Ne jamais lancer un autre serveur sur un autre port (8001, etc.) : s'il tourne déjà, l'utiliser ; si le port 8000 est occupé, le signaler à l'utilisateur au lieu de contourner.
