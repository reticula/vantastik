# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
Une ou deux personnes qui aménagent leur van elles-mêmes (usage personnel, un seul compte administrateur). Elles planifient à l'ordinateur, puis consultent et saisissent depuis un téléphone dans le van : mains sales, plein soleil, connexion variable. (Confirmé par l'utilisateur ; l'hypothèse « atelier / pro multi-clients » a été écartée.)

## Product Purpose
Vantastik pilote un chantier d'aménagement de van, de bout en bout : phases, tâches, pièces et budget, livraisons, répartition des masses et charge utile, homologation VASP, menuiserie (calepinage), calculateurs d'aménagement, photos, signets, prévision de revente (ROI). Plusieurs véhicules possibles, chacun avec son chantier isolé. Le succès : savoir à tout moment où en est le chantier, ce qu'il reste à acheter, à poser, à payer.

## Positioning
Un outil de chantier propre à l'aménagement de van, avec les règles métier intégrées (charge utile, surfaces d'aération NF EN 721, sections de câble, calepinage de panneaux, check-list d'homologation), hébergé par soi-même (PHP + MariaDB, déploiement mutualisé, sans framework ni build front).

## Operating Context
Application web PHP / MariaDB, JavaScript vanilla, fonctionne à la racine d'un domaine ou dans un sous-dossier. Bilingue français (langue source) / anglais, unités métriques ou impériales, formats de date et d'heure réglables. Données stockées en unités métriques. Thème clair et sombre, couleurs principale et de fond personnalisables dans Paramètres.

## Capabilities and Constraints
- Inventaire exhaustif des fonctionnalités à préserver : `FONCTIONNALITES.md` (à la racine).
- Aucune route, aucun id ni aucune donnée utilisée par la logique existante ne doit être supprimé ou renommé ; le JavaScript est couplé au balisage (classes et attributs `data-*`).
- Tout texte d'interface passe par `__()` et `locale/en.po` ; ne jamais comparer un libellé métier à un littéral (voir `src/Vocab.php`).
- Pas de framework ni de build front : CSS et JS à plat, faciles à relire.
- Vouvoiement dans l'interface (décision de l'utilisateur) ; le slogan « Planifie. Aménage. Roule. » reste tel quel comme signature.

## Brand Commitments
Nom « Vantastik », logo (assets/logo-*.svg) et slogan « Planifie. Aménage. Roule. ». Police embarquée : Rethink Sans (400–700 + italique), seule police du système ; Literata est abandonnée.

## Evidence on Hand
Données du van d'exemple (« Bertha ») chargeables depuis Paramètres ; photos de démonstration dans `demo-assets/` ; captures de référence avant refonte dans `H:\Stratis\van-snapshots\` (HTML fr/en, captures claires et sombres à 375/768/1280 px, états interactifs).

## Product Principles
- Lisible en plein soleil, utilisable d'une main sur téléphone.
- Les chiffres (coûts, masses, dates) passent avant l'ornement.
- Ne jamais perdre de données en silence : tout enregistrement qui échoue doit se voir.
- La refonte change l'apparence, jamais le comportement.

## Accessibility & Inclusion
Viser WCAG 2.2 AA : contraste ≥ 4,5:1, cibles tactiles ≥ 44 px sur mobile, statuts jamais portés par la seule couleur, `prefers-reduced-motion` respecté, navigation clavier complète.
