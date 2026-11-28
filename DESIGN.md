---
name: Vantastik
description: Outil de chantier pour aménager un van : plan de travail clair, chiffres en gros, violet de marque rare.
colors:
  primary: "#6858f6"
  primary-dark: "#5143d4"
  primary-accent: "#5a4bde"
  primary-text: "#ffffff"
  neutral-bg: "#f2f0eb"
  neutral-surface: "#ffffff"
  neutral-border: "#e4dfd3"
  ink: "#1c1d27"
  ink-muted: "#5b5b6a"
  warm: "#e2a23b"
  warm-soft: "#fbf0d9"
  warm-ink: "#7a4b00"
  warm-strong: "#d98200"
  danger: "#b3261e"
  danger-solid: "#b3261e"
  success: "#1b7a45"
  warning: "#8a5300"
  info: "#2563eb"
  signal: "#b23a06"
  tint-rose: "#fbe3df"
  tint-rose-ink: "#8c1d16"
  tint-success: "#e4f3e8"
  tint-success-ink: "#14502a"
typography:
  display:
    fontFamily: "Rethink Sans, -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif"
    fontSize: "3rem"
    fontWeight: 700
    lineHeight: 1
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "Rethink Sans, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.1
    letterSpacing: "-0.02em"
  title:
    fontFamily: "Rethink Sans, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.25
  body:
    fontFamily: "Rethink Sans, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Rethink Sans, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 600
    lineHeight: 1.25
rounded:
  xs: "4px"
  sm: "8px"
  md: "10px"
  lg: "16px"
  pill: "999px"
spacing:
  xxs: "2px"
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
  xxl: "32px"
  huge: "48px"
  max: "64px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.primary-text}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "40px"
  button-primary-hover:
    backgroundColor: "{colors.primary-dark}"
  button-secondary:
    backgroundColor: "{colors.neutral-surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "40px"
  button-danger:
    backgroundColor: "{colors.neutral-surface}"
    textColor: "{colors.danger}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "40px"
  card:
    backgroundColor: "{colors.neutral-surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.lg}"
    padding: "24px"
  field:
    backgroundColor: "{colors.neutral-surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "8px 10px"
    height: "40px"
  badge:
    backgroundColor: "{colors.neutral-bg}"
    textColor: "{colors.ink-muted}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "4px 12px"
  tab-active:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.primary-text}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "40px"
---

# Design System: Vantastik

## Overview

**Creative North Star: "L'établi propre"**

Un plan de travail clair et rangé où chaque outil, chaque chiffre est à sa place. Fond sable, cartes blanches posées à plat, violet de marque rare : il désigne l'action principale et l'onglet courant, jamais la décoration. On consulte ce chantier au pouce, dans le van, en plein soleil : les chiffres (coûts, masses, dates, avancement) passent avant l'ornement, la lecture prime sur l'effet.

La densité est celle d'un tableau de bord d'atelier : des tuiles régulières, des grilles qui se réarrangent de 375 à 1440 px, des tableaux qui défilent plutôt que de se tasser. Le toucher est net et rassurant : coins francs, bordures fines, aucune ombre au repos. Le relief est réservé à ce qui se soulève ou flotte (menus, barres flottantes, fenêtres).

Rejeté, parce que confirmé par l'existant et par PRODUCT.md : l'effet « application grand public » (dégradés, illustrations décoratives), les statuts portés par la seule couleur, les animations qui retardent la saisie.

**Key Characteristics:**
- Une seule famille de caractères (Rethink Sans), 400 à 700.
- Violet de marque sur moins de 10 % d'un écran ; l'ambre apporte la chaleur, jamais une alerte.
- Cartes plates : bordure fine, rayon de 16 px, pas d'ombre au repos.
- Chiffres en gros, étiquettes en casse normale (jamais de capitales).
- Thème clair et sombre, couleurs principale et de fond personnalisables.

## Colors

Palette de sable, d'encre et d'un seul violet, réchauffée par un ambre. Les couleurs principale et de fond sont personnalisables dans Paramètres : les valeurs ci-dessous sont celles par défaut, et les autres teintes en dérivent par `color-mix()`.

### Primary
- **Violet Vantastik** (#6858f6) : fond du bouton principal, de l'onglet courant, des tuiles d'avancement, de la jauge. Variante appuyée **Violet profond** (#5143d4) au survol.
- **Violet lisible** (#5a4bde) : texte, liens et icônes de marque sur fond clair (contraste garanti) ; c'est aussi la couleur du logo.

### Neutral
- **Sable chantier** (#f2f0eb) : fond de page.
- **Blanc plan** (#ffffff) : surface des cartes, champs, boutons.
- **Filet sable** (#e4dfd3) : bordures de tableaux et de cartes ; les traits fins usent de `--hairline`, un voile de l'encre à 9 %.
- **Encre nuit** (#1c1d27) : texte (contraste 15:1) ; **Brume** (#5b5b6a) : texte atténué (5,8:1).
- Thème sombre : surface #1d1e26, texte #ececf3, atténué #a6a6b6, fond #17181a.

### Secondary
- **Ambre** (#e2a23b), **Sable doré** (#fbf0d9) et **Brun ambre** (#7a4b00) : repères chaleureux (carte d'identité, échéances « demain ») ; **Ambre franc** (#d98200) pour les pastilles et icônes d'alerte douce.

### Statuts
- **Rouge signal** (#b3261e, fond plein identique en clair et sombre) : retard, dépassement, suppression. **Vert chantier** (#1b7a45) : livré, terminé, sous budget. **Brun d'alerte** (#8a5300) : texte d'avertissement. **Bleu levage** (#2563eb) : en cours, commandé. **Rouille** (#b23a06) : curseur et signal.
- Teintes douces assorties : `tint-rose` (#fbe3df / encre #8c1d16) et `tint-success` (#e4f3e8 / encre #14502a).

### Exceptions de domaine
Valeurs fixes, identiques en clair et en sombre, définies une fois dans `:root` : scène sombre (`--stage-*`, visionneuse et calepinage), feuille imprimable (`--paper-*`), Gantt, plan du véhicule, plaque d'immatriculation. Les couleurs de statut et de catégorie choisies par l'utilisateur, et la palette des graphiques de `Charts.php`, sont des données, pas des jetons.

### Named Rules
**The One Voice Rule.** Le violet occupe moins de 10 % d'un écran. S'il est partout, il ne désigne plus rien.
**The Status Never Alone Rule.** Un statut n'est jamais porté par la seule couleur : toujours un libellé, un pictogramme ou une forme (conformité WCAG 1.4.1).
**The Tokens Only Rule.** Aucune couleur en dur hors des définitions de variables ; `#fff` et `#000` ne subsistent que dans `color-mix()` et les masques. Voiles sombres et reflets clairs passent par `--scrim-1…4` et `--glass-1…6`.

## Typography

**Display Font:** Rethink Sans (repli système : -apple-system, Segoe UI, Roboto, Helvetica, Arial)
**Body Font:** Rethink Sans
**Label/Mono Font:** Rethink Sans ; les chiffres de données prennent `font-variant-numeric: tabular-nums`.

**Character:** Une sans humaniste, large d'œil, nette en petit comme en gros : pas de seconde famille, la hiérarchie vient de la taille, de la graisse (400, 500, 600, 700) et du crénage serré des titres. Chiffres alignés en colonnes (coûts, masses, dates).

### Hierarchy
Échelle fixe de 9 crans (`--fs-*`). La base du document est de 15 px (`html` suit `--fs-md`) : **1 rem = 15 px**, les tailles ci-dessous donnent la valeur affichée. Rien en dessous de 12 px (`--fs-xs`).
- **Display** (700, 3 rem / 45 px, interligne 1, crénage -0,03em) : chiffre d'illustration, page 404 (`--fs-hero` 5,5 rem), ROI (`--fs-hero-sm` 4 rem).
- **Stat** (700, 2,5 rem / 37,5 px et 1,875 rem / 28 px, interligne 1) : gros chiffres des tuiles (`--fs-4xl`, `--fs-3xl`), jamais de décoration autour.
- **Headline** (700, 1,5 rem / 22,5 px, interligne 1,1, crénage -0,02em) : titre de page (h1) et valeurs de tuile (`--fs-2xl`).
- **Title** (700, 1,125 rem / 17 px, interligne 1,25) : titres de tuiles et de sections, h3 (`--fs-lg`) ; 1,25 rem / 18,75 px (`--fs-xl`) pour les titres de bloc plus marqués.
- **Body** (400, 0,9375 rem / 14 px, interligne 1,5) : texte courant (`--fs-md`), tableaux et champs en 0,875 rem / 13 px (`--fs-sm`).
- **Label** (600, 0,875 rem / 13 px, casse normale, couleur atténuée) : surtitres et étiquettes de tuile (`--fs-sm`, classe `.eyebrow`). Les capitales ne servent plus qu'aux identifiants saisis ou imprimés (VIN, plaque, code de pièce, tampon).

### Named Rules
**The Number First Rule.** Un chiffre clé est toujours plus gros que son étiquette ; l'étiquette s'écrit en casse normale, en 600 atténué, jamais en capitales ni en gras plein.
**The One Family Rule.** Rethink Sans seule. Pas de seconde famille, pas de police décorative.

## Layout

Coque en trois zones : panneau latéral fixe (268 px, rail de 76 px une fois replié), barre du haut (64 px), contenu. Sous 900 px, le panneau devient un tiroir et une barre d'onglets passe en bas de l'écran. Les pages s'organisent en grilles de 12 colonnes qui se réarrangent aux 4 points de rupture : **700 / 900 / 1180 / 1440 px** (largeur max = min − 1, par exemple 699 et 700). Le CSS ne permet pas de variable dans un `@media` : ces quatre valeurs sont des constantes.

Espacement sur une grille de 4 px : `--sp-0` 2 · `--sp-1` 4 · `--sp-2` 8 · `--sp-3` 12 · `--sp-4` 16 · `--sp-5` 24 · `--sp-6` 32 · `--sp-7` 48 · `--sp-8` 64. Padding des cartes : `--card-pad`, 24 px au-delà de 900 px, 16 px en dessous. Zones tactiles : `--hit` 40 px (44 px sur écran tactile).

Les tableaux défilent horizontalement (min-width 640 px) plutôt que de se comprimer ; sur téléphone, les lignes de pièces et de tâches se recomposent en cartes empilées.

Couches (`z-index`) : `--z-sidenav` 20 · `--z-toggle` 25 · `--z-sticky` 30 · `--z-tabbar` 35 · `--z-tooltip` 40 · `--z-float` 45 · `--z-pop` 60 · `--z-drag` 70 · `--z-lift` 90 · `--z-ctx` 95 · `--z-menu` 100 · `--z-toast` 200 · `--z-overlay` 1000 · `--z-dropdown` 1200 · `--z-veil`. Au-dessous de 10, l'empilement reste local.

### Named Rules
**The Four Breakpoints Rule.** 700, 900, 1180, 1440 : aucune autre largeur dans un `@media`.
**The Grid Of Four Rule.** Un espacement hors de l'échelle est un défaut, pas un choix.

## Elevation & Depth

À plat par défaut (`--shadow: none`) : la profondeur vient de la bordure fine et de l'aplat de couleur, pas d'une ombre. Le relief n'apparaît que pour ce qui se soulève ou flotte.

### Shadow Vocabulary
- **Repos** (`--shadow: none`) : cartes, tuiles, tableaux.
- **Léger** (`--shadow-xs`, `0 1px 3px rgba(0,0,0,.25)`) : curseur de glissière, poignée d'interrupteur.
- **Soulevé** (`--shadow-raise`, `0 4px 14px rgb(24 25 24 / .08)`) : carte qu'on survole.
- **Flottant** (`--shadow-pop`, `0 18px 44px rgba(28,29,39,.22), 0 2px 8px rgba(28,29,39,.1)`) : menus, barres flottantes, infobulles, fenêtres, toasts.
- **Anneaux** : `--ring-focus` (halo de 3 px, 25 % du violet) pour le focus de champ, `--ring-select` (anneau intérieur de 2 px) et `--ring-edge` (1 px) pour un élément sélectionné.

### Named Rules
**The Flat-By-Default Rule.** Au repos, aucune ombre. Une ombre répond à un état (survol, flottement), jamais à un souhait de relief.

## Shapes

Coins francs, jamais fuyants : `--radius-xs` 4 px (liserés, pastilles de légende) · `--radius-sm` 8 px (petits contrôles, cellules) · `--radius` 10 px (champs, boutons, tuiles) · `--radius-lg` 16 px (cartes, fenêtres, groupes d'onglets) · `--pill` (badges, gélules, barres de progression) · 50 % (pastilles et avatars). Bordures de 1 px ; un trait épais n'apparaît que comme repère de statut sur le bord d'une ligne ou d'une carte (liseré de 4 px, couleur du statut).

## Components

Un composant est une classe partagée, pas un cas particulier de page. Avant d'en créer un, chercher l'existant ; la liste ci-dessous est le vocabulaire commun. Les classes propres à une page (Gantt, calepinage, plan de véhicule) restent dans leur famille de préfixe.

### Buttons
- **Shape:** rayon 10 px, hauteur minimale `--hit`, texte 14 px en 700.
- **Primary** (`.btn-primary`) : fond violet, texte blanc ; survol violet profond. Une seule action principale par vue.
- **Ajout flottant** (`.ajout-flottant`, « + » en bas à gauche) : fond **Violet profond** (`--primary-dark`), survol plus sombre. Les boutons d'ajout dans la page restent des boutons ordinaires (`.btn-primary` ou `.btn`).
- **Secondary** (`.btn`) : fond blanc, bordure d'encre à 22 %, survol d'un voile d'encre à 6 %.
- **Danger** (`.btn-danger`) : texte rouge, bordure rouge à 55 %, survol d'un voile rouge à 10 %.
- **Tailles** : `.btn-sm` (32 px, 12 px), `.btn-lg` (48 px, 15 px), `.btn-icon` (carré). **Désactivé** : 50 % d'opacité.

### Cards / Containers
- **Corner Style:** 16 px ; **Background:** blanc plan ; **Border:** 1 px `--hairline` ; **Shadow:** aucune ; **Padding:** `--card-pad`.
- Tuiles de tableau de bord : même rayon, aplat violet (avancement), encre (homologation) ou rouge (retards) avec texte contrasté ; chiffre en 2xl à 4xl.
- **Cellule de grille** (`.card.card-cell`) : carte sans marge basse qui peut rétrécir ; une page n'en redéfinit ni le rayon ni le padding. **Gros chiffre** (`.stat`, `.stat-lg`, `.stat-xl`, `.stat-display` 3 rem, `.stat-hero`). **Étiquette de tuile** (`.tile-label`) : pictogramme et libellé en 700, en titre (h3) elle passe en `--fs-lg`. **Barre** (`.bar`) : `--bar-h`, `--bar-track`, `--bar-color`, états `.is-ok`, `.is-warn`, `.is-danger`.

### Mise en page et utilitaires
- **Grille de page** (`.layout`) : une colonne sur téléphone, puis une classe de page pose les colonnes (`.masses-layout`, `.vasp-layout`, `.outil-wva`…) ; les enfants peuvent rétrécir (`min-width: 0`), un tableau large défile dans `.table-scroll` ou reçoit une colonne plus large.
- **Bandeau de tuiles** (`.page-top`) : grille de 12 colonnes ; les tuiles s'y posent avec `.card.card-cell` et une classe de colonnes locale, ou avec les portées partagées `.span-3`, `.span-4`, `.span-5` (deux par ligne de 700 à 1179 px, une par ligne en dessous) et `.page-top-col` (pile de deux cartes). Teintes de tuile : `.tile-tint` (violet léger), `.tile-solid` (violet plein), `.tile-ink` (encre).
- **Ligne « libellé … valeur »** (`.row-split`), **nom tronqué** (`.truncate`), **pile verticale** (`.stack`, `.stack-sm`, `.stack-lg`), **marges** (`.mt-1` à `.mt-4`), **image de cadre** (`.cover`), **surtitre** (`.eyebrow`, casse normale), **message de réussite** (`.ok-note`).
- **Séparateur « ou »** (`.sep-ou`) : le mot centré entre deux filets `--hairline`, pour proposer deux alternatives dans une même carte (rechercher une mise à jour ou en envoyer l'archive). Le mot passe par `__()`.
- **Apparition échelonnée** (`.enter-stagger` sur un conteneur) : ses enfants glissent de 10 px en fondu, 60 ms d'écart, 8 crans au plus, 0,45 s. Réservée aux tuiles du tableau de bord, des pages de synthèse (tâches, pièces, livraisons, masses, phases), aux cartes des signets, à l'agenda des livraisons et aux photos de la galerie. Jamais sur une fiche, un formulaire ou un tableau. Désactivée par `prefers-reduced-motion`.
- **Barre flottante** (`.float-bar`, `.float-btn`, `.float-bar-sep`) : pilule en bas à droite, au-dessus de la barre d'onglets sous 900 px ; bouton actif `.is-on`.

### Inputs / Fields
- **Base** : `input`, `select` et `textarea` partagent une base de spécificité nulle (`:where(…)`) : hauteur `--hit`, rayon 10 px, bordure d'encre à 42 % (≥ 3:1, WCAG 1.4.11), fond blanc, texte 14 px ; une classe de composant ou de page l'emporte sans `!important`. Menu déroulant natif habillé d'un chevron. États définis une fois : désactivé (fond `--bg`, texte atténué), erreur, lecture seule.
- **Focus:** contour de 2 px d'encre décalé de 1 px (`:focus-visible`) ; halo `--ring-focus` sur les champs de formulaire denses.
- **Champ + libellé** (`.field`) : libellé au-dessus, aide en 12 px atténué (`.field-hint`), erreur en rouge avec pictogramme. `.input-with-suffix` + `.input-short` : champ court suivi d'une unité.
- **Case et bascule** : `label.check` (`.check-sm` en 14 px) pour une case ou une bascule (`.toggle-switch`) suivie de son texte. Radios et cases qui portent l'état par une pastille, une tuile ou un drapeau (schéma du van, vignettes, langues) restent des composants de page.
- **Recherche** (`.search-field`) : champ en pilule avec la loupe à droite.

### Formulaires
- **Fiche** (`form.form-sheet`) : pile de blocs, porte `--statut-couleur`. Dans une fenêtre (`dialog.popover:has(.form-sheet)`), la barre d'actions reste collée en bas.
- **Panneaux** : `.form-panels` (grille) et `.form-panel` (bloc bordé) ; `.form-panel-progress` pour le panneau teinté par le statut. Colonnes internes : `.form-cols` (2) et `.form-cols-3` (3 dès 560 px de conteneur).
- **Titre** : `.form-title` avec `.form-title-input` (saisie) ou `.form-title-read` (lecture) et `.form-number`. **Étiquette** `.form-label`, **aide** `.form-lead`, **notes** `.form-notes`, **lecture seule** `.form-read`, **pourcentage** `.form-pct-head` + `.form-pct`, **délai** `.form-delay` (`.is-soon`, `.is-late`).
- **Choix de statut ou de catégorie** : `.form-chips` contenant des `.chip.chip-pick` ; la couleur d'une valeur se pose en `--chip-couleur`, `.chip-dot` ajoute la pastille de couleur.
- **Ligne à bascule** (`.form-toggle` + `-icon` + `-text`) : pictogramme, texte et case ; teinte violette quand elle est cochée.
- **Actions** (`.form-actions`) : boutons qui se replient ; `.form-actions-end` aligne à droite, `.form-actions-center` centre, `.form-actions-lead` pousse un bouton à gauche.
- **Liste déroulante** (`.drop`) : `.drop-btn` (déclencheur, `.drop-value` pour son libellé) ou `.drop-field` + `.drop-input` (combobox), `.drop-menu` (`.drop-menu-anchored` pour un panneau posé sous le déclencheur, `.drop-menu-wrap` pour des libellés longs), `.drop-option` (`.is-actif`, `[aria-selected]`, `.has-logo`), `.drop-group`, `.drop-empty`, `.drop-apply`. `.drop-inline` en fait un filtre compact, `.drop-single` un choix unique (coche à droite). Le sélecteur de véhicule (`.vs-*`, avec vignettes) reste un composant à part.

### Badges and Chips
- **Badge** (`.badge`) : pilule, 12 px en 600, fond = couleur du statut (`--badge-color`) à 16 % sur la surface, filet de 1,5 px et pastille de cette couleur, texte d'encre (lisible quelle que soit la couleur choisie) ; `.badge-muted` pour l'absence de statut.
- **Statut éditable** (`.badge-select`) : même habillage, menu natif.
- **Pastille** (`.chip`) : pilule de 12 px en 600 pour une information courte (compteur `.chip-count`, date ou lieu posé sur une photo `.chip-overlay`, teintes `.chip-primary`, `.chip-warm`, `.chip-success`, `.chip-danger`). `.chip-progress` : pastille de pourcentage dont le fond se remplit de `--p` (gélules de phase du Gantt et du planning). `.chip-pick` en fait un bouton de filtre : bordure fine, survol violet, état choisi (`.is-active` ou `aria-pressed`) sur fond violet léger.
- **Centrage au pixel** : une forme dans une forme (pastille et son point, compteur, bascule, barre flottante, onglet actif) a des dimensions en pixels entiers et un espace libre de parité paire (badge 24 px avec point de 8, `.chip` 20 px, `.chip-pick` 28 px, `.liste-chip` 30 px, barre flottante 46 px, vignette de véhicule 34 px). Avec la base de 15 px, des rem donnent des demi-pixels et l'arrondi de peinture décentre la forme intérieure d'un pixel.

### Navigation
- **Panneau latéral** : 268 px, fond blanc, filet à droite ; lien courant en fond violet léger, texte et pictogramme violets en gras ; rail de 76 px une fois replié (languette de repli sur le bord).
- **Onglets** (`.tabs`) : groupe en pilule (rayon 16 px, bordure fine) ; l'onglet actif prend le fond violet et le texte blanc ; défile horizontalement sur téléphone. Dimensions en pixels entiers (`--tab-inset` 4 px, `--tab-h` 38 px, 44 px au toucher) : avec une base de 15 px, des valeurs en rem donneraient des demi-pixels et décentreraient la pilule active d'un pixel.
- **Barre du haut** : titre de page, sélecteur de véhicule, aide, réglages, déconnexion. Sous 900 px : barre d'onglets en bas. Appli installée (PWA) sous 900 px : la barre du haut disparaît (media `display-mode: standalone`) et Aide et Paramètres passent dans le menu du bas, via `a.is-pwa-only` (masqué hors PWA).

### Tableaux
En-têtes en 14 px atténué 600, filets `--rule`, lignes sans zébrure par défaut ; défilement horizontal dans `.table-scroll`. Un liseré gauche de 4 px porte la couleur du statut ; une ligne terminée s'estompe.

### Fenêtres, menus et retours
- **Fenêtre** (`dialog.popover`) : rayon 16 px, `--shadow-pop`, bouton de fermeture de 28 px. `popover-etroit` (28 rem max) pour une fenêtre à un ou deux champs.
- **Toast** : succès sur `tint-success`, erreur sur `tint-rose`, `--shadow-pop`.
- **Barres flottantes** (ajout, Gantt, formulaire, outils, calepinage) : `--shadow-pop`, au-dessus du contenu (`--z-float`).

## Do's and Don'ts

### Do:
- **Do** prendre toute valeur dans les jetons : `--fs-*`, `--lh-*`, `--ls-*`, `--sp-*`, `--radius*`, `--shadow*`, `--dur-*`, `--ease*`, `--z-*`.
- **Do** accompagner chaque statut d'un libellé ou d'un pictogramme, et vérifier le contraste (4,5:1 pour le texte, 3:1 pour les bordures de champ).
- **Do** réutiliser une classe partagée avant d'en créer une ; une nouvelle primitive s'ajoute à ce fichier dans la même modification.
- **Do** vérifier chaque écran en clair et en sombre, à 375 et 1280 px, et lancer `php scripts/design-check.php`.
- **Do** respecter `prefers-reduced-motion` et réserver le mouvement à un retour d'action (150 à 450 ms).

### Don't:
- **Don't** écrire une couleur, une taille, un espacement, un rayon, une ombre ou une durée en dur dans le CSS ou en `style=""`.
- **Don't** ajouter un point de rupture hors de 700 / 900 / 1180 / 1440.
- **Don't** mettre une ombre à une carte au repos, ni un trait coloré épais sur le bord d'une carte arrondie (liseré de statut mis à part).
- **Don't** introduire une seconde famille de caractères ni une police décorative.
- **Don't** utiliser `!important` ni des noms de classe construits par concaténation hors des préfixes déclarés.
- **Don't** porter une information par la seule couleur.
