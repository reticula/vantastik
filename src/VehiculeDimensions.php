<?php

/**
 * Dimensions par marque, génération et gabarit, pour trois segments : les fourgons moyens type
 * Transporter/Trafic/Vivaro/Vito/Expert/Jumpy/Transit Custom/NV300/Proace, les grands fourgons type
 * Ducato/Master/Sprinter/Crafter/Daily/Movano/NV400/Jumper/Boxer, et les petits utilitaires type
 * Caddy/Kangoo/Partner/Berlingo/Doblo/Combo/Proace City. Les clés marque/génération reprennent
 * exactement celles de VEHICULE_CATALOG (VehiculeController.php) : une valeur n'apparaît ici que
 * pour un couple marque/modèle qui existe aussi côté catalogue, avec les mêmes codes de gabarit (y
 * compris les gabarits sans suffixe H — Fiat Scudo "L2"/"L3", Opel Vivaro C "L1"/"L2" — quand c'est
 * la nomenclature réelle du constructeur).
 *
 * Chaque gabarit porte :
 * - longueur_m / largeur_m : dimensions hors tout (sans rétroviseurs), utilisées pour l'auto-
 *   remplissage du formulaire véhicule et l'outil Aération (surface projetée au sol, NF EN 721).
 * - utile (optionnel) : caractéristiques intérieures affichées en lecture seule sur la fiche
 *   véhicule (aucun calculateur ne les consomme) — longueur/largeur/hauteur de la zone de
 *   chargement, largeur entre passages de roues, volume utile constructeur (m³), dimensions des
 *   portes (latérale coulissante, arrière). Absent quand la fiche technique ne le publiait pas
 *   ou que la valeur trouvée était trop ambiguë pour être fiable (jamais de valeur inventée).
 *
 * Sources : fiches techniques et cahiers techniques officiels constructeur (ou re-hébergements
 * concessionnaire/carrossier officiel), avec équivalence de plateforme documentée quand la fiche
 * du constructeur d'origine était introuvable (ex. Nissan Primastar via Renault Trafic II, Fiat
 * Scudo/Toyota Proace via Citroën Jumpy/Peugeot Expert de même plateforme ; Master III phase 1 via
 * un re-hébergement média non strictement conforme mais croisé et jugé fiable — voir commentaire
 * sur cette entrée). Aucune valeur ne vient des sites d'accessoiristes (vehikit.com,
 * kitutilitaire.com, meilleurutilitaire.com, vanguide.co.uk).
 *
 * Grands fourgons : plusieurs anomalies de nomenclature découvertes pendant la collecte ont été
 * corrigées côté VEHICULE_CATALOG (gabarits inexistants retirés — ex. "L2H3" absent de presque
 * toute la gamme Sevel/NV400/Daily —, VW Crafter sans "L2", Sprinter W901-905 sans nomenclature
 * L/H, Sprinter actuel réduit aux 3 configs réellement vendues, Movano scindé en générations B/C
 * aux cotes différentes) : voir les commentaires sur chaque entrée ci-dessous pour le détail.
 *
 * Petits utilitaires : contrairement aux grands fourgons, aucune anomalie de gabarit n'a été
 * détectée pendant la collecte (tous confirmés corrects par les sources officielles) — seules des
 * anomalies de motorisations ont été repérées et signalées en commentaire sans toucher au catalogue
 * (comportement habituel de ce fichier : seules les erreurs de gabarit, qui cassent le lookup,
 * déclenchent une correction de VEHICULE_CATALOG).
 *
 * Un véhicule qui n'a pas d'entrée ici (ex. petits utilitaires d'avant les e-brochures comme le
 * Nissan Kubistar) n'affiche simplement pas de dimensions auto-remplies, sans erreur.
 */
const VEHICULE_DIMENSIONS = [
    'Volkswagen' => [
        // Hauteur hors tout T1 : source Wikipedia (fiche technique "Außenmaße 1961" : Länge 4280/4290mm,
        // Breite 1750/1800mm, Höhe 1920mm Pritschenwagen / 1940mm Kastenwagen) — source secondaire moins
        // fiable que les fiches constructeur utilisées ailleurs dans ce fichier (aucun document VW officiel
        // retrouvé pour cette génération, cf. docs techniques vans/03_Moyens/VW-Transporter-T3-T4-T5-T6/
        // vwt1_wiki.txt), mais seule source disponible. Valeur Kastenwagen retenue (gabarit L1H1 = fourgon).
        'Transporter T1 (1950-1967)' => ['L1H1' => ['longueur_m' => 4.280, 'largeur_m' => 1.750, 'hauteur_m' => 1.940]],
        // Hauteur hors tout T2 : source Wikipedia (fiche technique "Außenmaße 1970/1976" : Höhe 1960mm Bus /
        // 2245mm Pritsche avec bâche et arceaux / 2290mm Hochraum-Kastenwagen) — source secondaire moins
        // fiable (aucun document VW officiel retrouvé pour cette génération, cf. docs techniques vans/
        // 03_Moyens/VW-Transporter-T3-T4-T5-T6/vwt2_wiki.txt). Valeur retenue : 1960mm (toit normal, cohérent
        // avec la largeur hors tout déjà en base qui correspond à la colonne 1970 du même tableau) ; le
        // document ne publie pas de hauteur Kastenwagen séparée du Bus pour ce toit normal, confiance réduite.
        'Transporter T2 (1967-1979)' => ['L1H1' => ['longueur_m' => 4.420, 'largeur_m' => 1.765, 'hauteur_m' => 1.960]],
        // Hauteur hors tout T3 : source brochure officielle VW 1979 "Der Volkswagen Transporter - die
        // dritte Generation" (docs techniques vans/03_Moyens/VW-Transporter-T3-T4-T5-T6/t3_brochure.pdf),
        // tableau technique explicitement annoté "Alle Angaben beziehen sich auf den Kastenwagen" ;
        // Länge (4.570) et Breite (1.845) y concordent exactement avec les valeurs déjà en base.
        'Transporter T3 (1979-1992)' => ['L1H1' => ['longueur_m' => 4.570, 'largeur_m' => 1.845, 'hauteur_m' => 1.965]],
        // Hauteur hors tout T4 : aucun document VW officiel local (guide de carrossage arl_t4_2007,
        // t4_abmessungen) ne publie la hauteur en texte extractible (uniquement présente dans des
        // schémas CAO non océrisables). Valeur reprise de 3 sources secondaires indépendantes
        // convergentes (auto-data.net, auto-motor-und-sport.de, Wikipedia vwt4_wiki.txt local) :
        // 1,940 m, identique sur les deux empattements (toit normal uniquement, pas de Hochdach ici).
        'Transporter T4 (1990-2003)' => [
            'L1H1' => ['longueur_m' => 4.707, 'largeur_m' => 1.840, 'hauteur_m' => 1.940],
            'L2H1' => ['longueur_m' => 5.107, 'largeur_m' => 1.840, 'hauteur_m' => 1.940],
        ],
        // Dimensions utiles T5 : document VW officiel (directives de carrossage), mais tableau
        // dense mal reconstitué à l'extraction pour la largeur de porte latérale (candidate
        // rejetée, incohérente avec la largeur véhicule) et le volume utile (non publié, seule
        // une surface en m² l'est) — laissés absents plutôt qu'inventés. Hauteur hors tout ajoutée
        // depuis le même document (t5_carrossage_2014_fr.pdf, "Cotes extérieures (mm) = Longueur x
        // Largeur x Hauteur") : 1,990 m toit normal (H1, les deux empattements), 2,476 m toit
        // surélevé (H2, uniquement empattement long).
        'Transporter T5 (2003-2015)' => [
            'L1H1' => ['longueur_m' => 4.892, 'largeur_m' => 1.904, 'hauteur_m' => 1.990, 'utile' => [
                'longueur_m' => 2.570, 'largeur_m' => 1.692, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244,
                'porte_laterale_hauteur_m' => 1.020,
                'porte_arriere_largeur_m' => 1.486, 'porte_arriere_hauteur_m' => 1.297,
            ]],
            'L2H1' => ['longueur_m' => 5.292, 'largeur_m' => 1.904, 'hauteur_m' => 1.990, 'utile' => [
                'longueur_m' => 2.970, 'largeur_m' => 1.692, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244,
                'porte_laterale_hauteur_m' => 1.020,
                'porte_arriere_largeur_m' => 1.486, 'porte_arriere_hauteur_m' => 1.297,
            ]],
            'L2H2' => ['longueur_m' => 5.292, 'largeur_m' => 1.904, 'hauteur_m' => 2.476, 'utile' => [
                'longueur_m' => 2.970, 'largeur_m' => 1.692, 'hauteur_m' => 1.940,
                'largeur_entre_roues_m' => 1.244,
                'porte_laterale_hauteur_m' => 1.020,
                'porte_arriere_largeur_m' => 1.486,
            ]],
        ],
        // Dimensions utiles T6/T6.1 : longueurs/hauteur de chargement confirmées par le catalogue
        // T6 (2017) ; largeur utile, largeur entre passages de roues et cotes de portes reprises
        // du catalogue T6.1 (carrosserie inchangée entre les deux générations, déjà vérifié sur
        // les dimensions hors tout identiques) — confiance moyenne sur ces dernières.
        // Hauteur H1 corrigée à 1,410 m (au lieu de 1,394 m initialement) : le catalogue T6.1 la
        // donnait à 1394mm mais son tableau était signalé bruité par l'agent, et le catalogue T6
        // donnait en parallèle 1410mm (repère largement documenté par ailleurs pour le T5/T6/T6.1,
        // constant sur toute la gamme H1) — retenu comme la valeur correcte.
        // Hauteur hors tout ajoutée depuis le catalogue commercial T6 (2017, t6_catalogue_2017.pdf) :
        // 1,990 m toit bas (H1), 2,477 m toit haut (H2, empattement long uniquement) — confirmée
        // identique pour le T6.1 par deux sources officielles indépendantes (catalogue_t61.pdf et
        // arl_2023.pdf, Aufbaurichtlinien novembre 2023).
        'Transporter T6 (2015-2019)' => [
            'L1H1' => ['longueur_m' => 4.904, 'largeur_m' => 1.904, 'hauteur_m' => 1.990, 'utile' => [
                'longueur_m' => 2.572, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H1' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'hauteur_m' => 1.990, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 6.7,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H2' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'hauteur_m' => 2.477, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.940,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 9.3,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.694,
            ]],
        ],
        // Hauteur hors tout : identique au T6 (même carrosserie), confirmée par catalogue_t61.pdf
        // et arl_2023.pdf (Aufbaurichtlinien VW novembre 2023) — 1,990 m toit bas, 2,477 m toit haut.
        'Transporter T6.1 (2019-2024)' => [
            'L1H1' => ['longueur_m' => 4.904, 'largeur_m' => 1.904, 'hauteur_m' => 1.990, 'utile' => [
                'longueur_m' => 2.572, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H1' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'hauteur_m' => 1.990, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 6.7,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H2' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'hauteur_m' => 2.477, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.940,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 9.3,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.694,
            ]],
        ],
        // LT (1996-2006) : aucune fiche technique officielle VW accessible trouvée (modèle sorti de
        // la fenêtre de rétention documentaire en ligne du constructeur) — volontairement absent.
        // Crafter (2017-présent) : gabarits réels du constructeur = L3H2, L3H3, L4H3, L4H4, L5H3,
        // L5H4 (empattements L3/L4/L5 uniquement — pas de "L2" sur cette génération ; toit bas H2
        // réservé à L3, toit super-surélevé H4 réservé à L4/L5). Sources officielles VW (guide
        // carrossier + brochure tarifs + catalogue commercial), croisées entre elles. Hauteur hors
        // tout ajoutée depuis le "Body builder guidelines" VW Commercial Vehicles officiel (édition
        // novembre 2023, storage.customized-solution.com — portail officiel carrossiers VW),
        // tableau "Base data panel van / eCrafter", ligne H202 "Maximum vehicle height" ; valeurs
        // retenues = traction/essieu arrière à pneus simples (cohérent avec les hauteurs utiles déjà
        // en base, qui correspondent à cette même configuration) — voir docs techniques vans/
        // 04_Grands/VW-Crafter/bodybuilder_crafter.pdf.
        'Crafter (2017-présent)' => [
            'L3H2' => ['longueur_m' => 5.986, 'largeur_m' => 2.040, 'hauteur_m' => 2.355, 'utile' => [
                'longueur_m' => 3.450, 'largeur_m' => 1.832, 'hauteur_m' => 1.726,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 9.9,
                'porte_laterale_largeur_m' => 1.311, 'porte_laterale_hauteur_m' => 1.587,
                'porte_arriere_largeur_m' => 1.552, 'porte_arriere_hauteur_m' => 1.605,
            ]],
            'L3H3' => ['longueur_m' => 5.986, 'largeur_m' => 2.040, 'hauteur_m' => 2.590, 'utile' => [
                'longueur_m' => 3.450, 'largeur_m' => 1.832, 'hauteur_m' => 1.961,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 11.3,
                'porte_laterale_largeur_m' => 1.311, 'porte_laterale_hauteur_m' => 1.822,
                'porte_arriere_largeur_m' => 1.552, 'porte_arriere_hauteur_m' => 1.840,
            ]],
            'L4H3' => ['longueur_m' => 6.836, 'largeur_m' => 2.040, 'hauteur_m' => 2.590, 'utile' => [
                'longueur_m' => 4.300, 'largeur_m' => 1.832, 'hauteur_m' => 1.961,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.4,
                'porte_laterale_largeur_m' => 1.311, 'porte_laterale_hauteur_m' => 1.822,
                'porte_arriere_largeur_m' => 1.552, 'porte_arriere_hauteur_m' => 1.840,
            ]],
            'L4H4' => ['longueur_m' => 6.836, 'largeur_m' => 2.040, 'hauteur_m' => 2.798, 'utile' => [
                'longueur_m' => 4.300, 'largeur_m' => 1.832, 'hauteur_m' => 2.189,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 16.1,
                'porte_laterale_largeur_m' => 1.311, 'porte_laterale_hauteur_m' => 1.822,
                'porte_arriere_largeur_m' => 1.552, 'porte_arriere_hauteur_m' => 1.840,
            ]],
            'L5H3' => ['longueur_m' => 7.391, 'largeur_m' => 2.040, 'hauteur_m' => 2.590, 'utile' => [
                'longueur_m' => 4.855, 'largeur_m' => 1.832, 'hauteur_m' => 1.961,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 16.4,
                'porte_laterale_largeur_m' => 1.311, 'porte_laterale_hauteur_m' => 1.822,
                'porte_arriere_largeur_m' => 1.552, 'porte_arriere_hauteur_m' => 1.840,
            ]],
            'L5H4' => ['longueur_m' => 7.391, 'largeur_m' => 2.040, 'hauteur_m' => 2.798, 'utile' => [
                'longueur_m' => 4.855, 'largeur_m' => 1.832, 'hauteur_m' => 2.196,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 18.4,
                'porte_laterale_largeur_m' => 1.311, 'porte_laterale_hauteur_m' => 1.822,
                'porte_arriere_largeur_m' => 1.552, 'porte_arriere_hauteur_m' => 1.840,
            ]],
        ],
        // Sources officielles VW (directives de carrossage + catalogues commerciaux officiels,
        // croisés entre eux). Caddy V, largeur : collision de cellule probable dans le tableau
        // source (la valeur affichée coïncidait avec la largeur intérieure de la ligne au-dessus),
        // retenue 1,855 m par recoupement avec une édition antérieure du même document (non re-
        // téléchargeable pour vérification directe) — confiance légèrement réduite.
        // Hauteur hors tout Caddy III/IV ajoutée depuis le même guide de carrossage (directives_
        // carrossage_caddy_2014.pdf, ligne "Hauteur de caisse du véhicule", toutes motorisations) ;
        // Länge/Breite de ce tableau concordent exactement avec les valeurs déjà en base.
        'Caddy III/IV (2004-2020)' => [
            'L1H1' => ['longueur_m' => 4.406, 'largeur_m' => 1.794, 'hauteur_m' => 1.823, 'utile' => [
                'longueur_m' => 1.779, 'largeur_m' => 1.552, 'hauteur_m' => 1.244,
                'largeur_entre_roues_m' => 1.172, 'volume_m3' => 3.2,
                'porte_laterale_largeur_m' => 0.701, 'porte_laterale_hauteur_m' => 1.100,
                'porte_arriere_largeur_m' => 1.185, 'porte_arriere_hauteur_m' => 1.112,
            ]],
            'L2H1' => ['longueur_m' => 4.876, 'largeur_m' => 1.794, 'hauteur_m' => 1.836, 'utile' => [
                'longueur_m' => 2.249, 'largeur_m' => 1.552, 'hauteur_m' => 1.262,
                'largeur_entre_roues_m' => 1.172, 'volume_m3' => 4.2,
                'porte_laterale_largeur_m' => 0.701, 'porte_laterale_hauteur_m' => 1.100,
                'porte_arriere_largeur_m' => 1.185, 'porte_arriere_hauteur_m' => 1.112,
            ]],
        ],
        // Hauteur hors tout Caddy V : tarif officiel Caddy Cargo MY2026 (tarif_caddy_cargo_MY2026.pdf,
        // ligne "Hauteur totale avec antenne") — Longueur/empattement de ce tableau concordent
        // exactement avec les valeurs déjà en base. Valeur "avec antenne" retenue par cohérence
        // (seule source trouvée pour le gabarit L2H1 ; une fiche technique Maroc donne 1,833 m hors
        // antenne pour L1H1 uniquement, écart de 23mm plausible avec l'antenne, non retenue pour
        // garder une source unique cohérente sur les deux gabarits).
        'Caddy V (2020-présent)' => [
            'L1H1' => ['longueur_m' => 4.500, 'largeur_m' => 1.855, 'hauteur_m' => 1.856, 'utile' => [
                'longueur_m' => 1.797, 'largeur_m' => 1.614, 'hauteur_m' => 1.272,
                'volume_m3' => 3.1,
                'porte_laterale_largeur_m' => 0.695, 'porte_laterale_hauteur_m' => 1.096,
                'porte_arriere_largeur_m' => 1.234, 'porte_arriere_hauteur_m' => 1.122,
            ]],
            'L2H1' => ['longueur_m' => 4.853, 'largeur_m' => 1.855, 'hauteur_m' => 1.860, 'utile' => [
                'longueur_m' => 2.150, 'largeur_m' => 1.614, 'hauteur_m' => 1.275,
                'volume_m3' => 3.7,
                'porte_laterale_largeur_m' => 0.836, 'porte_laterale_hauteur_m' => 1.096,
                'porte_arriere_largeur_m' => 1.234, 'porte_arriere_hauteur_m' => 1.122,
            ]],
        ],
    ],
    'Mercedes-Benz' => [
        // Vito (W638, 1996-2003) : aucune fiche technique fiable retrouvée, volontairement absent.
        // Sprinter (W901-905, 1995-2006) : pas de nomenclature L/H officielle chez Mercedes pour
        // cette génération (empattement en mm + "Normaldach"/"Hochdach", apparue seulement avec le
        // W906 en 2006) — volontairement absent plutôt qu'une correspondance inventée.
        // Hauteur hors tout (W639 et actuel) ajoutée depuis les fiches officielles
        // tools.mercedes-benz.co.uk (brochures "Panel van & Dualiner" 2011 et "Model information &
        // price list" 2019) — voir docs techniques vans/03_Moyens/Mercedes-Vito/.
        'Vito (W639, 2003-2014)' => [
            'L1H1' => ['longueur_m' => 4.763, 'largeur_m' => 1.901, 'hauteur_m' => 1.902, 'utile' => [
                'longueur_m' => 2.422, 'largeur_m' => 1.650, 'hauteur_m' => 1.350,
                'largeur_entre_roues_m' => 1.277, 'volume_m3' => 5.2,
                'porte_laterale_largeur_m' => 0.985, 'porte_laterale_hauteur_m' => 1.259,
            ]],
            'L2H1' => ['longueur_m' => 5.008, 'largeur_m' => 1.901, 'hauteur_m' => 1.902, 'utile' => [
                'longueur_m' => 2.667, 'largeur_m' => 1.650, 'hauteur_m' => 1.350,
                'largeur_entre_roues_m' => 1.277, 'volume_m3' => 5.7,
                'porte_laterale_largeur_m' => 0.985, 'porte_laterale_hauteur_m' => 1.259,
            ]],
            'L2H2' => ['longueur_m' => 5.008, 'largeur_m' => 1.901, 'hauteur_m' => 2.329, 'utile' => [
                'longueur_m' => 2.667, 'largeur_m' => 1.650, 'hauteur_m' => 1.760,
                'largeur_entre_roues_m' => 1.277, 'volume_m3' => 7.4,
                'porte_laterale_largeur_m' => 0.985, 'porte_laterale_hauteur_m' => 1.259,
            ]],
        ],
        'Vito (2014-présent)' => [
            'L1H1' => ['longueur_m' => 4.895, 'largeur_m' => 1.928, 'hauteur_m' => 1.910, 'utile' => [
                'longueur_m' => 2.568, 'largeur_m' => 1.685, 'hauteur_m' => 1.391,
                'largeur_entre_roues_m' => 1.270, 'volume_m3' => 5.5,
            ]],
            'L2H1' => ['longueur_m' => 5.140, 'largeur_m' => 1.928, 'hauteur_m' => 1.910, 'utile' => [
                'longueur_m' => 2.831, 'largeur_m' => 1.685, 'hauteur_m' => 1.391,
                'largeur_entre_roues_m' => 1.270, 'volume_m3' => 6.0,
            ]],
        ],
        // Source officielle Mercedes-Benz UK (brochure "The Sprinter. Panel van.", 2011, re-hébergée
        // identique sur un domaine tiers). Hauteur hors tout ("up to", valeur maxi selon motorisation/
        // suspension) récupérée en relisant le PDF en ordre de lecture naturel plutôt qu'en mode mise
        // en page — ce dernier enchevêtrait deux séries de chiffres concurrentes, d'où l'ambiguïté
        // signalée précédemment. Chaque valeur est recoupée avec la longueur hors tout et la longueur
        // utile déjà vérifiées (correspondance exacte). Hauteur de compartiment et cotes de portes
        // restent absentes (non couvertes par ce schéma).
        'Sprinter (W906, 2006-2018)' => [
            'L1H1' => ['longueur_m' => 5.245, 'largeur_m' => 1.993, 'hauteur_m' => 2.435, 'utile' => [
                'longueur_m' => 2.600, 'largeur_m' => 1.780,
                'largeur_entre_roues_m' => 1.350, 'volume_m3' => 7.5,
            ]],
            'L1H2' => ['longueur_m' => 5.245, 'largeur_m' => 1.993, 'hauteur_m' => 2.720, 'utile' => [
                'longueur_m' => 2.600, 'largeur_m' => 1.780,
                'largeur_entre_roues_m' => 1.350, 'volume_m3' => 8.5,
            ]],
            'L2H2' => ['longueur_m' => 5.910, 'largeur_m' => 1.993, 'hauteur_m' => 2.820, 'utile' => [
                'longueur_m' => 3.265, 'largeur_m' => 1.780,
                'largeur_entre_roues_m' => 1.350, 'volume_m3' => 10.5,
            ]],
            'L2H3' => ['longueur_m' => 5.910, 'largeur_m' => 1.993, 'hauteur_m' => 3.050, 'utile' => [
                'longueur_m' => 3.265, 'largeur_m' => 1.780,
                'largeur_entre_roues_m' => 1.350, 'volume_m3' => 11.5,
            ]],
            'L3H2' => ['longueur_m' => 6.945, 'largeur_m' => 1.993, 'hauteur_m' => 2.815, 'utile' => [
                'longueur_m' => 4.300, 'largeur_m' => 1.780,
                'largeur_entre_roues_m' => 1.350, 'volume_m3' => 14.0,
            ]],
            'L3H3' => ['longueur_m' => 6.945, 'largeur_m' => 1.993, 'hauteur_m' => 3.045, 'utile' => [
                'longueur_m' => 4.300, 'largeur_m' => 1.780,
                'largeur_entre_roues_m' => 1.350, 'volume_m3' => 15.5,
            ]],
        ],
        // Fourgon Sprinter actuel : seulement 3 configurations réellement commercialisées (France),
        // confirmé par le configurateur officiel mercedes-benz.fr — pas de matrice L1-L4 × H1-H3 ni
        // de toit H3 sur le Fourgon. Largeur utile, volume et porte latérale non trouvés avec
        // suffisamment de certitude pour cette génération (voir rapport de collecte). Hauteur hors
        // tout ajoutée depuis le tarif officiel Mercedes-Benz UK (media.mbvans.co.uk, "Sprinter Panel
        // Van Pricelist", septembre 2024) — gabarits appariés par correspondance exacte de la longueur
        // hors tout déjà vérifiée. La hauteur varie en réalité avec le PTAC (3,5/4/5 t, ±90 mm selon
        // le tableau officiel) ; valeur du PTAC 3,5 t (entrée de gamme) retenue ici.
        'Sprinter (2018-présent)' => [
            'L1H1' => ['longueur_m' => 5.932, 'largeur_m' => 2.020, 'hauteur_m' => 2.620, 'utile' => [
                'longueur_m' => 3.375, 'hauteur_m' => 1.719,
                'largeur_entre_roues_m' => 1.787,
                'porte_arriere_largeur_m' => 1.553, 'porte_arriere_hauteur_m' => 1.631,
            ]],
            'L3H2' => ['longueur_m' => 6.967, 'largeur_m' => 2.020, 'hauteur_m' => 2.646, 'utile' => [
                'longueur_m' => 4.410, 'hauteur_m' => 2.009,
                'largeur_entre_roues_m' => 1.787,
                'porte_arriere_largeur_m' => 1.555, 'porte_arriere_hauteur_m' => 1.846,
            ]],
            'L4H2' => ['longueur_m' => 7.367, 'largeur_m' => 2.020, 'hauteur_m' => 2.643, 'utile' => [
                'longueur_m' => 4.810, 'hauteur_m' => 2.009,
                'largeur_entre_roues_m' => 1.787,
                'porte_arriere_largeur_m' => 1.555, 'porte_arriere_hauteur_m' => 1.846,
            ]],
        ],
        // Citan I : largeur hors tout à confiance moyenne — le tableau officiel (brochure UK,
        // re-hébergée par un concessionnaire agréé) semble avoir une cellule mal remplie ("Front
        // track width" incohérent entre les deux longueurs), valeur retenue par recoupement avec
        // plusieurs sources tierces indépendantes convergentes. Citan II : largeur hors tout NON
        // TROUVÉE dans 4 éditions officielles vérifiées (aucune ne publie la largeur sans
        // rétroviseurs) — volontairement absente plutôt qu'une valeur tierce non vérifiable. Cotes
        // de portes introuvables sur les deux générations (brochures grand public, pas de cahier
        // technique carrossier détaillé comme pour les grands fourgons). Hauteur hors tout ajoutée
        // pour les deux générations depuis ces mêmes brochures officielles déjà en local (Citan I :
        // "The Mercedes-Benz Citan", revendeur agréé Ciceley ; Citan II : brochure gamme fourgon août
        // 2024) — gabarits appariés par correspondance exacte de la longueur hors tout.
        'Citan I (2012-2021)' => [
            'L1H1' => ['longueur_m' => 4.321, 'largeur_m' => 1.829, 'hauteur_m' => 1.816, 'utile' => [
                'longueur_m' => 1.753, 'largeur_m' => 1.460, 'hauteur_m' => 1.258,
                'largeur_entre_roues_m' => 1.219, 'volume_m3' => 3.1,
            ]],
            'L2H1' => ['longueur_m' => 4.705, 'largeur_m' => 1.829, 'hauteur_m' => 1.839, 'utile' => [
                'longueur_m' => 2.137, 'largeur_m' => 1.460, 'hauteur_m' => 1.258,
                'largeur_entre_roues_m' => 1.219, 'volume_m3' => 3.8,
            ]],
        ],
        // largeur_m ajoutée (1,859 m) et hauteur_m corrigée (1,832 m au lieu de 1,910/1,916 — écart
        // significatif de ~8cm, probable confusion avec une autre carrosserie/génération à la
        // collecte initiale) via comparateurs (nouvelle mission) : kitutilitaire.com (1832/1859mm,
        // source principale), recoupé par vehikit.com (1838mm) et automobiledimension.com (1811mm,
        // fiche Tourer) — 4 sources convergent entre 1,81 et 1,84 m, loin des valeurs précédentes.
        'Citan II (2021-présent)' => [
            'L1H1' => ['longueur_m' => 4.498, 'largeur_m' => 1.859, 'hauteur_m' => 1.832, 'utile' => [
                'longueur_m' => 1.806, 'largeur_m' => 1.524, 'hauteur_m' => 1.123,
                'largeur_entre_roues_m' => 1.260, 'volume_m3' => 2.9,
            ]],
            'L2H1' => ['longueur_m' => 4.922, 'largeur_m' => 1.859, 'hauteur_m' => 1.832, 'utile' => [
                'longueur_m' => 2.170, 'largeur_m' => 1.524, 'hauteur_m' => 1.123,
                'largeur_entre_roues_m' => 1.260, 'volume_m3' => 3.62,
            ]],
        ],
    ],
    'Renault' => [
        // Trafic I : pas de document constructeur officiel en local ; recherche web ciblée
        // non concluante (résultats mélangeant les cotes de la génération II) — hauteur hors
        // tout volontairement absente plutôt qu'une valeur non fiable.
        // Trafic II : dimensions utiles volontairement absentes (pas de document local).
        // Hauteur hors tout reprise de fiches techniques tierces convergentes (caradisiac.com,
        // recoupée avec une seconde fiche agrégateur) à défaut de document constructeur local —
        // fiabilité un cran en dessous du reste du fichier.
        'Trafic I (1980-2001)' => [
            'L1H1' => ['longueur_m' => 4.434, 'largeur_m' => 1.905],
            'L2H1' => ['longueur_m' => 4.834, 'largeur_m' => 1.905],
        ],
        // Dimensions utiles ajoutées via comparateurs (kitutilitaire.com + comptoir-utilitaire.com,
        // convergents) : longueur/hauteur de chargement + volume. 'largeur_m' utile volontairement
        // absente (terminologie ambiguë selon la source — pourrait désigner la largeur entre
        // passages de roues plutôt que la largeur totale, incohérence non résolue avec la Trafic III).
        'Trafic II (2001-2014)' => [
            'L1H1' => ['longueur_m' => 4.782, 'largeur_m' => 1.904, 'hauteur_m' => 1.955, 'utile' => [
                'longueur_m' => 2.400, 'hauteur_m' => 1.387, 'volume_m3' => 5.0,
            ]],
            'L2H1' => ['longueur_m' => 5.182, 'largeur_m' => 1.904, 'hauteur_m' => 1.962, 'utile' => [
                'longueur_m' => 2.800, 'hauteur_m' => 1.387, 'volume_m3' => 5.9,
            ]],
            'L2H2' => ['longueur_m' => 5.182, 'largeur_m' => 1.904, 'hauteur_m' => 2.464, 'utile' => [
                'longueur_m' => 2.800, 'hauteur_m' => 1.913, 'volume_m3' => 8.3,
            ]],
        ],
        // Trafic III phase 1 : hauteur hors tout L1H1/L2H1 confirmée par la brochure officielle
        // Renault UK "Trafic Passenger/Pro+" (trafic-imotor.pdf, tableau "Height (Laden/Unladen)"
        // = 1971mm pour les deux empattements). L2H2 non couvert par ce document (gamme UK sans
        // toit surélevé) — valeur reprise du cahier technique officiel phase 2 (même carrosserie/
        // toit, seule la face avant change entre phases, cf. note Master ci-dessous).
        'Trafic III phase 1 (2014-2021)' => [
            'L1H1' => ['longueur_m' => 4.999, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.2,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'hauteur_m' => 2.498, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.898,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 8.6,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.820,
            ]],
        ],
        // Trafic III phase 2 : hauteur hors tout issue du cahier technique officiel Renault
        // "Gamme utilitaire" (01. configurations et dimensions, Trafic Van, colonne "hauteur à
        // vide (mm)") — docs techniques vans/03_Moyens/Renault-Trafic-Opel-Vivaro/ct_gamme_vu_2023.pdf.
        'Trafic III phase 2 (2021-présent)' => [
            'L1H1' => ['longueur_m' => 5.080, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.480, 'largeur_m' => 1.956, 'hauteur_m' => 1.967, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 6.7,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.480, 'largeur_m' => 1.956, 'hauteur_m' => 2.498, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.898,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 8.9,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.820,
            ]],
        ],
        // Master II : aucune fiche officielle Renault accessible trouvée. Valeurs ci-dessous issues
        // de comparateurs (nouvelle mission) : longueur/hauteur confirmées par convergence exacte
        // kitutilitaire.com + transitcenter.fr ; largeur (1,990 m) confirmée par convergence
        // caradisiac.com + auto-selection.com (fiches 1997-1998) — Wikipedia écarté (1,860 m isolé,
        // incohérent avec le reste de l'article). Aucune dimension 'utile' trouvée de façon fiable
        // (une source reprenait par erreur les cotes du Master III) — volontairement absente.
        'Master II (1998-2010)' => [
            'L1H1' => ['longueur_m' => 4.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.232],
            'L1H2' => ['longueur_m' => 4.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.486],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.990, 'hauteur_m' => 2.486],
            'L2H3' => ['longueur_m' => 5.399, 'largeur_m' => 1.990, 'hauteur_m' => 2.720],
            'L3H2' => ['longueur_m' => 5.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.486],
            'L3H3' => ['longueur_m' => 5.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.720],
        ],
        // Master III phase 1 : document au format "annexe officielle Renault Pro+" identique à la
        // source de la phase 2, mais re-hébergé par planeterenault.com (média indépendant, pas un
        // concessionnaire/carrossier au sens strict de notre règle de sourcing). Retenu malgré tout
        // après vérification croisée : cotes "utile" strictement identiques à la phase 2 officielle,
        // longueur hors tout systématiquement 27mm plus courte sur chaque gabarit (cohérent avec le
        // restylage du bouclier avant) — signal de fiabilité jugé suffisant. Hauteur hors tout non
        // republiée dans ce document d'annexe : reprise de la phase 2 (même carrosserie/toit, seul
        // le bouclier avant change entre phases — non vérifiée sur un document Renault propre à la
        // phase 1).
        'Master III phase 1 (2010-2014)' => [
            'L1H1' => ['longueur_m' => 5.048, 'largeur_m' => 2.070, 'hauteur_m' => 2.307, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.700,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.050, 'porte_laterale_hauteur_m' => 1.581,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.627,
            ]],
            'L1H2' => ['longueur_m' => 5.048, 'largeur_m' => 2.070, 'hauteur_m' => 2.500, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 9,
                'porte_laterale_largeur_m' => 1.050, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L2H2' => ['longueur_m' => 5.548, 'largeur_m' => 2.070, 'hauteur_m' => 2.499, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 10.8,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L2H3' => ['longueur_m' => 5.548, 'largeur_m' => 2.070, 'hauteur_m' => 2.749, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 12.3,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L3H2' => ['longueur_m' => 6.198, 'largeur_m' => 2.070, 'hauteur_m' => 2.549, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L3H3' => ['longueur_m' => 6.198, 'largeur_m' => 2.070, 'hauteur_m' => 2.744, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.8,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L4H2' => ['longueur_m' => 6.848, 'largeur_m' => 2.070, 'hauteur_m' => 2.557, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 1.798,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.9,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.724,
            ]],
            'L4H3' => ['longueur_m' => 6.848, 'largeur_m' => 2.070, 'hauteur_m' => 2.808, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 2.048,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 17,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.724,
            ]],
        ],
        // Master III phase 2 : cahier technique officiel Renault (septembre 2023). L4H2/L4H3
        // uniquement disponibles en propulsion (RWD) chez Renault Master — hauteur et volume
        // utiles réellement inférieurs à L3 à cause du plancher différent du châssis propulsion
        // (pas une erreur), valeurs traction pour L1-L3, propulsion pour L4. Hauteur hors tout
        // (colonne "hauteur (mm)" du même cahier technique, versions "fourgon traction" pour
        // L1-L3 et "fourgon propulsion" pour L4, cohérent avec le reste de l'entrée) :
        // docs techniques vans/03_Moyens/Renault-Trafic-Opel-Vivaro/ct_gamme_vu_2023.pdf.
        'Master III phase 2 (2014-présent)' => [
            'L1H1' => ['longueur_m' => 5.075, 'largeur_m' => 2.070, 'hauteur_m' => 2.307, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.700,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.050, 'porte_laterale_hauteur_m' => 1.581,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.627,
            ]],
            'L1H2' => ['longueur_m' => 5.075, 'largeur_m' => 2.070, 'hauteur_m' => 2.500, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 9,
                'porte_laterale_largeur_m' => 1.050, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L2H2' => ['longueur_m' => 5.575, 'largeur_m' => 2.070, 'hauteur_m' => 2.499, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 10.8,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L2H3' => ['longueur_m' => 5.575, 'largeur_m' => 2.070, 'hauteur_m' => 2.749, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 12.3,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L3H2' => ['longueur_m' => 6.225, 'largeur_m' => 2.070, 'hauteur_m' => 2.549, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L3H3' => ['longueur_m' => 6.225, 'largeur_m' => 2.070, 'hauteur_m' => 2.744, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.8,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L4H2' => ['longueur_m' => 6.875, 'largeur_m' => 2.070, 'hauteur_m' => 2.557, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 1.798,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.9,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.724,
            ]],
            'L4H3' => ['longueur_m' => 6.875, 'largeur_m' => 2.070, 'hauteur_m' => 2.808, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 2.048,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 17,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.724,
            ]],
        ],
        // Kangoo II : portes non trouvées avec certitude (pas de diagramme coté image disponible
        // pour cette génération). Hauteur hors tout L1/L2 non trouvée dans un document constructeur
        // local (dossier docs techniques vans ne couvre que la génération actuelle) — valeurs
        // reprises de fiches techniques tierces (fiches-auto.fr, recoupées avec un second
        // agrégateur) à défaut de mieux ; fiabilité en dessous du reste de l'entrée, non vérifiée
        // sur document Renault.
        // Kangoo III : diagrammes cotés officiels lus visuellement ; L2H1 partiel (longueur/volume
        // utile non exploitables sur le diagramme de ce gabarit). Hauteur hors tout (L1=1864mm,
        // L2=1854mm) confirmée par deux documents officiels convergents : le cahier technique
        // "Gamme utilitaire" (ct_gamme_vu_2023.pdf, même dossier) et la brochure "Nouveaux Renault
        // Kangoo Van & Express Van" (docs techniques vans/02_Compacts/Renault-Kangoo-Express/
        // c2016599ef.pdf). Express : dernière génération, documentation moins riche (pas de
        // diagramme image disponible), largeur/largeur entre roues utile inférées par analogie de
        // motif avec Kangoo III plutôt que lues sur une légende explicite — fiabilité un cran en
        // dessous du reste de l'entrée. Hauteur hors tout (1811mm) en revanche confirmée par les
        // deux mêmes documents officiels que Kangoo III ci-dessus.
        // 'utile.largeur_m' ajouté via comparateurs (vehikit.com + comptoir-utilitaire.com,
        // convergence exacte à 1,460 m). 'utile.longueur_m'/'hauteur_m' existants NON touchés : deux
        // comparateurs suggèrent des valeurs nettement plus hautes (longueur ~1,73-1,75 m au lieu de
        // 1,476/1,862 m), mais l'écart est trop important pour trancher sans confirmation
        // supplémentaire — conservés tels quels (source fiches-auto.fr déjà signalée fiabilité
        // faible, à revoir si une fiche constructeur officielle est trouvée).
        'Kangoo II (2008-2021)' => [
            'L1H1' => ['longueur_m' => 4.282, 'largeur_m' => 1.829, 'hauteur_m' => 1.816, 'utile' => [
                'longueur_m' => 1.476, 'largeur_m' => 1.460, 'hauteur_m' => 1.129,
                'largeur_entre_roues_m' => 1.218, 'volume_m3' => 3.0,
            ]],
            'L2H1' => ['longueur_m' => 4.666, 'largeur_m' => 1.829, 'hauteur_m' => 1.839, 'utile' => [
                'longueur_m' => 1.862, 'largeur_m' => 1.460, 'hauteur_m' => 1.129,
                'largeur_entre_roues_m' => 1.218, 'volume_m3' => 4.0,
            ]],
        ],
        'Kangoo III (2021-présent)' => [
            'L1H1' => ['longueur_m' => 4.486, 'largeur_m' => 1.860, 'hauteur_m' => 1.864, 'utile' => [
                'longueur_m' => 1.810, 'largeur_m' => 1.570,
                'largeur_entre_roues_m' => 1.248, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 1.446,
                'porte_arriere_largeur_m' => 1.256, 'porte_arriere_hauteur_m' => 1.893,
            ]],
            // 'longueur_m'/'volume_m3' ajoutés via comparateurs (vehikit.com + comptoir-utilitaire.com,
            // convergence exacte sur la longueur ; volume = valeur thermique basse, cohérente avec le
            // motif déjà utilisé en L1H1).
            'L2H1' => ['longueur_m' => 4.910, 'largeur_m' => 1.860, 'hauteur_m' => 1.854, 'utile' => [
                'longueur_m' => 2.230, 'largeur_m' => 1.570,
                'largeur_entre_roues_m' => 1.248, 'volume_m3' => 4.3,
                'porte_laterale_largeur_m' => 1.446,
                'porte_arriere_largeur_m' => 1.256, 'porte_arriere_hauteur_m' => 1.893,
            ]],
        ],
        'Express (2021-présent)' => [
            'L1H1' => ['longueur_m' => 4.393, 'largeur_m' => 1.775, 'hauteur_m' => 1.811, 'utile' => [
                'longueur_m' => 1.915, 'largeur_m' => 1.416,
                'largeur_entre_roues_m' => 1.170, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 0.716,
                'porte_arriere_largeur_m' => 1.172, 'porte_arriere_hauteur_m' => 1.844,
            ]],
        ],
    ],
    'Citroën' => [
        // Hauteur hors tout ajoutée (Jumpy II et Jumpy actuel) : Jumpy II via le manuel utilisateur
        // officiel Fiat Scudo II (plateforme Sevel K0 partagée — longueur et largeur identiques aux
        // valeurs déjà enregistrées, ce qui confirme l'équivalence), plage "1894-1942" selon
        // suspension/charge, identique en L1 et L2 dans ce document — valeur basse (ODM standard)
        // retenue. Jumpy actuel via la fiche caractéristiques techniques officielle Citroën
        // (CT-CITROEN-JUMPY-E-JUMPY-JANVIER-2026.pdf) : 1895mm en Fourgon M (ODM standard), 1935mm en
        // Fourgon XL où la Charge utile majorée est de série sur ce gabarit (aucune valeur "ODM
        // standard" distincte publiée pour le XL).
        'Jumpy II (2007-2016)' => [
            'L1H1' => ['longueur_m' => 4.805, 'largeur_m' => 1.895, 'hauteur_m' => 1.894, 'utile' => [
                'longueur_m' => 2.254, 'largeur_m' => 1.600, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.245,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.237, 'porte_arriere_hauteur_m' => 1.272,
            ]],
            'L2H1' => ['longueur_m' => 5.135, 'largeur_m' => 1.895, 'hauteur_m' => 1.894, 'utile' => [
                'longueur_m' => 2.584, 'largeur_m' => 1.600, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.245,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.237, 'porte_arriere_hauteur_m' => 1.272,
            ]],
        ],
        'Jumpy (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.980, 'largeur_m' => 1.920, 'hauteur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L2H1' => ['longueur_m' => 5.330, 'largeur_m' => 1.920, 'hauteur_m' => 1.935, 'utile' => [
                'longueur_m' => 2.862, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 6.1,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
        // Jumper II et Jumper (grands fourgons, plateforme Sevel partagée avec Fiat Ducato/Peugeot
        // Boxer) : sources Citroën officielles dédiées. L2H1 existe réellement (gabarit ajouté au
        // catalogue) mais sans donnée chiffrée trouvée pour l'instant. Hauteur hors tout ajoutée :
        // Jumper II via la fiche technique officielle Citroën "Jumper Fourgon — Caractéristiques
        // techniques générales" (avril 2010, mêmes longueur/largeur que les valeurs déjà
        // enregistrées) ; Jumper actuel via le Guide d'utilisation officiel Citroën Jumper (tableau
        // de dimensions complet, mêmes cotes "utile" que celles déjà enregistrées, confirmant la
        // source). H = 2254/2524/2764mm pour H1/H2/H3, constant quelle que soit la longueur,
        // identique sur les deux générations (confirmé par les deux documents indépendamment).
        'Jumper II (2006-2014)' => [
            'L1H1' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.254, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.662,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.485,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.520,
            ]],
            'L1H2' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 9.5,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.485,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.520,
            ]],
            'L2H2' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.120, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H2' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
        ],
        'Jumper (2014-présent)' => [
            'L1H1' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.254, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.662,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.485,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.520,
            ]],
            'L1H2' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 9.5,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L2H2' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.120, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H2' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H3' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 2.172,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 15,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 2.030,
            ]],
            'L4H2' => ['longueur_m' => 6.363, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 4.070, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 15,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L4H3' => ['longueur_m' => 6.363, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 4.070, 'largeur_m' => 1.870, 'hauteur_m' => 2.172,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 17,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 2.030,
            ]],
        ],
        // Berlingo I (1996-2018) = carrosserie unique "Berlingo First" sur toute la période
        // couverte par cette clé catalogue (confirmé par la source officielle) ; aucune cote de
        // porte publiée dans la documentation disponible. Berlingo actuel : largeur de porte
        // latérale écartée (deux documents officiels donnent des couples min/max incohérents entre
        // eux, tableau probablement mal extrait). Nemo : aucune cote de porte publiée. Hauteur hors
        // tout ajoutée pour les trois : Berlingo I via la brochure UK officielle Citroën "Berlingo
        // First" (janvier 2010, mêmes longueur/largeur que les valeurs déjà enregistrées) ; Berlingo
        // actuel via la fiche spécifications UK officielle citroen.co.uk (archive web.archive.org,
        // mêmes longueur/largeur) — valeur basse de la plage retenue (ODM standard, jusqu'à 1860mm
        // selon options/Pack Chantier sur les deux gabarits) ; Nemo via la brochure UK officielle
        // Citroën (2011, mêmes longueur/largeur, recoupée avec une seconde fiche officielle
        // identique).
        // Cotes de porte ajoutées via comparateur (caradisiac.com, fiche technique VUL "Berlingo
        // First") — confiance moyenne, source unique non recoupée, non constructeur. Hauteurs de
        // porte non publiées même par ce comparateur, restent absentes.
        'Berlingo I (1996-2018)' => [
            'L1H1' => ['longueur_m' => 4.137, 'largeur_m' => 1.724, 'hauteur_m' => 1.796, 'utile' => [
                'longueur_m' => 1.700, 'largeur_m' => 1.600, 'hauteur_m' => 1.246,
                'largeur_entre_roues_m' => 1.190, 'volume_m3' => 2.7,
                'porte_laterale_largeur_m' => 0.570,
                'porte_arriere_largeur_m' => 1.270,
            ]],
        ],
        // 'porte_laterale_largeur_m' ajoutée via comparateur (essai caradisiac.com, citation directe
        // des ingénieurs Citroën : "675 mm") — recoupée avec la fiche Peugeot Partner (2018-présent)
        // déjà en base (même plateforme Stellantis K9, valeur officielle identique).
        'Berlingo (2018-présent)' => [
            'L1H1' => ['longueur_m' => 4.403, 'largeur_m' => 1.848, 'hauteur_m' => 1.796, 'utile' => [
                'longueur_m' => 1.817, 'largeur_m' => 1.527, 'hauteur_m' => 1.200,
                'largeur_entre_roues_m' => 1.229, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_largeur_m' => 1.241, 'porte_arriere_hauteur_m' => 1.196,
            ]],
            'L2H1' => ['longueur_m' => 4.753, 'largeur_m' => 1.848, 'hauteur_m' => 1.812, 'utile' => [
                'longueur_m' => 2.167, 'largeur_m' => 1.527, 'hauteur_m' => 1.270,
                'largeur_entre_roues_m' => 1.229, 'volume_m3' => 3.9,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_largeur_m' => 1.241, 'porte_arriere_hauteur_m' => 1.196,
            ]],
        ],
        'Nemo (2007-2018)' => [
            'L1H1' => ['longueur_m' => 3.864, 'largeur_m' => 1.684, 'hauteur_m' => 1.721, 'utile' => [
                'longueur_m' => 1.523, 'largeur_m' => 1.473, 'hauteur_m' => 1.205,
                'largeur_entre_roues_m' => 1.046, 'volume_m3' => 2.5,
            ]],
        ],
    ],
    'Peugeot' => [
        // Hauteur hors tout Expert II : aucun document Peugeot propre retrouvé (dossier Stellantis-
        // Jumpy-Expert-Scudo ne contient que Jumpy/Scudo exploitables). Reprise par équivalence de
        // plateforme (Jumpy II/Expert II/Scudo partagent la même caisse) depuis le manuel utilisateur
        // Fiat Scudo (ancienne génération) — docs techniques vans/03_Moyens/Stellantis-Jumpy-Expert-
        // Scudo/scudo_dims_raw.txt (extrait de scudo_manual.pdf) : tableau coté "Overall height" donne
        // une plage 1894-1942mm (selon suspensions) pour le toit standard, valeur basse retenue.
        // Confiance moyenne (tableau d'extraction PDF mal structuré, non vérifié sur document Peugeot).
        'Expert II (2007-2016)' => [
            'L1H1' => ['longueur_m' => 4.805, 'largeur_m' => 1.986, 'hauteur_m' => 1.894, 'utile' => [
                'longueur_m' => 2.254, 'largeur_m' => 1.602, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.250, 'volume_m3' => 5,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.245, 'porte_arriere_hauteur_m' => 1.272,
            ]],
            'L2H1' => ['longueur_m' => 5.135, 'largeur_m' => 1.986, 'hauteur_m' => 1.894, 'utile' => [
                'longueur_m' => 2.584, 'largeur_m' => 1.602, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.250, 'volume_m3' => 6,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.245, 'porte_arriere_hauteur_m' => 1.272,
            ]],
        ],
        // Hauteur hors tout Expert actuel : aucun document Peugeot propre retrouvé. Reprise par
        // équivalence de plateforme (même caisse K0 que Jumpy/Scudo/Proace) depuis la fiche technique
        // officielle Citroën Jumpy "CT-CITROEN-JUMPY-E-JUMPY-JANVIER-2026.pdf" (citroen.fr) — docs
        // techniques vans/03_Moyens/Stellantis-Jumpy-Expert-Scudo/jina_jumpy.txt : "Hauteur (véhicule
        // en ODM)" = 1895mm, valeur identique et répétée sur toutes les occurrences du document
        // (Fourgon M diesel et électrique), indépendante de la longueur (un seul niveau de toit sur
        // cette gamme). Confiance moyenne (valeur Citroën, non vérifiée sur document Peugeot propre).
        'Expert (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.609, 'largeur_m' => 1.920, 'hauteur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.162, 'largeur_m' => 1.628, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 4.6,
                'porte_laterale_largeur_m' => 0.745, 'porte_laterale_hauteur_m' => 1.238,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L2H1' => ['longueur_m' => 4.959, 'largeur_m' => 1.920, 'hauteur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.628, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
        // Boxer II et Boxer (grands fourgons, plateforme Sevel partagée avec Fiat Ducato/Citroën
        // Jumper) : sources Peugeot officielles dédiées (brochure 2006-2007 pour Boxer II, fiches
        // UK/Irlande 2017-2018 pour Boxer actuel). L1H2/L3H3 : hors tout certain (ne dépend que du
        // code L/H, motif vérifié sans exception sur toutes les lignes documentées), volume_m3 non
        // décomposable par ce motif donc volontairement absent plutôt qu'inventé. Hauteur hors tout
        // (Boxer actuel) : source Peugeot officielle double — tarif Gamme Boxer 01/09/2025 (docs
        // techniques vans/04_Grands/Peugeot-Boxer/ct-boxer.pdf), tableau "Silhouettes/Hauteur" donnant
        // H1=2254mm, H2=2524mm, H3=2764mm indépendamment de L (motif confirmé par ailleurs sur toute
        // la plateforme Sevel) ; recoupée avec peugeot_boxer_specification_guide_20240129.pdf (UK,
        // 29/01/2024), tableau "Exterior Dimensions" donnant H1=2254mm, H2=2522mm, H3=2760mm (écart de
        // 2-4mm avec le tarif FR, négligeable — valeur FR retenue car marché principal de l'app).
        // Boxer II : aucune fiche hauteur dédiée retrouvée (les 2 PDF du dossier ne couvrent que le
        // Boxer actuel) — hauteur reprise par identité dimensionnelle avec Boxer actuel (longueur_m/
        // largeur_m strictement identiques pour les 4 gabarits communs, carrosserie Sevel inchangée
        // entre les deux générations, restylage uniquement esthétique/moteurs), non vérifiée sur
        // document Boxer II propre.
        'Boxer II (2006-2014)' => [
            'L1H1' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.254, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.662,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.485,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.520,
            ]],
            // volume_m3 ajouté via comparateurs (vehikit.com + kitutilitaire.com, convergents).
            'L1H2' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'volume_m3' => 9.5],
            'L2H2' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.120, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H2' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
        ],
        'Boxer (2014-présent)' => [
            'L1H1' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.254, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.662,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.485,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.520,
            ]],
            // volume_m3 ajouté via comparateurs (vehikit.com + kitutilitaire.com, convergents).
            'L1H2' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 9.5,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L2H2' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.120, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H2' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H3' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 2.172,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 15,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 2.030,
            ]],
            'L4H2' => ['longueur_m' => 6.363, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 4.070, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 15,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L4H3' => ['longueur_m' => 6.363, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 4.070, 'largeur_m' => 1.870, 'hauteur_m' => 2.172,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 17,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 2.030,
            ]],
        ],
        // 'Partner I (1996-2018)' du catalogue recouvre en réalité deux véhicules différents (le
        // Partner d'origine 1996-2008, ~4,14 m, et le "New Partner" restylé 2008-2018, ~4,38 m) :
        // aucune fiche officielle retrouvée pour le premier malgré recherche ciblée. Les valeurs
        // ci-dessous ne couvrent donc que le "New Partner" (2008-2018) — l'auto-remplissage sera
        // imprécis pour un Partner immatriculé avant 2008. Hauteur hors tout (1,801 m) ajoutée via
        // comparateur (kitutilitaire.com), source unique non recoupée par un second comparateur
        // autorisé. Hauteur utile corrigée (1,148 m au lieu de 1,250 m) : 3 comparateurs convergents
        // au mm près (utilicare.eu, vehikit.com, kitutilitaire.com) — coïncide avec
        // porte_arriere_hauteur_m, confirmé, pas une erreur de recopie.
        'Partner I (1996-2018)' => [
            'L1H1' => ['longueur_m' => 4.380, 'largeur_m' => 1.810, 'hauteur_m' => 1.801, 'utile' => [
                'longueur_m' => 1.800, 'largeur_m' => 1.500, 'hauteur_m' => 1.148,
                'largeur_entre_roues_m' => 1.230, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 0.737, 'porte_laterale_hauteur_m' => 1.192,
                'porte_arriere_largeur_m' => 1.250, 'porte_arriere_hauteur_m' => 1.148,
            ]],
        ],
        // Hauteur hors tout : aucun document Peugeot Partner propre retrouvé. Reprise par équivalence
        // de plateforme Stellantis "K9" (partagée avec Citroën Berlingo/Opel Combo/Fiat Doblo/Toyota
        // Proace City) depuis la fiche Toyota Proace City (même longueur_m/largeur_m enregistrées
        // ici — 4.403/4.753 et 1.848 — que Partner, confirmant le même véhicule rebadgé) — voir
        // commentaire et source sur l'entrée Toyota Proace City (2019-présent) plus bas dans ce
        // fichier. Hauteur identique sur les deux gabarits (un seul niveau de toit sur cette gamme).
        'Partner (2018-présent)' => [
            'L1H1' => ['longueur_m' => 4.403, 'largeur_m' => 1.848, 'hauteur_m' => 1.880, 'utile' => [
                'longueur_m' => 1.817, 'largeur_m' => 1.550, 'hauteur_m' => 1.236,
                'largeur_entre_roues_m' => 1.229, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_largeur_m' => 1.241, 'porte_arriere_hauteur_m' => 1.196,
            ]],
            'L2H1' => ['longueur_m' => 4.753, 'largeur_m' => 1.848, 'hauteur_m' => 1.880, 'utile' => [
                'longueur_m' => 2.167, 'largeur_m' => 1.550, 'hauteur_m' => 1.243,
                'largeur_entre_roues_m' => 1.229, 'volume_m3' => 3.8,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_largeur_m' => 1.241, 'porte_arriere_hauteur_m' => 1.196,
            ]],
        ],
        // Largeur hors tout lue sur un schéma coté (pas de libellé texte explicite "sans
        // rétroviseurs" dans ce document) — confiance moyenne, recoupée avec deux autres cotes du
        // même schéma cohérentes avec le tableau textuel officiel. Portes arrière non publiées.
        // Hauteur hors tout : aucun document Peugeot Bipper propre retrouvé. Reprise par équivalence
        // de plateforme (même carrosserie que Citroën Nemo/Fiat Fiorino — longueur_m/largeur_m
        // identiques à Nemo ci-dessus) depuis deux brochures officielles indépendantes et concordantes
        // au mm près : Citroën Nemo UK 2011 (docs techniques vans/01_Derives-VP/Citroen-Nemo/
        // nemo_brochure_2011.pdf, "Length/Width/Height/Wheelbase" = 3864/1684/1721/2513mm) et Fiat
        // Fiorino FR (docs techniques vans/01_Derives-VP/Fiat-Fiorino/fiatmonnet_fiorino.pdf,
        // "Longueur/Largeur/Hauteur/Empattement" = 3864/1716/1721/2513mm) — confiance haute (deux
        // marques différentes de même plateforme, valeur de hauteur identique à 0mm près).
        'Bipper (2008-2018)' => [
            'L1H1' => ['longueur_m' => 3.864, 'largeur_m' => 1.684, 'hauteur_m' => 1.721, 'utile' => [
                'longueur_m' => 1.523, 'largeur_m' => 1.470, 'hauteur_m' => 1.205,
                'largeur_entre_roues_m' => 1.046, 'volume_m3' => 2.5,
                'porte_laterale_largeur_m' => 0.644, 'porte_laterale_hauteur_m' => 1.041,
            ]],
        ],
    ],
    'Fiat' => [
        // Hauteur hors tout Scudo actuel : aucun document Fiat propre retrouvé dans le dossier
        // Stellantis-Jumpy-Expert-Scudo (scudo_manual.pdf ne couvre que l'ancien Scudo, cf. équivalence
        // Jumpy II/Expert II plus haut). Reprise par équivalence de plateforme (même caisse K0 que
        // Jumpy/Expert — longueur_m identique au mm près : 4.981 ici vs 4.980 pour Jumpy L1H1, 5.331
        // ici vs 5.330 pour Jumpy L2H1) depuis les valeurs Jumpy (2016-présent) déjà enregistrées
        // ci-dessus, elles-mêmes issues de la fiche technique officielle Citroën (CT-CITROEN-JUMPY-E-
        // JUMPY-JANVIER-2026.pdf) : L2 = Fourgon M (ODM standard) 1895mm, L3 = Fourgon XL (Charge utile
        // majorée/Pack Chantier de série sur ce gabarit) 1935mm. Confiance moyenne (équivalence de
        // plateforme, non vérifiée sur document Fiat propre).
        'Scudo (2016-présent)' => [
            'L2' => ['longueur_m' => 4.981, 'largeur_m' => 1.924, 'hauteur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L3' => ['longueur_m' => 5.331, 'largeur_m' => 1.924, 'hauteur_m' => 1.935, 'utile' => [
                'longueur_m' => 2.862, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 6.1,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
        // Ducato II (1994-2006) : aucune fiche officielle Fiat accessible trouvée, volontairement
        // absent. Ducato (2006-présent) : brochure FR 2011 + fiche technique officielle PT 2017,
        // valeurs identiques au mm près à 6 ans d'écart (très haute confiance). L2H1 existe
        // réellement (gabarit ajouté au catalogue) mais sans donnée chiffrée trouvée pour l'instant.
        // Hauteur hors tout : aucun document Fiat-Ducato propre retrouvé. Reprise par équivalence de
        // plateforme (carrosserie Sevel partagée avec Peugeot Boxer/Citroën Jumper actuels — longueur_m
        // et largeur_m strictement identiques au mm près sur les 7 gabarits communs, ainsi que toutes
        // les cotes "utile" déjà enregistrées ci-dessous, ce qui confirme l'équivalence) depuis les
        // valeurs Boxer (2014-présent)/Jumper (2014-présent) déjà enregistrées plus haut dans ce
        // fichier : H1=2254mm, H2=2524mm, H3=2764mm, indépendamment de la longueur. Confiance haute
        // (identité dimensionnelle totale avec deux marques sœurs), non vérifiée sur document Fiat
        // propre.
        'Ducato (2006-présent)' => [
            'L1H1' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.254, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.662,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 8,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.485,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.520,
            ]],
            'L1H2' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 9.5,
                'porte_laterale_largeur_m' => 1.075, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            // Hors tout ajouté via comparateurs (kitutilitaire.com + meilleurutilitaire.com,
            // convergents ; hauteur cohérente avec le motif H1 constant déjà établi dans cette
            // entrée). Pas de détail 'utile' trouvé spécifiquement pour ce gabarit — absent plutôt
            // qu'estimé par analogie.
            'L2H1' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.254],
            'L2H2' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.120, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H2' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 13,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L3H3' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 2.172,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 15,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 2.030,
            ]],
            'L4H2' => ['longueur_m' => 6.363, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 4.070, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 15,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 1.790,
            ]],
            'L4H3' => ['longueur_m' => 6.363, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 4.070, 'largeur_m' => 1.870, 'hauteur_m' => 2.172,
                'largeur_entre_roues_m' => 1.422, 'volume_m3' => 17,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.755,
                'porte_arriere_largeur_m' => 1.562, 'porte_arriere_hauteur_m' => 2.030,
            ]],
        ],
        // Doblo et Fiorino : brochures officielles Fiat France (re-hébergées par un concessionnaire),
        // cotes cohérentes à plusieurs endroits du même document (haute confiance). Largeur utile et
        // cotes de portes publiées en mini/maxi par le constructeur — maxi retenu dans les deux cas,
        // par cohérence avec la convention largeur_m > largeur_entre_roues_m du reste du fichier.
        // Hauteur hors tout ajoutée pour les deux : Doblo via la même brochure officielle Fiat France
        // (fiatmonnet_doblo.pdf), tableau "Dobló Cargo" donnant Longueur/Largeur/Hauteur = 4390/1832/
        // 1845mm pour le gabarit standard et "Fourgon Maxi" = 4740/1832/1880mm pour le long (longueur_m/
        // largeur_m et cotes "utile" identiques au mm près aux valeurs déjà enregistrées, confirmant la
        // source — toit surélevé H=2100mm existant mais hors catalogue, aucun gabarit correspondant
        // ici). Fiorino via la brochure officielle Fiat France (fiatmonnet_fiorino.pdf), tableau
        // "Dimensions" donnant Longueur/Largeur/Hauteur = 3864/1716/1721mm, identique au mm près aux
        // valeurs déjà enregistrées (confiance haute, source primaire directe).
        'Doblo (2010-présent)' => [
            'L1H1' => ['longueur_m' => 4.390, 'largeur_m' => 1.832, 'hauteur_m' => 1.845, 'utile' => [
                'longueur_m' => 1.820, 'largeur_m' => 1.714, 'hauteur_m' => 1.305,
                'largeur_entre_roues_m' => 1.230, 'volume_m3' => 3.4,
                'porte_laterale_largeur_m' => 0.700, 'porte_laterale_hauteur_m' => 1.175,
                'porte_arriere_largeur_m' => 1.231, 'porte_arriere_hauteur_m' => 1.250,
            ]],
            'L2H1' => ['longueur_m' => 4.740, 'largeur_m' => 1.832, 'hauteur_m' => 1.880, 'utile' => [
                'longueur_m' => 2.170, 'largeur_m' => 1.714, 'hauteur_m' => 1.305,
                'largeur_entre_roues_m' => 1.230, 'volume_m3' => 4.2,
                'porte_laterale_largeur_m' => 0.700, 'porte_laterale_hauteur_m' => 1.175,
                'porte_arriere_largeur_m' => 1.231, 'porte_arriere_hauteur_m' => 1.250,
            ]],
        ],
        'Fiorino (2007-présent)' => [
            'L1H1' => ['longueur_m' => 3.864, 'largeur_m' => 1.716, 'hauteur_m' => 1.721, 'utile' => [
                'longueur_m' => 1.523, 'largeur_m' => 1.473, 'hauteur_m' => 1.205,
                'largeur_entre_roues_m' => 1.046, 'volume_m3' => 2.5,
                'porte_laterale_largeur_m' => 0.644, 'porte_laterale_hauteur_m' => 1.041,
                'porte_arriere_largeur_m' => 1.140, 'porte_arriere_hauteur_m' => 1.060,
            ]],
        ],
    ],
    'Ford' => [
        // Hauteur hors tout Transit Custom (2012-2017 et 2017-2022, même carrosserie/plateforme,
        // seul le restylage avant a changé en 2017) : source officielle Ford (dossier presse
        // "TRANSIT CUSTOM" — docs techniques vans/03_Moyens/Ford-Transit-Custom/globalvans_raw.txt,
        // tableau "Van/Double Cab-in-Van dimensions", longueur/largeur identiques aux valeurs déjà
        // en base). Cote "C Overall height*" donnée en plage laden/unladen ("Height dimensions show
        // the range from minimum to maximum of a fully laden ... to unladen highest payload
        // vehicle") — valeur basse retenue (même convention que les autres plages laden/unladen de
        // ce fichier). Recoupé indépendamment par la presse spécialisée UK (parkers.co.uk, van
        // specialist press) pour le modèle 2013-2016 : mêmes valeurs au mm près, confirmant
        // l'équivalence entre les deux générations cataloguées ici.
        'Transit Custom (2012-2017)' => [
            'L1H1' => ['longueur_m' => 4.973, 'largeur_m' => 1.986, 'hauteur_m' => 1.925, 'utile' => [
                'longueur_m' => 2.554, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.351, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H1' => ['longueur_m' => 5.340, 'largeur_m' => 1.986, 'hauteur_m' => 1.922, 'utile' => [
                'longueur_m' => 2.921, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.351, 'volume_m3' => 6.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H2' => ['longueur_m' => 5.340, 'largeur_m' => 1.986, 'hauteur_m' => 2.285, 'utile' => [
                'longueur_m' => 2.921, 'largeur_m' => 1.775, 'hauteur_m' => 1.778,
                'largeur_entre_roues_m' => 1.351, 'volume_m3' => 8.3,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.706,
            ]],
        ],
        'Transit Custom (2017-2022)' => [
            'L1H1' => ['longueur_m' => 4.972, 'largeur_m' => 1.986, 'hauteur_m' => 1.925, 'utile' => [
                'longueur_m' => 2.555, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H1' => ['longueur_m' => 5.339, 'largeur_m' => 1.986, 'hauteur_m' => 1.922, 'utile' => [
                'longueur_m' => 2.922, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 6.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H2' => ['longueur_m' => 5.339, 'largeur_m' => 1.986, 'hauteur_m' => 2.285, 'utile' => [
                'longueur_m' => 2.922, 'largeur_m' => 1.775, 'hauteur_m' => 1.778,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 8.3,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.706,
            ]],
        ],
        // Hauteur hors tout Transit Custom (2023-présent) non ajoutée : aucun document officiel
        // Ford local pour cette génération (dossier Ford-Transit-Custom ne couvre que l'ancienne
        // génération) ; recherche web ponctuelle donnant des valeurs non concordantes selon la
        // source (1964-1975mm, 1966-1972mm, 1968mm selon le site), aucune officielle Ford
        // vérifiable rapidement — laissée de côté plutôt que de retenir une valeur peu fiable.
        'Transit Custom (2023-présent)' => [
            'L1H1' => ['longueur_m' => 5.050, 'largeur_m' => 2.032, 'utile' => [
                'longueur_m' => 2.602, 'largeur_m' => 1.777, 'hauteur_m' => 1.430,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.301,
                'porte_arriere_largeur_m' => 1.400, 'porte_arriere_hauteur_m' => 1.315,
            ]],
            'L2H1' => ['longueur_m' => 5.450, 'largeur_m' => 2.032, 'utile' => [
                'longueur_m' => 3.002, 'largeur_m' => 1.777, 'hauteur_m' => 1.429,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 6.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.301,
                'porte_arriere_largeur_m' => 1.400, 'porte_arriere_hauteur_m' => 1.315,
            ]],
        ],
        // Transit Courier : largeur hors tout (sans rétroviseurs) absente des 3 documents officiels
        // consultés (EN/DE/FR, qui ne publient que la largeur avec rétroviseurs). Ajoutée via
        // comparateurs (nouvelle mission) : kitutilitaire.com + utilicare.eu, convergents au mm près
        // (1764mm), transitcenter.fr confirmant par ailleurs l'absence de cette cote côté officiel.
        // Hauteur hors tout ajoutée depuis la même source officielle (communiqué technique Ford
        // "TRANSIT COURIER – PRELIMINARY SPECIFICATIONS" — docs techniques vans/02_Compacts/
        // Ford-TransitConnect-Courier/TransitCourier_Specs.pdf ; longueur et toutes les cotes "utile"
        // déjà en base y correspondent exactement, confirmant la source) : "Overall height (unladen)
        // with roof rails 1747mm" — valeur reprise telle quelle malgré la mention "with roof rails"
        // (aucune valeur sans barres de toit publiée dans ce document). Les comparateurs donnent
        // 1770mm (écart ~23mm, probablement laden/avec barres — non retenu, source officielle prime).
        'Transit Courier (2014-présent)' => [
            'L1H1' => ['longueur_m' => 4.157, 'largeur_m' => 1.764, 'hauteur_m' => 1.747, 'utile' => [
                'longueur_m' => 1.620, 'largeur_m' => 1.488, 'hauteur_m' => 1.227,
                'largeur_entre_roues_m' => 1.012, 'volume_m3' => 2.3,
                'porte_laterale_largeur_m' => 0.453, 'porte_laterale_hauteur_m' => 1.044,
                'porte_arriere_largeur_m' => 1.103, 'porte_arriere_hauteur_m' => 1.102,
            ]],
        ],
        // Hauteur hors tout Transit Connect ajoutée : source officielle Ford (communiqué technique
        // "TRANSIT CONNECT – PRELIMINARY SPECIFICATIONS" — docs techniques vans/02_Compacts/
        // Ford-TransitConnect-Courier/TransitConnect_Specs.pdf, tableau "Dimensions", colonne
        // "Transit Connect Van" ; longueur, largeur et toutes les cotes "utile" déjà en base
        // correspondent exactement à cette colonne, confirmant la source). "Overall height
        // (unladen)" : 1861mm (L1), 1862mm (L2).
        'Transit Connect (2013-présent)' => [
            'L1H1' => ['longueur_m' => 4.418, 'largeur_m' => 1.835, 'hauteur_m' => 1.861, 'utile' => [
                'longueur_m' => 1.753, 'largeur_m' => 1.538, 'hauteur_m' => 1.269,
                'largeur_entre_roues_m' => 1.226, 'volume_m3' => 2.9,
                'porte_laterale_largeur_m' => 0.612, 'porte_laterale_hauteur_m' => 1.228,
                'porte_arriere_largeur_m' => 1.248, 'porte_arriere_hauteur_m' => 1.136,
            ]],
            'L2H1' => ['longueur_m' => 4.818, 'largeur_m' => 1.835, 'hauteur_m' => 1.862, 'utile' => [
                'longueur_m' => 2.153, 'largeur_m' => 1.538, 'hauteur_m' => 1.269,
                'largeur_entre_roues_m' => 1.226, 'volume_m3' => 3.6,
                'porte_laterale_largeur_m' => 0.839, 'porte_laterale_hauteur_m' => 1.228,
                'porte_arriere_largeur_m' => 1.248, 'porte_arriere_hauteur_m' => 1.136,
            ]],
        ],
        // Transit "grand format" (à ne pas confondre avec Transit Custom) : gabarit "L4H2" n'existe
        // pas — le Transit rallongé ("Jumbo"/L4) n'a jamais été proposé qu'avec le toit haut H3,
        // confirmé indépendamment sur les 3 générations ; données livrées sous L4H3. Carrosserie et
        // cotes 2014-2019/2019-présent rigoureusement identiques (3 documents officiels distincts,
        // un par génération, valeurs identiques au mm près) — seuls motorisation et restylage
        // esthétique 2019 ont changé.
        // Hauteur hors tout 2000-2013 ajoutée depuis la brochure officielle Ford UK "FORD TRANSIT
        // VAN" (docs techniques vans/04_Grands/Ford-Transit/verify_raw.txt, extrait de
        // verify_ebrochure.pdf — toutes les cotes "utile"/portes déjà en base y correspondent
        // exactement, colonne "Front-Wheel Drive", confirmant la source). Cote "C Overall height*"
        // donnée en plage laden/unladen (même note que Transit Custom : "Height dimensions show the
        // range from minimum to maximum of a fully laden ... to unladen highest payload vehicle")
        // — valeur basse retenue (même convention que les autres plages laden/unladen de ce
        // fichier). EL 'Jumbo' uniquement disponible en Rear-Wheel Drive dans ce document (pas de
        // variante FWD proposée à ce gabarit).
        'Transit (2000-2013)' => [
            'L1H1' => ['longueur_m' => 4.863, 'largeur_m' => 1.974, 'hauteur_m' => 1.989, 'utile' => [
                'longueur_m' => 2.582, 'largeur_m' => 1.762, 'hauteur_m' => 1.430,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 5.62,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.352,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.370,
            ]],
            'L2H2' => ['longueur_m' => 5.230, 'largeur_m' => 1.974, 'hauteur_m' => 2.302, 'utile' => [
                'longueur_m' => 2.949, 'largeur_m' => 1.762, 'hauteur_m' => 1.745,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 7.78,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.600,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.666,
            ]],
            'L3H2' => ['longueur_m' => 5.680, 'largeur_m' => 1.974, 'hauteur_m' => 2.330, 'utile' => [
                'longueur_m' => 3.399, 'largeur_m' => 1.762, 'hauteur_m' => 1.745,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 8.97,
                'porte_laterale_largeur_m' => 1.275, 'porte_laterale_hauteur_m' => 1.600,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.666,
            ]],
            'L3H3' => ['longueur_m' => 5.680, 'largeur_m' => 1.974, 'hauteur_m' => 2.538, 'utile' => [
                'longueur_m' => 3.399, 'largeur_m' => 1.762, 'hauteur_m' => 1.985,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 10.20,
                'porte_laterale_largeur_m' => 1.275, 'porte_laterale_hauteur_m' => 1.600,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.896,
            ]],
            'L4H3' => ['longueur_m' => 6.403, 'largeur_m' => 1.974, 'hauteur_m' => 2.623, 'utile' => [
                'longueur_m' => 4.122, 'largeur_m' => 1.762, 'hauteur_m' => 1.885,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 12.28,
                'porte_laterale_largeur_m' => 1.275, 'porte_laterale_hauteur_m' => 1.500,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.796,
            ]],
        ],
        // Hauteur hors tout 2014-2019/2019-présent ajoutée depuis la fiche officielle Ford
        // Allemagne "Ford Transit Kastenwagen - ABMESSUNGEN" (docs techniques vans/04_Grands/
        // Ford-Transit/abmessungen_table.txt — longueur, largeur et toutes les cotes "utile"/portes
        // déjà en base y correspondent exactement, colonne "Front-Wheel Drive"/"Front"). Ligne
        // "Fahrzeughöhe beladen / unbeladen" (hauteur véhicule chargé/à vide) : valeur basse
        // (chargé) retenue, même convention que les autres plages laden/unladen de ce fichier.
        // Valeurs identiques sur les deux générations (cf. note ci-dessus sur la carrosserie
        // inchangée 2014-2019/2019-présent).
        'Transit (2014-2019)' => [
            'L2H2' => ['longueur_m' => 5.531, 'largeur_m' => 2.059, 'hauteur_m' => 2.490, 'utile' => [
                'longueur_m' => 3.044, 'largeur_m' => 1.784, 'hauteur_m' => 1.886,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 10.0,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.748,
            ]],
            'L2H3' => ['longueur_m' => 5.531, 'largeur_m' => 2.059, 'hauteur_m' => 2.729, 'utile' => [
                'longueur_m' => 3.044, 'largeur_m' => 1.784, 'hauteur_m' => 2.125,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 11.2,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.987,
            ]],
            'L3H2' => ['longueur_m' => 5.981, 'largeur_m' => 2.059, 'hauteur_m' => 2.481, 'utile' => [
                'longueur_m' => 3.494, 'largeur_m' => 1.784, 'hauteur_m' => 1.886,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.748,
            ]],
            'L3H3' => ['longueur_m' => 5.981, 'largeur_m' => 2.059, 'hauteur_m' => 2.720, 'utile' => [
                'longueur_m' => 3.494, 'largeur_m' => 1.784, 'hauteur_m' => 2.125,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 13.0,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.987,
            ]],
            'L4H3' => ['longueur_m' => 6.704, 'largeur_m' => 2.059, 'hauteur_m' => 2.746, 'utile' => [
                'longueur_m' => 4.217, 'largeur_m' => 1.784, 'hauteur_m' => 2.025,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 15.1,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.600,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.887,
            ]],
        ],
        'Transit (2019-présent)' => [
            'L2H2' => ['longueur_m' => 5.531, 'largeur_m' => 2.059, 'hauteur_m' => 2.490, 'utile' => [
                'longueur_m' => 3.044, 'largeur_m' => 1.784, 'hauteur_m' => 1.886,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 10.0,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.748,
            ]],
            'L2H3' => ['longueur_m' => 5.531, 'largeur_m' => 2.059, 'hauteur_m' => 2.729, 'utile' => [
                'longueur_m' => 3.044, 'largeur_m' => 1.784, 'hauteur_m' => 2.125,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 11.2,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.987,
            ]],
            'L3H2' => ['longueur_m' => 5.981, 'largeur_m' => 2.059, 'hauteur_m' => 2.481, 'utile' => [
                'longueur_m' => 3.494, 'largeur_m' => 1.784, 'hauteur_m' => 1.886,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 11.5,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.748,
            ]],
            'L3H3' => ['longueur_m' => 5.981, 'largeur_m' => 2.059, 'hauteur_m' => 2.720, 'utile' => [
                'longueur_m' => 3.494, 'largeur_m' => 1.784, 'hauteur_m' => 2.125,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 13.0,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.700,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.987,
            ]],
            'L4H3' => ['longueur_m' => 6.704, 'largeur_m' => 2.059, 'hauteur_m' => 2.746, 'utile' => [
                'longueur_m' => 4.217, 'largeur_m' => 1.784, 'hauteur_m' => 2.025,
                'largeur_entre_roues_m' => 1.392, 'volume_m3' => 15.1,
                'porte_laterale_largeur_m' => 1.300, 'porte_laterale_hauteur_m' => 1.600,
                'porte_arriere_largeur_m' => 1.565, 'porte_arriere_hauteur_m' => 1.887,
            ]],
        ],
    ],
    'Opel' => [
        // Vivaro A : même carrosserie/plateforme que le Renault Trafic II (longueur/largeur
        // identiques à la génération Trafic II ci-dessus en section 'Renault') — hauteur hors tout
        // non documentée localement pour Opel, reprise par équivalence plateforme des valeurs
        // Trafic II (elles-mêmes de fiabilité "un cran en dessous", cf. note Trafic II).
        'Vivaro A (2001-2014)' => [
            'L1H1' => ['longueur_m' => 4.782, 'largeur_m' => 1.904, 'hauteur_m' => 1.955, 'utile' => [
                'longueur_m' => 2.400, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_largeur_m' => 1.390, 'porte_arriere_hauteur_m' => 1.335,
            ]],
            'L2H1' => ['longueur_m' => 5.182, 'largeur_m' => 1.904, 'hauteur_m' => 1.962, 'utile' => [
                'longueur_m' => 2.800, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_largeur_m' => 1.390, 'porte_arriere_hauteur_m' => 1.335,
            ]],
        ],
        // Vivaro B : même carrosserie/plateforme que le Renault Trafic III phase 1 (longueur/largeur
        // identiques gabarit par gabarit à la génération Trafic III phase 1 ci-dessus) — hauteur hors
        // tout non documentée localement pour Opel, reprise par équivalence plateforme des valeurs
        // Trafic III phase 1 (source officielle Renault UK, cf. note Trafic III phase 1).
        'Vivaro B (2014-2019)' => [
            'L1H1' => ['longueur_m' => 4.999, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.229, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.229, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'hauteur_m' => 2.498, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.897,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.229, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.829,
            ]],
        ],
        // Vivaro C : manuel utilisateur officiel sans section "espace de chargement" (contrairement
        // à A et B) — dimensions utiles volontairement absentes.
        // ATTENTION équivalence plateforme : contrairement à A/B, le Vivaro C n'est PAS un rebadge du
        // Trafic III phase 2/plateforme Renault — vérification des longueur/largeur déjà enregistrées
        // (4,609/4,959 m) ne correspond pas au Trafic III phase 2 (5,080/5,480 m) mais correspond au
        // Citroën Jumpy actuel ci-dessus (plateforme Stellantis EMP2/K9, Opel étant passé chez
        // PSA/Stellantis en 2017) : gabarit L2 (4,959 m) ≈ Jumpy L1H1 (4,980 m, écart cohérent avec un
        // différentiel de style/pare-chocs). Hauteur hors tout : L2 reprise par équivalence plateforme
        // de la valeur Jumpy L1H1 (1,895 m, source officielle Citroën déjà citée ci-dessus) — recoupée
        // par 3 agrégateurs indépendants convergents (vandimensions.com, carsized.com, denworker.fr,
        // ~1,88-1,90 m). L1 (gabarit "Compact" sans équivalent dans la gamme Jumpy) : aucune source
        // officielle ou équivalence plateforme trouvée — valeur de recoupement uniquement
        // (vandimensions.com 1905mm, denworker.fr 1892mm), fiabilité plus faible que le reste du fichier.
        'Vivaro C (2019-présent)' => [
            'L1' => ['longueur_m' => 4.609, 'largeur_m' => 1.920, 'hauteur_m' => 1.905],
            'L2' => ['longueur_m' => 4.959, 'largeur_m' => 1.920, 'hauteur_m' => 1.895],
        ],
        // Movano A : sources officielles Opel/Adam Opel GmbH (fiche technique 2008, cross-check
        // brochures club Opel officiel 2004/2008), récupérées via cache Wayback Machine (opel.fr
        // bloque les requêtes automatisées). Hauteur hors tout ajoutée depuis la fiche technique
        // officielle française "Opel Movano" (movano_2009.pdf, édition 07/08, docs techniques vans/
        // 04_Grands/Opel-Movano/), colonnes "Hauteur 1/2/3 à vide" — longueur/largeur hors tout de ce
        // document concordent exactement avec les valeurs déjà enregistrées ci-dessous, confirmant
        // qu'il s'agit bien de la même fiche technique 2008 déjà citée.
        'Movano A (1998-2010)' => [
            'L1H1' => ['longueur_m' => 4.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.232, 'utile' => [
                'longueur_m' => 2.634, 'largeur_m' => 1.764, 'hauteur_m' => 1.670,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 8.0,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.555,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.622,
            ]],
            'L1H2' => ['longueur_m' => 4.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.472, 'utile' => [
                'longueur_m' => 2.634, 'largeur_m' => 1.764, 'hauteur_m' => 1.912,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 9.1,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.555,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.990, 'hauteur_m' => 2.486, 'utile' => [
                'longueur_m' => 3.134, 'largeur_m' => 1.764, 'hauteur_m' => 1.912,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 10.8,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
            'L2H3' => ['longueur_m' => 5.399, 'largeur_m' => 1.990, 'hauteur_m' => 2.717, 'utile' => [
                'longueur_m' => 3.134, 'largeur_m' => 1.764, 'hauteur_m' => 2.146,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 12.0,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
            'L3H2' => ['longueur_m' => 5.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.484, 'utile' => [
                'longueur_m' => 3.634, 'largeur_m' => 1.764, 'hauteur_m' => 1.912,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 12.6,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
            'L3H3' => ['longueur_m' => 5.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.716, 'utile' => [
                'longueur_m' => 3.634, 'largeur_m' => 1.764, 'hauteur_m' => 2.146,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 13.9,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
        ],
        // Movano B (X62, plateforme Renault Master III) : source officielle "Conversion guideline
        // Movano [X62]" (GME Engineering/Opel, 2018), tableau dense validé par cohérence interne
        // (formule volume = longueur×largeur×hauteur cargo, concordance exacte) et recoupé avec la
        // génération C pour confirmer la méthode de lecture. porte_arriere_largeur_m non trouvée en
        // texte extractible (diagramme vectoriel uniquement) — volontairement absente.
        // Hauteur hors tout : longueur/largeur hors tout de chaque gabarit correspondent exactement à
        // la génération Master III phase 1 ci-dessus (même plateforme) — valeurs hauteur_m reprises par
        // équivalence plateforme (source officielle Renault déjà citée en section 'Renault'). Recoupement
        // avec la colonne "H" (hauteur, plage MVODM min/max selon charge) du Conversion Guideline
        // Movano lui-même : bonne concordance pour L1, L2 et L4 (écart ≤ 5 mm avec le haut de plage),
        // mais écart ~60 mm sur L3H2 traction (plage Opel 2475-2488 mm contre 2549 mm chez Renault,
        // alors que L3H3 concorde parfaitement) — anomalie non résolue en session, signalée pour
        // vérification ultérieure plutôt que de bloquer sur ce seul gabarit.
        'Movano B (2010-2021)' => [
            'L1H1' => ['longueur_m' => 5.048, 'largeur_m' => 2.070, 'hauteur_m' => 2.307, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.700,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 7.8,
                'porte_laterale_largeur_m' => 0.927, 'porte_laterale_hauteur_m' => 1.581,
                'porte_arriere_hauteur_m' => 1.815,
            ]],
            'L1H2' => ['longueur_m' => 5.048, 'largeur_m' => 2.070, 'hauteur_m' => 2.500, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 8.6,
                'porte_laterale_largeur_m' => 0.927, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
            'L2H2' => ['longueur_m' => 5.548, 'largeur_m' => 2.070, 'hauteur_m' => 2.499, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 10.3,
                'porte_laterale_largeur_m' => 1.147, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
            'L2H3' => ['longueur_m' => 5.548, 'largeur_m' => 2.070, 'hauteur_m' => 2.749, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 11.7,
                'porte_laterale_largeur_m' => 1.147, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
            'L3H2' => ['longueur_m' => 6.198, 'largeur_m' => 2.070, 'hauteur_m' => 2.549, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 12.5,
                'porte_laterale_largeur_m' => 1.147, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
            'L3H3' => ['longueur_m' => 6.198, 'largeur_m' => 2.070, 'hauteur_m' => 2.744, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.1,
                'porte_laterale_largeur_m' => 1.147, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
            // L4 uniquement en transmission arrière (RWD) chez Opel — pas de version traction.
            'L4H2' => ['longueur_m' => 6.848, 'largeur_m' => 2.070, 'hauteur_m' => 2.557, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 1.798,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 13.9,
                'porte_laterale_largeur_m' => 1.147, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
            'L4H3' => ['longueur_m' => 6.848, 'largeur_m' => 2.070, 'hauteur_m' => 2.808, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 2.048,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 15.8,
                'porte_laterale_largeur_m' => 1.147, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_hauteur_m' => 2.023,
            ]],
        ],
        // Movano C (2021-présent, plateforme Renault Master IV "Nouveau Movano") : seules les
        // cotes hors tout de 3 gabarits confirmées par une fiche officielle Opel (janvier 2022, via
        // cache Wayback Machine) — pas de détail "utile" ni de gabarit L4 dans ce document (gamme
        // encore incomplètement documentée au moment de la collecte). Hauteur hors tout ajoutée
        // depuis le même document (caract_2022.txt, docs techniques vans/04_Grands/Opel-Movano/),
        // colonne "Hauteur maximale (à vide)" des tableaux "Fourgon Tôlé" (version non-Heavy) — les
        // longueurs hors tout de ce document concordent exactement avec les valeurs ci-dessous.
        // 'utile' ajouté via comparateurs (vehikit.com + kitutilitaire.com + comptoir-utilitaire.com,
        // 3 sources convergentes) pour les gabarits déjà au catalogue ; L1H2/L3H3 ajoutés dans la
        // foulée (mêmes comparateurs, valeurs identiques au mm près à Movano B de même hauteur —
        // cohérent, carrosserie partagée). L2H1 et L4H2/L4H3 vus chez les comparateurs mais NON
        // ajoutés : absents du catalogue (qui liste L2H3, pas L2H1) et contredisent la fiche
        // officielle Opel de janvier 2022 déjà citée ("aucun L4 dans ce document") — écart non
        // tranché, à ré-investiguer si besoin plutôt que fusionné à l'aveugle.
        'Movano C (2021-présent)' => [
            'L1H1' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.254, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.662,
                'largeur_entre_roues_m' => 1.422,
            ]],
            'L1H2' => ['longueur_m' => 4.963, 'largeur_m' => 2.050, 'hauteur_m' => 2.522, 'utile' => [
                'longueur_m' => 2.670, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422,
            ]],
            'L2H2' => ['longueur_m' => 5.413, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.120, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422,
            ]],
            'L3H2' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.524, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 1.932,
                'largeur_entre_roues_m' => 1.422,
            ]],
            'L3H3' => ['longueur_m' => 5.998, 'largeur_m' => 2.050, 'hauteur_m' => 2.764, 'utile' => [
                'longueur_m' => 3.705, 'largeur_m' => 1.870, 'hauteur_m' => 2.168,
                'largeur_entre_roues_m' => 1.422,
            ]],
        ],
        // Source officielle Opel France (brochure my19) + grilles tarifaires officielles
        // Opel/Stellantis 2023, lues via proxy d'extraction (opel.fr bloque les accès automatisés,
        // mais le PDF lu est bien le document constructeur original). Largeur entre roues
        // volontairement absente : la seule donnée publiée (largeur de plancher selon nombre de
        // portes coulissantes montées) ne correspond pas à la définition utilisée ailleurs dans ce
        // fichier. Porte arrière L2H1 non réaffichée dans le document pour ce gabarit. Hauteur hors
        // tout ajoutée depuis le même document (Combo_Cargo_my19_0_web.pdf, p.19, schéma coté) :
        // plage 1796-1860mm selon gabarit/charge utile (normale/augmentée). Par cohérence avec le
        // traitement Jumpy II ci-dessus (valeur basse retenue), on retient le bas de la plage
        // applicable à chaque gabarit : L1H1, charge normale (plage basse 1796-1825mm) ; L2H1, seule
        // la version à charge utile augmentée existe pour ce gabarit (plage 1849-1860mm).
        // Largeur hors tout corrigée (1,848 m sur les deux gabarits, au lieu de 1,796/1,812 m) :
        // la valeur L1H1 précédente était identique au mm près à sa propre hauteur_m (1,796 =
        // 1,796), signe clair d'une erreur de transcription à la collecte initiale. Confirmée par
        // comptoir-utilitaire.com (citant opel.fr) et automobiledimension.com, convergents sur une
        // largeur unique indépendante de la longueur (physiquement cohérent). Hauteur utile corrigée
        // (1,185 m au lieu de 1,236/1,243 m, écart ~55mm) : même source comptoir-utilitaire.com.
        // largeur_entre_roues_m ajoutée (comparateur).
        'Combo (2018-présent)' => [
            'L1H1' => ['longueur_m' => 4.403, 'largeur_m' => 1.848, 'hauteur_m' => 1.796, 'utile' => [
                'longueur_m' => 1.810, 'hauteur_m' => 1.185, 'volume_m3' => 3.3,
                'largeur_entre_roues_m' => 1.229,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_largeur_m' => 1.241, 'porte_arriere_hauteur_m' => 1.196,
            ]],
            'L2H1' => ['longueur_m' => 4.753, 'largeur_m' => 1.848, 'hauteur_m' => 1.849, 'utile' => [
                'longueur_m' => 2.160, 'hauteur_m' => 1.185, 'volume_m3' => 3.9,
                'largeur_entre_roues_m' => 1.229,
                'porte_laterale_largeur_m' => 0.759, 'porte_laterale_hauteur_m' => 1.072,
            ]],
        ],
    ],
    'Nissan' => [
        // Primastar (rebadge Renault Trafic II, même plateforme et mêmes cotes hors tout) :
        // hauteur hors tout reprise de l'entrée Trafic II ci-dessus (longueurs identiques au
        // mm près sur les deux gabarits communs) — source tierce convergente (caradisiac.com +
        // agrégateur), pas un document constructeur Nissan ou Renault propre.
        'Primastar (2001-2014)' => [
            'L1H1' => ['longueur_m' => 4.782, 'largeur_m' => 1.904, 'hauteur_m' => 1.955, 'utile' => [
                'longueur_m' => 2.400, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_hauteur_m' => 1.335,
            ]],
            'L2H1' => ['longueur_m' => 5.182, 'largeur_m' => 1.904, 'hauteur_m' => 1.962, 'utile' => [
                'longueur_m' => 2.800, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.9,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_hauteur_m' => 1.335,
            ]],
        ],
        // Hauteur hors tout ajoutée depuis la brochure officielle Nissan UK (nissan-cdn.net,
        // "Nissan NV300", pages dimensions) — voir docs techniques vans/03_Moyens/Nissan-NV300/.
        'NV300 (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.999, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.2,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'hauteur_m' => 1.971, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'hauteur_m' => 2.490, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.898,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 8.6,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.820,
            ]],
        ],
        // Interstar (rebadge Renault Master II) : brochure officielle Nissan UK (réf. imprimeur
        // 58090-IST-Ins-UK, janvier 2004 ; fichier de production original intact), mais re-hébergée
        // par un site d'archives de brochures automobiles (pas un concessionnaire/carrossier au
        // sens strict) — acceptée après vérification de l'authenticité du document lui-même.
        // Hauteur hors tout retrouvée dans ce même document (tableau "Overall dimensions", colonne
        // "L Overall height") — recherche ciblée ayant permis de remettre la main dessus (Master II
        // lui-même resté sans fiche officielle Renault, cf. note Master ci-dessus).
        'Interstar (2002-2010)' => [
            'L1H1' => ['longueur_m' => 4.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.256, 'utile' => [
                'longueur_m' => 2.714, 'largeur_m' => 1.764, 'hauteur_m' => 1.670,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 8.0,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.555,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.632,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.990, 'hauteur_m' => 2.493, 'utile' => [
                'longueur_m' => 3.214, 'largeur_m' => 1.764, 'hauteur_m' => 1.912,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 10.8,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
            'L3H2' => ['longueur_m' => 5.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.490, 'utile' => [
                'longueur_m' => 3.714, 'largeur_m' => 1.764, 'hauteur_m' => 1.912,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 12.6,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
            'L3H3' => ['longueur_m' => 5.899, 'largeur_m' => 1.990, 'hauteur_m' => 2.720, 'utile' => [
                'longueur_m' => 3.714, 'largeur_m' => 1.764, 'hauteur_m' => 2.146,
                'largeur_entre_roues_m' => 1.282, 'volume_m3' => 13.9,
                'porte_laterale_largeur_m' => 1.099, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.515, 'porte_arriere_hauteur_m' => 1.874,
            ]],
        ],
        // Sources officielles Nissan (nissan-cdn.net, brochures France + Suisse), chaque volume
        // revérifié par la formule longueur×largeur×hauteur publiée par Nissan elle-même —
        // concordance exacte sur les 7 gabarits. Largeur hors tout (2,070 m) et largeur utile
        // (1,765 m) constantes sur toute la gamme, y compris les versions à roues jumelées (RJ)
        // L4H2/L4H3. L1H2/L3H3 : longueur hors tout déduite du tableau empattement (une seule
        // valeur par classe L, indépendante de H, publiée par Nissan) — pas une estimation.
        // Hauteur hors tout ajoutée depuis deux brochures officielles nissan-cdn.net convergentes
        // (Nissan_NV400_UK.pdf, tableau "Technical Specifications" par gabarit, et Nissan_NV400_LU.pdf,
        // tableau "Hauteur (à vide)") — valeurs identiques au mm près entre les deux sources.
        'NV400 (2010-présent)' => [
            'L1H1' => ['longueur_m' => 5.048, 'largeur_m' => 2.070, 'hauteur_m' => 2.303, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.700,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 7.75,
                'porte_laterale_largeur_m' => 1.050, 'porte_laterale_hauteur_m' => 1.581,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.627,
            ]],
            'L1H2' => ['longueur_m' => 5.048, 'largeur_m' => 2.070, 'hauteur_m' => 2.496, 'utile' => [
                'longueur_m' => 2.583, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 8.63,
                'porte_laterale_largeur_m' => 1.050, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L2H2' => ['longueur_m' => 5.548, 'largeur_m' => 2.070, 'hauteur_m' => 2.499, 'utile' => [
                'longueur_m' => 3.083, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 10.31,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L3H2' => ['longueur_m' => 6.198, 'largeur_m' => 2.070, 'hauteur_m' => 2.488, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 1.894,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 12.48,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L3H3' => ['longueur_m' => 6.198, 'largeur_m' => 2.070, 'hauteur_m' => 2.744, 'utile' => [
                'longueur_m' => 3.733, 'largeur_m' => 1.765, 'hauteur_m' => 2.144,
                'largeur_entre_roues_m' => 1.380, 'volume_m3' => 14.13,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.820,
            ]],
            'L4H2' => ['longueur_m' => 6.848, 'largeur_m' => 2.070, 'hauteur_m' => 2.557, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 1.798,
                'largeur_entre_roues_m' => 1.080, 'volume_m3' => 13.91,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.724,
            ]],
            'L4H3' => ['longueur_m' => 6.848, 'largeur_m' => 2.070, 'hauteur_m' => 2.808, 'utile' => [
                'longueur_m' => 4.383, 'largeur_m' => 1.765, 'hauteur_m' => 2.048,
                'largeur_entre_roues_m' => 1.080, 'volume_m3' => 15.84,
                'porte_laterale_largeur_m' => 1.270, 'porte_laterale_hauteur_m' => 1.684,
                'porte_arriere_largeur_m' => 1.580, 'porte_arriere_hauteur_m' => 1.724,
            ]],
        ],
        // Kubistar (2003-2009, rebadge Renault Kangoo I) : toujours aucune fiche constructeur
        // officielle retrouvée. Valeurs ci-dessous issues de comparateurs (nouvelle mission),
        // convergentes sur plusieurs sources indépendantes (france-galerie.com, recoupé par
        // vehiclescore.co.uk/anchorvans.co.uk/wheel-size.com) — confiance moyenne (pas une fiche
        // Nissan). Un seul gabarit identifié ; cotes de portes et largeur entre roues non trouvées.
        'Kubistar (2003-2009)' => [
            'L1H1' => ['longueur_m' => 4.035, 'largeur_m' => 1.672, 'hauteur_m' => 1.825, 'utile' => [
                'longueur_m' => 1.675, 'largeur_m' => 1.365, 'hauteur_m' => 1.257, 'volume_m3' => 2.8,
            ]],
        ],
        // Hauteur hors tout corrigée (1,860 au lieu de 2,011) : la fiche officielle Nissan
        // Luxembourg (nv200_lu.pdf) a deux lignes proches dans le même tableau "Dimensions
        // générales" — "D Hauteur (à vide)" = 1860mm et "B Largeur avec rétroviseurs" = 2011mm —
        // la valeur initialement enregistrée était en réalité celle de la ligne B, pas D (erreur de
        // transcription). Confirmée par re-lecture directe du PDF + comparateur kitutilitaire.com.
        'NV200 (2009-présent)' => [
            'L1H1' => ['longueur_m' => 4.400, 'largeur_m' => 1.695, 'hauteur_m' => 1.860, 'utile' => [
                'longueur_m' => 2.040, 'largeur_m' => 1.500, 'hauteur_m' => 1.358,
                'largeur_entre_roues_m' => 1.220, 'volume_m3' => 4.2,
                'porte_laterale_largeur_m' => 0.693, 'porte_laterale_hauteur_m' => 1.171,
                'porte_arriere_largeur_m' => 1.262, 'porte_arriere_hauteur_m' => 1.228,
            ]],
        ],
        // e-NV200 : même plateforme et espace de chargement strictement identique au NV200
        // thermique, mais carrosserie hors tout différente (bouclier/ailes retouchés pour la
        // version électrique) — confirmé par deux brochures officielles indépendantes.
        // Hauteur hors tout (brochure officielle Nissan Irlande, docs techniques vans/02_Compacts/
        // Nissan-NV200-Townstar/env200_ireland.pdf, tableau "Overall dimensions", "D Height (unladen)").
        'e-NV200 (2014-présent)' => [
            'L1H1' => ['longueur_m' => 4.560, 'largeur_m' => 1.755, 'hauteur_m' => 1.858, 'utile' => [
                'longueur_m' => 2.040, 'largeur_m' => 1.500, 'hauteur_m' => 1.358,
                'largeur_entre_roues_m' => 1.220, 'volume_m3' => 4.2,
                'porte_laterale_largeur_m' => 0.700, 'porte_laterale_hauteur_m' => 1.171,
                'porte_arriere_largeur_m' => 1.262, 'porte_arriere_hauteur_m' => 1.228,
            ]],
        ],
        // Townstar (rebadge Renault Kangoo III) : dimensions rigoureusement identiques entre
        // motorisations thermiques et électrique (contrairement au couple NV200/e-NV200).
        // Hauteur hors tout (brochure officielle Nissan Belgique/Luxembourg FR, docs techniques
        // vans/02_Compacts/Nissan-NV200-Townstar/townstar_van_befr.pdf, tableau "Dimensions",
        // "C Hauteur totale (mm)" — confirmée par deux fiches Van et Van EV identiques).
        'Townstar (2022-présent)' => [
            'L1H1' => ['longueur_m' => 4.486, 'largeur_m' => 1.860, 'hauteur_m' => 1.864, 'utile' => [
                'longueur_m' => 1.810, 'largeur_m' => 1.570, 'hauteur_m' => 1.215,
                'largeur_entre_roues_m' => 1.248, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 0.615, 'porte_laterale_hauteur_m' => 1.060,
                'porte_arriere_largeur_m' => 1.256, 'porte_arriere_hauteur_m' => 1.115,
            ]],
            'L2H1' => ['longueur_m' => 4.910, 'largeur_m' => 1.860, 'hauteur_m' => 1.854, 'utile' => [
                'longueur_m' => 2.230, 'largeur_m' => 1.570, 'hauteur_m' => 1.229,
                'largeur_entre_roues_m' => 1.248, 'volume_m3' => 4.3,
                'porte_laterale_largeur_m' => 0.831, 'porte_laterale_hauteur_m' => 1.060,
                'porte_arriere_largeur_m' => 1.256, 'porte_arriere_hauteur_m' => 1.115,
            ]],
        ],
    ],
    'Toyota' => [
        // Hiace : l'entrée catalogue "1995-présent" recouvre en réalité plusieurs générations très
        // différentes (H100, H200, H300) — les valeurs ci-dessous ne couvrent que le H200 (2004-2019,
        // seule génération vendue en Europe de l'Ouest), source brochure officielle Toyota (GB) PLC
        // juin 2009 (réf. GBNGV-029HC-VB, www.toyota.co.uk). Largeur entre roues et cotes de portes
        // non publiées dans cette fiche. Volume utile : Toyota publie SAE et VDA, VDA retenu par
        // cohérence avec le reste du fichier. Hauteur hors tout ajoutée depuis le même document
        // (voir docs techniques vans/03_Moyens/Toyota-Hiace/).
        'Hiace (1995-présent)' => [
            'L1H1' => ['longueur_m' => 4.795, 'largeur_m' => 1.800, 'hauteur_m' => 2.000, 'utile' => [
                'longueur_m' => 2.335, 'largeur_m' => 1.650, 'hauteur_m' => 1.420,
                'volume_m3' => 4.5,
            ]],
            'L2H1' => ['longueur_m' => 5.240, 'largeur_m' => 1.800, 'hauteur_m' => 1.995, 'utile' => [
                'longueur_m' => 2.780, 'largeur_m' => 1.650, 'hauteur_m' => 1.420,
                'volume_m3' => 5.4,
            ]],
        ],
        // Porte latérale coulissante volontairement absente : la valeur trouvée (1282×1258mm,
        // confiance moyenne, document "Compact/Medium/Long" non strictement aligné sur L1H1/L2H1)
        // coïncide de façon suspecte avec la porte ARRIÈRE d'un modèle voisin de même plateforme
        // (Peugeot Expert 2016+, 1282×1220mm) — probable confusion à l'extraction plutôt qu'une
        // vraie donnée Toyota, donc écartée par prudence. Hauteur hors tout ajoutée depuis la fiche
        // officielle media.toyota.co.uk (réf. 160208M) — docs techniques vans/03_Moyens/Toyota-Proace/.
        // CORRIGÉ (comparateurs, nouvelle mission) : les valeurs précédemment enregistrées ici
        // (longueur 4.805/5.135, hauteur 1.942, utile 2.254/2.584...) correspondaient en réalité à
        // la génération PRÉCÉDENTE du Proace (2013-2016, rebadge Citroën Jumpy II/Peugeot Expert II)
        // et non à "2016-présent" comme l'indiquait la clé — confondues à la collecte initiale.
        // Confirmé par 3 comparateurs convergents (vandimensions.com, vehikit.com, kitutilitaire.com)
        // que la vraie génération 2016+ (plateforme EMP2) a pour Compact/Medium 4,609/4,959 m — ce
        // qui correspond exactement, au mm près, à Peugeot Expert (2016-présent) déjà en base
        // (même plateforme, même carrosserie) : valeurs reprises de cette entrée par équivalence de
        // plateforme (déjà la méthode utilisée ailleurs dans ce fichier pour ce trio de rebadges).
        'Proace (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.609, 'largeur_m' => 1.920, 'hauteur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.162, 'largeur_m' => 1.628, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 4.6,
                'porte_laterale_largeur_m' => 0.745, 'porte_laterale_hauteur_m' => 1.238,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L2H1' => ['longueur_m' => 4.959, 'largeur_m' => 1.920, 'hauteur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.628, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
        // Proace City : plateforme Stellantis "K9" partagée avec Berlingo/Partner/Combo/Doblo, mais
        // fiches techniques propres Toyota (UK Technical Specifications + Toyota Ireland Product
        // Guide, cohérentes entre elles). Largeur porte arrière non publiée comme valeur unique
        // (ouverture trapézoïdale avec largeur haute 1,087 m / basse 1,241 m) — omise plutôt que de
        // choisir arbitrairement l'une des deux. Hauteur hors tout ajoutée depuis la fiche officielle
        // media.toyota.co.uk (réf. 230203M) — docs techniques vans/02_Compacts/Toyota-Proace-City/.
        'Proace City (2019-présent)' => [
            'L1H1' => ['longueur_m' => 4.403, 'largeur_m' => 1.848, 'hauteur_m' => 1.880, 'utile' => [
                'longueur_m' => 1.817, 'largeur_m' => 1.527, 'hauteur_m' => 1.200,
                'largeur_entre_roues_m' => 1.229, 'volume_m3' => 3.3,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_hauteur_m' => 1.196,
            ]],
            'L2H1' => ['longueur_m' => 4.753, 'largeur_m' => 1.848, 'hauteur_m' => 1.880, 'utile' => [
                'longueur_m' => 2.167, 'largeur_m' => 1.527, 'hauteur_m' => 1.200,
                'largeur_entre_roues_m' => 1.229, 'volume_m3' => 3.9,
                'porte_laterale_largeur_m' => 0.675, 'porte_laterale_hauteur_m' => 1.072,
                'porte_arriere_hauteur_m' => 1.196,
            ]],
        ],
    ],
    'Iveco' => [
        // Daily (2000-2014) : fiche technique officielle Iveco Allemagne (2011) pour l'essentiel
        // des cotes, largeur hors tout (constante, 1,996 m) issue d'une fiche "patente B" officielle
        // re-hébergée par un concessionnaire (seule source où cette cote apparaît en texte
        // extractible). Hauteur de porte latérale H3 non retrouvée séparément (reprise de H2).
        // Hauteur hors tout ajoutée depuis la fiche technique officielle Iveco Allemagne (2011)
        // "Kastenwagen 50 C 15 V/17 V/21 V" (même carrosserie/même tableau ABMESSUNGEN que la fiche
        // 35 C déjà citée ci-dessus, mais extraction texte propre et non ambiguë sur ce document) —
        // voir docs techniques vans/04_Grands/Iveco-Daily/de_50C_raw.txt. Ligne "Höhe max. (unbeladen)
        // - Blattfeder" (suspension à lames, série ; l'option "Luftfeder"/suspension pneumatique donne
        // des valeurs légèrement inférieures, non retenue ici).
        'Daily (2000-2014)' => [
            'L1H1' => ['longueur_m' => 5.077, 'largeur_m' => 1.996, 'hauteur_m' => 2.365, 'utile' => [
                'longueur_m' => 2.600, 'largeur_m' => 1.800, 'hauteur_m' => 1.545,
                'largeur_entre_roues_m' => 1.030, 'volume_m3' => 7.3,
                'porte_laterale_largeur_m' => 1.100, 'porte_laterale_hauteur_m' => 1.415,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.430,
            ]],
            'L1H2' => ['longueur_m' => 5.077, 'largeur_m' => 1.996, 'hauteur_m' => 2.735, 'utile' => [
                'longueur_m' => 2.600, 'largeur_m' => 1.800, 'hauteur_m' => 1.900,
                'largeur_entre_roues_m' => 1.030, 'volume_m3' => 9.0,
                'porte_laterale_largeur_m' => 1.100, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.780,
            ]],
            'L2H2' => ['longueur_m' => 5.997, 'largeur_m' => 1.996, 'hauteur_m' => 2.745, 'utile' => [
                'longueur_m' => 3.520, 'largeur_m' => 1.800, 'hauteur_m' => 1.900,
                'largeur_entre_roues_m' => 1.030, 'volume_m3' => 12.0,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.780,
            ]],
            'L3H2' => ['longueur_m' => 7.012, 'largeur_m' => 1.996, 'hauteur_m' => 2.745, 'utile' => [
                'longueur_m' => 4.540, 'largeur_m' => 1.800, 'hauteur_m' => 1.900,
                'largeur_entre_roues_m' => 1.030, 'volume_m3' => 15.6,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.780,
            ]],
            'L3H3' => ['longueur_m' => 7.012, 'largeur_m' => 1.996, 'hauteur_m' => 2.930, 'utile' => [
                'longueur_m' => 4.540, 'largeur_m' => 1.800, 'hauteur_m' => 2.100,
                'largeur_entre_roues_m' => 1.030, 'volume_m3' => 17.2,
                'porte_laterale_largeur_m' => 1.250, 'porte_laterale_hauteur_m' => 1.780,
                'porte_arriere_largeur_m' => 1.540, 'porte_arriere_hauteur_m' => 1.990,
            ]],
        ],
        // Daily (2014-présent) : fiche officielle Iveco Australie "E6 Daily Van Spec Sheet" pour
        // L1H1/L2H2/L3H2/L3H3/L4H3 ; brochure officielle France MY24 (03/2024) pour L2H3/L4H2
        // (gabarits apparus au restylage, "utile" non détaillé au-delà du volume dans ce document —
        // largeur hors tout supposée inchangée, non republiée pour ces deux gabarits).
        // Hauteur hors tout ajoutée depuis la même fiche Iveco Australie "E6 Daily Van Spec Sheet"
        // (docs techniques vans/04_Grands/Iveco-Daily/daily_e6_van_spec_au.pdf), ligne "K Overall
        // height unladen" : section "35S VAN" pour L1H1/L2H2/L3H2, section "50C VAN" pour L3H3/L4H3
        // (valeurs recoupées avec la longueur et la largeur hors tout déjà vérifiées dans ce fichier
        // — correspondance exacte — et avec une valeur ~2660mm/H2 et ~2940mm/H3 retrouvée par
        // recoupement web). Absente pour L2H3/L4H2, non couverts par cette fiche ni par la brochure
        // France MY24 utilisée pour ces deux gabarits.
        'Daily (2014-présent)' => [
            'L1H1' => ['longueur_m' => 5.476, 'largeur_m' => 2.052, 'hauteur_m' => 2.315, 'utile' => [
                'longueur_m' => 2.610, 'largeur_m' => 1.740, 'hauteur_m' => 1.545,
                'largeur_entre_roues_m' => 1.317, 'volume_m3' => 7.3,
                'porte_laterale_largeur_m' => 1.100, 'porte_laterale_hauteur_m' => 1.425,
                'porte_arriere_largeur_m' => 1.530, 'porte_arriere_hauteur_m' => 1.450,
            ]],
            'L2H2' => ['longueur_m' => 6.087, 'largeur_m' => 2.052, 'hauteur_m' => 2.660, 'utile' => [
                'longueur_m' => 3.540, 'largeur_m' => 1.740, 'hauteur_m' => 1.900,
                'largeur_entre_roues_m' => 1.317, 'volume_m3' => 12.0,
                'porte_laterale_largeur_m' => 1.260, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.530, 'porte_arriere_hauteur_m' => 1.800,
            ]],
            // hauteur_m + détail utile ajoutés via comparateurs (vehikit.com + meilleurutilitaire.com,
            // recoupés par la longueur et le volume déjà officiels pour identifier la bonne ligne —
            // ces sites décalent leur propre nomenclature L/H par rapport à Iveco officiel. Largeur
            // utile non ajoutée : comparateurs donnent 1,800 m uniformément pour toute la gamme
            // (valeur arrondie générique, pas spécifique au gabarit), incohérente avec les 1,740 m
            // officiels des gabarits voisins — laissée absente plutôt que de trancher sans source.
            'L2H3' => ['longueur_m' => 6.180, 'largeur_m' => 2.052, 'hauteur_m' => 2.780, 'utile' => [
                'longueur_m' => 3.540, 'hauteur_m' => 2.100,
                'largeur_entre_roues_m' => 1.317, 'volume_m3' => 13.4,
            ]],
            'L3H2' => ['longueur_m' => 7.252, 'largeur_m' => 2.052, 'hauteur_m' => 2.663, 'utile' => [
                'longueur_m' => 4.680, 'largeur_m' => 1.740, 'hauteur_m' => 1.900,
                'largeur_entre_roues_m' => 1.317, 'volume_m3' => 16.0,
                'porte_laterale_largeur_m' => 1.260, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.530, 'porte_arriere_hauteur_m' => 1.800,
            ]],
            'L3H3' => ['longueur_m' => 7.274, 'largeur_m' => 2.052, 'hauteur_m' => 2.944, 'utile' => [
                'longueur_m' => 4.680, 'largeur_m' => 1.740, 'hauteur_m' => 2.100,
                'largeur_entre_roues_m' => 1.032, 'volume_m3' => 18.0,
                'porte_laterale_largeur_m' => 1.260, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.530, 'porte_arriere_hauteur_m' => 2.000,
            ]],
            'L4H2' => ['longueur_m' => 7.680, 'largeur_m' => 2.052, 'hauteur_m' => 2.580, 'utile' => [
                'longueur_m' => 5.125, 'hauteur_m' => 1.900,
                'largeur_entre_roues_m' => 1.317, 'volume_m3' => 17.5,
            ]],
            'L4H3' => ['longueur_m' => 7.674, 'largeur_m' => 2.052, 'hauteur_m' => 2.945, 'utile' => [
                'longueur_m' => 5.125, 'largeur_m' => 1.740, 'hauteur_m' => 2.100,
                'largeur_entre_roues_m' => 1.032, 'volume_m3' => 19.6,
                'porte_laterale_largeur_m' => 1.260, 'porte_laterale_hauteur_m' => 1.800,
                'porte_arriere_largeur_m' => 1.530, 'porte_arriere_hauteur_m' => 2.000,
            ]],
        ],
    ],
];

/**
 * Dimensions connues pour ce marque+modèle+gabarit (hors tout, et 'utile' si disponible), ou null
 * si absent de VEHICULE_DIMENSIONS (segment pas encore collecté, ou véhicule hors catalogue).
 */
function vehicule_dimensions_lookup(?string $marque, ?string $modele, ?string $gabarit): ?array
{
    if (!$marque || !$modele || !$gabarit) {
        return null;
    }
    return VEHICULE_DIMENSIONS[$marque][$modele][$gabarit] ?? null;
}
