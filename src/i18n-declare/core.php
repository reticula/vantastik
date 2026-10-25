<?php
/**
 * Valeurs affichées via __($valeur) par les helpers partagés (badge(), badge_select(), schéma des zones de masse,
 * graphiques) : statuts, priorités, catégories par défaut, zones du van.
 * Ce fichier n'est jamais exécuté ni inclus : scripts/i18n.php le lit pour les ajouter au catalogue.
 */

// Statuts des tâches / phases.
__('Non commencé');
__('Planifié');
__('En cours');
__('En attente');
__('Bloqué');
__('Terminé');

// Priorités.
__('Basse');
__('Moyenne');
__('Haute');
__('Urgente');

// Statuts des pièces.
__('À prévoir');
__('Commandé');
__('Livré');

// Statuts des livraisons.
__('En transit');
__('En retard');
__('Remb. en cours');
__('Remboursé');

// Catégories par défaut.
__('Documentation');
__('Confort');
__('Électricité');
__('Consommable');
__('Électroménager');
__('Extérieur');
__('Finitions');
__('Fixations');
__('Electronique');
__('Isolation');
__('Entretien');
__('Mobilier');
__('Outillage');
__('Panneaux solaires');
__('Planification');
__('Plomberie');
__('Mécanique');
__('Sécurité');
__('Sol');
__('Tests');
__('Ventilation');
__('Vitrage');

// Zones de répartition des masses (ZONES_MASSE dans src/helpers.php).
__('Avant gauche');
__('Avant centre');
__('Avant droite');
__('Milieu-avant gauche');
__('Milieu-avant centre');
__('Milieu-avant droite');
__('Milieu-arrière gauche');
__('Milieu-arrière centre');
__('Milieu-arrière droite');
__('Arrière gauche');
__('Arrière centre');
__('Arrière droite');

// Autres libellés fixes.
__('Sans phase');
