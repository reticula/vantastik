# Vantastik

*Planifie. Aménage. Roule.*

Application web PHP / MariaDB **multi-véhicules** pour piloter l'aménagement
d'un ou plusieurs vans : phases de chantier, tâches (avec frise Gantt),
budget (pièces & coûts), livraisons, répartition des masses, check-list
d'homologation, 20 calculateurs (électricité, eau, gaz, isolation…),
calepinage de menuiserie, galerie photos, signets, bloc-notes et prévision
de revente (ROI). Disponible en français et en anglais, installable sur
téléphone (PWA).

## Démarrer en local

```bash
powershell -File scripts/start-db.ps1       # démarre MariaDB
powershell -File scripts/init-db.ps1        # crée la base/l'utilisateur + le schéma (une seule fois)
php database/seed.php                       # crée un véhicule d'exemple avec son chantier complet (base vide)
powershell -File scripts/start-server.ps1   # démarre l'appli sur http://localhost:8000
```

Connexion : email admin défini dans `.env` (`ADMIN_EMAIL`), mot de passe
défini lors de la mise en place. Il se change directement depuis Paramètres →
Sécurité (ou, en secours, via `php scripts/set-admin-password.php`).

## Déployer sur son propre serveur

1. Dépose tous les fichiers du projet tels quels à la racine du site
   (Apache avec `mod_rewrite`). Aucune configuration de vhost particulière
   n'est nécessaire : `index.php`, `install.php`, `assets/` et `uploads/`
   vivent directement à la racine, et le `.htaccess` fourni bloque l'accès
   direct à `.env`, `src/`, `config/`, `database/`, etc. C'est la disposition
   la plus simple à déployer sur un hébergement mutualisé (pas d'accès à la
   configuration du vhost, dépôt FTP direct dans le dossier servi).
2. Ouvre immédiatement `https://ton-domaine/install.php` : l'installateur
   vérifie les prérequis, crée la base et le compte administrateur. **Fais-le
   tout de suite après le dépôt des fichiers** : tant que `.env` n'existe pas,
   n'importe qui trouvant cette URL peut créer le compte admin. Une fois
   l'installation terminée, la page se verrouille toute seule (pour la
   relancer, il faut supprimer `.env` manuellement sur le serveur).
3. Utilise HTTPS si possible : le cookie de session est marqué `Secure`
   automatiquement dès que la requête arrive en HTTPS.

L'application fonctionne aussi bien installée à la racine du domaine (ex.
`https://exemple.fr/`) que dans un sous-dossier (ex. `https://exemple.fr/van/`,
cas fréquent en mutualisé où le domaine sert déjà autre chose). Le sous-dossier
est détecté automatiquement ; si jamais ce n'était pas le cas sur un hébergeur
particulier, force-le avec `BASE_PATH=/van` dans `.env`.

## Structure

- `index.php` — front controller ; `install.php` — installateur web ; `router.php` — routeur du serveur de dev
- `assets/` — CSS/JS ; `uploads/` — photos véhicules/galerie (créés/protégés automatiquement)
- `src/` — bootstrap, contrôleurs (fonctions par entité), helpers, routeur, graphiques SVG
- `views/` — templates PHP (layout, pages, formulaires partagés `_form.php`)
- `database/` — `schema.sql` (DDL) et `seed.php` (véhicule + chantier d'exemple)
- `config/` — chargement `.env` et connexion PDO
- `locale/` — catalogues de traduction : `en.po` (anglais), `messages.pot` (modèle vide) ; `src/I18n.php` et `assets/i18n.js` les chargent
- `scripts/` — scripts PowerShell (DB, serveur, usage local Windows) et utilitaires PHP (mot de passe)

Tout vit à plat à la racine du projet (pas de dossier `public/` séparé) : plus
simple à déployer sur un hébergement qui ne permet pas de configurer la racine
web. `src/`, `views/`, `config/`, `database/`, `scripts/` et `storage/` sont
protégés par le `.htaccess` racine, qui doit rester actif (`mod_rewrite`
disponible et `.htaccess` autorisé). Pas de framework ni de build front : PHP
simple + CSS/JS vanilla, pensé pour rester facile à relire et modifier soi-même.

## Multi-véhicules

Toutes les données de chantier (phases, tâches, pièces & coûts, livraisons,
catégories, ROI) appartiennent à un véhicule précis. Le sélecteur dans la
barre du haut change le véhicule actif (mémorisé en session) ; le bouton
**+** à côté ouvre la création d'un nouveau véhicule. Chaque véhicule a son
propre chantier, entièrement indépendant des autres. Seuls le vocabulaire
d'interface (statuts/priorités, gérés dans Paramètres) sont partagés entre
tous les véhicules.

## Pages

| Route | Contenu |
|---|---|
| `/` | Tableau de bord du véhicule actif : identité, KPI, statuts, prochaines échéances, pièces à payer, coûts par poste, masses, kilométrage, dernières photos |
| `/phases` | Phases du chantier : synthèse, **frise Gantt** (glisser / redimensionner les barres, zoom, annuler / rétablir) et liste ; avancement calculé depuis les tâches |
| `/taches` | Tâches : synthèse, **frise Gantt**, planning (par phase) et liste (par poste) ; alertes, priorités, glisser-déposer, clic droit |
| `/pieces` | Pièces & matériaux : synthèse, vues par catégorie, par fournisseur, liste et **coûts par poste** (prévu / réel / écart) ; poids et consommation par pièce, extraction depuis une URL |
| `/livraisons` | Suivi des commandes : synthèse, liste et vue par statuts (glisser-déposer), retards recalculés automatiquement |
| `/repartition-masses` | Charge utile, centre de gravité avant/arrière et gauche/droite, schéma du van par zones, pièces les plus lourdes ou à compléter |
| `/homologation` | Check-list VASP (DREAL), activable par véhicule : avancement, catégories, notes, impression |
| `/menuiserie` | Panneaux (repris de Pièces), découpes et **calepinage** optimisé (feuilles multiples, import, sauvegardes) |
| `/outils` | **20 calculateurs** avec sauvegardes nommées : électricité (câble, bilan, batterie, solaire, recharge, onduleur, éclairage, fusible, différentiel, WVA), aération, ventilation, chauffage, gaz, eau, isolant, feutrine, charge… |
| `/galerie` | Photos du chantier : par phase ou par date, favoris, diaporama, comparaison avant / après, actions groupées |
| `/signets` | Liens et idées d'achat : extraction depuis une URL, catégories, statuts, épinglage |
| `/bloc-notes` | Listes libres avec images, rappels, duplication, conversion d'un élément en tâche ou en pièce |
| `/roi` | Hypothèses de revente + scénarios comparatifs |
| `/vehicule/{id}/edit` | Fiche du véhicule : profil (VIN décodé localement, plaque, poids, achat), **fiche constructeur** avec plan du van à l'échelle, suivi kilométrique |
| `/vehicule/nouveau` | Ajouter un véhicule (et onboarding si c'est le tout premier) |
| `/parametres` | Catégories, listes de statuts / priorités, langue et formats, couleurs du site, van d'exemple, sécurité, mise à jour de l'appli |
| `/aide` | Aide intégrée : rubriques illustrées et recherche |

Tant qu'aucun véhicule n'existe, l'appli redirige vers un onboarding
(`/vehicule/nouveau?onboarding=1`) qui propose de charger un van d'exemple
rempli pour découvrir l'appli, ou de créer directement son propre van.

## Choix de conception

- **Tâches unifiées** : une seule table `tasks` alimente les deux vues (vue
  planning par phase, vue liste par poste) — une tâche peut être rattachée à
  une phase, à un poste, aux deux, ou ni l'un ni l'autre, sans double saisie.
- **Listes de valeurs administrables** : statuts et priorités (avec couleur
  d'étiquette) sont gérés depuis `/parametres` — sans toucher au code pour
  ajouter une valeur.
- **Calculs dynamiques** : avancement, écarts, jours de retard/restants et
  ROI sont recalculés à chaque affichage (au lieu de formules figées), donc
  toujours à jour.
- **Installable (PWA)** : l'appli s'installe sur le téléphone ; le Bloc-notes,
  les Tâches et les Outils restent consultables hors connexion (les
  modifications sont alors refusées avec un message plutôt que perdues).
- **Thème et couleurs** : thème clair / sombre, palette personnalisable
  depuis Paramètres avec contrôle de contraste.
- **Mise à jour intégrée** : Paramètres → Mise à jour récupère la dernière
  version publiée sur GitHub (Releases) et l'applique.
- **Accès protégé** par un compte unique (email + mot de passe), pensé pour
  un usage personnel exposé au réseau local ou à internet. Mot de passe
  modifiable directement depuis Paramètres.
- **Multi-véhicules** : chaque van suivi a sa propre fiche d'identité
  (marque/modèle/motorisation, VIN, plaque, dates, prix d'achat, PTAC/poids
  à vide avec charge utile calculée) et son propre chantier complet, isolé
  des autres véhicules. Le VIN est décodé
  **localement** (table WMI ISO 3780 embarquée, aucun service tiers) pour
  suggérer pays/constructeur. Il n'existe pas d'API publique gratuite de
  recherche par plaque en France (données SIV non ouvertes) — la plaque
  reste donc en saisie manuelle.
- **Van d'exemple isolé** : le jeu de données de démonstration vit sous un
  véhicule dédié (marqué comme tel), chargeable/supprimable à tout moment
  depuis l'onboarding ou Paramètres, sans jamais toucher aux véhicules réels
  de l'utilisateur.

## Internationalisation

L'appli est disponible en **français** (langue source) et en **anglais**. Les
réglages se font dans Paramètres → Personnalisation → « Langue et formats » :
langue, unités (métriques ou impériales), format de l'heure (24 h / 12 h) et
format de date. Ils sont mémorisés dans `.env` (`APP_LANG`, `APP_UNITS`,
`APP_TIME_FORMAT`, `APP_DATE_FORMAT`). **En base, les grandeurs physiques
restent toujours en unités métriques** : seuls l'affichage et la saisie sont
convertis. Le van d'exemple est créé dans la langue active au moment du
chargement (les données saisies ou chargées en base ne sont jamais traduites
après coup).

### Catalogues `.po`

Comme avec gettext, **le texte français est le msgid** : `__('Texte')` renvoie
le texte tel quel en français, et sa traduction si un catalogue existe. Un
texte absent du catalogue s'affiche en français (la page ne casse jamais).

- `locale/en.po` : catalogue anglais ; `locale/messages.pot` : modèle vide pour une nouvelle langue.
- `php scripts/i18n.php check [fichiers|dossiers]` : textes utilisés dans le code mais absents ou non traduits (`locale/parts/*.po` pris en compte).
- `php scripts/i18n.php sync` : réécrit `en.po` (références recalculées depuis le code, entrées inutilisées retirées) et `messages.pot`.
- `php scripts/i18n.php merge fichier.po…` : fusionne des `.po` partiels dans `en.po`.
- `php scripts/i18n.php stats` : nombre de textes traduits / manquants.

**Ajouter une langue** : copier `locale/messages.pot` vers `locale/<code>.po` et
le traduire, ajouter le code à `I18n::LANGS` (`src/I18n.php`) et, si la règle de
pluriel diffère, l'ajouter dans `I18n::pluralIndex`. Les formats de date/nombre
(`format_number`, `month_name`…) et le fichier `assets/i18n.js` sont à compléter
de la même façon.

**Nouvelles lignes du journal des modifications** : les lignes de
`CHANGELOG.txt` (sans le « - » initial) sont des msgid, traduits à l'affichage
par `changelog_html()`. Une ligne ajoutée à la livraison s'affiche en français
tant qu'elle n'est pas traduite : lancer `php scripts/i18n.php sync`, puis
renseigner sa traduction dans `locale/en.po`.

### Conventions pour le code

- PHP : `__('Texte')` (brut), `__h('Texte')` (échappé HTML), `__f('Texte %s', $x)` (sprintf), `_x('Annuler', 'historique')` (contexte), `_n('%d pièce', '%d pièces', $n)` / `_nf()` (pluriels).
- JS : `__()`, `_x()`, `_n()` et l'objet `I18N` (`I18N.formatNumber`, `I18N.formatDate`, `I18N.unit.*`…) ; une entrée du `.po` référencée depuis un `.js` est envoyée au navigateur automatiquement.
- **Un seul littéral par appel**, sans concaténation ni variable dans le texte : utiliser `%s`/`%d` et passer les valeurs en arguments (les traducteurs ont besoin de phrases entières).
- Ne jamais traduire une valeur qui pilote la logique (statut, priorité, valeurs d'`<option>`, SQL) mais afficher `__($valeur)` et **déclarer toutes les valeurs possibles** dans `src/i18n-declare/*.php` (fichiers jamais exécutés, lus par `scripts/i18n.php`).
- **Vocabulaire métier** (statuts, priorités, carburants, catégories par défaut) : la base stocke ces valeurs dans la langue choisie à l'installation (« Livré » ou « Delivered »). Le code ne les compare **jamais** à un littéral : il passe par `src/Vocab.php` (`Vocab::is($statut, 'delivered')`, `Vocab::isAny()`, `Vocab::sqlIn('statut', ['delivered'], true)`, `Vocab::stored($pdo, 'statut_piece', 'delivered')` pour écrire, `Vocab::fuels()`), et en JS par `I18N.vocab.is/isAny/key/label/optionValue`. Un nouveau terme se déclare dans `Vocab::TERMS` (clé => français, anglais) et, pour une liste administrable, dans `Vocab::LISTS`. `php scripts/i18n.php vocab` liste les libellés encore écrits en dur dans la logique (doit rester vide).
- Dates, nombres et unités : `format_date()`, `format_time()`, `format_number()`, `unit_fmt()` / `unit_val()` / `unit_input()` / `unit_parse()` (jamais de `date('d/m/Y')` ni de `number_format` en dur).

### Tester

- `DB_DATABASE=van_en php scripts/make-test-db.php en` : (re)crée une base de test 100 % anglaise (schéma, listes, catégories, van d'exemple) — la base doit exister et être accessible à `DB_USERNAME` ; le script refuse la base de `.env`. Rendre ensuite une page dessus : `DB_DATABASE=van_en php scripts/render-page.php "/taches" --lang=en`.
- `php scripts/render-page.php "/pieces?vue=liste" --lang=en --scan` : rend une page en CLI (options `--units=imperial --time=12h --date=mdy`) et liste les textes qui paraissent encore français.
- `bash scripts/fr-regression.sh <dossier-de-référence> <urls…>` : vérifie que le rendu français reste identique à des pages de référence (`scripts/snapshot-pages.sh` les génère).
