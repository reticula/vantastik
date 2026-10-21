# Vantastik

*Planifie. Aménage. Roule.*

Application web PHP / MariaDB **multi-véhicules** pour piloter l'aménagement
d'un ou plusieurs vans : phases de chantier, tâches, budget (pièces & coûts),
livraisons et prévision de revente (ROI).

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
| `/` | Tableau de bord du véhicule actif : identité, KPI, répartition des statuts, coûts par poste |
| `/phases` | Phases du chantier, avancement calculé depuis les tâches liées |
| `/taches` | Tâches unifiées — **vue planning** (par phase, avec dates) et **vue liste** (par poste, avec échéance) |
| `/pieces` | Pièces & matériaux : budget prévu/réel, statut, fournisseur |
| `/livraisons` | Suivi des commandes, retards recalculés automatiquement |
| `/menuiserie` | Calepinage des découpes de meubles dans des panneaux (découpes, panneaux repris de Pièces, disposition optimisée) |
| `/couts-par-poste` | Répartition du budget par catégorie |
| `/roi` | Hypothèses de revente + scénarios comparatifs |
| `/vehicule/{id}/edit` | Fiche d'identité du véhicule (marque, VIN, plaque, poids, prix d'achat...) |
| `/vehicule/nouveau` | Ajouter un véhicule (et onboarding si c'est le tout premier) |
| `/parametres` | Liste des véhicules, catégories, listes de statuts/priorités, van d'exemple, sécurité |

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
