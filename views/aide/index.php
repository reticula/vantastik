<?php
// Page d'aide statique : une section par page ou fonctionnalité transverse, listées dans le sommaire à
// gauche. Chaque section est découpée en blocs « texte | capture » : la capture est en vis-à-vis du
// paragraphe qu'elle illustre (assets/aide/<nom>.webp ; tant que le fichier n'existe pas, un cadre
// « Capture à venir » tient la place). Le champ de recherche (voir le bloc « Aide » dans assets/app.js)
// masque les sections et les entrées du sommaire qui ne contiennent pas le texte saisi — purement côté
// navigateur, rien n'est envoyé au serveur.
$sections = [
    'premiers-pas' => [__('Premiers pas'), 'sparkles'],
    'navigation' => [__('Navigation & interface'), 'menu'],
    'gestes' => [__('Gestes communs'), 'pencil'],
    'tableau-de-bord' => [__('Tableau de bord'), 'layout-dashboard'],
    'vehicule' => [__('Véhicule'), 'van'],
    'phases' => [__('Phases'), 'layers'],
    'taches' => [__('Tâches'), 'list-checks'],
    'gantt' => [__('Diagrammes de Gantt'), 'calendar'],
    'pieces' => [__('Pièces & coûts'), 'shopping-cart'],
    'livraisons' => [__('Livraisons'), 'package'],
    'automatismes' => [__('Synchronisations automatiques'), 'refresh-cw'],
    'masses' => [__('Répartition des masses'), 'weight'],
    'menuiserie' => [__('Menuiserie'), 'pencil-ruler'],
    'outils' => [__('Outils'), 'wrench'],
    'galerie' => [__('Galerie photos'), 'image'],
    'signets' => [__('Signets'), 'bookmark'],
    'couts' => [__('Coûts par poste'), 'euro'],
    'parametres' => [__('Paramètres'), 'settings'],
    'compte' => [__('Compte & sécurité'), 'lock'],
];

// Capture d'écran (assets/aide/<nom>.webp, 2x, prises sur le van d'exemple « Bertha ») ; un clic l'ouvre en taille réelle
// dans un nouvel onglet. Sans fichier, un cadre en pointillés réserve la place de la capture.
$capture = function (string $nom, string $legende): void {
    $src = '/assets/aide/' . $nom . '.webp';
    $fichier = project_root() . '/assets/aide/' . $nom . '.webp';
    $existe = is_file($fichier);
    // Captures prises à 2x : affichées à leur taille réelle (moitié des pixels), jamais agrandies ; réduites seulement si la colonne est plus étroite.
    $dimensions = $existe ? (@getimagesize($fichier) ?: [1120, 700]) : [1120, 700];
    $largeur = max(1, intdiv((int)$dimensions[0], 2));
    $hauteur = max(1, intdiv((int)$dimensions[1], 2));
    ?>
    <figure class="aide-capture<?= $existe ? '' : ' est-attente' ?>" data-capture="<?= h($nom) ?>">
        <?php if ($existe): ?>
            <a href="<?= h($src) ?>" target="_blank" rel="noopener" title="<?= __h('Agrandir la capture') ?>">
                <img src="<?= h($src) ?>" alt="<?= h($legende) ?>" loading="lazy" width="<?= $largeur ?>" height="<?= $hauteur ?>" style="width:<?= $largeur ?>px">
            </a>
        <?php else: ?>
            <div class="aide-capture-cadre">
                <span class="aide-capture-points" aria-hidden="true"><i></i><i></i><i></i></span>
                <span class="aide-capture-corps"><?= icon('image') ?> <?= __h('Capture à venir') ?></span>
            </div>
        <?php endif; ?>
        <figcaption><?= h($legende) ?></figcaption>
    </figure>
    <?php
};
$accesRapide = ['taches', 'pieces', 'livraisons', 'menuiserie', 'outils', 'galerie'];
?>
<div class="toolbar">
    <h1><?= icon('help-circle') ?> <?= __h('Aide') ?></h1>
</div>

<div class="aide-hero">
    <div class="demo-tuile aide-hero-tuile">
        <p class="aide-hero-texte"><?= __f('Le fonctionnement de chaque page de %s, avec les automatismes qui relient les pages entre elles. Utilisez le sommaire ou la recherche pour aller directement à ce qui vous intéresse.', h(APP_NAME)) ?></p>
    </div>
    <div class="card aide-hero-acces">
        <span class="tile-label"><?= __h('Accès rapide') ?></span>
        <div class="aide-hero-puces">
            <?php foreach ($accesRapide as $ancre): [$titreRapide, $iconeRapide] = $sections[$ancre]; ?>
                <a href="#<?= h($ancre) ?>" class="aide-puce"><?= icon($iconeRapide) ?> <?= h($titreRapide) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="layout aide-cols">
    <aside class="aide-sommaire">
        <div class="search-field aide-search">
            <input type="search" placeholder="<?= __h('Rechercher dans l\'aide…') ?>" data-aide-search aria-label="<?= __h('Rechercher dans l\'aide') ?>">
            <span class="search-field-btn" aria-hidden="true"><?= icon('search') ?></span>
        </div>
        <nav aria-label="<?= __h('Sommaire de l\'aide') ?>">
            <?php foreach ($sections as $ancre => [$titre, $icone]): ?>
                <a href="#<?= h($ancre) ?>" data-aide-link="<?= h($ancre) ?>"><?= icon($icone) ?> <?= h($titre) ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="aide-contenu">
        <p class="card empty-state" data-aide-empty hidden><?= __('Aucune rubrique ne correspond à cette recherche.') ?></p>

        <section class="card aide-section" id="premiers-pas" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('sparkles') ?></span> <?= __h('Premiers pas') ?></h2>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <p><?= __f('%s sert à piloter l\'aménagement d\'un ou plusieurs vans : planning (phases et tâches), budget (pièces et coûts), commandes (livraisons), poids embarqué, photos, liens utiles et estimation de la revente.', h(APP_NAME)) ?></p>
                </div>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Premier lancement') ?></h3>
                    <p><?= __('Tant qu\'aucun véhicule n\'existe, l\'application affiche un écran de bienvenue avec deux choix :') ?></p>
                    <ul>
                    <li><?= __('<strong>Découvrir avec un van d\'exemple</strong> : charge « Bertha », un van fictif déjà rempli (phases, tâches, pièces, livraisons, photos, signets). Pratique pour explorer toutes les pages sans rien saisir.') ?></li>
                    <li><?= __('<strong>Créer votre van</strong> : un assistant en plusieurs étapes (identité, identification, achat, poids et charge utile, notes). Vous pouvez passer les étapes et compléter la fiche plus tard.') ?></li>
                    </ul>
                    <p><?= __('Le van d\'exemple reste complètement séparé de vos propres véhicules. Vous pouvez le supprimer à tout moment depuis <a href="/parametres#donnees">Paramètres → Données d\'exemple</a>.') ?></p>
                </div>
                <?php $capture('premiers-pas-bienvenue', __('L\'écran de bienvenue : découvrir avec un van d\'exemple ou créer votre van.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Plusieurs véhicules') ?></h3>
                    <p><?= __('Chaque véhicule a son propre chantier (phases, tâches, pièces, livraisons, galerie, signets), sans lien avec les autres. Le <strong>sélecteur en haut de l\'écran</strong> change le véhicule actif ; toutes les pages affichent alors les données de ce véhicule. L\'option « + Ajouter un véhicule » de ce même sélecteur en crée un nouveau.') ?></p>
                    <p><?= __('Sont communs à tous les véhicules : les catégories (postes budgétaires), les listes de statuts et de priorités, et les couleurs du site.') ?></p>
                </div>
                <?php $capture('premiers-pas-selecteur', __('Le sélecteur de véhicule, en haut de l\'écran, avec l\'option « + Ajouter un véhicule ».')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Par où commencer ?') ?></h3>
                    <ol>
                    <li><?= __('Complétez la <a href="#vehicule">fiche véhicule</a>, surtout le PTAC et le poids à vide pour le suivi de la charge utile.') ?></li>
                    <li><?= __('Créez les <a href="#phases">phases</a> du chantier (isolation, électricité, mobilier…).') ?></li>
                    <li><?= __('Ajoutez les <a href="#taches">tâches</a> de chaque phase, avec leurs dates.') ?></li>
                    <li><?= __('Listez les <a href="#pieces">pièces et matériaux</a> avec leur coût prévu, leur poids et leur emplacement.') ?></li>
                    <li><?= __('Suivez vos commandes dans <a href="#livraisons">Livraisons</a> et regardez le tout sur le <a href="#tableau-de-bord">tableau de bord</a>.') ?></li>
                    </ol>
                </div>
                <?php $capture('premiers-pas-menu', __('Le menu latéral, dans l\'ordre conseillé : Véhicule, Phases, Tâches, Pièces & coûts, Livraisons.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="navigation" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('menu') ?></span> <?= __h('Navigation & interface') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Menu latéral</strong> : accès à toutes les pages. Le bouton en forme de flèche, sur son bord, le réduit à une colonne d\'icônes (le choix est mémorisé).') ?></li>
                    </ul>
                </div>
                <?php $capture('navigation-menu', __('Le menu latéral et le bouton qui le réduit à une colonne d\'icônes.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Barre du haut</strong> : sélecteur de véhicule, Aide, Paramètres, badge « MAJ disponible » quand une mise à jour est prête, et Déconnexion.') ?></li>
                    <li><?= __('<strong>Sur mobile</strong> : le bouton ☰ ouvre le menu, qui regroupe aussi le sélecteur de véhicule, l\'Aide, les Paramètres et la déconnexion.') ?></li>
                    </ul>
                </div>
                <?php $capture('navigation-barre', __('La barre du haut : sélecteur de véhicule, Aide, Paramètres et Déconnexion.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Thème clair / sombre</strong> : l\'interrupteur soleil/lune en bas du menu latéral. Par défaut, le thème suit celui de votre appareil.') ?></li>
                    <li><?= __('<strong>Numéro de version</strong> (en bas du menu) : un clic ouvre le journal des modifications.') ?></li>
                    </ul>
                </div>
                <?php $capture('navigation-theme', __('L\'interrupteur de thème et le numéro de version, en bas du menu latéral.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Messages</strong> : après chaque action, une notification s\'affiche en bas de l\'écran. Certaines proposent une action directe, par exemple « Compléter la livraison ».') ?></li>
                    <li><?= __('<strong>Alertes d\'échéance</strong> : quand une tâche avec alerte approche de son échéance, un bandeau apparaît en haut de toutes les pages (voir <a href="#taches">Tâches</a>).') ?></li>
                    </ul>
                </div>
                <?php $capture('navigation-messages', __('Une notification en bas d\'écran et le bandeau d\'alerte d\'échéance.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="gestes" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('pencil') ?></span> <?= __h('Gestes communs') ?></h2>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <p><?= __('Les mêmes gestes fonctionnent sur toutes les pages en tableau (Phases, Tâches, Pièces, Livraisons, Répartition des masses…).') ?></p>
                </div>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Ajouter</strong> : le bloc « + Ajouter… » en haut de page se déplie pour afficher le formulaire. Dans les vues groupées (par phase, par catégorie), un bouton « + Ajouter » sous chaque groupe préremplit la phase ou la catégorie.') ?></li>
                    </ul>
                </div>
                <?php $capture('gestes-ajouter', __('Le bouton « + » flottant et la fenêtre d\'ajout qui s\'ouvre au-dessus de la page.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Modifier</strong> : cliquez sur le nom d\'un élément. Le formulaire complet s\'ouvre dans une fenêtre, sans quitter la page.') ?></li>
                    <li><?= __('<strong>Menu ⋮</strong> en bout de ligne : Modifier ou Supprimer. Une confirmation est toujours demandée avant une suppression.') ?></li>
                    </ul>
                </div>
                <?php $capture('gestes-modifier', __('Le menu ⋮ en bout de ligne : Modifier ou Supprimer.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Statut</strong> : l\'étiquette de statut d\'une ligne est un menu déroulant. Choisissez une autre valeur, elle est enregistrée aussitôt.') ?></li>
                    <li><?= __('<strong>Dates</strong> : les dates des tableaux sont modifiables directement, sans ouvrir le formulaire. Une ligne terminée, livrée ou remboursée a ses dates figées.') ?></li>
                    </ul>
                </div>
                <?php $capture('gestes-statut', __('L\'étiquette de statut déroulante et les dates modifiables directement dans le tableau.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Tri</strong> : cliquez sur l\'en-tête d\'une colonne pour trier, puis une seconde fois pour inverser l\'ordre.') ?></li>
                    <li><?= __('<strong>Filtres</strong> : champ de recherche (nom, fournisseur, notes…) et listes à choix multiples (statut, catégorie, phase…). Cochez plusieurs valeurs pour les combiner.') ?></li>
                    </ul>
                </div>
                <?php $capture('gestes-filtres', __('Le champ de recherche, les listes à choix multiples et le tri d\'une colonne.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Filtres mémorisés</strong> : sur Tâches, Pièces, Livraisons, Signets et Répartition des masses, vos filtres, votre recherche et votre tri sont conservés quand vous revenez sur la page. Le bouton <strong>Réinitialiser</strong> les efface.') ?></li>
                    </ul>
                </div>
                <?php $capture('gestes-reinitialiser', __('Des filtres actifs et le bouton Réinitialiser qui les efface.')); ?>
            </div>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Position conservée</strong> : après une modification rapide dans un tableau, la page se recharge au même endroit.') ?></li>
                    <li><?= __('<strong>Liens cliquables</strong> : dans les champs Fournisseur et Suivi, collez une adresse web ; elle s\'affichera comme un lien.') ?></li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="card aide-section" id="tableau-de-bord" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('layout-dashboard') ?></span> <?= __h('Tableau de bord') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('La vue d\'ensemble du véhicule actif, entièrement calculée à partir des autres pages.') ?></p>
                    <h3><?= __('Indicateurs') ?></h3>
                    <ul>
                    <li><?= __('<strong>Budget prévu / Dépense réelle / Budget restant</strong> : totaux des coûts prévus et réels des pièces. La dépense passe en rouge si elle dépasse le budget prévu.') ?></li>
                    <li><?= __('<strong>Avancement chantier</strong> : part des tâches terminées parmi celles rattachées à une phase.') ?></li>
                    <li><?= __('<strong>Tâches ouvertes</strong> et <strong>Livraisons en attente</strong> : ce qui reste à faire ou à recevoir (les livraisons remboursées ne comptent pas).') ?></li>
                    <li><?= __('<strong>Postes en dépassement</strong> : nombre de catégories dont la dépense réelle dépasse le prévu.') ?></li>
                    </ul>
                </div>
                <?php $capture('tableau-de-bord-indicateurs', __('Les tuiles d\'indicateurs : budget prévu, dépense réelle, avancement et tâches ouvertes.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Blocs') ?></h3>
                    <ul>
                    <li><?= __('<strong>Phase(s) en cours</strong> : les phases actives avec leurs dates et leur progression (tâches terminées / total). Un clic ouvre les tâches de la phase. S\'il n\'y en a aucune, la prochaine phase prévue est indiquée.') ?></li>
                    <li><?= __('<strong>Prochaines échéances</strong> : tâches et livraisons à venir, les retards en rouge. Un clic ouvre directement le formulaire de modification.') ?></li>
                    </ul>
                </div>
                <?php $capture('tableau-de-bord-echeances', __('Les prochaines échéances, retards en rouge.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Répartition des statuts</strong> des tâches (anneau) et <strong>coûts par poste</strong> (prévu / réel).') ?></li>
                    </ul>
                </div>
                <?php $capture('tableau-de-bord-graphiques', __('L\'anneau de répartition des statuts de tâches.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Répartition des masses</strong> : schéma du van coloré selon le poids par zone, et jauge de charge utile (orange à 75 %, rouge à 90 % ou en cas de dépassement).') ?></li>
                    </ul>
                </div>
                <?php $capture('tableau-de-bord-masses', __('La jauge de charge utile et l\'indicateur d\'équilibre.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Évolution du kilométrage</strong> : courbe des relevés et projection à un an, calculée sur la moyenne depuis l\'achat.') ?></li>
                    </ul>
                </div>
                <?php $capture('tableau-de-bord-km', __('Le kilométrage actuel, la distance depuis l\'achat et le rythme mensuel.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="vehicule" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('van') ?></span> <?= __h('Véhicule') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('La fiche d\'identité du véhicule actif, accessible par le menu « Véhicule » ou le bouton « Modifier » du tableau de bord.') ?></p>
                    <ul>
                    <li><?= __('<strong>Photo</strong> : JPEG, PNG ou WebP, 5 Mo maximum. Elle s\'affiche sur le tableau de bord.') ?></li>
                    <li><?= __('<strong>Caractéristiques</strong> : petit nom du van, marque, modèle, gabarit, motorisation, carburant et notes. Marque et modèle proposent des suggestions pendant la saisie.') ?></li>
                    </ul>
                </div>
                <?php $capture('vehicule-identite', __('La fiche véhicule : photo et caractéristiques.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Identification</strong> : le numéro de châssis (VIN) est analysé automatiquement pour indiquer le pays et le constructeur. Ce décodage se fait sur votre serveur, sans service extérieur. La plaque et la date de 1re mise en circulation se saisissent à la main.') ?></li>
                    </ul>
                </div>
                <?php $capture('vehicule-identification', __('Le numéro de châssis (VIN) décodé automatiquement : pays et constructeur.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Achat</strong> : date, prix et kilométrage à l\'achat (utilisés pour la projection kilométrique).') ?></li>
                    <li><?= __('<strong>Poids & charge utile</strong> : PTAC (carte grise, case F.2) et poids à vide (case G). La charge utile disponible (PTAC − poids à vide) est calculée automatiquement ; elle alimente la jauge du tableau de bord et la page Répartition des masses.') ?></li>
                    </ul>
                </div>
                <?php $capture('vehicule-poids', __('Achat, PTAC, poids à vide et charge utile calculée.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Suivi du kilométrage') ?></h3>
                    <p><?= __('Ajoutez des relevés datés (avec une note facultative). Ils forment la courbe du tableau de bord. L\'icône corbeille supprime un relevé.') ?></p>
                </div>
                <?php $capture('vehicule-km', __('Le suivi du kilométrage : relevés datés et note facultative.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Supprimer un véhicule') ?></h3>
                    <p><?= __('Supprimez le véhicule et tout son chantier (phases, tâches, pièces, livraisons, photos). Pour éviter les erreurs, il faut taper le mot « supprimer » pour confirmer. Si c\'était votre dernier véhicule, vous revenez à l\'écran de bienvenue.') ?></p>
                </div>
                <?php $capture('vehicule-supprimer', __('La confirmation de suppression d\'un véhicule : un mot à taper pour confirmer.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="phases" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('layers') ?></span> <?= __h('Phases') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Les grandes étapes du chantier (préparation, isolation, électricité, mobilier…). Chaque tâche peut être rattachée à une phase.') ?></p>
                    <ul>
                    <li><?= __('<strong>Vue timeline</strong> : les phases sur une frise chronologique (voir <a href="#gantt">Diagrammes de Gantt</a>).') ?></li>
                    </ul>
                </div>
                <?php $capture('phases-timeline', __('La vue timeline des phases : une frise chronologique.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Vue liste</strong> : nom, statut, nombre de tâches terminées, barre d\'avancement, dates et notes. Les phases terminées sont grisées et les phases bloquées signalées.') ?></li>
                    <li><?= __('<strong>Réordonner</strong> : faites glisser une ligne par sa poignée ⋮⋮ à gauche. Cet ordre est aussi celui des groupes de la vue planning des tâches.') ?></li>
                    </ul>
                </div>
                <?php $capture('phases-liste', __('La vue liste des phases : avancement, dates et poignée ⋮⋮ pour réordonner.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Modifier</strong> : un clic sur le nom ouvre le formulaire de la phase et, dessous, la liste de ses tâches liées (statuts modifiables sur place) avec un lien « Voir dans Tâches ».') ?></li>
                    </ul>
                </div>
                <?php $capture('phases-fiche', __('La fenêtre d\'une phase, avec la liste de ses tâches liées.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Dates calculées automatiquement') ?></h3>
                    <p><?= __('Dès qu\'au moins une tâche liée a une date, les dates de la phase sont calculées à partir de ses tâches : début le plus tôt et fin la plus tardive. Elles ne sont alors plus modifiables à la main. Pour les changer, modifiez les dates des tâches.') ?></p>
                </div>
                <?php $capture('phases-dates', __('Les dates d\'une phase calculées à partir de ses tâches (champs non modifiables).')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Statut lié aux tâches') ?></h3>
                    <ul>
                    <li><?= __('Passer une phase à « Terminé » passe toutes ses tâches à « Terminé » (100 %).') ?></li>
                    <li><?= __('Quand la dernière tâche en cours d\'une phase est terminée, la phase passe d\'elle-même à « Terminé ».') ?></li>
                    </ul>
                    <p><?= __('Supprimer une phase ne supprime pas ses tâches : elles sont simplement détachées.') ?></p>
                </div>
                <?php $capture('phases-statut', __('Le statut d\'une phase, choisi parmi les valeurs de la liste.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="taches" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('list-checks') ?></span> <?= __h('Tâches') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Une seule liste de tâches, affichée de trois façons. Une tâche peut être rattachée à une phase, à un poste (catégorie), aux deux ou à aucun.') ?></p>
                    <ul>
                    <li><?= __('<strong>Vue planning</strong> (par défaut) : tâches groupées par phase, avec début, fin, durée, statut et avancement. Les tâches terminées passent en fin de groupe.') ?></li>
                    </ul>
                </div>
                <?php $capture('taches-planning', __('La vue planning : tâches groupées par phase.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Vue timeline</strong> : les tâches sur une frise chronologique, groupées par phase ; les tâches qui ne se chevauchent pas partagent la même ligne.') ?></li>
                    </ul>
                </div>
                <?php $capture('taches-timeline', __('La vue timeline : les tâches sur une frise, groupées par phase.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Vue liste</strong> : toutes les tâches à plat, avec leur poste, leur échéance et le nombre de jours restants.') ?></li>
                    </ul>
                </div>
                <?php $capture('taches-liste', __('La vue liste : toutes les tâches à plat, avec poste, échéance et jours restants.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Formulaire d\'une tâche') ?></h3>
                    <ul>
                    <li><?= __('<strong>Phase</strong> (vue planning) et <strong>Poste / catégorie</strong> (vue liste).') ?></li>
                    <li><?= __('<strong>Priorité</strong> et <strong>statut</strong>, dont les valeurs et les couleurs se gèrent dans Paramètres.') ?></li>
                    <li><?= __('<strong>Période</strong> : date de début et échéance.') ?></li>
                    <li><?= __('<strong>% terminé</strong> : curseur par pas de 5 %. Passer le statut à « Terminé » le met à 100 %, « Non commencé » le remet à 0 %.') ?></li>
                    <li><?= __('<strong>Alerte avant échéance</strong> : voir ci-dessous.') ?></li>
                    </ul>
                </div>
                <?php $capture('taches-formulaire', __('La fenêtre d\'une tâche : phase, priorité, statut, période, % terminé et alerte.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Codes couleur') ?></h3>
                    <ul>
                    <li><?= __('Ligne <strong>rouge</strong> : l\'échéance est dépassée et la tâche n\'est pas terminée.') ?></li>
                    <li><?= __('Ligne <strong>grisée et barrée</strong> : tâche terminée, dates figées.') ?></li>
                    </ul>
                </div>
                <?php $capture('taches-couleurs', __('Une tâche en retard (ligne rouge) et une tâche terminée (grisée et barrée).')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Alerte d\'échéance') ?></h3>
                    <p><?= __('Si l\'interrupteur « Alerte avant échéance » est activé, un bandeau apparaît en haut de toutes les pages pendant les 48 heures qui précèdent l\'échéance. Le titre de la tâche mène à celle-ci. Deux boutons :') ?></p>
                    <ul>
                    <li><?= __('<strong>Me rappeler plus tard</strong> : masque l\'alerte pendant 12 heures.') ?></li>
                    <li><?= __('<strong>Désactiver l\'alerte</strong> : coupe définitivement l\'alerte de cette tâche (réactivable dans son formulaire).') ?></li>
                    </ul>
                </div>
                <?php $capture('taches-alerte', __('Le bandeau d\'alerte d\'échéance, avec « Me rappeler plus tard » et « Désactiver l\'alerte ».')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Filtres') ?></h3>
                    <p><?= __('Recherche (titre, numéro, notes), statuts, priorités, phases et période d\'échéance.') ?></p>
                </div>
                <?php $capture('taches-filtres', __('Les filtres des tâches : recherche, statuts, priorités, phases et échéance.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="gantt" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('calendar') ?></span> <?= __h('Diagrammes de Gantt') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Disponibles dans <a href="/taches?vue=timeline">Tâches</a> (vue timeline) et <a href="/phases?vue=timeline">Phases</a> (vue timeline).') ?></p>
                    <ul>
                    <li><?= __('La frise s\'ouvre centrée sur <strong>aujourd\'hui</strong> (repère vertical). Les week-ends sont grisés.') ?></li>
                    <li><?= __('L\'en-tête (mois et jours) reste visible pendant le défilement.') ?></li>
                    </ul>
                </div>
                <?php $capture('gantt-frise', __('La frise du Gantt : repère « aujourd\'hui », week-ends grisés et en-tête qui reste visible.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Glisser une barre</strong> décale toute sa période. <strong>Tirer une extrémité</strong> modifie uniquement le début ou la fin. L\'enregistrement est immédiat, sans rechargement.') ?></li>
                    </ul>
                </div>
                <?php $capture('gantt-glisser', __('Une barre qu\'on glisse, et son extrémité qu\'on tire pour changer le début ou la fin.')); ?>
            </div>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Ctrl+Z</strong> annule le dernier déplacement ou redimensionnement ; <strong>Ctrl+Maj+Z</strong> (ou Ctrl+Y) le rétablit. Valable dans le Gantt des tâches comme dans celui des phases, tant qu\'aucun champ ni fenêtre n\'a le focus.') ?></li>
                    </ul>
                </div>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Cliquer</strong> sur une barre (ou sur une ligne de phase) ouvre le formulaire de la tâche ou de la phase.') ?></li>
                    <li><?= __('Une phase dont les dates sont calculées à partir de ses tâches ne se déplace pas : déplacez plutôt ses tâches.') ?></li>
                    <li><?= __('La couleur d\'une barre reprend celle de son statut.') ?></li>
                    </ul>
                </div>
                <?php $capture('gantt-clic', __('Un clic sur une barre ouvre le formulaire de la tâche ; la couleur reprend celle du statut.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="pieces" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('shopping-cart') ?></span> <?= __h('Pièces & coûts') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Tout ce que vous achetez pour le van : le budget prévu, les dépenses réelles, le poids et l\'emplacement de chaque pièce.') ?></p>
                    <ul>
                    <li><?= __('<strong>Vue par catégorie</strong> : un tableau par poste avec ses totaux (poids, prévu, réel, écart) et un bouton d\'ajout préréglé sur la catégorie.') ?></li>
                    <li><?= __('<strong>Vue liste</strong> : toutes les pièces avec le total général.') ?></li>
                    <li><?= __('L\'<strong>écart</strong> est rouge en cas de dépassement et vert en cas d\'économie. Une pièce livrée est affichée en vert.') ?></li>
                    </ul>
                </div>
                <?php $capture('pieces-vues', __('Pièces & coûts en vue par catégorie, avec les totaux et les écarts de chaque poste.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Remplissage depuis une fiche produit') ?></h3>
                    <p><?= __('À l\'ajout d\'une pièce, collez l\'adresse de la fiche produit et cliquez sur <strong>Analyser</strong> : l\'application tente de remplir le nom, la catégorie, le poids et le prix.') ?></p>
                    <p><?= __('Certains sites bloquent cette récupération (Amazon, Leroy Merlin…). Un bouton <strong>« + Ajouter à Pièces »</strong> apparaît alors : faites-le glisser dans la barre de favoris de votre navigateur, puis cliquez dessus depuis la page du produit.') ?></p>
                </div>
                <?php $capture('pieces-analyse', __('L\'ajout d\'une pièce depuis l\'adresse d\'une fiche produit : le bouton Analyser.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Champs') ?></h3>
                    <ul>
                    <li><?= __('<strong>Quantité</strong>, <strong>coût unitaire prévu</strong> et <strong>coût unitaire réel</strong>. Un coût réel vide signifie « pas encore acheté », pas « gratuit ». Si seul le coût réel est saisi, il sert aussi de coût prévu.') ?></li>
                    <li><?= __('<strong>Payé ?</strong> : interrupteur indépendant du statut.') ?></li>
                    </ul>
                </div>
                <?php $capture('pieces-champs', __('Le formulaire d\'une pièce : quantité, coûts prévu et réel, interrupteur « Payé ? ».')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Poids et emplacement</strong> : l\'interrupteur active le suivi du poids de la pièce. Indiquez le poids unitaire puis cochez une ou plusieurs zones sur le schéma du van (vu de dessus). Avec plusieurs zones, le poids est réparti également entre elles. Pour certaines catégories (consommables, outillage, documentation…), le suivi est désactivé par défaut, mais vous pouvez le réactiver.') ?></li>
                    </ul>
                </div>
                <?php $capture('pieces-poids', __('Le suivi du poids : schéma du van vu de dessus et zones à cocher.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Lien avec les livraisons') ?></h3>
                    <p><?= __('Passer une pièce à <strong>« Commandé »</strong> crée automatiquement sa livraison. Le message de confirmation propose de la compléter (date prévue, lien de suivi). Passer une pièce à <strong>« Livré »</strong> marque aussi sa livraison comme livrée. Voir <a href="#automatismes">Synchronisations automatiques</a>.') ?></p>
                </div>
                <?php $capture('pieces-livraison', __('Une pièce passée à « Commandé » : sa livraison créée et le message qui propose de la compléter.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="livraisons" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('package') ?></span> <?= __h('Livraisons') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Le suivi de vos commandes, de la commande à la réception, jusqu\'au retour ou au remboursement.') ?></p>
                    <h3><?= __('Formulaire') ?></h3>
                    <ul>
                    <li><?= __('<strong>Pièces liées</strong> : une livraison peut regrouper plusieurs pièces de « Pièces & coûts ». Pour chacune, vous pouvez indiquer le coût réel payé ou la retirer de la livraison. À la création, les pièces sans coût réel reprennent leur coût prévu.') ?></li>
                    <li><?= __('<strong>Article</strong> : laissez vide pour reprendre le nom des pièces liées, ou saisissez un nom libre.') ?></li>
                    <li><?= __('<strong>Suivi</strong> : nom du fournisseur ou lien de suivi du colis (affiché comme un lien).') ?></li>
                    <li><?= __('<strong>Dates</strong> : commande (aujourd\'hui par défaut), livraison prévue et date de réception.') ?></li>
                    </ul>
                </div>
                <?php $capture('livraisons-formulaire', __('Le formulaire d\'une livraison : pièces liées, article, suivi et dates.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Colonnes calculées') ?></h3>
                    <ul>
                    <li><?= __('<strong>Retard</strong> : jours écoulés après la date prévue sans réception (ou entre la date prévue et la réception tardive).') ?></li>
                    <li><?= __('<strong>Délai</strong> : nombre de jours entre la commande et la réception.') ?></li>
                    </ul>
                </div>
                <?php $capture('livraisons-colonnes', __('Les colonnes Retard et Délai, calculées automatiquement.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Statuts et couleurs') ?></h3>
                    <ul>
                    <li><?= __('Une livraison dont la date prévue est dépassée sans réception passe <strong>automatiquement « En retard »</strong> (ligne rouge).') ?></li>
                    <li><?= __('<strong>Livré</strong> : ligne verte, dates figées.') ?></li>
                    <li><?= __('<strong>Remb. en cours</strong> : ligne colorée, encore suivie. <strong>Remboursé</strong> : ligne grisée et barrée.') ?></li>
                    <li><?= __('Une livraison « Remboursé » compte comme livrée (ses pièces passent à « Livré ») ; en « Remb. en cours », ses pièces repassent à « À prévoir », puisqu\'il faudra peut-être les racheter.') ?></li>
                    </ul>
                </div>
                <?php $capture('livraisons-statuts', __('Les statuts de livraison et leurs couleurs : en retard, livré, remboursé.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="automatismes" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('refresh-cw') ?></span> <?= __h('Synchronisations automatiques') ?></h2>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <p><?= __('Plusieurs pages se mettent à jour entre elles pour vous éviter les doubles saisies.') ?></p>
                    <div class="table-scroll">
                    <table>
                    <thead><tr><th><?= __('Quand…') ?></th><th><?= __('…alors') ?></th></tr></thead>
                    <tbody>
                    <tr><td><?= __('une pièce passe à « Commandé »') ?></td><td><?= __('une livraison est créée (article, fournisseur, date de commande du jour)') ?></td></tr>
                    <tr><td><?= __('une pièce passe à « Livré »') ?></td><td><?= __('ses livraisons sont marquées « Livré », avec la date du jour si aucune date de réception n\'est saisie') ?></td></tr>
                    <tr><td><?= __('une livraison est « Livré »') ?></td><td><?= __('ses pièces liées passent à « Livré »') ?></td></tr>
                    <tr><td><?= __('une livraison est en cours (Commandé, En transit, En attente, En retard)') ?></td><td><?= __('ses pièces liées passent à « Commandé »') ?></td></tr>
                    <tr><td><?= __('une livraison est « Remboursé »') ?></td><td><?= __('ses pièces liées passent à « Livré »') ?></td></tr>
                    <tr><td><?= __('une livraison est en « Remb. en cours »') ?></td><td><?= __('ses pièces liées repassent à « À prévoir »') ?></td></tr>
                    <tr><td><?= __('une livraison est supprimée ou une pièce en est retirée') ?></td><td><?= __('le statut de la pièce est recalculé d\'après ses autres livraisons') ?></td></tr>
                    <tr><td><?= __('la date prévue d\'une livraison est dépassée sans réception') ?></td><td><?= __('la livraison passe à « En retard »') ?></td></tr>
                    <tr><td><?= __('une tâche passe à « Terminé » / « Non commencé »') ?></td><td><?= __('son avancement passe à 100 % / 0 %') ?></td></tr>
                    <tr><td><?= __('une phase passe à « Terminé »') ?></td><td><?= __('toutes ses tâches passent à « Terminé »') ?></td></tr>
                    <tr><td><?= __('toutes les tâches d\'une phase sont terminées') ?></td><td><?= __('la phase passe à « Terminé »') ?></td></tr>
                    <tr><td><?= __('une tâche liée à une phase reçoit des dates') ?></td><td><?= __('les dates de la phase sont recalculées') ?></td></tr>
                    </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </section>

        <section class="card aide-section" id="masses" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('weight') ?></span> <?= __h('Répartition des masses') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Le poids ajouté par l\'aménagement, zone par zone, pour vérifier l\'équilibre du van et ne pas dépasser le PTAC.') ?></p>
                    <p><?= __('Le van est découpé en <strong>12 zones</strong> vues de dessus : 3 colonnes (gauche, centre, droite) sur 4 rangées (avant, milieu-avant, milieu-arrière, arrière). Les zones se choisissent dans le formulaire de chaque pièce.') ?></p>
                </div>
                <?php $capture('masses-zones', __('Le schéma du van découpé en 12 zones, vu de dessus.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Onglet « Répartition par zone »') ?></h3>
                    <ul>
                    <li><?= __('<strong>Schéma du van</strong> : chaque zone est colorée selon son poids. Cliquez sur une ou plusieurs zones pour filtrer ; les pièces sont alors regroupées par emplacement, avec le total de la sélection.') ?></li>
                    </ul>
                </div>
                <?php $capture('masses-schema', __('Le schéma coloré selon le poids de chaque zone ; un clic filtre la liste des pièces.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Charge utile (PTAC)</strong> : poids ajouté, marge restante ou dépassement. Il faut avoir renseigné le PTAC et le poids à vide sur la fiche véhicule.') ?></li>
                    <li><?= __f('<strong>Simuler 2 passagers à l\'avant</strong> : ajoute temporairement 2 × %s sur les places passager, pour voir l\'effet sur la charge utile. Rien n\'est enregistré. Le conducteur est déjà compté dans le poids à vide.', h(unit_fmt('mass', POIDS_PASSAGER_KG, 0))) ?></li>
                    </ul>
                </div>
                <?php $capture('masses-charge', __('La jauge de charge utile, les pièces les plus lourdes et l\'équilibre du van.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Liste des pièces pesées</strong> : triée de la plus lourde à la plus légère par défaut. Le poids unitaire se modifie directement dans le tableau et une mini-carte montre les zones de chaque pièce.') ?></li>
                    <li><?= __('<strong>Filtres</strong> : recherche, catégories et zones (la liste « Zones » et le schéma filtrent la même chose).') ?></li>
                    </ul>
                </div>
                <?php $capture('masses-liste', __('La liste des pièces pesées, ses filtres et la mini-carte des zones de chaque pièce.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Onglets « À compléter » et « Exclues »') ?></h3>
                    <ul>
                    <li><?= __('<strong>À compléter</strong> : pièces suivies auxquelles il manque un poids ou une zone.') ?></li>
                    <li><?= __('<strong>Exclues</strong> : pièces dont le suivi du poids est désactivé. Vous pouvez les réintégrer directement depuis cette liste.') ?></li>
                    </ul>
                </div>
                <?php $capture('masses-onglets', __('Les onglets « À compléter » et « Exclues ».')); ?>
            </div>
        </section>

        <section class="card aide-section" id="menuiserie" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('pencil-ruler') ?></span> <?= __h('Menuiserie') ?></h2>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <p><?= __('Le <strong>calepinage</strong> répartit les pièces de vos meubles dans vos panneaux de bois pour perdre le moins de matière possible. Trois onglets : <strong>Panneaux</strong>, <strong>Découpes</strong> et <strong>Calepinage</strong>. Les tableaux s\'enregistrent tout seuls.') ?></p>
                </div>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Panneaux') ?></h3>
                    <ul>
                    <li><?= __('<strong>Reprendre depuis Pièces &amp; coûts</strong> : les panneaux déjà saisis dans vos pièces sont proposés, avec les dimensions lues dans leur nom quand c\'est possible. Leur quantité et leur prix restent gérés dans Pièces &amp; coûts ; vous n\'ajoutez ici que les dimensions.') ?></li>
                    <li><?= __('Le fil du bois est supposé suivre la longueur du panneau (il est dessiné par de fines lignes ondulées sur le plan, qui montrent aussi les pièces tournées en travers du fil) : c\'est la case « Pivot. » de chaque pièce qui décide si elle peut être tournée. « Chute » : morceau récupéré, utilisé en priorité. « Utiliser » : décochez pour ignorer un panneau dans le calcul. Une icône <strong>?</strong> à côté de ces titres de colonnes explique leur rôle.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-panneaux', __('L\'onglet Panneaux : panneaux repris de Pièces & coûts, chutes et case « Utiliser ».')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Découpes') ?></h3>
                    <ul>
                    <li><?= __('Une ligne par pièce (ou par lot de pièces identiques) : meuble, nom, longueur, largeur, quantité et <strong>panneau</strong> (choisi dans la liste des panneaux de l\'onglet Panneaux : matière et épaisseur en sont reprises), cotes en millimètres. La longueur suit le sens du fil.') ?></li>
                    <li><?= __('Vous pouvez <strong>coller des lignes copiées depuis un tableur</strong> (Ctrl+V dans une cellule) : les colonnes sont prises dans l\'ordre affiché.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-decoupes', __('L\'onglet Découpes : une ligne par pièce, avec ses cotes et son panneau.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Importer un fichier</strong> : CSV, TSV, Excel (.xlsx, .xls), LibreOffice (.ods), export CSV d\'OpenCutList ou dessin <strong>DXF</strong> (texte) : pour un DXF, chaque rectangle (polyligne fermée à quatre côtés, ou quatre lignes) devient une pièce, regroupée par calque, avec l\'unité du dessin quand elle est indiquée ; les autres formes fermées sont lues par leur boîte englobante, avec un avertissement. Les cotes peuvent porter leur unité (« 720 mm », « 2,5 m », « 47 1/4" »). Les colonnes sont devinées d\'après leurs titres (longueur, largeur, quantité, matériau, épaisseur, nom, meuble…) et se corrigent avant l\'import ; choisissez l\'unité des cotes (mm, cm, m, pouces), un matériau ou une épaisseur par défaut, et d\'ajouter ou de remplacer les découpes existantes. Un aperçu indique les lignes ignorées.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-import', __('La fenêtre d\'import d\'un fichier : colonnes devinées, unité des cotes et aperçu.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('Décochez « Pivot. » pour une pièce dont le sens du fil compte : elle ne sera pas tournée dans le panneau.') ?></li>
                    <li><?= __('Les pièces sont <strong>regroupées par panneau</strong> : un intitulé par panneau indique son nombre de pièces et leur surface, avec ses lignes dessous.') ?></li>
                    <li><?= __('Une ligne surlignée n\'a pas de panneau correspondant : le matériau et l\'épaisseur doivent être les mêmes que ceux d\'un panneau.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-regroupement', __('Les découpes regroupées par panneau, et une ligne surlignée sans panneau correspondant.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Calepinage') ?></h3>
                    <ul>
                    <li><?= __('<strong>Mode de coupe</strong> : « Scie circulaire » ne produit que des coupes de bout en bout ; « Coupe libre » (CNC, scie sauteuse) remplit mieux le panneau mais n\'est pas toujours réalisable à la scie circulaire.') ?></li>
                    <li><?= __('<strong>Trait de scie</strong> et <strong>rognage des bords</strong> sont pris en compte ; le trait de scie apparaît en rouge.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-reglages', __('Les réglages du calcul : mode de coupe, trait de scie et rognage des bords.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('Chaque <strong>panneau</strong> affiche ses propres indicateurs (taux d\'utilisation, chute, perte réelle, <strong>chutes réutilisables</strong> en zones hachurées, poids estimé, débit à la scie) ; chaque <strong>matériau</strong> regroupe ses panneaux nécessaires (utilisés, en stock, à acheter) avec le bouton de mise à jour de Pièces &amp; coûts. Un encadré « Total » résume l\'ensemble.') ?></li>
                    <li><?= __('Un calepinage peut être <strong>enregistré</strong> sous un nom. S\'il est modifié après coup (panneaux ou découpes), il est signalé comme périmé.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-plans', __('Les plans de panneaux et leurs indicateurs : taux d\'utilisation, chutes réutilisables, poids.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Modifier la disposition à la main') ?></h3>
                    <ul>
                    <li><?= __('<strong>Glissez une pièce</strong> pour la déplacer dans son panneau ou vers un autre panneau du même matériau : elle s\'aimante aux bords et aux pièces voisines, le fantôme vert indique un emplacement possible, le rouge un emplacement impossible (chevauchement, hors du panneau). Pendant le glissement, <kbd>R</kbd> pivote la pièce si elle le peut.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-glisser', __('Une pièce qu\'on glisse : le fantôme vert indique un emplacement possible, le rouge un emplacement impossible.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('Cliquez une pièce pour la sélectionner : saisissez sa position (X, Y), <strong>Pivoter</strong> de 90° (petit bouton en haut à droite de la pièce, bouton de la barre, double-clic ou <kbd>R</kbd> ; seulement si la pièce est pivotable : case « Pivot. » cochée dans Découpes), <strong>Verrouiller</strong> (<kbd>L</kbd>), <strong>Retirer du panneau</strong> (<kbd>Suppr</kbd>) ; les flèches la déplacent d\'1 mm (<kbd>Maj</kbd> : 10 mm).') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-selection', __('Une pièce sélectionnée : position X / Y, pivoter, verrouiller, retirer du panneau.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('Les pièces retirées ou non placées apparaissent au-dessus des panneaux : glissez-les dans un panneau. « Ajouter un panneau vide » prépare un panneau supplémentaire.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-nonplacees', __('Les pièces non placées, au-dessus des panneaux, prêtes à être glissées.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Ajouter une chute aux panneaux</strong> : le bouton vert « + » en haut à droite de chaque zone hachurée (chute réutilisable) l\'ajoute à l\'onglet Panneaux comme chute, avec la matière, l\'épaisseur et les cotes de la zone. Elle sera utilisée aux prochains calculs quand elle évite d\'entamer un panneau ; le bouton devient une coche une fois la chute ajoutée.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-chute', __('Le bouton « + » vert sur une zone hachurée : ajouter la chute aux panneaux.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Pièces non rectangulaires</strong> : la colonne « Forme » de l\'onglet Découpes propose angle coupé, angle arrondi, quatre angles arrondis, encoche d\'angle (pièce en L) et trapèze ; un DXF importé conserve le contour de ses formes (arcs compris). Longueur et largeur restent celles du <em>rectangle englobant</em> : c\'est la place réservée dans le panneau, la forme est seulement dessinée sur le plan (les formes ne s\'imbriquent pas) et sa surface réelle sert au poids. Les chants sont comptés sur les côtés du rectangle englobant.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-formes', __('La colonne Forme : angle coupé, angle arrondi, pièce en L, trapèze.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Libellés</strong> : chaque pièce reçoit un libellé de 3 caractères tiré au hasard (ex. TZK), en tête du tableau ; il se modifie (3 caractères, en majuscules, jamais en double). Il s\'affiche devant le nom sur le plan, dans la liste des pièces, sur la feuille imprimée et sur les étiquettes. Dans le calepinage, le libellé et le nom d\'une pièce se modifient dans son détail une fois sélectionnée, le nom d\'un panneau dans l\'en-tête de sa tuile.') ?></li>
                    <li><?= __('<strong>Chants</strong> (onglet Découpes) : la colonne « Chants » indique les côtés de chaque pièce à recouvrir d\'un chant (long, large ou pourtour). Le total en mètres s\'affiche sous la liste et par panneau, et sur la feuille imprimée.') ?></li>
                    <li><?= __('<strong>Étiquettes</strong> : le bouton étiquette de la barre d\'outils imprime une planche A4 de 4 × 10 étiquettes (environ 48,5 × 28 mm, marges de 8 mm), une par pièce, cadrées d\'un pointillé gris : meuble, libellé et nom de la pièce, avec un schéma où les chants à poser sont en trait épais.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-chants', __('Les colonnes Forme et Chants de l\'onglet Découpes.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Générer un meuble</strong> : le bouton de l\'onglet Découpes crée les pièces d\'un caisson (côtés, dessus et dessous, étagères, fond, portes) à partir de ses cotes extérieures ; elles restent modifiables.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-generer', __('La fenêtre « Générer un meuble » : les cotes extérieures d\'un caisson.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Contrôle de passage</strong> : saisissez les ouvertures du véhicule (porte latérale, arrière…) — celles connues de sa fiche constructeur (marque/modèle/gabarit) sont proposées d\'office — puis les trois cotes du meuble monté ; le meuble passe si ses deux plus petites cotes tiennent dans l\'ouverture avec 10 mm de jeu (passage en biais non pris en compte).') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-passage', __('Le contrôle de passage : ouvertures du véhicule et cotes du meuble monté.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Suivi des découpes</strong> : une fois les pièces découpées, le bouton « Débit réalisé » du calepinage les marque comme débitées (colonne « Faites » de l\'étape 2), retire les panneaux utilisés du stock (colonne « Utilisés » de l\'étape 1, qui suit « Qté ») et ajoute en stock les chutes que vous gardez. Le calcul ne place alors que le reste à débiter, avec le stock restant. Les pièces débitées restent affichées, estompées (filtre « Toutes / À débiter / Débitées »), et comptent toujours pour le poids, les chants et les étiquettes. L\'onglet Suivi des découpes montre l\'avancement et le journal des débits : chacun peut être annulé. Dans le calepinage, « Marquer comme débité » (en-tête d\'un panneau) valide ce seul panneau et « Marquer comme débitée » (détail d\'une pièce) cette seule pièce ; chacun peut aussi se faire à la main dans les colonnes « Faites » et « Utilisés ».') ?></li>
                    <li><?= __('<strong>Poids des meubles</strong> (onglet Découpes) : le poids estimé de chaque meuble (surface réelle de chaque pièce × épaisseur × densité du bois, devinée d\'après le nom du matériau) peut être envoyé vers Pièces &amp; coûts avec sa zone du van, pour la Répartition des masses. Un meuble déjà envoyé est mis à jour automatiquement quand ses découpes changent, et le choix de la zone s\'enregistre aussitôt ; sans zone choisie, le meuble est exclu de la Répartition des masses (onglet « Exclues ») plutôt que d\'y rester à compléter. La case « Exclure du poids les panneaux liés » évite de compter deux fois la matière.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-poids', __('Le poids estimé de chaque meuble, envoyé vers Pièces & coûts avec sa zone du van.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Séquence de coupe</strong> : sous chaque panneau, la liste « Séquence de coupe » donne les coupes dans l\'ordre (en long, parallèle au fil, ou en travers, avec leur position côté pièce et la zone coupée) pour une scie circulaire. Le bouton ciseaux de la barre d\'outils trace ces coupes numérotées en pointillés bleus sur les plans, et la feuille imprimée les reprend en une ligne. Elle n\'existe que si la disposition est réalisable par coupes de bout en bout.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-sequence', __('La séquence de coupe sous un panneau et les coupes numérotées en pointillés bleus.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Chercher autre chose</strong> (flèches croisées dans la barre d\'outils) relance le calcul avec un autre tirage et propose une disposition différente de la précédente, au même nombre de panneaux et avec des chutes aussi bien regroupées, pour comparer. S\'il n\'en existe pas, un message le dit.') ?></li>
                    <li><?= __('<strong>Réoptimiser le reste</strong> garde les pièces verrouillées en place et replace toutes les autres au mieux (le résultat peut alors ne plus être réalisable par coupes traversantes : l\'indicateur le dit).') ?></li>
                    <li><?= __('<strong>Annuler</strong> / <strong>Rétablir</strong> (<kbd>Ctrl</kbd>+<kbd>Z</kbd>, <kbd>Ctrl</kbd>+<kbd>Y</kbd>) reviennent sur les modifications.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-barre', __('La barre d\'outils flottante : chercher autre chose, réoptimiser le reste, annuler / rétablir.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Relier au reste de l\'application') ?></h3>
                    <ul>
                    <li><?= __('Dans « Panneaux nécessaires », <strong>Quantité → N</strong> met à jour la quantité de la pièce liée dans Pièces &amp; coûts, et <strong>Créer la pièce</strong> en crée une (catégorie Mobilier) pour un panneau saisi à la main. Le poids unitaire estimé du panneau (surface × épaisseur × densité du bois) est renseigné s\'il est encore vide.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-lien-pieces', __('« Panneaux nécessaires » : Quantité → N et Créer la pièce.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Créer la tâche de découpe</strong> ajoute une tâche dans la phase de votre choix, avec une échéance facultative.') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-tache', __('La fenêtre « Créer la tâche de découpe », avec phase et échéance.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Imprimer</strong> prépare une feuille de découpe pour l\'atelier (A4 portrait) : une page de synthèse (indicateurs, panneaux à acheter, légende) puis une page par panneau avec son plan à grande échelle, ses pièces numérotées et leurs positions (X, Y).') ?></li>
                    </ul>
                </div>
                <?php $capture('menuiserie-impression', __('La feuille de découpe imprimée : une page de synthèse puis un plan par panneau.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="outils" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('wrench') ?></span> <?= __h('Outils') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Des calculateurs d\'aide à l\'aménagement, classés par thème. Cliquez sur une vignette pour ouvrir un calculateur. Les résultats se mettent à jour pendant la saisie et vos valeurs sont conservées <strong>sur cet appareil</strong> (rien n\'est enregistré sur le serveur).') ?></p>
                </div>
                <?php $capture('outils-liste', __('La page Outils : les calculateurs, classés par thème.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Électricité') ?></h3>
                    <ul>
                    <li><?= __('<strong>Convertisseur W ↔ A</strong> : passe de la puissance à l\'intensité en 12, 24 ou 230 V.') ?></li>
                    <li><?= __('<strong>Section de câble</strong> : section conseillée selon l\'intensité et la longueur, avec le calibre de fusible adapté.') ?></li>
                    <li><?= __('<strong>Bilan énergétique</strong> : consommation journalière de vos appareils, en Wh et en Ah.') ?></li>
                    <li><?= __('<strong>Capacité de batterie</strong> : capacité minimale selon le besoin et l\'autonomie souhaitée. Elle reprend le résultat du bilan énergétique.') ?></li>
                    <li><?= __('<strong>Panneaux solaires</strong> : puissance crête nécessaire selon la région et la saison.') ?></li>
                    </ul>
                </div>
                <?php $capture('outils-electricite', __('Un calculateur d\'électricité : section de câble et fusible adapté.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Masses') ?></h3>
                    <ul>
                    <li><?= __('<strong>Charge utile restante</strong> : marge disponible une fois chargé (passagers, eau, gaz, bagages). Le PTAC, le poids à vide et le poids des pièces sont préremplis depuis le véhicule actif.') ?></li>
                    </ul>
                </div>
                <?php $capture('outils-masses', __('La charge utile restante, préremplie depuis le véhicule actif.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Gaz & aération') ?></h3>
                    <ul>
                    <li><?= __('<strong>Aérations (VASP)</strong> : surfaces minimales selon la norme NF EN 721 et vérification de vos ouvertures.') ?></li>
                    <li><?= __('<strong>Surface ↔ diamètre</strong> : diamètre de trou ou nombre de trous pour obtenir une surface donnée.') ?></li>
                    </ul>
                    <p class="field-hint"><?= __('Ces résultats sont indicatifs : vérifiez-les avec les notices des fabricants et la réglementation en vigueur.') ?></p>
                </div>
                <?php $capture('outils-gaz', __('Le calculateur d\'aérations (VASP) : surfaces minimales selon la norme NF EN 721.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="galerie" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('image') ?></span> <?= __h('Galerie photos') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Les photos du chantier, rangées par phase puis par tâche.') ?></p>
                    <h3><?= __('Ajouter des photos') ?></h3>
                    <ul>
                    <li><?= __('Sélectionnez une ou plusieurs photos (JPEG, PNG ou WebP, 8 Mo maximum chacune). Chaque photo a ses propres champs : phase, tâche, date de prise de vue et légende.') ?></li>
                    <li><?= __('« Appliquer une phase / une tâche à toutes les photos » évite de répéter le même choix.') ?></li>
                    <li><?= __('Si aucune phase n\'est choisie, la photo reprend la phase de sa tâche.') ?></li>
                    <li><?= __('Date laissée vide : la date de prise de vue enregistrée dans la photo est utilisée, ou à défaut la date du jour.') ?></li>
                    <li><?= __('Les photos sont converties automatiquement au format WebP (plus léger) et une miniature est créée.') ?></li>
                    </ul>
                </div>
                <?php $capture('galerie-ajout', __('La fenêtre d\'ajout de photos : champs par photo et « Appliquer à toutes les photos ».')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <h3><?= __('Consulter et gérer') ?></h3>
                    <ul>
                    <li><?= __('Un clic sur une miniature l\'ouvre en grand, avec sa phase, sa tâche, sa légende et sa date.') ?></li>
                    <li><?= __('Le menu ⋮ d\'une photo permet de la modifier ou de la supprimer.') ?></li>
                    </ul>
                </div>
                <?php $capture('galerie-photo', __('Une photo ouverte en grand, avec sa phase, sa tâche, sa légende et sa date.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Sélection multiple</strong> : cochez plusieurs photos, puis « Modifier la sélection » (seuls les champs changés sont appliqués) ou « Supprimer la sélection ».') ?></li>
                    </ul>
                </div>
                <?php $capture('galerie-selection', __('La barre flottante de sélection multiple : modifier ou supprimer la sélection.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="signets" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('bookmark') ?></span> <?= __h('Signets') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Vos liens utiles (tutos, produits repérés, forums…), présentés en cartes illustrées et classés par catégorie. Chaque véhicule a ses propres signets.') ?></p>
                    <ul>
                    <li><?= __('<strong>Ajouter</strong> : faites glisser un lien depuis votre navigateur dans la zone prévue, ou collez une adresse puis cliquez sur <strong>Analyser</strong>. Le titre, la description, le site et une illustration sont récupérés automatiquement ; vous pouvez les corriger avant d\'enregistrer.') ?></li>
                    </ul>
                </div>
                <?php $capture('signets-ajout', __('La fenêtre d\'ajout d\'un lien : adresse, bouton Analyser et fiche préremplie.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Sites bloqués</strong> : faites glisser le bouton <strong>« + Ajouter à Signets »</strong> dans votre barre de favoris, puis cliquez dessus depuis la page à ajouter.') ?></li>
                    </ul>
                </div>
                <?php $capture('signets-bloques', __('Le bouton « + Ajouter à Signets » à faire glisser dans la barre de favoris.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Illustration</strong> : à remplacer si besoin par un fichier JPEG, PNG, WebP ou SVG (8 Mo maximum ; un SVG est converti en WebP).') ?></li>
                    <li><?= __('<strong>Notes</strong> : pourquoi ce lien est intéressant, prix repéré…') ?></li>
                    </ul>
                </div>
                <?php $capture('signets-fiche', __('La fiche d\'un signet : illustration, statut, catégorie et notes.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('Recherche et filtre par catégorie ; le menu ⋮ de chaque carte permet de la modifier ou de la supprimer.') ?></li>
                    </ul>
                </div>
                <?php $capture('signets-cartes', __('Les cartes de signets classées par catégorie, avec recherche et filtre.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="couts" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('euro') ?></span> <?= __h('Coûts par poste') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <p><?= __('Le budget réparti par catégorie, calculé à partir de <a href="/pieces">Pièces & coûts</a> : graphique prévu / réel et tableau avec budget prévu, dépense réelle, écart et part du total.') ?></p>
                    <ul>
                    <li><?= __('Écart <strong>rouge</strong> : dépassement ; <strong>vert</strong> : économie ; <strong>orange</strong> : aucune dépense réelle encore saisie sur ce poste.') ?></li>
                    <li><?= __('Cette page ne se modifie pas directement : pour ajuster un montant, modifiez la pièce correspondante.') ?></li>
                    </ul>
                </div>
                <?php $capture('couts-graphique', __('Coûts par poste : graphique prévu / réel et tableau des écarts.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="parametres" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('settings') ?></span> <?= __h('Paramètres') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Catégories et listes</strong> : en haut, les <strong>catégories</strong>, c\'est-à-dire les postes budgétaires, utilisés par Pièces & coûts, la vue liste des Tâches et les Signets. Ajout, renommage, notes et réordonnancement par glisser-déposer.') ?></li>
                    <li><?= __('En dessous, les <strong>listes de valeurs</strong> : priorités des tâches, statuts des tâches et phases, statuts des pièces, statuts des livraisons. Chaque valeur a une couleur d\'étiquette et l\'ordre se règle par glisser-déposer. Certains statuts déclenchent des automatismes (« Terminé », « Commandé », « Livré », « En retard », « Remboursé »…) : gardez leur nom pour que ces automatismes continuent de fonctionner.') ?></li>
                    </ul>
                </div>
                <?php $capture('parametres-categories', __('Paramètres, onglet « Catégories et listes » : postes budgétaires et listes de valeurs.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Langue et formats</strong> (onglet Personnalisation) : langue de l\'application (français ou anglais), système d\'unités (métrique ou impérial / US), format de l\'heure (24 h ou 12 h) et format de date. Le réglage s\'applique à toute l\'application. Les données restent toujours enregistrées en unités métriques : le changement d\'unités ne modifie que l\'affichage et la saisie (poids, longueurs, distances, volumes et températures sont convertis à l\'affichage, et ce que vous saisissez est reconverti avant enregistrement).') ?></li>
                    <li><?= __('<strong>Personnalisation</strong> : couleur principale et couleur de fond, pour le thème clair et pour le thème sombre, avec un aperçu en direct. Rien n\'est appliqué avant « Enregistrer ». Ctrl+Z annule le dernier changement de couleur, Ctrl+Maj+Z (ou Ctrl+Y) le rétablit. « Réinitialiser les couleurs par défaut » revient aux couleurs d\'origine.') ?></li>
                    </ul>
                </div>
                <?php $capture('parametres-personnalisation', __('Paramètres, onglet Personnalisation : langue, formats et couleurs avec aperçu en direct.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Mise à jour</strong> : envoie l\'archive .zip d\'une nouvelle version ; l\'application affiche ses nouveautés puis propose de l\'installer. Vos données ne sont pas modifiées, mais une sauvegarde de la base avant la mise à jour reste conseillée. Le badge « MAJ disponible » de la barre du haut signale une archive prête à installer.') ?></li>
                    <li><?= __('<strong>Données d\'exemple</strong> : charger ou supprimer le van d\'exemple « Bertha ».') ?></li>
                    </ul>
                </div>
                <?php $capture('parametres-maj', __('Paramètres, onglet « Mise à jour » : version installée, dépôt de l\'archive et journal des modifications.')); ?>
            </div>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('<strong>Sécurité</strong> : changer l\'adresse email de connexion (mot de passe demandé pour confirmer) et le mot de passe (8 caractères minimum).') ?></li>
                    </ul>
                </div>
                <?php $capture('parametres-securite', __('Paramètres, onglet Sécurité : adresse e-mail et mot de passe.')); ?>
            </div>
        </section>

        <section class="card aide-section" id="compte" data-aide-section>
            <h2><span class="aide-section-icone"><?= icon('lock') ?></span> <?= __h('Compte & sécurité') ?></h2>
            <div class="aide-bloc">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('L\'application est protégée par un compte unique (email + mot de passe).') ?></li>
                    <li><?= __('<strong>Se souvenir de moi sur cet ordinateur</strong> : sur l\'écran de connexion, garde la session ouverte sur cet appareil.') ?></li>
                    <li><?= __('<strong>Mot de passe oublié</strong> : un lien de réinitialisation est envoyé par email à l\'adresse du compte.') ?></li>
                    </ul>
                </div>
                <?php $capture('compte-connexion', __('L\'écran de connexion : « Se souvenir de moi » et « Mot de passe oublié ».')); ?>
            </div>
            <div class="aide-bloc aide-bloc-seul">
                <div class="aide-bloc-texte">
                    <ul>
                    <li><?= __('Après plusieurs tentatives de connexion échouées, les nouveaux essais sont temporairement bloqués.') ?></li>
                    <li><?= __('<strong>Déconnexion</strong> : dans la barre du haut (ou dans le menu sur mobile).') ?></li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
</div>
