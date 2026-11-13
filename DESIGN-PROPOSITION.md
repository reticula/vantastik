# Design system Vantastik — proposition initiale (réalisée)

État : **réalisée** (vagues 1 à 5 : valeurs, spécification, classes mortes, composants, formulaires). La référence à jour est `DESIGN.md` ; ce document garde le constat de départ et le raisonnement. Les noms de classe cités dans les colonnes « Exemplaires actuels » n'existent plus : ils ont été supprimés (pas d'alias). Précision : la base du document est de 15 px (1 rem = 15 px) ; l'échelle de texte compte 9 crans (`--fs-xs` à `--fs-display`), voir DESIGN.md.
Périmètre décidé : formaliser l'existant, corriger les incohérences visibles, tout fusionner (anciens noms de classe supprimés). Literata est retirée du système (Rethink Sans seule).

## 1. Constat chiffré (assets/style.css, 10 393 lignes, 709 Ko)

Le système est déjà bien amorcé : 77 variables CSS, échelle de texte, espacements, rayons, thèmes clair et sombre, 616 `color-mix()` qui dérivent les teintes des variables. Les écarts viennent des valeurs écrites en dur à côté de ces variables.

| Sujet | Aujourd'hui | Cible |
|---|---|---|
| Tailles de texte | 71 valeurs distinctes (869 usages, 180 en dur) | 8 crans |
| Interlignage | 21 valeurs | 4 |
| Graisses | 8 (dont 800 ×7, `!important` ×2) | 4 (400/500/600/700) |
| Espacement (padding, margin, gap) | 61 longueurs distinctes, 2 056 usages ; 1 075 hors grille de 4 px | grille unique |
| Rayons | 41 valeurs | 5 + cercle |
| Ombres | 69 valeurs (36 `none`) | 5 |
| Durées / courbes | 37 durées, 12 courbes | 3 durées, 2 courbes |
| `z-index` | 27 valeurs | 6 couches |
| Points de rupture | 31 largeurs (699, 700, 767, 799, 800, 899, 900…) | 4 |
| Couleurs en dur hors variables | 80 teintes distinctes (hors blanc/noir) | 0 hors exceptions listées |
| Classes CSS | 1 934, dont 363 introuvables dans les vues et le JS | vocabulaire partagé |
| `!important` | 72 | ≤ 10 |
| Styles en ligne dans les vues | 126 | 0 sauf valeurs dynamiques (`width: <?= $pct ?>%`, `--couleur`) |

Détecteur Impeccable (`impeccable detect`) : 15 bordures d'accent latérales, 3 bordures d'accent sur élément arrondi, 3 courbes à rebond, 2 mentions d'Arial. Rien de bloquant, à traiter pendant la fusion.

## 2. Échelles proposées

### Typographie
- **Famille** : Rethink Sans (400–700 + italique 400). `--font-data` devient un alias supprimé : `font-variant-numeric: tabular-nums` suffit. Retrait de `Literata-Bold.ttf`, `OFL-Literata.txt`, du commentaire d'en-tête et de PRODUCT.md.
- **Crans** (existants conservés, deux ajoutés) : `xs` 12 · `sm` 14 · `md` 15 (base) · `lg` 18 · `xl` 24 · `2xl` 30 · **`3xl` 40** · **`display` 48**. `--fs-h3` (17 px) est absorbé par `lg`.
- **Arrondi au plus proche** : 138 des 180 tailles en dur bougent de plus de 0,5 px. Les écarts de 3 px et plus sont peu nombreux : 2,1 rem (33,6 → 30 px, ×5), 2,2 rem (→ 40, ×4), 2,8 rem (→ 40, ×3), 1,3 rem (20,8 → 18, ×6), 1,7 rem (27 → 30, ×6). Les 3 tailles d'illustration (3,8 / 4 / 5,5 rem, page 404 et décors) restent des exceptions documentées.
- **Interlignage** : `tight` 1,1 · `snug` 1,25 · `base` 1,5 ; `0` pour les icônes.
- **Crénage** : `-.03em` chiffres en gros · `-.02em` titres · `-.01em` sous-titres · `0` · `.06em` capitales.

### Espacement
Grille de 4 px : `sp-0` 2 · `sp-1` 4 · `sp-2` 8 · `sp-3` 12 · `sp-4` 16 · `sp-5` 24 · `sp-6` 32 · `sp-7` 48 · `sp-8` 64. Les 83 `.5rem`, 72 `.6rem`, 68 `.4rem` en dur passent aux variables. Point à trancher : le 20 px des cartes (90 usages) et les 6 px (159 usages), voir §6.

### Rayons
`xs` 4 (2, 3, 4, 5) · `sm` 8 (6, 7, 8, `calc(radius − 2px)`) · `md` 10 (défaut champs, boutons) · `lg` 16 (14, 16) · `pill` · cercle (`50%`). Les coins asymétriques (`0 pill pill 0`) deviennent une classe de groupe de boutons.

### Ombres (système plat par défaut)
- `none` : repos.
- `raise` : survol d'une carte, `0 4px 14px rgb(24 25 24 / .08)`.
- `pop` : fenêtres et menus (existante).
- `float` : barres flottantes, infobulles, `0 8px 24px rgba(0,0,0,.18)`.
- `ring` : focus et sélection, `0 0 0 3px color-mix(in srgb, var(--primary) 25%, transparent)` ; `ring-inset` pour l'état sélectionné.

### Mouvement
Durées : `fast` .15 s (67 usages), `base` .25 s (.18 → .3 s), `slow` .45 s (.4 → .6 s). Boucles d'ambiance (.9 s à 3,2 s : van qui rebondit, alerte) : exception documentée. Courbes : `--ease` standard `cubic-bezier(.4,0,.2,1)` (remplace les 148 `ease`), `--ease-out` `cubic-bezier(.22,1,.36,1)` pour les entrées. Les 3 courbes à rebond sont retirées, sauf l'illustration du van. `prefers-reduced-motion` reste respecté partout (17 blocs).

### Couches (`z-index`)
`raised` 2 · `sticky` 20 · `nav` 40 · `overlay` 100 · `modal` 1000 · `toast` 1200.

### Points de rupture
700 (téléphone → tablette) · 900 (tablette → portable) · 1180 (portable → bureau, barre latérale) · 1440 (grand écran). Le CSS ne permet pas de variable dans un `@media` : les 4 valeurs sont des constantes documentées, avec la convention max = min − 1 (699 / 899 / 1179).

### Couleurs : corrections
Les variables existantes (surface, texte, bordure, primaire, ambre `warm`, `danger`, `success`, `warning`, teintes `tint-*`) sont conservées. À ajouter ou à rattacher :
- **Statuts** : `#16a34a`/`#15803d` → `--success` ; `#dc2626`/`#b91c1c`/`#c0392b`/`#a5141a` → `--danger` ; `#d98200`/`#d97706`/`#b45309`/`#e0a800` → `--warning` ; `#2563eb` → nouveau `--info`.
- **Toasts** : `#fbe6e3`/`#7d1a14` rejoignent `--tint-rose` ; le vert devient `--tint-success` (nouveau).
- **Scène sombre** (visionneuse, calepinage, comparateur : `#111`, `#0c0c0c`, `#1c1c1c`, `#eee`, `#ddd`, `#999`…) → `--stage`, `--stage-raised`, `--stage-ink`, `--stage-muted`.
- **Feuilles imprimées** (`#333`, `#999`, `#444`) → `--print-ink`, `--print-muted`.
- **Gantt** (`#475569`, `#1e293b`) → `--ink` et `--text-muted`.
- **Favori** `#ff4d6d` → `--favorite`.
- **Exceptions documentées** : plaque d'immatriculation (`#005ace`), logo, illustrations, couleurs choisies par l'utilisateur (statuts, catégories) et palette de `Charts.php`.

## 3. Composants : fusions

Les motifs ci-dessous existent en 3 à 7 exemplaires avec des corps de règle identiques ou presque. Cible : une classe partagée, anciens noms supprimés.

| Motif | Exemplaires d'origine (supprimés) | Classe obtenue |
|---|---|---|
| Barre de progression (piste + remplissage) | `.progress-track`, `.kpi-bar`, `.cout-track`, `.capacity-bar`, `.cal-progress-bar`, `.cal-gauge`, `.meter`, `.phase-bar`, `.phases-trophee-prog-barre`… | `.bar` (`.bar-sm`, `.bar-md`, `.bar-lg`, états `.is-ok`, `.is-warn`, `.is-danger`) |
| Pastille, badge, étiquette (138 règles en forme de pilule) | `.badge`, `.cout-badge`, `.upcoming-pill`, `.outil-badge`, `.cal-pill`, `.cal-chip`, `.galerie-chip`, `.phase-chip`, `.signet-card-site`… | `.badge` (statut) et `.chip` (`.chip-count`, `.chip-pick`, `.chip-overlay`, `.chip-progress`…) |
| Gros chiffre | `.liv-delais-chiffre`, `.pieces-engage-total`, `.syn-chiffre`, `.couts-tuile-chiffre`, `.mas-lourdes-lead`, `.vk-chiffre`, `.kpi-value` | `.stat` (`.stat-lg`, `.stat-xl`, `.stat-display`) |
| Étiquette de capitales | `.kpi-label`, `.wva-stat-label`, `.cal-totals dt` | `.eyebrow` |
| Carte de section (règles identiques) | `.maj-carte`, `.demo-contenu`, `.sec-carte`, `.perso-carte` | `.card.card-cell` |
| Grille de page | `.parametres-cols`, `.masses-layout`, `.aide-layout`, `.vasp-layout`, `.phases-layout`, `.couts-layout`, `.outil-wva` | `.layout` + une classe de page pour les colonnes |
| Bandeau haut de page en 12 colonnes | `.phases-top`, `.taches-top`, `.pieces-top`, `.mas-top` | `.page-top` (+ `.span-3/4/5`, `.page-top-col` pour les synthèses) |
| Barre d'outils flottante | `.gantt-flottant`, `.pf-flottant`, `.outil-flottant`, `.ajout-flottant` | `.float-bar` |
| Ligne « libellé à gauche, valeur à droite » | `.cost-row-top`, `.phases-now-top`, `.dash-phase-top`, `.pieces-fournisseurs-ligne` | `.row-split` |
| Nom tronqué, image recadrée | 3 et 9 exemplaires | `.truncate`, `.cover` |
| Pastille de dimension du plan (survol) | 7 règles `.fc-hero:has(...)` identiques | 1 règle générique par attribut `data-dim` |

Les onglets, boutons, champs, fenêtres, infobulles et tableaux sont inventoriés à l'étape 0 de la méthode (§5) avant de fixer leur forme définitive.

## 4. Code mort et dettes

- 363 classes CSS introuvables dans les vues et le JS (`.kpi-grid`, `.cout-row`, `.phase-current-*`, `.photos-mosaic-*`, `.livraison-frise-*`, `.vf-*`…). Une partie est construite dynamiquement (`kpi-` + type, `is-atteint`) : vérification fichier par fichier avant suppression.
- 72 `!important` à résoudre par la cascade.
- 126 styles en ligne dans les vues : 15 × `margin-top:-.4rem`, 7 × bloc flex avec `gap:1.1rem` → classes utilitaires de pile (`.stack`, `.stack--sm`).
- Constats visuels à confirmer à l'écran : en-têtes « Pièce » et « Catégorie » qui se chevauchent dans Pièces → Liste (viewport de 1024 px), 15 bordures d'accent latérales de 3–4 px sur des cartes.

## 5. Méthode pour « tout fusionner »

Le JavaScript lit et pose des classes (`is-*`, états) : une fusion sans filet casserait des comportements. D'où :

0. **Outillage** : graphe d'usage CSS ↔ vues PHP ↔ JS ; table de renommage (`renames.json`) ; script qui l'applique partout ; instantanés d'écran de toutes les routes (clair / sombre, 375 / 768 / 1280 px, les dossiers `van-snapshots` existent déjà) ; comparaison du HTML avec `scripts/fr-regression.sh` (seuls les attributs `class` doivent changer).
1. **Valeurs** (aucun nom de classe touché) : jetons, échelles, couleurs, ombres, courbes, points de rupture. Contrôle visuel à la clé.
2. **Code mort** retiré, `!important` et styles en ligne résorbés.
3. **Primitives** créées, puis **migration famille par famille** (`cal`, `gantt`, `signet`, `fc`, `mas`, `vasp`, `galerie`, `phases`, `wva/outil`, `liv`, `pf`, `dash`, `pieces`, `tf`, `vf`, `couts`…), chacune confiée à un agent avec propriété exclusive de ses fichiers, comme pour la traduction.
4. **Verrouillage** : `DESIGN.md` final, `CLAUDE.md`, contrôle automatique des écarts.

Limite connue : les noms de classe construits par concaténation côté PHP (`'kpi-' . $type`) échappent à une recherche textuelle. Ils sont répertoriés et interdits dans le code neuf (liste blanche de préfixes).

## 6. Point à arbitrer avant de commencer

1. **Grille d'espacement** : stricte (2/4/8/12/16/24/32/48/64, les 6 px et 20 px basculent) ou avec deux crans de confort (6 et 20) ?
2. **Rayons 8 / 10** : garder les deux (défaut de 10 px sur champs et boutons) ou fusionner à 8 px ?
3. **Carte** : 20 px de padding conservé, ou 16 (dense, téléphone) / 24 (aéré) ?
4. **Mode de travail** : un commit par vague, ou aucun commit (c'est vous qui le décidez) ?

## 7. La règle (aperçu du futur `CLAUDE.md`)

> Toute modification ou création d'interface (CSS, vue PHP, JS qui pose des classes ou des couleurs) applique `DESIGN.md`.
> - Aucune valeur en dur : couleurs, tailles, espacements, rayons, ombres, durées, `z-index` viennent des variables. Seuls les points de rupture sont des constantes (700 / 900 / 1180 / 1440).
> - Réutiliser une classe partagée avant d'en créer ; une nouvelle primitive s'ajoute à `DESIGN.md` dans la même modification.
> - Pas de `!important`, pas de style en ligne (sauf valeur dynamique), pas de classe construite par concaténation hors préfixes déclarés.
> - Vérifier en clair et en sombre, à 375 et 1280 px, avant de rendre la main.
> - `php scripts/design-check.php` doit renvoyer 0.
