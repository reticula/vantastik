<?php
// Page d'aide statique : une section (carte) par page ou fonctionnalité transverse, listées dans
// le sommaire à gauche. Le champ de recherche (voir le bloc "Aide" dans assets/app.js) masque les
// sections et les entrées du sommaire qui ne contiennent pas le texte saisi — purement côté
// navigateur, rien n'est envoyé au serveur.
$sections = [
    'premiers-pas' => ['Premiers pas', 'sparkles'],
    'navigation' => ['Navigation & interface', 'menu'],
    'gestes' => ['Gestes communs', 'pencil'],
    'tableau-de-bord' => ['Tableau de bord', 'layout-dashboard'],
    'vehicule' => ['Véhicule', 'van'],
    'phases' => ['Phases', 'layers'],
    'taches' => ['Tâches', 'list-checks'],
    'gantt' => ['Diagrammes de Gantt', 'calendar'],
    'pieces' => ['Pièces & coûts', 'shopping-cart'],
    'livraisons' => ['Livraisons', 'package'],
    'automatismes' => ['Synchronisations automatiques', 'refresh-cw'],
    'masses' => ['Répartition des masses', 'weight'],
    'outils' => ['Outils', 'wrench'],
    'galerie' => ['Galerie photos', 'image'],
    'signets' => ['Signets', 'bookmark'],
    'couts' => ['Coûts par poste', 'euro'],
    'roi' => ['Prévision ROI', 'trending-up'],
    'parametres' => ['Paramètres', 'settings'],
    'compte' => ['Compte & sécurité', 'lock'],
];

// Capture d'écran d'une page (assets/aide/<nom>.webp, 2x, prises sur le van d'exemple « Bertha ») ;
// un clic l'ouvre en taille réelle dans un nouvel onglet.
$capture = function (string $nom, string $legende): void {
    $src = '/assets/aide/' . $nom . '.webp';
    ?>
    <figure class="aide-capture">
        <a href="<?= h($src) ?>" target="_blank" rel="noopener" title="Agrandir la capture">
            <img src="<?= h($src) ?>" alt="<?= h($legende) ?>" loading="lazy" width="1120" height="700">
        </a>
        <figcaption><?= h($legende) ?></figcaption>
    </figure>
    <?php
};
?>
<div class="toolbar">
    <h1><?= icon('help-circle') ?> Aide</h1>
</div>
<p class="text-muted aide-intro">Le fonctionnement de chaque page de <?= h(APP_NAME) ?>, avec les automatismes qui relient les pages entre elles. Utilisez le sommaire ou la recherche pour aller directement à ce qui vous intéresse.</p>

<div class="aide-layout">
    <aside class="aide-sommaire">
        <div class="search-field aide-search">
            <input type="search" placeholder="Rechercher dans l'aide…" data-aide-search aria-label="Rechercher dans l'aide">
            <span class="search-field-btn" aria-hidden="true"><?= icon('search') ?></span>
        </div>
        <nav aria-label="Sommaire de l'aide">
            <?php foreach ($sections as $ancre => [$titre, $icone]): ?>
                <a href="#<?= h($ancre) ?>" data-aide-link="<?= h($ancre) ?>"><?= icon($icone) ?> <?= h($titre) ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="aide-contenu">
        <p class="card empty-state" data-aide-empty hidden>Aucune rubrique ne correspond à cette recherche.</p>

        <section class="card aide-section" id="premiers-pas" data-aide-section>
            <h2><?= icon('sparkles') ?> Premiers pas</h2>
            <p><?= h(APP_NAME) ?> sert à piloter l'aménagement d'un ou plusieurs vans : planning (phases et tâches), budget (pièces et coûts), commandes (livraisons), poids embarqué, photos, liens utiles et estimation de la revente.</p>
            <h3>Premier lancement</h3>
            <p>Tant qu'aucun véhicule n'existe, l'application affiche un écran de bienvenue avec deux choix :</p>
            <ul>
                <li><strong>Découvrir avec un van d'exemple</strong> : charge « Bertha », un van fictif déjà rempli (phases, tâches, pièces, livraisons, photos, signets). Pratique pour explorer toutes les pages sans rien saisir.</li>
                <li><strong>Créer votre van</strong> : un assistant en plusieurs étapes (identité, identification, achat, poids et charge utile, notes). Vous pouvez passer les étapes et compléter la fiche plus tard.</li>
            </ul>
            <p>Le van d'exemple reste complètement séparé de vos propres véhicules. Vous pouvez le supprimer à tout moment depuis <a href="/parametres#donnees">Paramètres → Données d'exemple</a>.</p>
            <h3>Plusieurs véhicules</h3>
            <p>Chaque véhicule a son propre chantier (phases, tâches, pièces, livraisons, galerie, signets, ROI), sans lien avec les autres. Le <strong>sélecteur en haut de l'écran</strong> change le véhicule actif ; toutes les pages affichent alors les données de ce véhicule. L'option « + Ajouter un véhicule » de ce même sélecteur en crée un nouveau.</p>
            <p>Sont communs à tous les véhicules : les catégories (postes budgétaires), les listes de statuts et de priorités, et les couleurs du site.</p>
            <h3>Par où commencer ?</h3>
            <ol>
                <li>Complétez la <a href="#vehicule">fiche véhicule</a>, surtout le PTAC et le poids à vide pour le suivi de la charge utile.</li>
                <li>Créez les <a href="#phases">phases</a> du chantier (isolation, électricité, mobilier…).</li>
                <li>Ajoutez les <a href="#taches">tâches</a> de chaque phase, avec leurs dates.</li>
                <li>Listez les <a href="#pieces">pièces et matériaux</a> avec leur coût prévu, leur poids et leur emplacement.</li>
                <li>Suivez vos commandes dans <a href="#livraisons">Livraisons</a> et regardez le tout sur le <a href="#tableau-de-bord">tableau de bord</a>.</li>
            </ol>
        </section>

        <section class="card aide-section" id="navigation" data-aide-section>
            <h2><?= icon('menu') ?> Navigation & interface</h2>
            <ul>
                <li><strong>Menu latéral</strong> : accès à toutes les pages. Le bouton en forme de flèche, sur son bord, le réduit à une colonne d'icônes (le choix est mémorisé).</li>
                <li><strong>Barre du haut</strong> : sélecteur de véhicule, Aide, Paramètres, badge « MAJ disponible » quand une mise à jour est prête, et Déconnexion.</li>
                <li><strong>Sur mobile</strong> : le bouton ☰ ouvre le menu, qui regroupe aussi le sélecteur de véhicule, l'Aide, les Paramètres et la déconnexion.</li>
                <li><strong>Thème clair / sombre</strong> : l'interrupteur soleil/lune en bas du menu latéral. Par défaut, le thème suit celui de votre appareil.</li>
                <li><strong>Numéro de version</strong> (en bas du menu) : un clic ouvre le journal des modifications.</li>
                <li><strong>Messages</strong> : après chaque action, une notification s'affiche en bas de l'écran. Certaines proposent une action directe, par exemple « Compléter la livraison ».</li>
                <li><strong>Alertes d'échéance</strong> : quand une tâche avec alerte approche de son échéance, un bandeau apparaît en haut de toutes les pages (voir <a href="#taches">Tâches</a>).</li>
            </ul>
        </section>

        <section class="card aide-section" id="gestes" data-aide-section>
            <h2><?= icon('pencil') ?> Gestes communs</h2>
            <p>Les mêmes gestes fonctionnent sur toutes les pages en tableau (Phases, Tâches, Pièces, Livraisons, Répartition des masses…).</p>
            <ul>
                <li><strong>Ajouter</strong> : le bloc « + Ajouter… » en haut de page se déplie pour afficher le formulaire. Dans les vues groupées (par phase, par catégorie), un bouton « + Ajouter » sous chaque groupe préremplit la phase ou la catégorie.</li>
                <li><strong>Modifier</strong> : cliquez sur le nom d'un élément. Le formulaire complet s'ouvre dans une fenêtre, sans quitter la page.</li>
                <li><strong>Menu ⋮</strong> en bout de ligne : Modifier ou Supprimer. Une confirmation est toujours demandée avant une suppression.</li>
                <li><strong>Statut</strong> : l'étiquette de statut d'une ligne est un menu déroulant. Choisissez une autre valeur, elle est enregistrée aussitôt.</li>
                <li><strong>Dates</strong> : les dates des tableaux sont modifiables directement, sans ouvrir le formulaire. Une ligne terminée, livrée ou remboursée a ses dates figées.</li>
                <li><strong>Tri</strong> : cliquez sur l'en-tête d'une colonne pour trier, puis une seconde fois pour inverser l'ordre.</li>
                <li><strong>Filtres</strong> : champ de recherche (nom, fournisseur, notes…) et listes à choix multiples (statut, catégorie, phase…). Cochez plusieurs valeurs pour les combiner.</li>
                <li><strong>Filtres mémorisés</strong> : sur Tâches, Pièces, Livraisons, Signets et Répartition des masses, vos filtres, votre recherche et votre tri sont conservés quand vous revenez sur la page. Le bouton <strong>Réinitialiser</strong> les efface.</li>
                <li><strong>Position conservée</strong> : après une modification rapide dans un tableau, la page se recharge au même endroit.</li>
                <li><strong>Liens cliquables</strong> : dans les champs Fournisseur et Suivi, collez une adresse web ; elle s'affichera comme un lien.</li>
            </ul>
        </section>

        <section class="card aide-section" id="tableau-de-bord" data-aide-section>
            <h2><?= icon('layout-dashboard') ?> Tableau de bord</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>La vue d'ensemble du véhicule actif, entièrement calculée à partir des autres pages.</p>
                <h3>Indicateurs</h3>
                <ul>
                    <li><strong>Budget prévu / Dépense réelle / Budget restant</strong> : totaux des coûts prévus et réels des pièces. La dépense passe en rouge si elle dépasse le budget prévu.</li>
                    <li><strong>Avancement chantier</strong> : part des tâches terminées parmi celles rattachées à une phase.</li>
                    <li><strong>Tâches ouvertes</strong> et <strong>Livraisons en attente</strong> : ce qui reste à faire ou à recevoir (les livraisons remboursées ne comptent pas).</li>
                    <li><strong>Postes en dépassement</strong> : nombre de catégories dont la dépense réelle dépasse le prévu.</li>
                    <li><strong>ROI de base estimé</strong> : rentabilité à la revente selon les hypothèses de la page <a href="#roi">Prévision ROI</a>.</li>
                </ul>
                <h3>Blocs</h3>
                <ul>
                    <li><strong>Phase(s) en cours</strong> : les phases actives avec leurs dates et leur progression (tâches terminées / total). Un clic ouvre les tâches de la phase. S'il n'y en a aucune, la prochaine phase prévue est indiquée.</li>
                    <li><strong>Prochaines échéances</strong> : tâches et livraisons à venir, les retards en rouge. Un clic ouvre directement le formulaire de modification.</li>
                    <li><strong>Répartition des statuts</strong> des tâches (anneau) et <strong>coûts par poste</strong> (prévu / réel).</li>
                    <li><strong>Répartition des masses</strong> : schéma du van coloré selon le poids par zone, et jauge de charge utile (orange à 75 %, rouge à 90 % ou en cas de dépassement).</li>
                    <li><strong>Évolution du kilométrage</strong> : courbe des relevés et projection à un an, calculée sur la moyenne depuis l'achat.</li>
                </ul>
                </div>
                <?php $capture('tableau-de-bord', 'Le tableau de bord : indicateurs, phase en cours et prochaines échéances.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="vehicule" data-aide-section>
            <h2><?= icon('van') ?> Véhicule</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>La fiche d'identité du véhicule actif, accessible par le menu « Véhicule » ou le bouton « Modifier » du tableau de bord.</p>
                <ul>
                    <li><strong>Photo</strong> : JPEG, PNG ou WebP, 5 Mo maximum. Elle s'affiche sur le tableau de bord.</li>
                    <li><strong>Caractéristiques</strong> : petit nom du van, marque, modèle, gabarit, motorisation, carburant et notes. Marque et modèle proposent des suggestions pendant la saisie.</li>
                    <li><strong>Identification</strong> : le numéro de châssis (VIN) est analysé automatiquement pour indiquer le pays et le constructeur. Ce décodage se fait sur votre serveur, sans service extérieur. La plaque et la date de 1re mise en circulation se saisissent à la main.</li>
                    <li><strong>Achat</strong> : date, prix et kilométrage à l'achat (utilisés pour la projection kilométrique).</li>
                    <li><strong>Poids & charge utile</strong> : PTAC (carte grise, case F.2) et poids à vide (case G). La charge utile disponible (PTAC − poids à vide) est calculée automatiquement ; elle alimente la jauge du tableau de bord et la page Répartition des masses.</li>
                </ul>
                <h3>Suivi du kilométrage</h3>
                <p>Ajoutez des relevés datés (avec une note facultative). Ils forment la courbe du tableau de bord. L'icône corbeille supprime un relevé.</p>
                <h3>Supprimer un véhicule</h3>
                <p>Supprimez le véhicule et tout son chantier (phases, tâches, pièces, livraisons, photos). Pour éviter les erreurs, il faut taper le mot « supprimer » pour confirmer. Si c'était votre dernier véhicule, vous revenez à l'écran de bienvenue.</p>
                </div>
                <?php $capture('vehicule', 'La fiche véhicule : photo, caractéristiques, identification et plaque.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="phases" data-aide-section>
            <h2><?= icon('layers') ?> Phases</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Les grandes étapes du chantier (préparation, isolation, électricité, mobilier…). Chaque tâche peut être rattachée à une phase.</p>
                <ul>
                    <li><strong>Vue liste</strong> : nom, statut, nombre de tâches terminées, barre d'avancement, dates et notes. Les phases terminées sont grisées et les phases bloquées signalées.</li>
                    <li><strong>Vue Gantt</strong> : les phases sur une frise chronologique (voir <a href="#gantt">Diagrammes de Gantt</a>).</li>
                    <li><strong>Réordonner</strong> : faites glisser une ligne par sa poignée ⋮⋮ à gauche. Cet ordre est aussi celui des groupes de la vue planning des tâches.</li>
                    <li><strong>Modifier</strong> : un clic sur le nom ouvre le formulaire de la phase et, dessous, la liste de ses tâches liées (statuts modifiables sur place) avec un lien « Voir dans Tâches ».</li>
                </ul>
                <h3>Dates calculées automatiquement</h3>
                <p>Dès qu'au moins une tâche liée a une date, les dates de la phase sont calculées à partir de ses tâches : début le plus tôt et fin la plus tardive. Elles ne sont alors plus modifiables à la main. Pour les changer, modifiez les dates des tâches.</p>
                <h3>Statut lié aux tâches</h3>
                <ul>
                    <li>Passer une phase à « Terminé » passe toutes ses tâches à « Terminé » (100 %).</li>
                    <li>Quand la dernière tâche en cours d'une phase est terminée, la phase passe d'elle-même à « Terminé ».</li>
                </ul>
                <p>Supprimer une phase ne supprime pas ses tâches : elles sont simplement détachées.</p>
                </div>
                <?php $capture('phases', 'La vue liste des phases, avec avancement et dates.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="taches" data-aide-section>
            <h2><?= icon('list-checks') ?> Tâches</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Une seule liste de tâches, affichée de trois façons. Une tâche peut être rattachée à une phase, à un poste (catégorie), aux deux ou à aucun.</p>
                <ul>
                    <li><strong>Vue planning</strong> (par défaut) : tâches groupées par phase, avec début, fin, durée, statut et avancement. Les tâches terminées passent en fin de groupe.</li>
                    <li><strong>Vue Gantt</strong> : les tâches sur une frise chronologique, groupées par phase.</li>
                    <li><strong>Vue liste</strong> : toutes les tâches à plat, avec leur poste, leur échéance et le nombre de jours restants.</li>
                </ul>
                <h3>Formulaire d'une tâche</h3>
                <ul>
                    <li><strong>Phase</strong> (vue planning) et <strong>Poste / catégorie</strong> (vue liste).</li>
                    <li><strong>Priorité</strong> et <strong>statut</strong>, dont les valeurs et les couleurs se gèrent dans Paramètres.</li>
                    <li><strong>Période</strong> : date de début et échéance.</li>
                    <li><strong>% terminé</strong> : curseur par pas de 5 %. Passer le statut à « Terminé » le met à 100 %, « Non commencé » le remet à 0 %.</li>
                    <li><strong>Alerte avant échéance</strong> : voir ci-dessous.</li>
                </ul>
                <h3>Codes couleur</h3>
                <ul>
                    <li>Ligne <strong>rouge</strong> : l'échéance est dépassée et la tâche n'est pas terminée.</li>
                    <li>Ligne <strong>grisée et barrée</strong> : tâche terminée, dates figées.</li>
                </ul>
                <h3>Alerte d'échéance</h3>
                <p>Si l'interrupteur « Alerte avant échéance » est activé, un bandeau apparaît en haut de toutes les pages pendant les 48 heures qui précèdent l'échéance. Le titre de la tâche mène à celle-ci. Deux boutons :</p>
                <ul>
                    <li><strong>Me rappeler plus tard</strong> : masque l'alerte pendant 12 heures.</li>
                    <li><strong>Désactiver l'alerte</strong> : coupe définitivement l'alerte de cette tâche (réactivable dans son formulaire).</li>
                </ul>
                <h3>Filtres</h3>
                <p>Recherche (titre, numéro, notes), statuts, priorités, phases et période d'échéance.</p>
                </div>
                <?php $capture('taches', 'La vue planning : tâches groupées par phase.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="gantt" data-aide-section>
            <h2><?= icon('calendar') ?> Diagrammes de Gantt</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Disponibles dans <a href="/taches?vue=gantt">Tâches</a> et <a href="/phases?vue=gantt">Phases</a>.</p>
                <ul>
                    <li>La frise s'ouvre centrée sur <strong>aujourd'hui</strong> (repère vertical). Les week-ends sont grisés.</li>
                    <li>L'en-tête (mois et jours) reste visible pendant le défilement.</li>
                    <li><strong>Glisser une barre</strong> décale toute sa période. <strong>Tirer une extrémité</strong> modifie uniquement le début ou la fin. L'enregistrement est immédiat, sans rechargement.</li>
                    <li><strong>Cliquer</strong> sur une ligne ouvre le formulaire de la tâche ou de la phase.</li>
                    <li>Une phase dont les dates sont calculées à partir de ses tâches ne se déplace pas : déplacez plutôt ses tâches.</li>
                    <li>La couleur d'une barre reprend celle de son statut.</li>
                </ul>
                </div>
                <?php $capture('gantt', 'Le Gantt des tâches, avec le repère « aujourd\'hui » et les week-ends grisés.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="pieces" data-aide-section>
            <h2><?= icon('shopping-cart') ?> Pièces & coûts</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Tout ce que vous achetez pour le van : le budget prévu, les dépenses réelles, le poids et l'emplacement de chaque pièce.</p>
                <ul>
                    <li><strong>Vue par catégorie</strong> : un tableau par poste avec ses totaux (poids, prévu, réel, écart) et un bouton d'ajout préréglé sur la catégorie.</li>
                    <li><strong>Vue liste</strong> : toutes les pièces avec le total général.</li>
                    <li>L'<strong>écart</strong> est rouge en cas de dépassement et vert en cas d'économie. Une pièce livrée est affichée en vert.</li>
                </ul>
                <h3>Remplissage depuis une fiche produit</h3>
                <p>À l'ajout d'une pièce, collez l'adresse de la fiche produit et cliquez sur <strong>Analyser</strong> : l'application tente de remplir le nom, la catégorie, le poids et le prix.</p>
                <p>Certains sites bloquent cette récupération (Amazon, Leroy Merlin…). Un bouton <strong>« + Ajouter à Pièces »</strong> apparaît alors : faites-le glisser dans la barre de favoris de votre navigateur, puis cliquez dessus depuis la page du produit.</p>
                <h3>Champs</h3>
                <ul>
                    <li><strong>Quantité</strong>, <strong>coût unitaire prévu</strong> et <strong>coût unitaire réel</strong>. Un coût réel vide signifie « pas encore acheté », pas « gratuit ». Si seul le coût réel est saisi, il sert aussi de coût prévu.</li>
                    <li><strong>Payé ?</strong> : interrupteur indépendant du statut.</li>
                    <li><strong>Poids et emplacement</strong> : l'interrupteur active le suivi du poids de la pièce. Indiquez le poids unitaire puis cochez une ou plusieurs zones sur le schéma du van (vu de dessus). Avec plusieurs zones, le poids est réparti également entre elles. Pour certaines catégories (consommables, outillage, documentation…), le suivi est désactivé par défaut, mais vous pouvez le réactiver.</li>
                </ul>
                <h3>Lien avec les livraisons</h3>
                <p>Passer une pièce à <strong>« Commandé »</strong> crée automatiquement sa livraison. Le message de confirmation propose de la compléter (date prévue, lien de suivi). Passer une pièce à <strong>« Livré »</strong> marque aussi sa livraison comme livrée. Voir <a href="#automatismes">Synchronisations automatiques</a>.</p>
                </div>
                <?php $capture('pieces', 'Pièces & coûts en vue par catégorie, avec les totaux de chaque poste.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="livraisons" data-aide-section>
            <h2><?= icon('package') ?> Livraisons</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Le suivi de vos commandes, de la commande à la réception, jusqu'au retour ou au remboursement.</p>
                <h3>Formulaire</h3>
                <ul>
                    <li><strong>Pièces liées</strong> : une livraison peut regrouper plusieurs pièces de « Pièces & coûts ». Pour chacune, vous pouvez indiquer le coût réel payé ou la retirer de la livraison. À la création, les pièces sans coût réel reprennent leur coût prévu.</li>
                    <li><strong>Article</strong> : laissez vide pour reprendre le nom des pièces liées, ou saisissez un nom libre.</li>
                    <li><strong>Suivi</strong> : nom du fournisseur ou lien de suivi du colis (affiché comme un lien).</li>
                    <li><strong>Dates</strong> : commande (aujourd'hui par défaut), livraison prévue et date de réception.</li>
                </ul>
                <h3>Colonnes calculées</h3>
                <ul>
                    <li><strong>Retard</strong> : jours écoulés après la date prévue sans réception (ou entre la date prévue et la réception tardive).</li>
                    <li><strong>Délai</strong> : nombre de jours entre la commande et la réception.</li>
                </ul>
                <h3>Statuts et couleurs</h3>
                <ul>
                    <li>Une livraison dont la date prévue est dépassée sans réception passe <strong>automatiquement « En retard »</strong> (ligne rouge).</li>
                    <li><strong>Livré</strong> : ligne verte, dates figées.</li>
                    <li><strong>Remb. en cours</strong> : ligne colorée, encore suivie. <strong>Remboursé</strong> : ligne grisée et barrée.</li>
                    <li>Passer une livraison en remboursement (en cours ou effectué) repasse ses pièces à « À prévoir », puisqu'il faudra les racheter.</li>
                </ul>
                </div>
                <?php $capture('livraisons', 'Le suivi des livraisons, avec retards et délais calculés.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="automatismes" data-aide-section>
            <h2><?= icon('refresh-cw') ?> Synchronisations automatiques</h2>
            <p>Plusieurs pages se mettent à jour entre elles pour vous éviter les doubles saisies.</p>
            <div class="table-scroll">
            <table>
                <thead><tr><th>Quand…</th><th>…alors</th></tr></thead>
                <tbody>
                    <tr><td>une pièce passe à « Commandé »</td><td>une livraison est créée (article, fournisseur, date de commande du jour)</td></tr>
                    <tr><td>une pièce passe à « Livré »</td><td>ses livraisons sont marquées « Livré », avec la date du jour si aucune date de réception n'est saisie</td></tr>
                    <tr><td>une livraison est « Livré »</td><td>ses pièces liées passent à « Livré »</td></tr>
                    <tr><td>une livraison est en cours (Commandé, En transit, En attente, En retard)</td><td>ses pièces liées passent à « Commandé »</td></tr>
                    <tr><td>une livraison passe en remboursement</td><td>ses pièces liées repassent à « À prévoir »</td></tr>
                    <tr><td>une livraison est supprimée ou une pièce en est retirée</td><td>le statut de la pièce est recalculé d'après ses autres livraisons</td></tr>
                    <tr><td>la date prévue d'une livraison est dépassée sans réception</td><td>la livraison passe à « En retard »</td></tr>
                    <tr><td>une tâche passe à « Terminé » / « Non commencé »</td><td>son avancement passe à 100 % / 0 %</td></tr>
                    <tr><td>une phase passe à « Terminé »</td><td>toutes ses tâches passent à « Terminé »</td></tr>
                    <tr><td>toutes les tâches d'une phase sont terminées</td><td>la phase passe à « Terminé »</td></tr>
                    <tr><td>une tâche liée à une phase reçoit des dates</td><td>les dates de la phase sont recalculées</td></tr>
                </tbody>
            </table>
            </div>
        </section>

        <section class="card aide-section" id="masses" data-aide-section>
            <h2><?= icon('weight') ?> Répartition des masses</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Le poids ajouté par l'aménagement, zone par zone, pour vérifier l'équilibre du van et ne pas dépasser le PTAC.</p>
                <p>Le van est découpé en <strong>12 zones</strong> vues de dessus : 3 colonnes (gauche, centre, droite) sur 4 rangées (avant, milieu-avant, milieu-arrière, arrière). Les zones se choisissent dans le formulaire de chaque pièce.</p>
                <h3>Onglet « Répartition par zone »</h3>
                <ul>
                    <li><strong>Schéma du van</strong> : chaque zone est colorée selon son poids. Cliquez sur une ou plusieurs zones pour filtrer ; les pièces sont alors regroupées par emplacement, avec le total de la sélection.</li>
                    <li><strong>Charge utile (PTAC)</strong> : poids ajouté, marge restante ou dépassement. Il faut avoir renseigné le PTAC et le poids à vide sur la fiche véhicule.</li>
                    <li><strong>Simuler 2 passagers à l'avant</strong> : ajoute temporairement 2 × <?= number_format(POIDS_PASSAGER_KG, 0) ?> kg sur les places passager, pour voir l'effet sur la charge utile. Rien n'est enregistré. Le conducteur est déjà compté dans le poids à vide.</li>
                    <li><strong>Liste des pièces pesées</strong> : triée de la plus lourde à la plus légère par défaut. Le poids unitaire se modifie directement dans le tableau et une mini-carte montre les zones de chaque pièce.</li>
                    <li><strong>Filtres</strong> : recherche, catégories et zones (la liste « Zones » et le schéma filtrent la même chose).</li>
                </ul>
                <h3>Onglets « À compléter » et « Exclues »</h3>
                <ul>
                    <li><strong>À compléter</strong> : pièces suivies auxquelles il manque un poids ou une zone.</li>
                    <li><strong>Exclues</strong> : pièces dont le suivi du poids est désactivé. Vous pouvez les réintégrer directement depuis cette liste.</li>
                </ul>
                </div>
                <?php $capture('masses', 'Le schéma du van, la charge utile et la liste des pièces pesées.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="outils" data-aide-section>
            <h2><?= icon('wrench') ?> Outils</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Des calculateurs d'aide à l'aménagement, classés par thème. Cliquez sur une vignette pour ouvrir un calculateur. Les résultats se mettent à jour pendant la saisie et vos valeurs sont conservées <strong>sur cet appareil</strong> (rien n'est enregistré sur le serveur).</p>
                <h3>Électricité</h3>
                <ul>
                    <li><strong>Convertisseur W ↔ A</strong> : passe de la puissance à l'intensité en 12, 24 ou 230 V.</li>
                    <li><strong>Section de câble</strong> : section conseillée selon l'intensité et la longueur, avec le calibre de fusible adapté.</li>
                    <li><strong>Bilan énergétique</strong> : consommation journalière de vos appareils, en Wh et en Ah.</li>
                    <li><strong>Capacité de batterie</strong> : capacité minimale selon le besoin et l'autonomie souhaitée. Elle reprend le résultat du bilan énergétique.</li>
                    <li><strong>Panneaux solaires</strong> : puissance crête nécessaire selon la région et la saison.</li>
                </ul>
                <h3>Masses</h3>
                <ul>
                    <li><strong>Charge utile restante</strong> : marge disponible une fois chargé (passagers, eau, gaz, bagages). Le PTAC, le poids à vide et le poids des pièces sont préremplis depuis le véhicule actif.</li>
                </ul>
                <h3>Gaz & aération</h3>
                <ul>
                    <li><strong>Aérations (VASP)</strong> : surfaces minimales selon la norme NF EN 721 et vérification de vos ouvertures.</li>
                    <li><strong>Surface ↔ diamètre</strong> : diamètre de trou ou nombre de trous pour obtenir une surface donnée.</li>
                </ul>
                <p class="field-hint">Ces résultats sont indicatifs : vérifiez-les avec les notices des fabricants et la réglementation en vigueur.</p>
                </div>
                <?php $capture('outils', 'Les calculateurs, classés par thème.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="galerie" data-aide-section>
            <h2><?= icon('image') ?> Galerie photos</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Les photos du chantier, rangées par phase puis par tâche.</p>
                <h3>Ajouter des photos</h3>
                <ul>
                    <li>Sélectionnez une ou plusieurs photos (JPEG, PNG ou WebP, 8 Mo maximum chacune). Chaque photo a ses propres champs : phase, tâche, date de prise de vue et légende.</li>
                    <li>« Appliquer une phase / une tâche à toutes les photos » évite de répéter le même choix.</li>
                    <li>Si aucune phase n'est choisie, la photo reprend la phase de sa tâche.</li>
                    <li>Date laissée vide : la date de prise de vue enregistrée dans la photo est utilisée, ou à défaut la date du jour.</li>
                    <li>Les photos sont converties automatiquement au format WebP (plus léger) et une miniature est créée.</li>
                </ul>
                <h3>Consulter et gérer</h3>
                <ul>
                    <li>Un clic sur une miniature l'ouvre en grand, avec sa phase, sa tâche, sa légende et sa date.</li>
                    <li>Le menu ⋮ d'une photo permet de la modifier ou de la supprimer.</li>
                    <li><strong>Sélection multiple</strong> : cochez plusieurs photos, puis « Modifier la sélection » (seuls les champs changés sont appliqués) ou « Supprimer la sélection ».</li>
                </ul>
                </div>
                <?php $capture('galerie', 'La galerie, rangée par phase puis par tâche.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="signets" data-aide-section>
            <h2><?= icon('bookmark') ?> Signets</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Vos liens utiles (tutos, produits repérés, forums…), présentés en cartes illustrées et classés par catégorie. Chaque véhicule a ses propres signets.</p>
                <ul>
                    <li><strong>Ajouter</strong> : faites glisser un lien depuis votre navigateur dans la zone prévue, ou collez une adresse puis cliquez sur <strong>Analyser</strong>. Le titre, la description, le site et une illustration sont récupérés automatiquement ; vous pouvez les corriger avant d'enregistrer.</li>
                    <li><strong>Sites bloqués</strong> (Leroy Merlin, Dispano…) : faites glisser le bouton <strong>« + Ajouter à Signets »</strong> dans votre barre de favoris, puis cliquez dessus depuis la page à ajouter.</li>
                    <li><strong>Illustration</strong> : à remplacer si besoin par un fichier JPEG, PNG, WebP ou SVG (8 Mo maximum ; un SVG est converti en WebP).</li>
                    <li><strong>Notes</strong> : pourquoi ce lien est intéressant, prix repéré…</li>
                    <li>Recherche et filtre par catégorie ; le menu ⋮ de chaque carte permet de la modifier ou de la supprimer.</li>
                </ul>
                </div>
                <?php $capture('signets', 'L\'ajout d\'un signet et les cartes classées par catégorie.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="couts" data-aide-section>
            <h2><?= icon('euro') ?> Coûts par poste</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Le budget réparti par catégorie, calculé à partir de <a href="/pieces">Pièces & coûts</a> : graphique prévu / réel et tableau avec budget prévu, dépense réelle, écart et part du total.</p>
                <ul>
                    <li>Écart <strong>rouge</strong> : dépassement ; <strong>vert</strong> : économie ; <strong>orange</strong> : aucune dépense réelle encore saisie sur ce poste.</li>
                    <li>Cette page ne se modifie pas directement : pour ajuster un montant, modifiez la pièce correspondante.</li>
                </ul>
                </div>
                <?php $capture('couts', 'Les coûts par poste : graphique prévu / réel et tableau des écarts.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="roi" data-aide-section>
            <h2><?= icon('trending-up') ?> Prévision ROI</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <p>Une estimation de la rentabilité à la revente du van aménagé.</p>
                <h3>Hypothèses de base</h3>
                <p>Valeur de revente estimée, durée de possession envisagée et notes. Le coût total prévu et le coût total réel sont repris automatiquement des pièces.</p>
                <h3>Scénarios</h3>
                <p>Chaque scénario applique deux multiplicateurs : un sur la valeur de revente et un sur le coût total (1 = inchangé, 1,1 = +10 %, 0,9 = −10 %). Exemple : un scénario « pessimiste » avec revente × 0,9 et coûts × 1,15. L'ordre d'affichage se règle dans chaque scénario.</p>
                <ul>
                    <li>Valeur de revente = valeur de base × multiplicateur de revente.</li>
                    <li>Coût total = coût réel actuel × multiplicateur de coût.</li>
                    <li>Profit = valeur de revente − coût total.</li>
                    <li>ROI = profit ÷ coût total.</li>
                </ul>
                </div>
                <?php $capture('roi', 'Les hypothèses de revente et les scénarios comparés.'); ?>
            </div>
        </section>

        <section class="card aide-section" id="parametres" data-aide-section>
            <h2><?= icon('settings') ?> Paramètres</h2>
            <div class="aide-section-cols">
                <div class="aide-section-texte">
                <ul>
                    <li><strong>Catégories</strong> : les postes budgétaires, utilisés par Pièces & coûts, la vue liste des Tâches et les Signets. Ajout, renommage, notes et réordonnancement par glisser-déposer.</li>
                    <li><strong>Listes de valeurs</strong> : priorités des tâches, statuts des tâches et phases, statuts des pièces, statuts des livraisons. Chaque valeur a une couleur d'étiquette et l'ordre se règle par glisser-déposer. Certains statuts déclenchent des automatismes (« Terminé », « Commandé », « Livré », « En retard », « Remboursé »…) : gardez leur nom pour que ces automatismes continuent de fonctionner.</li>
                    <li><strong>Personnalisation</strong> : couleur principale et couleur de fond, pour le thème clair et pour le thème sombre, avec un aperçu en direct. Rien n'est appliqué avant « Enregistrer ». « Réinitialiser les couleurs par défaut » revient aux couleurs d'origine.</li>
                    <li><strong>Mise à jour</strong> : envoie l'archive .zip d'une nouvelle version ; l'application affiche ses nouveautés puis propose de l'installer. Vos données ne sont pas modifiées, mais une sauvegarde de la base avant la mise à jour reste conseillée. Le badge « MAJ disponible » de la barre du haut signale une archive prête à installer.</li>
                    <li><strong>Données d'exemple</strong> : charger ou supprimer le van d'exemple « Bertha ».</li>
                    <li><strong>Sécurité</strong> : changer l'adresse email de connexion (mot de passe demandé pour confirmer) et le mot de passe (8 caractères minimum).</li>
                </ul>
                </div>
                <?php $capture('parametres', 'Paramètres, onglet « Listes de valeurs ».'); ?>
            </div>
        </section>

        <section class="card aide-section" id="compte" data-aide-section>
            <h2><?= icon('lock') ?> Compte & sécurité</h2>
            <ul>
                <li>L'application est protégée par un compte unique (email + mot de passe).</li>
                <li><strong>Se souvenir de moi sur cet ordinateur</strong> : sur l'écran de connexion, garde la session ouverte sur cet appareil.</li>
                <li><strong>Mot de passe oublié</strong> : un lien de réinitialisation est envoyé par email à l'adresse du compte.</li>
                <li>Après plusieurs tentatives de connexion échouées, les nouveaux essais sont temporairement bloqués.</li>
                <li><strong>Déconnexion</strong> : dans la barre du haut (ou dans le menu sur mobile).</li>
            </ul>
        </section>
    </div>
</div>
