<?php

/**
 * Dimensions par marque, génération et gabarit, pour le segment des fourgons moyens type
 * Transporter/Trafic/Vivaro/Vito/Expert/Jumpy/Transit Custom/NV300/Proace. Les clés
 * marque/génération reprennent exactement celles de VEHICULE_CATALOG (VehiculeController.php) :
 * une valeur n'apparaît ici que pour un couple marque/modèle qui existe aussi côté catalogue, avec
 * les mêmes codes de gabarit (y compris les gabarits sans suffixe H — Fiat Scudo "L2"/"L3", Opel
 * Vivaro C "L1"/"L2" — quand c'est la nomenclature réelle du constructeur).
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
 * Scudo/Toyota Proace via Citroën Jumpy/Peugeot Expert de même plateforme). Aucune valeur ne vient
 * des sites d'accessoiristes (vehikit.com, kitutilitaire.com, meilleurutilitaire.com).
 *
 * Autres segments (grands fourgons type Ducato/Master/Sprinter/Crafter/Daily, petits utilitaires
 * type Kangoo/Partner/Berlingo) pas encore collectés : un véhicule qui n'a pas d'entrée ici
 * n'affiche simplement pas de dimensions auto-remplies, sans erreur.
 */
const VEHICULE_DIMENSIONS = [
    'Volkswagen' => [
        'Transporter T1 (1950-1967)' => ['L1H1' => ['longueur_m' => 4.280, 'largeur_m' => 1.750]],
        'Transporter T2 (1967-1979)' => ['L1H1' => ['longueur_m' => 4.420, 'largeur_m' => 1.765]],
        'Transporter T3 (1979-1992)' => ['L1H1' => ['longueur_m' => 4.570, 'largeur_m' => 1.845]],
        'Transporter T4 (1990-2003)' => [
            'L1H1' => ['longueur_m' => 4.707, 'largeur_m' => 1.840],
            'L2H1' => ['longueur_m' => 5.107, 'largeur_m' => 1.840],
        ],
        // Dimensions utiles T5 : document VW officiel (directives de carrossage), mais tableau
        // dense mal reconstitué à l'extraction pour la largeur de porte latérale (candidate
        // rejetée, incohérente avec la largeur véhicule) et le volume utile (non publié, seule
        // une surface en m² l'est) — laissés absents plutôt qu'inventés.
        'Transporter T5 (2003-2015)' => [
            'L1H1' => ['longueur_m' => 4.892, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.570, 'largeur_m' => 1.692, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244,
                'porte_laterale_hauteur_m' => 1.020,
                'porte_arriere_largeur_m' => 1.486, 'porte_arriere_hauteur_m' => 1.297,
            ]],
            'L2H1' => ['longueur_m' => 5.292, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.970, 'largeur_m' => 1.692, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244,
                'porte_laterale_hauteur_m' => 1.020,
                'porte_arriere_largeur_m' => 1.486, 'porte_arriere_hauteur_m' => 1.297,
            ]],
            'L2H2' => ['longueur_m' => 5.292, 'largeur_m' => 1.904, 'utile' => [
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
        'Transporter T6 (2015-2019)' => [
            'L1H1' => ['longueur_m' => 4.904, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.572, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H1' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 6.7,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H2' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.940,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 9.3,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.694,
            ]],
        ],
        'Transporter T6.1 (2019-2024)' => [
            'L1H1' => ['longueur_m' => 4.904, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.572, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H1' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.410,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 6.7,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.299,
            ]],
            'L2H2' => ['longueur_m' => 5.304, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.975, 'largeur_m' => 1.700, 'hauteur_m' => 1.940,
                'largeur_entre_roues_m' => 1.244, 'volume_m3' => 9.3,
                'porte_laterale_largeur_m' => 0.954, 'porte_laterale_hauteur_m' => 1.282,
                'porte_arriere_largeur_m' => 1.473, 'porte_arriere_hauteur_m' => 1.694,
            ]],
        ],
    ],
    'Mercedes-Benz' => [
        // Vito (W638, 1996-2003) : aucune fiche technique fiable retrouvée, volontairement absent.
        'Vito (W639, 2003-2014)' => [
            'L1H1' => ['longueur_m' => 4.763, 'largeur_m' => 1.901, 'utile' => [
                'longueur_m' => 2.422, 'largeur_m' => 1.650, 'hauteur_m' => 1.350,
                'largeur_entre_roues_m' => 1.277, 'volume_m3' => 5.2,
                'porte_laterale_largeur_m' => 0.985, 'porte_laterale_hauteur_m' => 1.259,
            ]],
            'L2H1' => ['longueur_m' => 5.008, 'largeur_m' => 1.901, 'utile' => [
                'longueur_m' => 2.667, 'largeur_m' => 1.650, 'hauteur_m' => 1.350,
                'largeur_entre_roues_m' => 1.277, 'volume_m3' => 5.7,
                'porte_laterale_largeur_m' => 0.985, 'porte_laterale_hauteur_m' => 1.259,
            ]],
            'L2H2' => ['longueur_m' => 5.008, 'largeur_m' => 1.901, 'utile' => [
                'longueur_m' => 2.667, 'largeur_m' => 1.650, 'hauteur_m' => 1.760,
                'largeur_entre_roues_m' => 1.277, 'volume_m3' => 7.4,
                'porte_laterale_largeur_m' => 0.985, 'porte_laterale_hauteur_m' => 1.259,
            ]],
        ],
        'Vito (2014-présent)' => [
            'L1H1' => ['longueur_m' => 4.895, 'largeur_m' => 1.928, 'utile' => [
                'longueur_m' => 2.568, 'largeur_m' => 1.685, 'hauteur_m' => 1.391,
                'largeur_entre_roues_m' => 1.270, 'volume_m3' => 5.5,
            ]],
            'L2H1' => ['longueur_m' => 5.140, 'largeur_m' => 1.928, 'utile' => [
                'longueur_m' => 2.831, 'largeur_m' => 1.685, 'hauteur_m' => 1.391,
                'largeur_entre_roues_m' => 1.270, 'volume_m3' => 6.0,
            ]],
        ],
    ],
    'Renault' => [
        // Trafic I et II : pas de document constructeur officiel en local, dimensions utiles
        // volontairement absentes (contrairement au hors tout, recoupé via sources tierces).
        'Trafic I (1980-2001)' => [
            'L1H1' => ['longueur_m' => 4.434, 'largeur_m' => 1.905],
            'L2H1' => ['longueur_m' => 4.834, 'largeur_m' => 1.905],
        ],
        'Trafic II (2001-2014)' => [
            'L1H1' => ['longueur_m' => 4.782, 'largeur_m' => 1.904],
            'L2H1' => ['longueur_m' => 5.182, 'largeur_m' => 1.904],
            'L2H2' => ['longueur_m' => 5.182, 'largeur_m' => 1.904],
        ],
        'Trafic III phase 1 (2014-2021)' => [
            'L1H1' => ['longueur_m' => 4.999, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.2,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.898,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 8.6,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.820,
            ]],
        ],
        'Trafic III phase 2 (2021-présent)' => [
            'L1H1' => ['longueur_m' => 5.080, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.480, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 6.7,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.480, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.898,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 8.9,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.820,
            ]],
        ],
    ],
    'Citroën' => [
        'Jumpy II (2007-2016)' => [
            'L1H1' => ['longueur_m' => 4.805, 'largeur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.254, 'largeur_m' => 1.600, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.245,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.237, 'porte_arriere_hauteur_m' => 1.272,
            ]],
            'L2H1' => ['longueur_m' => 5.135, 'largeur_m' => 1.895, 'utile' => [
                'longueur_m' => 2.584, 'largeur_m' => 1.600, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.245,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.237, 'porte_arriere_hauteur_m' => 1.272,
            ]],
        ],
        'Jumpy (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.980, 'largeur_m' => 1.920, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L2H1' => ['longueur_m' => 5.330, 'largeur_m' => 1.920, 'utile' => [
                'longueur_m' => 2.862, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 6.1,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
    ],
    'Peugeot' => [
        'Expert II (2007-2016)' => [
            'L1H1' => ['longueur_m' => 4.805, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.254, 'largeur_m' => 1.602, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.250, 'volume_m3' => 5,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.245, 'porte_arriere_hauteur_m' => 1.272,
            ]],
            'L2H1' => ['longueur_m' => 5.135, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.584, 'largeur_m' => 1.602, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.250, 'volume_m3' => 6,
                'porte_laterale_largeur_m' => 0.924, 'porte_laterale_hauteur_m' => 1.293,
                'porte_arriere_largeur_m' => 1.245, 'porte_arriere_hauteur_m' => 1.272,
            ]],
        ],
        'Expert (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.609, 'largeur_m' => 1.920, 'utile' => [
                'longueur_m' => 2.162, 'largeur_m' => 1.628, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 4.6,
                'porte_laterale_largeur_m' => 0.745, 'porte_laterale_hauteur_m' => 1.238,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L2H1' => ['longueur_m' => 4.959, 'largeur_m' => 1.920, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.628, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
    ],
    'Fiat' => [
        'Scudo (2016-présent)' => [
            'L2' => ['longueur_m' => 4.981, 'largeur_m' => 1.924, 'utile' => [
                'longueur_m' => 2.512, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 5.3,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
            'L3' => ['longueur_m' => 5.331, 'largeur_m' => 1.924, 'utile' => [
                'longueur_m' => 2.862, 'largeur_m' => 1.636, 'hauteur_m' => 1.397,
                'largeur_entre_roues_m' => 1.258, 'volume_m3' => 6.1,
                'porte_laterale_largeur_m' => 0.935, 'porte_laterale_hauteur_m' => 1.241,
                'porte_arriere_largeur_m' => 1.282, 'porte_arriere_hauteur_m' => 1.220,
            ]],
        ],
    ],
    'Ford' => [
        'Transit Custom (2012-2017)' => [
            'L1H1' => ['longueur_m' => 4.973, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.554, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.351, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H1' => ['longueur_m' => 5.340, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.921, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.351, 'volume_m3' => 6.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H2' => ['longueur_m' => 5.340, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.921, 'largeur_m' => 1.775, 'hauteur_m' => 1.778,
                'largeur_entre_roues_m' => 1.351, 'volume_m3' => 8.3,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.706,
            ]],
        ],
        'Transit Custom (2017-2022)' => [
            'L1H1' => ['longueur_m' => 4.972, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.555, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H1' => ['longueur_m' => 5.339, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.922, 'largeur_m' => 1.775, 'hauteur_m' => 1.406,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 6.8,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.347,
            ]],
            'L2H2' => ['longueur_m' => 5.339, 'largeur_m' => 1.986, 'utile' => [
                'longueur_m' => 2.922, 'largeur_m' => 1.775, 'hauteur_m' => 1.778,
                'largeur_entre_roues_m' => 1.390, 'volume_m3' => 8.3,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.324,
                'porte_arriere_largeur_m' => 1.404, 'porte_arriere_hauteur_m' => 1.706,
            ]],
        ],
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
    ],
    'Opel' => [
        'Vivaro A (2001-2014)' => [
            'L1H1' => ['longueur_m' => 4.782, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.400, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_largeur_m' => 1.390, 'porte_arriere_hauteur_m' => 1.335,
            ]],
            'L2H1' => ['longueur_m' => 5.182, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.800, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_largeur_m' => 1.390, 'porte_arriere_hauteur_m' => 1.335,
            ]],
        ],
        'Vivaro B (2014-2019)' => [
            'L1H1' => ['longueur_m' => 4.999, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.229, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.229, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.897,
                'largeur_entre_roues_m' => 1.268,
                'porte_laterale_largeur_m' => 1.229, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.829,
            ]],
        ],
        // Vivaro C : manuel utilisateur officiel sans section "espace de chargement" (contrairement
        // à A et B) — dimensions utiles volontairement absentes.
        'Vivaro C (2019-présent)' => [
            'L1' => ['longueur_m' => 4.609, 'largeur_m' => 1.920],
            'L2' => ['longueur_m' => 4.959, 'largeur_m' => 1.920],
        ],
    ],
    'Nissan' => [
        'Primastar (2001-2014)' => [
            'L1H1' => ['longueur_m' => 4.782, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.400, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_hauteur_m' => 1.335,
            ]],
            'L2H1' => ['longueur_m' => 5.182, 'largeur_m' => 1.904, 'utile' => [
                'longueur_m' => 2.800, 'largeur_m' => 1.690, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.9,
                'porte_laterale_largeur_m' => 1.000, 'porte_laterale_hauteur_m' => 1.285,
                'porte_arriere_hauteur_m' => 1.335,
            ]],
        ],
        'NV300 (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.999, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.537, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 5.2,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H1' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.387,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 6.0,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.320,
            ]],
            'L2H2' => ['longueur_m' => 5.399, 'largeur_m' => 1.956, 'utile' => [
                'longueur_m' => 2.937, 'largeur_m' => 1.662, 'hauteur_m' => 1.898,
                'largeur_entre_roues_m' => 1.268, 'volume_m3' => 8.6,
                'porte_laterale_largeur_m' => 1.030, 'porte_laterale_hauteur_m' => 1.284,
                'porte_arriere_largeur_m' => 1.391, 'porte_arriere_hauteur_m' => 1.820,
            ]],
        ],
    ],
    'Toyota' => [
        // Porte latérale coulissante volontairement absente : la valeur trouvée (1282×1258mm,
        // confiance moyenne, document "Compact/Medium/Long" non strictement aligné sur L1H1/L2H1)
        // coïncide de façon suspecte avec la porte ARRIÈRE d'un modèle voisin de même plateforme
        // (Peugeot Expert 2016+, 1282×1220mm) — probable confusion à l'extraction plutôt qu'une
        // vraie donnée Toyota, donc écartée par prudence.
        'Proace (2016-présent)' => [
            'L1H1' => ['longueur_m' => 4.805, 'largeur_m' => 1.920, 'utile' => [
                'longueur_m' => 2.254, 'largeur_m' => 1.602, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.245, 'volume_m3' => 5.0,
            ]],
            'L2H1' => ['longueur_m' => 5.135, 'largeur_m' => 1.920, 'utile' => [
                'longueur_m' => 2.584, 'largeur_m' => 1.602, 'hauteur_m' => 1.449,
                'largeur_entre_roues_m' => 1.245, 'volume_m3' => 6.0,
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
