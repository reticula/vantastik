# Vantastik — Inventaire des fonctionnalités (avant refonte design)

Branche : `refonte-design` (créée depuis `main`, version 0.19.3). Aucun fichier de code n'a été modifié ; ce document est le seul ajout.

**But** : servir de contrat de non-régression pendant la refonte visuelle. Le design change, le comportement ci-dessous doit rester identique.

**Sources** : routes de `index.php`, vues `views/`, scripts `assets/*.js`, `assets/style.css`, `README.md`, `CHANGELOG.txt`. Inventaire fait par lecture du code, **sans avoir déroulé chaque parcours dans le navigateur** : les points marqués « à confirmer » sont des déductions du code.

---

## 0. Moyens de vérification disponibles

| Moyen | Ce qu'il couvre | Statut |
|---|---|---|
| **Tests automatisés (PHPUnit, Jest, Playwright…)** | — | **Aucun** (pas de dossier `tests/`, pas de CI vue dans le dépôt) |
| `scripts/snapshot-pages.sh <dossier>` | Instantané HTML de ~50 pages GET (toutes les pages principales, leurs vues/onglets, fiches d'édition, 20 outils) | Existant |
| `scripts/fr-regression.sh <dossier-ref> <urls…>` | Compare le rendu HTML actuel à un instantané (jetons CSRF, versions, espaces neutralisés) | Existant — **détecte tout changement de balisage**, donc utile pour voir *ce que la refonte a touché*, pas pour dire qu'il est cassé |
| `php scripts/render-page.php "<url>" [--lang=en --scan]` | Rendu CLI d'une page, détection de textes non traduits | Existant |
| `php scripts/i18n.php check` / `vocab` | Textes non traduits, libellés métier en dur | Existant |
| `scripts/make-test-db.php en` | Base de test 100 % anglaise | Existant |
| **Parcours manuel** sur `localhost:8000` (`.claude/launch.json` → `van-app`) | Tout ce qui est interactif (JS, glisser-déposer, fetch) | Seule option pour le JS |
| **Captures de référence** `assets/aide/<nom>.webp` (87, une par paragraphe de l'Aide) | Aspect visuel de l'existant, prises le 2026-11-01 sur le van d'exemple (thème clair, 2x) | À jour à cette date ; à refaire après une refonte graphique |
| Jeu de données de démo (Paramètres → Van d'exemple, `database/seed.php`) | Remplit toutes les pages pour les tester | Existant |

**Références générées (28/10/2026, hors dépôt, dans `H:\Stratis\van-snapshots\`)** :
- `avant-refonte-fr/` et `avant-refonte-en/` : instantanés HTML de 50 pages (`snapshot-pages.sh`).
- `captures-avant-refonte/{375,768,1280}/` : captures pleine page en PNG, 36 par largeur (login, 34 pages connectées dont 4 outils, page 404), thème clair, mouvement réduit, données du van d'exemple de la base locale. Même jeu en thème sombre dans `captures-avant-refonte-sombre/`. États interactifs (menu burger, fenêtres, menus, onglets, survols, toasts…) dans `captures-etats-interactifs/{clair,sombre}/{375,768,1280}/`. Non couvert : boîtes de confirmation natives du navigateur, formulaires envoyés (aucun POST déclenché), phase en cours du tableau de bord (absente des données actuelles).

**Légende « Vérification »** : `SNAP` = couvert par snapshot-pages/fr-regression ; `MAN` = parcours manuel ; `CAP` = capture comparée à `assets/aide/`.

---

## 1. Structure globale (layout commun, `views/layout.php`)

| Fonctionnalité | Comportement actuel | Vérification |
|---|---|---|
| Barre du haut | Logo (→ `/`), sélecteur de **véhicule actif**, lien Aide, bouton Paramètres (sous-menu reprenant les 5 onglets avec pictogrammes : Personnalisation, Catégories et listes, Sécurité, Données d'exemple, Mise à jour), badge « mise à jour disponible », Déconnexion (avec confirmation) | MAN, CAP |
| Sélecteur de véhicule | Change le véhicule actif (mémorisé en session) ; option « + Ajouter un véhicule » → `/vehicule/nouveau` ; masqué s'il n'y a pas de véhicule | MAN |
| Bouton « Ajouter » | Bouton **rond flottant** en bas à gauche (libellé au survol), identique sur Phases, Tâches, Pièces, Livraisons, Galerie et ROI : ouvre une fenêtre avec le formulaire d'ajout (bookmarklet fournisseur de Pièces compris). Les cartes pointillées ne subsistent que dans Paramètres | MAN |
| Navigation latérale | 12 entrées : Tableau de bord, Véhicule, Phases, Tâches, Pièces & coûts, Livraisons, Répartition des masses, Homologation (**uniquement si activée pour le véhicule**), Menuiserie, Outils, Galerie photos, Signets. **Prévision ROI absente du menu** (page `/roi` accessible par URL) | MAN, SNAP |
| Lien actif | Entrée surlignée selon le chemin courant | MAN |
| Panneau latéral repliable | Bouton réduire / afficher, info-bulle qui change d'intitulé, `aria-expanded` ; **bureau seulement** | MAN, CAP |
| Menu mobile | Bouton burger (`aria-expanded`, `aria-controls`), bouton fermer ; en mobile le menu reprend les liens Aide / Paramètres (avec ses 5 onglets en sous-liens) / Déconnexion | MAN (≤ 900 px) |
| Thème clair / sombre | Interrupteur « Thème sombre » (`data-theme`), appliqué très tôt dans `<head>` (anti-flash) | MAN |
| Version + journal | Bouton `vX.Y.Z` ouvre une fenêtre (popover) avec le changelog traduit ; fermeture par bouton | MAN |
| Alertes de tâche | Bandeau/fenêtre des tâches en alerte : lien vers la tâche, « Me rappeler plus tard », « Désactiver l'alerte » (POST) | MAN |
| Notifications (toasts) | Messages flash après action, avec éventuel bouton d'action, fermables | MAN |
| Confirmations | 25 usages de `data-confirm`, 5 de `data-confirm-word` (saisie d'un mot pour valider), `data-confirm-submit` / `-input` | MAN |
| Conservation du défilement | Position de scroll sauvegardée/restaurée après une action | MAN |
| Filtres | `data-reset-filters` : filtres mémorisés jusqu'à « Réinitialiser » | MAN |
| Page 404 | `views/errors/404.php` + illustration `van-404.webp` | MAN (URL inexistante) |
| Impression | 3 règles `@media print` (à identifier : probablement masses, coûts, aide) — **à confirmer** | MAN (aperçu avant impression) |
| Mouvement réduit | 9 blocs `prefers-reduced-motion` | MAN (réglage OS) |

---

## 2. Authentification et accès

| Page / route | Formulaire (champs) | Comportement | Vérification |
|---|---|---|---|
| `GET/POST /login` | `email`, `password`, `remember` | Connexion compte unique ; case « se souvenir » (cookie `RememberMe`) ; **verrouillage temporaire** après échecs (`LoginThrottle`, message « réessayez dans N minutes ») | MAN |
| `POST /logout` | — | Déconnexion (après confirmation) | MAN |
| `GET/POST /mot-de-passe-oublie` | email | Envoi d'un lien de réinitialisation (nécessite un serveur mail) | MAN |
| `GET/POST /reinitialiser-mot-de-passe` | nouveau mot de passe | Réinitialisation par jeton | MAN |
| Redirection | — | Toute page protégée redirige vers `/login` sans session ; sans véhicule → onboarding | MAN |
| `install.php` | — | Installateur web (prérequis, base, compte admin), se verrouille après installation | MAN (hors périmètre refonte, mais visuel à traiter) |
| CSRF | jeton dans chaque POST (`_csrf`, `<meta csrf-token>`) | Doit rester présent dans tout formulaire/fetch redessiné | SNAP (neutralisé), MAN |

---

## 3. Onboarding et véhicules

| Page | Fonctionnalités | Vérification |
|---|---|---|
| `/vehicule/nouveau` (`?onboarding=1` si premier véhicule) | Choix : **charger le van d'exemple** ou **créer son van** ; formulaire de création (quand marque / modèle / gabarit sont connus, un message annonce la fiche constructeur — disponible dans son onglet après l'enregistrement — avec les cotes clés) | MAN, SNAP |
| `/vehicule/{id}/edit` | **Trois onglets** (hash `#profil`, `#fiche`, `#kilometrage`, sans rechargement) : **Profil** (Caractéristiques, Identification (VIN, plaque…), Achat, Poids & charge utile (PTAC, poids à vide → charge utile calculée), photo du véhicule (envoi / suppression)), **Fiche constructeur** (fiche technique en lecture seule, recalculée en direct d'après marque / modèle / gabarit du profil : plan du van à l'échelle (vue de côté et de dessus, zone de chargement en teinte, cotes surlignées au survol des mesures), tuiles volume utile (avec litres), zone de chargement (jauges en % de l'encombrement), portes dessinées à leurs proportions, entre-roues ; message si aucune fiche connue), **Suivi kilométrique** (repères : kilométrage actuel, parcouru depuis l'achat, rythme en km/mois ; nouveau relevé ; historique avec écart entre relevés et suppression ; graphique « Évolution du kilométrage » sur le tableau de bord) ; suppression du véhicule (fenêtre de confirmation : nombre de phases, tâches, pièces, livraisons, photos, relevés et signets emportés, avertissement s'il s'agit du dernier véhicule, saisie du mot « oui ») ; réglage « homologation active » | MAN, CAP, SNAP |
| `GET /vehicule/decoder-vin?vin=…` | **Appel JSON (fetch)** : décodage local du VIN (pays / constructeur) pendant la saisie | MAN (saisir un VIN type `VF…`) |
| `GET /vehicule/activer/{id}` | Active un véhicule (utilisé par le sélecteur) | MAN |
| Cas limites | Aucun véhicule (onboarding), un seul véhicule (sélecteur masqué), van d'exemple (marqué, supprimable) | MAN |

---

## 4. Tableau de bord (`/`)

Identité du véhicule, **KPI**, « Répartition des statuts (tâches) » (graphique), « Prochaines échéances », phase(s) en cours (avec avancement, lien vers les tâches), « Pièces à payer », « Coûts par poste (prévu / réel) », « Avancement de l'homologation » (si active), « Répartition des masses », « Évolution du kilométrage », « Dernières photos ». Graphiques en **SVG générés côté PHP** (`src/Charts.php`). États : données vides, van d'exemple. Vérification : SNAP, CAP, MAN.

---

## 5. Phases (`/phases`)

| Élément | Comportement | Vérif. |
|---|---|---|
| Vues `?vue=` | **synthese** (mini tableau de bord : avancement global, phases en cours, trophées — défaut), **timeline** (ancien nom `gantt` toujours accepté), **liste** (pastilles de statut avec compteurs servant de raccourcis de filtre, case « payé » en un clic, notes sous le nom, écart en pastille, filet de la couleur du statut) | SNAP, MAN |
| Création | Formulaire `nom`, `statut`, `date_debut`, `date_fin`, `notes` (`POST /phases`) ; bouton flottant « Ajouter une phase » (fenêtre) | MAN |
| Fiche `/phases/{id}/edit` | Mise à jour, suppression (confirmation), retour (`_retour`) | SNAP, MAN |
| Changement de statut / dates inline | `POST /phases/{id}/statut`, `/dates` | MAN |
| Réordonnancement | `POST /phases/reordonner` (glisser, `data-reorder-url`) | MAN |
| **Gantt** | Glisser / redimensionner une barre (`POST /phases/{id}/gantt-dates`), zoom (semaine, mois, trimestre, année ; raccourcis **W M Q A T**), sélecteur de mois, « Aujourd'hui », défilement horizontal, repli des phases terminées, **annuler / rétablir** (Ctrl+Z / Ctrl+Maj+Z / Ctrl+Y), info-bulle au survol, annonce lecteur d'écran (`aria-live`) | MAN uniquement |
| Avancement | Calculé depuis les tâches liées ; statut auto selon tâches (`phase_completer_si_taches_terminees`) | MAN |
| Fenêtre « Tâches — {phase} » | Voir et changer le statut d'une tâche sans quitter la page | MAN |

---

## 6. Tâches (`/taches`)

| Élément | Comportement | Vérif. |
|---|---|---|
| Vues `?vue=` | **synthese** (mini tableau de bord : à traiter, semaine, statuts, avancement par phase, priorités — défaut), **timeline** (ancien nom `gantt` toujours accepté), **planning** (par phase), **liste** (par poste, groupée par urgence quand triée par échéance) | SNAP, MAN |
| Formulaire | `titre`, `phase_id`, `categorie_id`, `statut`, `priorite`, `date_debut`, `echeance`, `pct_termine`, `alerte`, `notes` ; suppression depuis la fiche | MAN |
| Changements rapides | Statut, priorité (badge pleins en violets), dates, depuis les listes (`POST …/statut`, `/priorite`, `/dates`) | MAN |
| **Timeline** | Glisser/redimensionner (`/gantt-dates`) ; **glisser verticalement** pour changer de ligne / rattacher à une autre phase (`/gantt-attributs`) ; tâches sans date à déposer sur la frise ; **clic droit** : statut, priorité, supprimer (`/gantt-supprimer`) ; clic sur zone vide pour créer ; repli de phases ; masquer phases terminées ; undo/redo ; info-bulle | MAN |
| Alertes | Reporter / désactiver (voir §1) | MAN |
| Vue « planning » | Cartes en colonnes avec **glisser-déposer entre colonnes de statut** (annulable) — **à confirmer** quelle vue exacte porte ce comportement | MAN |
| Rattachement | Tâche liée à phase, poste, les deux ou aucun | MAN |

---

## 7. Pièces & coûts (`/pieces`)

| Élément | Comportement | Vérif. |
|---|---|---|
| Vues `?vue=` | **synthese** (mini tableau de bord : budget, reste à payer, statuts, puis budget par poste, postes en dépassement et fournisseurs sur une même ligne — défaut), **categorie** (groupes repliables avec nombre de pièces, montants, avancement livraisons), **fournisseur** (une carte par fournisseur : total, pièces payées, case « payé » et statut modifiables sur place, reste à payer ; tri des fournisseurs `?ordre=nom|montant|apayer`), **liste** (pastilles de statut à compteurs en raccourcis de filtre, case « payé » en un clic), **couts** (coûts par poste : tuiles, tableau prévu / réel / écart, camembert) | SNAP, MAN |
| Formulaire | `nom`, `categorie_id`, `fournisseur`, `quantite`, `cout_unit_prevu`, `cout_unit_reel`, `statut`, `paye`, `poids_actif`, `poids_unitaire_kg`, `conso_w`, `notes` | MAN |
| **Extraction depuis une URL** | `POST /pieces/extraire` (fetch JSON) pré-remplit le formulaire | MAN |
| Rapide | Statut, poids, exclusion du poids (`/statut`, `/poids`, `/poids-exclu`) | MAN |
| Règle métier | Pièce « Livré » → ses livraisons passent « Livré » (date du jour si absente) ; lien « Voir la livraison » dans la fiche | MAN |
| Catégories | Pastille colorée par poste (gérée dans Paramètres) | CAP |
| Cartes | Rangées en colonnes sans trou (masonry/colonnes CSS) | CAP, MAN responsive |

---

## 8. Livraisons (`/livraisons`)

Vues `?vue=` : **synthese** (mini tableau de bord : en route, en retard, statuts, prochaines arrivées, délais, fournisseurs — défaut), **liste** filtrable (pastilles de statut avec compteurs, filet de couleur, retard en pastille) et **vue par statuts** (une colonne par statut, cartes avec frise commande → livraison, **glisser-déposer pour changer de statut**). Fenêtre d'ajout/modification (même présentation que celles des tâches et des pièces : article en titre, statut en pastilles de couleur avec durée et délai avant la livraison prévue, dates côte à côte) : `article`, `fournisseur`, `statut`, `date_commande`, `date_livraison_prevue`, `date_livraison_reelle`, `notes` + bloc « Pièces liées ». Retards **recalculés à l'affichage** ; statut déduit des dates (appliqué à la validation de la date, pas à chaque frappe). États vides : « Aucune livraison ne correspond à ces filtres », colonne « Aucune livraison ». Routes POST : statut, dates, mise à jour, suppression. Vérification : SNAP, MAN.

---

## 9. Pages d'analyse du véhicule

| Page | Fonctionnalités | Vérif. |
|---|---|---|
| Pièces & coûts › onglet « Coûts par poste » (`?vue=couts`, ancienne page `/couts-par-poste` supprimée) | Trois repères (budget des postes avec reste à dépenser, écart sur achats, postes en dépassement) ; pastilles d'état avec compteurs (`?etat=depasse\|en_cours\|a_venir`) et tri (`?tri=depense\|ecart\|nom`) ; tableau budget / dépensé / consommation / écart en pastille avec total ; camembert « Répartition du budget prévu » ; état vide « Aucune pièce enregistrée ». L'écart compare la dépense réelle au prévu des seules pièces déjà achetées (même calcul que la synthèse). La synthèse reprend « Budget par poste » et « Postes en dépassement » | SNAP, MAN |
| `/repartition-masses` | `?onglet=synthese\|repartition\|a-completer\|exclues` ; **synthèse** (défaut : 4 tuiles — charge utile, équilibre (centre de gravité avant/arrière et gauche/droite avec verdict en clair), pièces les plus lourdes, pièces à compléter — puis schéma du van horizontal en lecture seule, simulation 2 passagers), **repartition** (« Par zone » : « Schéma du van » par zones, clic = filtre cumulatif, charge utile en une ligne, simulation 2 passagers, « Toutes les pièces pesées » avec part de poids en barre, édition de pièce en fenêtre, tableaux en cartes sur téléphone) ; **a-completer**, **exclues** (les trois onglets à liste partagent la barre recherche + catégories + zones ; compteurs d'onglets = totaux réels, indépendants des filtres) | SNAP, MAN, CAP |
| `/homologation` | Check-list VASP (DREAL) : tuiles de synthèse (avancement en anneau + imprimer, prochaine étape, répartition par catégorie), « Votre DREAL », catégories repliées en cartes à points (statut à faire / fait / non concerné, note), « Ajouter un point » ; **enregistrement par fetch** (`POST /homologation/enregistrer`, file d'envoi séquentielle, état « Enregistrement… ») ; visible seulement si activée | MAN (activer dans la fiche véhicule) |
| `/roi` | Hypothèses de base (`POST /roi/hypotheses`), scénarios (`nom`, `ordre`, `mult_cout_total`, `mult_valeur_revente` ; création, édition, suppression) ; **hors menu** | SNAP, MAN |

---

## 10. Outils (`/outils`, `/outils/{id}`)

Page d'index avec onglets thématiques (`data-outils-tab`, ancres) et tuiles animées (`data-anim`). **20 calculateurs** : `wva`, `cable`, `bilan`, `batterie`, `solaire`, `recharge`, `onduleur`, `eclairage`, `fusible`, `differentiel` (électricité) ; `aeration`, `diametre`, `ventilation`, `chauffage`, `gaz`, `eau` ; `isolant`, `feutrine` ; `charge`. Étiquette « nouveau » pour les outils ajoutés récemment (`ajout`). Chaque outil : formulaire à calcul en direct côté JS (`assets/outils.js`, ~2 960 lignes), **sauvegardes nommées** (créer / renommer / supprimer : `POST /outils/{id}/sauvegardes`, `/outils/sauvegardes/{id}/supprimer`, `/renommer`, réponse JSON), unités métriques/impériales, pré-remplissage depuis le véhicule. La page `show.php` contient **27 formulaires** (2 190 lignes). Vérification : SNAP (21 pages), MAN (saisir des valeurs, comparer le résultat avant/après refonte — **les formules ne doivent pas bouger**).

---

## 11. Menuiserie (`/menuiserie`)

Onglets `?onglet=panneaux|decoupes|calepinage`. Panneaux (repris de Pièces, synchronisation `POST /menuiserie/panneaux/{id}/synchroniser`), découpes, réglages, **envoi de la masse** vers Pièces, création de tâche, **calepinage** (optimisation de découpe, `assets/calepinage*.js`, worker Web `calepinage-worker.js`, import) : enregistrer, charger (`GET /menuiserie/calepinages/{id}` JSON), supprimer ; feuilles multiples, glisser, annuler d'abandon. Présentation : onglets dans l'en-tête à droite du titre, aide « Comment ça marche ? » en bouton flottant (Panneaux et Découpes), barre d'outils du calepinage flottante en bas à droite, totaux du calcul en tuiles, tableaux restylés, fenêtres (import, reprise depuis Pièces & coûts, nom du calepinage, tâche, forme, générateur de meuble) en popovers standard. Vérification : SNAP (3 onglets) + MAN approfondi (le calepinage est un module JS lourd, ~3 600 lignes).

---

## 12. Galerie (`/galerie`) et Signets (`/signets`)

| Page | Fonctionnalités | Vérif. |
|---|---|---|
| Galerie | **Résumé en tuiles** (total de photos et période, tuile **Favoris** qui sert de filtre, tuile « Revivre le chantier » avec **diaporama** et **photo au hasard**), pastilles de phases, tri, vue « Par phase » (cartes à deux colonnes : infos de la phase à gauche, photos à droite, repliables) ou « Par date » (frise par mois), **barre d'actions groupées flottante** (comparer avant / après, modifier, supprimer, annuler) ; fenêtres d'ajout (zone de **glisser-déposer**), de modification d'une photo et de modification groupée bâties comme les autres fenêtres ; envoi multiple (`photos[]`, `legende[]`, `date_prise[]`, `phase_id[]`, `task_id[]`), groupement par phase, **favori** (fetch `data-fav-url`), édition d'une photo, **sélection multiple** → modifier / supprimer en lot, vue « Avant / après », visionneuse (lightbox — à confirmer), état vide illustré | MAN, SNAP |
| Signets | Cartes (`titre`, `url`, `description`, `prix`, `categorie_id`, `statut`, `task_id`, `epingle`, `image_fichier`, `supprimer_image`) ; **extraction depuis URL** (`POST /signets/extraire`, fetch) ; **épingler** ; changer statut / catégorie (fetch `/signets/{id}/categorie`, y compris en glissant une carte sur une pastille ou une section de catégorie) ; filtres (recherche, listes déroulantes catégorie et statut à choix multiples, tri, vue grille / liste) ; suppression. Présentation : sections repliables par catégorie (nombre de signets), trois étapes illustrées quand la bibliothèque est vide ; l'ajout d'un lien (bouton rond « + » en bas à gauche, comme les autres pages) ouvre une fenêtre : adresse à coller ou déposer (collage Ctrl+V et glisser-déposer sur la page possibles, bookmarklet de secours), puis fiche à confirmer une fois le lien analysé ; la modification (avec Supprimer) est une fenêtre comme les autres (pastilles statut / catégorie) | MAN, SNAP |

---

## 13. Paramètres (`/parametres`) et Aide (`/aide`)

**Paramètres** : liste des véhicules ; **onglets** `categories`, `donnees`, `maj`, `personnalisation`, `securite` (`data-tab` / `data-tab-panel`) ; catégories budgétaires (créer, renommer, couleur, réordonner, supprimer) ; listes statuts / priorités (créer, éditer, couleur, réordonner, supprimer) ; **Langue et formats** (tuile violette récapitulant la langue et les formats actifs + carte de choix en pastilles : langue, unités, 12/24 h, format de date → `.env`) ; **Couleurs du site** (tuile violette avec Enregistrer / Réinitialiser, une carte par palette claire et sombre, personnalisation avec aperçu en direct, contrôle de contraste, annuler/rétablir, réinitialiser) ; Van d'exemple (trois colonnes de même hauteur : tuile violette « Bertha » (statut Chargé le … / Non chargé, bouton Charger ou « Voir Bertha » qui active le véhicule), carte étroite Recharger (remise à l'état d'origine, véhicule actif conservé, confirmation) / Supprimer (confirmation), compteurs du contenu en tuiles cliquables vers Phases, Tâches, Pièces, Livraisons, Galerie, Signets (activent Bertha, redirection `?vers=` limitée à une liste fermée) ; avant chargement, les tuiles montrent un aperçu des volumes créés (chargement joué à blanc puis annulé, mis en cache)) ; **sécurité** (tuile violette du compte : e-mail de connexion et état de la validation par code ; carte e-mail sur violet clair, carte mot de passe avec jauge de force : mot de passe, e-mail admin avec code de confirmation, annulation) ; **mise à jour** (tuile violette « version installée » + état à gauche (1/3) avec la zone de dépôt de l'archive .zip dessous (nom du fichier choisi), application de la mise à jour détectée, journal des modifications en frise repliable à droite (2/3)). 15 formulaires. Vérification : SNAP, MAN.

**Aide** : en-tête (tuile violette + accès rapide), sommaire à pastilles qui met en avant la rubrique lue (défilement), **recherche** (`data-aide-empty` : « Aucune rubrique ne correspond »), 19 rubriques découpées en blocs « texte | capture » (87 emplacements, chaque capture en vis-à-vis du paragraphe qu'elle illustre ; fichier `assets/aide/<nom>.webp`, cadre « Capture à venir » tant qu'il n'existe pas), apparition progressive des blocs. Vérification : SNAP, MAN.

---

## 14. Transversal

| Domaine | État actuel | Vérif. |
|---|---|---|
| **Internationalisation** | fr (source) + en ; tout texte via `__()` / `locale/en.po` ; JS via `assets/i18n.js`. Les nouveaux textes de la refonte doivent suivre la même règle | `i18n.php check`, `render-page.php --scan` |
| **Unités / formats** | Métrique / impérial, 24 h / 12 h, formats de date ; stockage toujours métrique | MAN (Paramètres) |
| **Appels réseau (fetch)** | Vers : `/taches/{id}/{statut,priorite,dates,gantt-*}`, `/phases/{id}/gantt-dates`, `/phases/reordonner`, `/pieces/extraire`, `/pieces/{id}/*`, `/vehicule/decoder-vin`, `/signets/extraire`, `/signets/{id}/categorie`, `/galerie/{id}/favori`, `/outils/*sauvegardes*`, `/menuiserie/calepinages*`, `/homologation/enregistrer`, mises à jour de couleurs. Réponses JSON ; échecs silencieux dans plusieurs cas (`.catch(function(){})`) | MAN + onglet Réseau |
| **États** | Vide, chargement (« Enregistrement… »), erreur (toasts), confirmation, désactivé (bouton pendant envoi), verrouillage de connexion | MAN |
| **Responsive** | Points de rupture CSS : 420, 480, 560, 600, 639/640, 700, 760, 767, 860, 900, 1099/1100, 1200, 1440 px. Rupture principale : **≤ 900 px** (burger, barre d'actions masquée, panneau latéral replié) ; mise en page deux colonnes dès 1100 px | CAP à 375 / 768 / 1280 / 1440 |
| **Accessibilité repérée** | `aria-label` sur sélecteurs et boutons icônes, `aria-expanded` / `aria-controls` sur burger et panneau, `aria-live` sur le Gantt, raccourcis clavier Gantt, `prefers-reduced-motion` | MAN clavier + lecteur d'écran |
| **Thème** | Variables CSS, `data-theme="dark"`, couleurs d'accent personnalisables (stockées côté serveur) | MAN |
| **Technique** | PHP sans framework, CSS 5 882 lignes, JS vanilla (`app.js` 5 453 lignes), pas de build front | — |

---

## 15. Points d'attention pour la refonte

1. **Aucun test automatisé** : le filet de sécurité est manuel + snapshots HTML. Prévoir la ligne de base avant de toucher au CSS/HTML.
2. **JS couplé au balisage** : `app.js` / `outils.js` / `calepinage.js` s'appuient sur des classes et attributs `data-*` (`data-tab`, `data-confirm`, `data-reorder-url`, `data-fav-url`, `data-task-id`, `data-gantt-*`…). Les renommer casse le comportement sans erreur visible.
3. **Gantt, calepinage, outils** = zones à plus fort risque (interactions complexes, vérifiables seulement à la main).
4. **Textes** : tout nouveau libellé doit passer par `__()` + `locale/en.po`.
5. **Sans vérification faite** : les éléments marqués « à confirmer » (impression, vue tâches avec glisser-déposer, visionneuse galerie) sont à valider en navigateur.
6. **Fichiers non suivis par git** laissés tels quels : `assets/_tmp13.gif`, `inspect.html` (scratch), `graphify-out/` (sortie graphify). À décider avant tout commit.
