<?php

const MARQUES = [
    'Volkswagen', 'Mercedes-Benz', 'Renault', 'Fiat', 'Citroën', 'Peugeot',
    'Ford', 'Opel', 'Iveco', 'Toyota', 'Nissan', 'MAN', 'Volvo',
];
/** Gabarits courants des fourgons aménageables (longueur/hauteur). */
const GABARITS = ['L1H1', 'L1H2', 'L2H1', 'L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H2', 'L4H3', 'L4H4', 'L5H3', 'L5H4'];

/**
 * Catalogue modèle → motorisations/gabarits des utilitaires/vans les plus utilisés en
 * aménagement (petits utilitaires type Kangoo et grands fourgons type Transporter/Crafter),
 * pour l'autocomplétion des champs Modèle, Motorisation et la liste Gabarit. Non exhaustif
 * (constitué à la main, pas de source officielle) : les champs restent en saisie libre pour
 * tout véhicule absent de cette liste, et le gabarit retombe sur la liste complète (GABARITS).
 */
const VEHICULE_CATALOG = [
    'Volkswagen' => [
        'Transporter T1 (1950-1967)' => ['motorisations' => ['1.2 Essence 25', '1.2 Essence 30', '1.5 Essence 42'], 'gabarits' => ['L1H1']],
        'Transporter T2 (1967-1979)' => ['motorisations' => ['1.6 Essence 47', '1.6 Essence 50', '1.7 Essence 68', '2.0 Essence 70'], 'gabarits' => ['L1H1']],
        'Transporter T3 (1979-1992)' => ['motorisations' => ['1.6 D 54', '1.6 TD 70', '1.9 Essence 60', '2.0 Essence 70', '2.1 Wasserboxer 78', '2.1 Wasserboxer 112', '2.4 D 78'], 'gabarits' => ['L1H1']],
        'Transporter T4 (1990-2003)' =>['motorisations' => ['1.9 D 61', '1.9 TD 68', '2.4 D 78', '2.5 TDI 88', '2.5 TDI 102', '2.5 TDI 151', '2.8 VR6 140'], 'gabarits' => ['L1H1', 'L2H1']],
        'Transporter T5 (2003-2015)' => ['motorisations' => ['1.9 TDI 84', '1.9 TDI 102', '2.0 TDI 84', '2.0 TDI 102', '2.0 TDI 114', '2.0 TDI 140', '2.5 TDI 130', '2.5 TDI 174'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Transporter T6 (2015-2019)' => ['motorisations' => ['2.0 TDI 84', '2.0 TDI 102', '2.0 TDI 110', '2.0 TDI 150', '2.0 TDI 199', '2.0 TSI 150'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Transporter T6.1 (2019-2024)' => ['motorisations' => ['2.0 TDI 90', '2.0 TDI 110', '2.0 TDI 150', '2.0 TDI 199'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        // Gabarits corrigés : le Crafter 2017+ n'a jamais eu d'empattement "L2" (seulement
        // L3/L4/L5, toit bas H2 réservé à L3, toit super-surélevé H4 réservé à L4/L5) — voir
        // src/VehiculeDimensions.php pour le détail et les sources.
        'Crafter (2017-présent)' => ['motorisations' => ['2.0 TDI 102', '2.0 TDI 122', '2.0 TDI 140', '2.0 TDI 163', '2.0 TDI 177', 'e-Crafter (35.8 kWh)'], 'gabarits' => ['L3H2', 'L3H3', 'L4H3', 'L4H4', 'L5H3', 'L5H4']],
        'LT (1996-2006)' => ['motorisations' => ['2.4 D 75', '2.5 TDI 95', '2.5 TDI 102', '2.8 TDI 122'], 'gabarits' => ['L2H2', 'L3H2', 'L3H3']],
        'California (2003-présent)' => ['motorisations' => ['2.0 TDI 110', '2.0 TDI 150', '2.0 TDI 199'], 'gabarits' => ['L1H1', 'L2H1']],
        'Caddy III/IV (2004-2020)' => ['motorisations' => ['1.6 TDI 75', '1.6 TDI 102', '2.0 TDI 75', '2.0 TDI 102', '1.4 TSI 125'], 'gabarits' => ['L1H1', 'L2H1']],
        'Caddy V (2020-présent)' => ['motorisations' => ['2.0 TDI 75', '2.0 TDI 102', '2.0 TDI 122', '2.0 TDI 150', '1.5 TSI 114'], 'gabarits' => ['L1H1', 'L2H1']],
        'Multivan T5 (2003-2015)' => ['motorisations' => ['1.9 TDI 84', '1.9 TDI 102', '2.0 TDI 84', '2.0 TDI 102', '2.0 TDI 114', '2.0 TDI 140', '2.5 TDI 130', '2.5 TDI 174'], 'gabarits' => ['L1H1', 'L2H1']],
        'Multivan T6 (2015-2019)' => ['motorisations' => ['2.0 TDI 84', '2.0 TDI 102', '2.0 TDI 110', '2.0 TDI 150', '2.0 TDI 199', '2.0 TSI 150'], 'gabarits' => ['L1H1', 'L2H1']],
        'Multivan T6.1 (2019-2021)' => ['motorisations' => ['2.0 TDI 90', '2.0 TDI 110', '2.0 TDI 150', '2.0 TDI 199'], 'gabarits' => ['L1H1', 'L2H1']],
        'Multivan T7 (2021-présent)' => ['motorisations' => ['1.5 TSI 136', '2.0 TSI 136', '2.0 TSI 204', '2.0 TDI 122', '2.0 TDI 150', '1.4 eHybrid 218'], 'gabarits' => ['L1H1', 'L2H1']],
        'ID. Buzz (2022-présent)' => ['motorisations' => ['Électrique 150 (52 kWh)', 'Électrique 204 (77 kWh)', 'Électrique 286 (86 kWh) 4Motion'], 'gabarits' => ['L1H1']],
    ],
    'Mercedes-Benz' => [
        'Vito (W638, 1996-2003)' => ['motorisations' => ['2.0 108 CDI', '2.2 110 CDI', '2.2 112 CDI', '2.3 108 D', '2.3 110 D'], 'gabarits' => ['L1H1', 'L2H1']],
        'Vito (W639, 2003-2014)' => ['motorisations' => ['2.2 CDI 109', '2.2 CDI 116', '2.2 CDI 120', '3.0 CDI 224'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Vito (2014-présent)' => ['motorisations' => ['1.6 CDI 88', '1.6 CDI 114', '2.0 CDI 116', '2.0 CDI 140', '2.0 CDI 163', '2.0 CDI 190', 'eVito (66 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        // Pas de gabarit L/H : cette génération n'a jamais eu de nomenclature L1H1/L2H1/etc. chez
        // Mercedes (empattements en mm + "Normaldach"/"Hochdach"), apparue seulement avec le W906
        // en 2006 — voir src/VehiculeDimensions.php. Laissé en saisie libre plutôt qu'une
        // correspondance inventée.
        'Sprinter (W901-905, 1995-2006)' => ['motorisations' => ['2.3 D 601', '2.9 TDI 602', '2.1 CDI 313', '2.1 CDI 316'], 'gabarits' => []],
        'Sprinter (W906, 2006-2018)' => ['motorisations' => ['2.1 CDI 209', '2.1 CDI 213', '2.1 CDI 216', '2.1 CDI 219', '3.0 CDI 224'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3']],
        // Gabarits corrigés : le Fourgon Sprinter actuel n'est vendu (France) qu'en 3 configurations
        // réelles (confirmé par le configurateur officiel Mercedes-Benz) — pas de matrice complète
        // L1-L4 × H1-H3 ni de toit H3 sur le Fourgon.
        'Sprinter (2018-présent)' => ['motorisations' => ['1.9 CDI 114', '1.9 CDI 143', '2.0 CDI 102', '2.0 CDI 114', '2.0 CDI 143', '2.0 CDI 163', '2.1 CDI 95', '2.1 CDI 129', '2.1 CDI 163', '3.0 CDI 190', 'eSprinter (55 kWh)', 'eSprinter (113 kWh)'], 'gabarits' => ['L1H1', 'L3H2', 'L4H2']],
        'Citan I (2012-2021)' => ['motorisations' => ['1.5 dCi 75', '1.5 dCi 90', '1.5 dCi 110', '1.3 Turbo 102', '1.3 Turbo 131'], 'gabarits' => ['L1H1', 'L2H1']],
        'Citan II (2021-présent)' => ['motorisations' => ['1.3 Turbo 102', '1.3 Turbo 131', '1.5 dCi 95', '1.5 dCi 116', 'eCitan (44 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
    ],
    'Renault' => [
        'Kangoo II (2008-2021)' => ['motorisations' => ['1.5 dCi 75', '1.5 dCi 90', '1.5 dCi 110', '1.5 Blue dCi 95', '1.5 Blue dCi 115', '1.6 16V 95', 'Z.E. (électrique)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Kangoo III (2021-présent)' => ['motorisations' => ['1.3 TCe 100', '1.3 TCe 130', '1.5 Blue dCi 95', '1.5 Blue dCi 115', 'E-Tech (électrique)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Express (2021-présent)' => ['motorisations' => ['1.5 Blue dCi 75', '1.5 Blue dCi 95', '1.3 TCe 100', 'E-Tech (électrique)'], 'gabarits' => ['L1H1']],
        'Trafic I (1980-2001)' => ['motorisations' => ['1.9 dTI 80', '1.9 dCi 100', '2.0 dCi 90', '2.5 dCi 135'], 'gabarits' => ['L1H1', 'L2H1']],
        'Trafic II (2001-2014)' => ['motorisations' => ['1.9 dCi 80', '1.9 dCi 100', '2.0 dCi 90', '2.0 dCi 115', '2.0 dCi 150'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Trafic III phase 1 (2014-2021)' => ['motorisations' => ['1.6 dCi 95', '1.6 dCi 115', '1.6 dCi 120', '1.6 dCi 125', '1.6 dCi 145', '2.0 dCi 130', '2.0 dCi 145'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Trafic III phase 2 (2021-présent)' => ['motorisations' => ['2.0 Blue dCi 110', '2.0 Blue dCi 130', '2.0 Blue dCi 150', '2.0 Blue dCi 170', 'E-Tech (électrique)'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Master II (1998-2010)' => ['motorisations' => ['2.2 dCi 90', '2.5 dCi 100', '2.5 dCi 120', '2.5 dCi 150'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3']],
        'Master III phase 1 (2010-2014)' => ['motorisations' => ['2.3 dCi 110', '2.3 dCi 125', '2.3 dCi 135', '2.3 dCi 145', '2.3 dCi 150', '2.3 dCi 163', '2.3 dCi 170'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
        'Master III phase 2 (2014-présent)' => ['motorisations' => ['2.3 Blue dCi 105', '2.3 Blue dCi 130', '2.3 Blue dCi 135', '2.3 Blue dCi 145', '2.3 Blue dCi 150', '2.3 Blue dCi 165', '2.3 Blue dCi 180', 'E-Tech (électrique)'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
    ],
    'Citroën' => [
        'Berlingo I (1996-2018)' => ['motorisations' => ['1.9 D 69', '1.9 D 71', '2.0 HDi 90', '1.6 HDi 75', '1.6 HDi 90'], 'gabarits' => ['L1H1']],
        'Berlingo (2018-présent)' => ['motorisations' => ['1.6 HDi 75', '1.6 HDi 90', '1.6 HDi 100', '1.6 BlueHDi 75', '1.6 BlueHDi 100', '1.6 BlueHDi 120', '1.5 BlueHDi 100', '1.5 BlueHDi 130', 'ë-Berlingo (50 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Nemo (2007-2018)' => ['motorisations' => ['1.3 HDi 75', '1.4 HDi 70'], 'gabarits' => ['L1H1']],
        'Jumpy II (2007-2016)' => ['motorisations' => ['1.6 HDi 90', '2.0 HDi 120', '2.0 HDi 128', '2.2 HDi 128'], 'gabarits' => ['L1H1', 'L2H1']],
        'Jumpy (2016-présent)' => ['motorisations' => ['1.6 BlueHDi 95', '1.6 BlueHDi 115', '2.0 BlueHDi 120', '2.0 BlueHDi 150', '2.0 BlueHDi 180', 'ë-Jumpy (75 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Jumper II (2006-2014)' => ['motorisations' => ['2.0 HDi 84', '2.2 HDi 101', '2.2 HDi 120', '2.8 HDi 128'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L3H2']],
        // Gabarit corrigé : L2H3 n'existe pas (le toit surélevé H3 n'est monté que sur L3/L4) ;
        // L2H1 existe en revanche et manquait — voir src/VehiculeDimensions.php.
        'Jumper (2014-présent)' => ['motorisations' => ['2.0 BlueHDi 110', '2.0 BlueHDi 120', '2.0 BlueHDi 130', '2.0 BlueHDi 140', '2.2 BlueHDi 140', '2.2 BlueHDi 160', '2.2 BlueHDi 165', '3.0 HDi 157', '3.0 HDi 177', 'ë-Jumper (37 kWh)', 'ë-Jumper (70 kWh)'], 'gabarits' => ['L1H1', 'L1H2', 'L2H1', 'L2H2', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
    ],
    'Peugeot' => [
        'Partner I (1996-2018)' => ['motorisations' => ['1.9 D 69', '1.9 D 71', '2.0 HDi 90', '1.6 HDi 75', '1.6 HDi 90'], 'gabarits' => ['L1H1']],
        'Partner (2018-présent)' => ['motorisations' => ['1.6 HDi 75', '1.6 HDi 90', '1.6 HDi 100', '1.6 BlueHDi 75', '1.6 BlueHDi 100', '1.6 BlueHDi 120', '1.5 BlueHDi 100', '1.5 BlueHDi 130', 'e-Partner (50 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Bipper (2008-2018)' => ['motorisations' => ['1.3 HDi 75', '1.4 HDi 70'], 'gabarits' => ['L1H1']],
        'Expert II (2007-2016)' => ['motorisations' => ['1.6 HDi 90', '2.0 HDi 120', '2.0 HDi 128', '2.2 HDi 128'], 'gabarits' => ['L1H1', 'L2H1']],
        'Expert (2016-présent)' => ['motorisations' => ['1.6 BlueHDi 95', '1.6 BlueHDi 115', '2.0 BlueHDi 120', '2.0 BlueHDi 150', '2.0 BlueHDi 180', 'e-Expert (75 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Boxer II (2006-2014)' => ['motorisations' => ['2.0 HDi 84', '2.2 HDi 101', '2.2 HDi 120', '2.8 HDi 128'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L3H2']],
        // Gabarit corrigé : L2H3 n'existe pas (le toit surélevé H3 n'est monté que sur L3/L4) —
        // voir src/VehiculeDimensions.php.
        'Boxer (2014-présent)' => ['motorisations' => ['2.0 BlueHDi 110', '2.0 BlueHDi 120', '2.0 BlueHDi 130', '2.0 BlueHDi 140', '2.2 BlueHDi 140', '2.2 BlueHDi 160', '2.2 BlueHDi 165', '3.0 HDi 157', '3.0 HDi 177', 'e-Boxer (37 kWh)', 'e-Boxer (70 kWh)'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
    ],
    'Fiat' => [
        'Doblo (2010-présent)' => ['motorisations' => ['1.3 Multijet 95', '1.6 Multijet 90', '1.6 Multijet 105', '1.6 Multijet 120', '1.4 T-Jet 120', 'E-Doblo (50 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Fiorino (2007-présent)' => ['motorisations' => ['1.3 Multijet 75', '1.4 Multijet 70'], 'gabarits' => ['L1H1']],
        'Scudo (2016-présent)' => ['motorisations' => ['1.6 Multijet 95', '1.6 Multijet 120', '2.0 Multijet 120', '2.0 Multijet 150', '2.0 Multijet 180', 'E-Scudo (75 kWh)'], 'gabarits' => ['L2', 'L3']],
        'Ducato II (1994-2006)' => ['motorisations' => ['2.0 JTD 84', '2.3 JTD 110', '2.3 Multijet 120', '2.8 JTD 128'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L3H2']],
        // Gabarit corrigé : L2H3 n'existe pas (le toit surélevé H3 n'est monté que sur L3/L4) ;
        // L2H1 existe en revanche et manquait — voir src/VehiculeDimensions.php.
        'Ducato (2006-présent)' => ['motorisations' => ['2.0 Multijet 115', '2.0 Multijet 130', '2.3 Multijet 110', '2.3 Multijet 120', '2.3 Multijet 130', '2.3 Multijet 140', '2.3 Multijet 150', '3.0 Multijet 157', '3.0 Multijet 177', 'E-Ducato (47 kWh)', 'E-Ducato (79 kWh)'], 'gabarits' => ['L1H1', 'L1H2', 'L2H1', 'L2H2', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
    ],
    'Ford' => [
        'Transit Courier (2014-présent)' => ['motorisations' => ['1.5 TDCi 75', '1.5 TDCi 100', '1.0 EcoBoost 100'], 'gabarits' => ['L1H1']],
        'Transit Connect (2013-présent)' => ['motorisations' => ['1.5 TDCi 75', '1.5 TDCi 100', '1.5 TDCi 120', '1.0 EcoBoost 100'], 'gabarits' => ['L1H1', 'L2H1']],
        'Transit (2000-2013)' => ['motorisations' => ['2.2 TDCi 100', '2.2 TDCi 125', '2.2 TDCi 155', '2.4 TDCi 100', '2.4 TDCi 140'], 'gabarits' => ['L1H1', 'L2H2', 'L3H2', 'L3H3', 'L4H3']],
        'Transit Custom (2012-2017)' => ['motorisations' => ['2.0 TDCi 105', '2.0 TDCi 125', '2.0 TDCi 130', '2.0 TDCi 155', '2.0 TDCi 170'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Transit Custom (2017-2022)' => ['motorisations' => ['2.0 EcoBlue 105', '2.0 EcoBlue 130', '2.0 EcoBlue 170', '2.0 EcoBlue 185', 'Plug-in Hybrid 126', 'E-Transit Custom (75 kWh)'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Transit Custom (2023-présent)' => ['motorisations' => ['2.0 EcoBlue 110', '2.0 EcoBlue 136', '2.0 EcoBlue 170', 'E-Transit Custom (74 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        // Gabarit corrigé : "L4H2" n'existe pas — le Transit rallongé ("Jumbo"/L4) n'a jamais été
        // proposé qu'avec le toit haut H3, sur les 3 générations — voir src/VehiculeDimensions.php.
        'Transit (2014-2019)' => ['motorisations' => ['2.0 TDCi 105', '2.0 TDCi 130', '2.0 TDCi 170'], 'gabarits' => ['L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H3']],
        'Transit (2019-présent)' => ['motorisations' => ['2.0 EcoBlue 105', '2.0 EcoBlue 130', '2.0 EcoBlue 170', '2.0 EcoBlue 185', 'E-Transit (68 kWh)'], 'gabarits' => ['L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H3']],
    ],
    'Opel' => [
        'Combo (2018-présent)' => ['motorisations' => ['1.5 Turbo D 75', '1.5 Turbo D 100', '1.5 Turbo D 130', 'Combo-e (50 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Vivaro A (2001-2014)' => ['motorisations' => ['1.9 DTI 80', '1.9 DTI 100', '2.0 DTI 90', '2.5 DTI 135'], 'gabarits' => ['L1H1', 'L2H1']],
        'Vivaro B (2014-2019)' => ['motorisations' => ['1.6 CDTI 90', '1.6 CDTI 95', '1.6 CDTI 120', '1.6 CDTI 125', '1.6 Biturbo CDTI 145'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        'Vivaro C (2019-présent)' => ['motorisations' => ['1.5 Turbo D 100', '1.5 Turbo D 120', '2.0 Turbo D 122', '2.0 Turbo D 145', '2.0 Turbo D 180', 'Vivaro-e (50 kWh)', 'Vivaro-e (75 kWh)'], 'gabarits' => ['L1', 'L2']],
        'Movano A (1998-2010)' => ['motorisations' => ['2.2 DTI 90', '2.5 CDTI 100', '2.5 CDTI 120', '2.5 CDTI 146'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3']],
        // Scindé en deux générations aux dimensions hors tout différentes (plateformes distinctes) :
        // Movano B (Renault Master III) et Movano C (Renault Master IV, "Nouveau Movano", sans
        // gabarit L4 dans la gamme actuelle) — voir src/VehiculeDimensions.php.
        'Movano B (2010-2021)' => ['motorisations' => ['2.3 CDTI 110', '2.3 CDTI 135', '2.3 CDTI 145', '2.3 CDTI 163', '2.3 CDTI 170'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
        'Movano C (2021-présent)' => ['motorisations' => ['2.0 Blue dCi 110', '2.0 Blue dCi 130', '2.0 Blue dCi 150', '2.0 Blue dCi 170', 'Movano-e (70 kWh)'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L2H3', 'L3H2', 'L3H3']],
    ],
    'Nissan' => [
        'Kubistar (2003-2009)' => ['motorisations' => ['1.5 dCi 65', '1.5 dCi 80'], 'gabarits' => ['L1H1']],
        'NV200 (2009-présent)' => ['motorisations' => ['1.5 dCi 90', '1.5 dCi 110'], 'gabarits' => ['L1H1']],
        'e-NV200 (2014-présent)' => ['motorisations' => ['Électrique 109 (40 kWh)'], 'gabarits' => ['L1H1']],
        'Townstar (2022-présent)' => ['motorisations' => ['1.3 TCe 130', 'Blue dCi 95', 'Blue dCi 115', 'Électrique 122 (45 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Primastar (2001-2014)' => ['motorisations' => ['1.9 dCi 82', '1.9 dCi 101', '2.0 dCi 90', '2.5 dCi 135'], 'gabarits' => ['L1H1', 'L2H1']],
        'NV300 (2016-présent)' => ['motorisations' => ['1.6 dCi 95', '1.6 dCi 120', '1.6 dCi 145', '2.0 dCi 130', '2.0 dCi 150', '2.0 dCi 170'], 'gabarits' => ['L1H1', 'L2H1', 'L2H2']],
        // Gabarits corrigés : L1H2 et L2H3 n'existent pas (empattement court jamais proposé en toit
        // mi-haut, empattement moyen jamais proposé en toit haut) ; L3H2/L3H3 existent et
        // manquaient — voir src/VehiculeDimensions.php.
        'Interstar (2002-2010)' => ['motorisations' => ['2.2 dCi 90', '2.5 dCi 100', '2.5 dCi 120', '2.5 dCi 150'], 'gabarits' => ['L1H1', 'L2H2', 'L3H2', 'L3H3']],
        // Gabarit corrigé : L2H3 n'existe pas (gamme officielle = 7 volumes de chargement, pas de
        // toit surélevé sur l'empattement L2) — voir src/VehiculeDimensions.php.
        'NV400 (2010-présent)' => ['motorisations' => ['2.3 dCi 110', '2.3 dCi 135', '2.3 dCi 145', '2.3 dCi 150', '2.3 dCi 170'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
    ],
    'Toyota' => [
        'Proace City (2019-présent)' => ['motorisations' => ['1.5 D-4D 100', '1.5 D-4D 130', 'Proace City Electric (50 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Proace (2016-présent)' => ['motorisations' => ['1.6 D-4D 95', '1.6 D-4D 115', '2.0 D-4D 120', '2.0 D-4D 150', '2.0 D-4D 180', 'Proace Electric (50 kWh)', 'Proace Electric (75 kWh)'], 'gabarits' => ['L1H1', 'L2H1']],
        'Hiace (1995-présent)' => ['motorisations' => ['2.5 D-4D 95', '2.5 D-4D 102', '3.0 D-4D 136'], 'gabarits' => ['L1H1', 'L2H1']],
    ],
    'Iveco' => [
        'Daily (2000-2014)' => ['motorisations' => ['2.3 MultiJet 95', '2.3 MultiJet 106', '2.3 MultiJet 116', '3.0 MultiJet 146', '3.0 MultiJet 170'], 'gabarits' => ['L1H1', 'L1H2', 'L2H2', 'L3H2', 'L3H3']],
        // Gabarit corrigé : L1H2 n'existe pas (l'empattement le plus court n'est proposé qu'en
        // toit normal H1) — voir src/VehiculeDimensions.php.
        'Daily (2014-présent)' => ['motorisations' => ['2.3 MultiJet 106', '2.3 MultiJet 116', '2.3 MultiJet 136', '2.3 MultiJet 146', '3.0 MultiJet 156', '3.0 MultiJet 176', '3.0 MultiJet 210', 'eDaily (74/107 kWh)'], 'gabarits' => ['L1H1', 'L2H2', 'L2H3', 'L3H2', 'L3H3', 'L4H2', 'L4H3']],
    ],
];

/**
 * Carburants proposés dans le <select> : ceux du vocabulaire, dans la langue des données (Vocab::fuels), en y
 * ajoutant la valeur actuelle du véhicule si elle n'est reconnue sous aucun carburant (saisie libre d'avant).
 */
function vehicule_carburants_options(?string $carburantActuel): array
{
    $options = Vocab::fuels();
    if ($carburantActuel !== null && $carburantActuel !== '' && !str_starts_with((string)Vocab::key($carburantActuel), 'fuel_')) {
        $options[] = $carburantActuel;
    }
    return $options;
}

/**
 * Carburant à enregistrer : toute orthographe connue (« Essence », « Gasoline »…) est ramenée à celle de la
 * langue des données ; une valeur inconnue est conservée telle quelle.
 */
function vehicule_carburant_normaliser(?string $carburant): ?string
{
    $cle = Vocab::key($carburant);
    return $cle !== null && str_starts_with($cle, 'fuel_') ? Vocab::term($cle, Vocab::dataLang()) : $carburant;
}

/** Liste de marques pour le <select>, en y ajoutant la valeur actuelle si elle n'y figure pas déjà. */
function vehicule_marques_options(?string $marqueActuelle): array
{
    $options = MARQUES;
    if ($marqueActuelle !== null && $marqueActuelle !== '' && !in_array($marqueActuelle, $options, true)) {
        $options[] = $marqueActuelle;
        sort($options, SORT_STRING | SORT_FLAG_CASE);
    }
    return $options;
}

function vehicule_new_show(array $params): void
{
    $pdo = db();
    $aucunVehicule = (int)$pdo->query('SELECT COUNT(*) AS c FROM vehicules')->fetch()['c'] === 0;

    if ($aucunVehicule) {
        View::render('vehicule/onboarding', [
            'pageTitle' => __f('Bienvenue — %s', APP_NAME),
            'layout' => 'layout-onboarding',
            'action' => '/vehicule/nouveau',
            'demoDataExists' => demo_vehicule_exists($pdo),
            'demoDataCounts' => demo_vehicule_counts($pdo),
            'carburants' => vehicule_carburants_options(null),
            'marques' => vehicule_marques_options(null),
            'vehiculeCatalog' => VEHICULE_CATALOG,
            'vehiculeDimensions' => VEHICULE_DIMENSIONS,
        ]);
        return;
    }

    View::render('vehicule/index', [
        'pageTitle' => __('Ajouter un véhicule'),
        'vehicule' => [],
        'action' => '/vehicule/nouveau',
        'peutSupprimer' => false,
        'carburants' => vehicule_carburants_options(null),
        'marques' => vehicule_marques_options(null),
        'vehiculeCatalog' => VEHICULE_CATALOG,
        'vehiculeDimensions' => VEHICULE_DIMENSIONS,
    ]);
}

function vehicule_new_create(array $params): void
{
    Csrf::verifyOrFail();
    $id = vehicule_save_from_post(null);
    $_SESSION['vehicule_id'] = $id;
    Flash::success(__('Véhicule ajouté.'));
    redirect('/');
}

function vehicule_edit(array $params): void
{
    $vehicule = vehicule_find((int)$params['id']);
    if (!$vehicule) {
        redirect('/');
    }

    $totalVehicules = (int)db()->query('SELECT COUNT(*) AS c FROM vehicules')->fetch()['c'];

    // Ce que la suppression du véhicule emporte avec lui (fenêtre de confirmation) : le nombre d'éléments par rubrique.
    $contenuSuppression = [];
    foreach (['phases' => __('Phases'), 'tasks' => __('Tâches'), 'pieces' => __('Pièces'), 'livraisons' => __('Livraisons'),
              'galerie_photos' => __('Photos'), 'kilometrages' => __('Relevés kilométriques'), 'signets' => __('Signets')] as $table => $libelle) {
        $nb = (int)db()->query('SELECT COUNT(*) AS c FROM ' . $table . ' WHERE vehicule_id = ' . (int)$vehicule['id'])->fetch()['c'];
        if ($nb > 0) {
            $contenuSuppression[] = ['nb' => $nb, 'libelle' => $libelle];
        }
    }

    $kilometrages = kilometrage_avec_achat(kilometrage_liste((int)$vehicule['id']), $vehicule);

    View::render('vehicule/index', [
        'contenuSuppression' => $contenuSuppression,
        'pageTitle' => __f('Le profil de %s', $vehicule['nom_van'] ?: $vehicule['marque'] ?: __('ce véhicule')),
        'vehicule' => $vehicule,
        'action' => '/vehicule/' . $vehicule['id'],
        'peutSupprimer' => true,
        'estDernierVehicule' => $totalVehicules <= 1,
        'carburants' => vehicule_carburants_options($vehicule['carburant'] ?? null),
        'marques' => vehicule_marques_options($vehicule['marque'] ?? null),
        'vehiculeCatalog' => VEHICULE_CATALOG,
        'vehiculeDimensions' => VEHICULE_DIMENSIONS,
        'galeriePhotos' => vehicule_galerie_photos((int)$vehicule['id']),
        'kilometrages' => $kilometrages,
        'projectionKilometrage' => kilometrage_projection(
            !empty($vehicule['date_achat'])
                ? array_values(array_filter($kilometrages, fn($k) => $k['date_releve'] >= $vehicule['date_achat']))
                : $kilometrages
        ),
    ]);
}

/** Photos de la galerie du chantier (plus récentes d'abord), pour le sélecteur de photo du profil. */
function vehicule_galerie_photos(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT id, chemin, legende FROM galerie_photos WHERE vehicule_id = ? ORDER BY date_prise DESC, id DESC');
    $stmt->execute([$vehiculeId]);
    $photos = $stmt->fetchAll();
    foreach ($photos as &$p) {
        $p['miniature'] = galerie_thumb_chemin($p['chemin']);
    }
    return $photos;
}

function vehicule_update(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    if (!vehicule_find($id)) {
        redirect('/');
    }
    vehicule_save_from_post($id);
    Flash::success(__('Informations du véhicule enregistrées.'));
    redirect('/vehicule/' . $id . '/edit');
}

function vehicule_delete(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];

    vehicule_delete_files(db(), $id);
    db()->prepare('DELETE FROM vehicules WHERE id = ?')->execute([$id]);
    if (($_SESSION['vehicule_id'] ?? null) == $id) {
        unset($_SESSION['vehicule_id']);
    }
    Flash::success(__('Véhicule supprimé.'));
    redirect('/');
}

function vehicule_photo_remove(array $params): void
{
    Csrf::verifyOrFail();
    $id = (int)$params['id'];
    $vehicule = vehicule_find($id);
    if (!$vehicule) {
        redirect('/');
    }
    vehicule_photo_delete($vehicule['photo'] ?? null);
    db()->prepare('UPDATE vehicules SET photo = NULL WHERE id = ?')->execute([$id]);
    Flash::success(__('Photo supprimée.'));
    redirect('/vehicule/' . $id . '/edit');
}

function vehicule_activer(array $params): void
{
    $id = (int)$params['id'];
    if (vehicule_find($id)) {
        $_SESSION['vehicule_id'] = $id;
    }
    // ?vers= : page de destination après activation (liste fermée, pas de redirection ouverte).
    $vers = (string)($_GET['vers'] ?? '/');
    redirect(in_array($vers, ['/phases', '/taches', '/pieces', '/livraisons', '/galerie', '/signets'], true) ? $vers : '/');
}

function vehicule_find(int $id): array|false
{
    $stmt = db()->prepare('SELECT * FROM vehicules WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Rejette (message flash + redirection vers le formulaire) un VIN, une plaque
 * ou des dates de véhicule mal formés. $data contient les champs déjà normalisés
 * (VIN en majuscules, plaque reformatée en AA-123-AA) par vehicule_save_from_post().
 */
function vehicule_valider_champs(array $data, ?int $id): void
{
    $retour = $id ? "/vehicule/{$id}/edit" : '/vehicule/nouveau';

    if ($data['numero_chassis'] !== null && !preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $data['numero_chassis'])) {
        Flash::error(__('Le numéro de châssis (VIN) doit contenir exactement 17 caractères (lettres et chiffres, sans I, O ni Q).'));
        redirect($retour);
    }

    if ($data['plaque_immatriculation'] !== null && !preg_match('/^[A-Z]{2}-[0-9]{3}-[A-Z]{2}$/', $data['plaque_immatriculation'])) {
        Flash::error(__('La plaque d\'immatriculation doit être au format SIV (ex. AB-123-CD).'));
        redirect($retour);
    }

    $today = date('Y-m-d');
    $labels = [
        'date_premiere_immatriculation' => [
            __('La date de première mise en circulation n\'est pas une date valide.'),
            __('La date de première mise en circulation ne peut pas être dans le futur.'),
        ],
        'date_achat' => [
            __('La date d\'achat n\'est pas une date valide.'),
            __('La date d\'achat ne peut pas être dans le futur.'),
        ],
    ];
    foreach ($labels as $champ => [$messageInvalide, $messageFutur]) {
        $valeur = $data[$champ];
        if ($valeur === null) {
            continue;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $valeur);
        if (!$dt || $dt->format('Y-m-d') !== $valeur) {
            Flash::error($messageInvalide);
            redirect($retour);
        }
        if ($valeur > $today) {
            Flash::error($messageFutur);
            redirect($retour);
        }
    }

    if ($data['date_premiere_immatriculation'] !== null && $data['date_achat'] !== null
        && $data['date_achat'] < $data['date_premiere_immatriculation']) {
        Flash::error(__('La date d\'achat ne peut pas être antérieure à la première mise en circulation.'));
        redirect($retour);
    }
}

/**
 * Entier métrique (kg, km) à stocker à partir d'un champ saisi dans l'unité d'affichage (lb, mi en
 * impérial) : converti avec unit_parse() puis arrondi ; null si vide ou nul.
 */
function vehicule_post_metric_int(string $key, string $kind): ?int
{
    if (!Units::imperial()) {
        return post_int($key, 0) ?: null;
    }
    return (int)round(unit_parse($kind, post_float($key, 0.0))) ?: null;
}

function vehicule_save_from_post(?int $id): int
{
    $data = [
        'nom_van' => post_str('nom_van'),
        'marque' => post_str('marque'),
        'modele' => post_str('modele'),
        'motorisation' => post_str('motorisation'),
        'carburant' => vehicule_carburant_normaliser(post_str('carburant')),
        'gabarit' => post_str('gabarit'),
        'numero_chassis' => post_str('numero_chassis'),
        'plaque_immatriculation' => post_str('plaque_immatriculation'),
        'date_premiere_immatriculation' => post_str('date_premiere_immatriculation'),
        'date_achat' => post_str('date_achat'),
        'prix_achat' => post_float('prix_achat', 0) ?: null,
        'kilometrage_achat' => vehicule_post_metric_int('kilometrage_achat', 'distance'),
        'ptac_kg' => vehicule_post_metric_int('ptac_kg', 'mass'),
        'poids_vide_kg' => vehicule_post_metric_int('poids_vide_kg', 'mass'),
        'notes' => post_str('notes'),
        'homologation_active' => post_str('homologation_active') === '1' ? 1 : 0,
    ];

    if ($data['numero_chassis'] !== null) {
        $data['numero_chassis'] = strtoupper($data['numero_chassis']);
    }
    if ($data['plaque_immatriculation'] !== null) {
        $clean = strtoupper(preg_replace('/[\s-]/', '', $data['plaque_immatriculation']));
        $data['plaque_immatriculation'] = preg_match('/^[A-Z]{2}[0-9]{3}[A-Z]{2}$/', $clean)
            ? substr($clean, 0, 2) . '-' . substr($clean, 2, 3) . '-' . substr($clean, 5, 2)
            : $clean;
    }

    // Longueur/largeur/hauteur hors tout déduites de marque+modèle+gabarit (voir
    // VehiculeDimensions.php) plutôt que saisies : recalculées à chaque enregistrement pour rester
    // à jour si le gabarit change, null si la combinaison n'est pas encore documentée.
    $dimensions = vehicule_dimensions_lookup($data['marque'], $data['modele'], $data['gabarit']);
    $data['longueur_hors_tout_m'] = $dimensions['longueur_m'] ?? null;
    $data['largeur_hors_tout_m'] = $dimensions['largeur_m'] ?? null;
    $data['hauteur_hors_tout_m'] = $dimensions['hauteur_m'] ?? null;

    vehicule_valider_champs($data, $id);

    if ($id === null) {
        db()->prepare('INSERT INTO vehicules (nom_van, marque, modele, motorisation, carburant, gabarit,
                longueur_hors_tout_m, largeur_hors_tout_m, hauteur_hors_tout_m, numero_chassis,
                plaque_immatriculation, date_premiere_immatriculation, date_achat, prix_achat, kilometrage_achat,
                ptac_kg, poids_vide_kg, notes, homologation_active)
            VALUES (:nom_van, :marque, :modele, :motorisation, :carburant, :gabarit,
                :longueur_hors_tout_m, :largeur_hors_tout_m, :hauteur_hors_tout_m, :numero_chassis,
                :plaque_immatriculation, :date_premiere_immatriculation, :date_achat, :prix_achat, :kilometrage_achat,
                :ptac_kg, :poids_vide_kg, :notes, :homologation_active)')
            ->execute($data);
        $id = (int)db()->lastInsertId();
        $currentPhoto = null;
    } else {
        $currentPhoto = vehicule_find($id)['photo'] ?? null;
        $data['id'] = $id;
        db()->prepare('UPDATE vehicules SET nom_van = :nom_van, marque = :marque, modele = :modele,
                motorisation = :motorisation, carburant = :carburant, gabarit = :gabarit,
                longueur_hors_tout_m = :longueur_hors_tout_m, largeur_hors_tout_m = :largeur_hors_tout_m,
                hauteur_hors_tout_m = :hauteur_hors_tout_m,
                numero_chassis = :numero_chassis,
                plaque_immatriculation = :plaque_immatriculation,
                date_premiere_immatriculation = :date_premiere_immatriculation, date_achat = :date_achat,
                prix_achat = :prix_achat, kilometrage_achat = :kilometrage_achat,
                ptac_kg = :ptac_kg, poids_vide_kg = :poids_vide_kg, notes = :notes,
                homologation_active = :homologation_active
            WHERE id = :id')
            ->execute($data);
    }

    $photo = vehicule_photo_handle($id, $currentPhoto);
    if ($photo !== $currentPhoto) {
        db()->prepare('UPDATE vehicules SET photo = ? WHERE id = ?')->execute([$photo, $id]);
    }

    return $id;
}

/** Dossier local de stockage des photos de véhicules. */
function vehicule_photo_dir(): string
{
    return dirname(__DIR__, 2) . '/uploads/vehicules';
}

/** Supprime le fichier pointé par un chemin web (ex. /uploads/vehicules/xxx.jpg), si présent. */
function vehicule_photo_delete(?string $webPath): void
{
    if (!$webPath) {
        return;
    }
    $full = dirname(__DIR__, 2) . $webPath;
    if (is_file($full)) {
        unlink($full);
    }
}

/**
 * Traite l'upload de la photo du formulaire véhicule : suppression demandée,
 * remplacement par un nouveau fichier, ou aucun changement.
 * Retourne le nouveau chemin web (ou null), à comparer à l'ancien pour savoir
 * si une mise à jour de la base est nécessaire.
 */
function vehicule_photo_handle(int $vehiculeId, ?string $currentPhoto): ?string
{
    // Photo choisie dans la galerie du chantier (sans téléversement) : copiée pour que la suppression
    // ultérieure de l'une ne casse pas l'autre.
    $galerieId = (int)($_POST['photo_galerie'] ?? 0);
    if ($galerieId > 0 && (empty($_FILES['photo']['name']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
        $stmt = db()->prepare('SELECT chemin FROM galerie_photos WHERE id = ? AND vehicule_id = ?');
        $stmt->execute([$galerieId, $vehiculeId]);
        $chemin = $stmt->fetchColumn();
        $source = $chemin ? dirname(__DIR__, 2) . $chemin : '';
        if ($source !== '' && is_file($source)) {
            $dir = vehicule_photo_dir();
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            uploads_dir_protect($dir);
            $filename = 'vehicule-' . $vehiculeId . '-' . bin2hex(random_bytes(4)) . '.' . strtolower(pathinfo($source, PATHINFO_EXTENSION));
            if (copy($source, $dir . '/' . $filename)) {
                vehicule_photo_delete($currentPhoto);
                return '/uploads/vehicules/' . $filename;
            }
        }
        Flash::error(__('Impossible d\'enregistrer la photo.'));
        return $currentPhoto;
    }

    if (empty($_FILES['photo']['name']) || ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $currentPhoto;
    }

    if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        Flash::error(__('Le téléversement de la photo a échoué.'));
        return $currentPhoto;
    }

    if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
        Flash::error(__('L\'image dépasse la taille maximale de 5 Mo.'));
        return $currentPhoto;
    }

    // Détection par signature du fichier (getimagesize), pas par mime_content_type() :
    // l'extension fileinfo n'est pas toujours disponible (ex. build PHP par défaut sous Windows).
    $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $imageInfo = @getimagesize($_FILES['photo']['tmp_name']);
    if ($imageInfo === false || !isset($extensions[$imageInfo[2]])) {
        Flash::error(__('Format d\'image non supporté (JPEG, PNG ou WebP uniquement).'));
        return $currentPhoto;
    }

    $dir = vehicule_photo_dir();
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    uploads_dir_protect($dir);

    // Convertit en WebP (poids réduit, très grande qualité conservée), comme pour la galerie
    // (voir GalerieController::galerie_upload()) ; repli sur le fichier tel quel si GD est
    // indisponible ou si le décodage échoue.
    $img = extension_loaded('gd') ? image_load_oriented($_FILES['photo']['tmp_name'], $imageInfo[2]) : false;
    if ($img !== false) {
        $filename = 'vehicule-' . $vehiculeId . '-' . bin2hex(random_bytes(4)) . '.webp';
        $saved = image_save_webp($img, $dir . '/' . $filename, IMAGE_WEBP_QUALITY);
        imagedestroy($img);
        if (!$saved) {
            Flash::error(__('Impossible d\'enregistrer la photo.'));
            return $currentPhoto;
        }
    } else {
        $filename = 'vehicule-' . $vehiculeId . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$imageInfo[2]];
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dir . '/' . $filename)) {
            Flash::error(__('Impossible d\'enregistrer la photo.'));
            return $currentPhoto;
        }
    }

    vehicule_photo_delete($currentPhoto);

    return '/uploads/vehicules/' . $filename;
}

/** Endpoint JSON : suggestion pays/constructeur à partir du VIN saisi. */
function vehicule_decode_vin(array $params): void
{
    header('Content-Type: application/json');
    $result = vin_decode((string)($_GET['vin'] ?? ''));
    echo json_encode($result ?? new stdClass());
}

/* --------------------------------------------------------------------------------------------
 * Suivi du kilométrage : relevés date + valeur, affichés sur la fiche véhicule et utilisés par
 * le tableau de bord pour tracer l'évolution et projeter le kilométrage à un an (voir
 * kilometrage_projection() et dashboard_index()). Ajoutés/supprimés depuis la fiche d'un véhicule
 * précis (URL /vehicule/{id}/...), pas depuis le véhicule actuellement actif en session :
 * contrairement à find_owned() (phases, pièces…), on vérifie donc juste que la ligne existe, pas
 * qu'elle appartient au véhicule courant.
 * ------------------------------------------------------------------------------------------ */

function kilometrage_find(int $id): array|false
{
    $stmt = db()->prepare('SELECT * FROM kilometrages WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/** Relevés d'un véhicule, du plus ancien au plus récent (ordre attendu par Charts::mileageLine()). */
function kilometrage_liste(int $vehiculeId): array
{
    $stmt = db()->prepare('SELECT * FROM kilometrages WHERE vehicule_id = ? ORDER BY date_releve ASC, id ASC');
    $stmt->execute([$vehiculeId]);
    return $stmt->fetchAll();
}

/**
 * Relevés d'un véhicule complétés du kilométrage à l'achat (date_achat + kilometrage_achat de la
 * fiche véhicule), s'il est renseigné : ce point sert de départ à la courbe et à la projection
 * (voir dashboard_index()) même quand un seul relevé manuel a été saisi depuis, plutôt que d'exiger
 * deux relevés manuels avant de pouvoir tracer quoi que ce soit. Ignoré s'il coïncide avec un
 * relevé manuel déjà présent à la même date (pas de doublon). Réutilisée telle quelle pour la
 * liste des relevés de la fiche véhicule (voir vehicule_edit()) : le point synthétique y est
 * distingué des relevés manuels par 'id' => null (grisé, non modifiable dans la vue).
 * @param array<int, array{id?:int, date_releve:string, kilometrage:int|string, notes?:?string}> $kilometrages trié par date croissante
 * @return array<int, array{id?:int|null, date_releve:string, kilometrage:int|string, notes?:?string}> trié par date croissante
 */
function kilometrage_avec_achat(array $kilometrages, array $vehicule): array
{
    if (empty($vehicule['date_achat']) || $vehicule['kilometrage_achat'] === null) {
        return $kilometrages;
    }
    foreach ($kilometrages as $k) {
        if ($k['date_releve'] === $vehicule['date_achat']) {
            return $kilometrages;
        }
    }

    $kilometrages[] = [
        'id' => null,
        'date_releve' => $vehicule['date_achat'],
        'kilometrage' => (int)$vehicule['kilometrage_achat'],
        'notes' => _x('achat', 'note du relevé de kilométrage'),
    ];
    usort($kilometrages, fn($a, $b) => $a['date_releve'] <=> $b['date_releve']);
    return $kilometrages;
}

/** Champs d'un relevé saisi (date, kilométrage en km, notes) ; redirige vers $retour avec un message s'ils sont invalides. */
function kilometrage_lire_post(string $retour): array
{
    $dateReleve = post_str('date_releve');
    // Saisi dans l'unité d'affichage (mi en impérial) ; stocké en km.
    $kilometrage = Units::imperial() ? (int)round(unit_parse('distance', post_float('kilometrage', -1.0))) : post_int('kilometrage', -1);

    $dt = $dateReleve ? DateTime::createFromFormat('Y-m-d', $dateReleve) : false;
    if (!$dateReleve || !$dt || $dt->format('Y-m-d') !== $dateReleve) {
        Flash::error(__('La date du relevé n\'est pas une date valide.'));
        redirect($retour);
    }
    if ($dateReleve > date('Y-m-d')) {
        Flash::error(__('La date du relevé ne peut pas être dans le futur.'));
        redirect($retour);
    }
    if ($kilometrage < 0) {
        Flash::error(__('Le kilométrage doit être un nombre positif.'));
        redirect($retour);
    }

    return ['date_releve' => $dateReleve, 'kilometrage' => $kilometrage, 'notes' => post_str('notes')];
}

function kilometrage_create(array $params): void
{
    Csrf::verifyOrFail();
    $vehiculeId = (int)$params['id'];
    if (!vehicule_find($vehiculeId)) {
        redirect('/');
    }

    $retour = '/vehicule/' . $vehiculeId . '/edit#kilometrage';
    $champs = kilometrage_lire_post($retour);

    db()->prepare('INSERT INTO kilometrages (vehicule_id, date_releve, kilometrage, notes)
        VALUES (:vehicule_id, :date_releve, :kilometrage, :notes)')
        ->execute(['vehicule_id' => $vehiculeId] + $champs);
    Flash::success(__('Relevé ajouté.'));
    redirect($retour);
}

function kilometrage_update(array $params): void
{
    Csrf::verifyOrFail();
    $releve = kilometrage_find((int)$params['id']);
    if (!$releve) {
        redirect('/');
    }
    $retour = '/vehicule/' . $releve['vehicule_id'] . '/edit#kilometrage';
    $champs = kilometrage_lire_post($retour);
    db()->prepare('UPDATE kilometrages SET date_releve = :date_releve, kilometrage = :kilometrage, notes = :notes WHERE id = :id')
        ->execute($champs + ['id' => $releve['id']]);
    Flash::success(__('Relevé modifié.'));
    redirect($retour);
}

function kilometrage_delete(array $params): void
{
    Csrf::verifyOrFail();
    $releve = kilometrage_find((int)$params['id']);
    if ($releve) {
        db()->prepare('DELETE FROM kilometrages WHERE id = ?')->execute([$releve['id']]);
        Flash::success(__('Relevé supprimé.'));
    }
    redirect($releve ? '/vehicule/' . $releve['vehicule_id'] . '/edit#kilometrage' : '/');
}

/**
 * Projection du kilométrage à un an par régression linéaire (moindres carrés) sur les relevés
 * fournis. Retourne null s'il n'y a pas au moins deux points ou si la tendance n'est pas
 * croissante (rien de pertinent à projeter). $points doit être trié par date croissante ; à
 * l'appelant d'exclure au préalable les relevés antérieurs à la date d'achat (voir
 * dashboard_index()), qui reflètent l'historique du véhicule chez un précédent propriétaire
 * plutôt que l'usage actuel.
 *
 * @param array<int, array{date_releve:string, kilometrage:int|string}> $points
 * @return array{depart: array{date:string,km:int}, cible: array{date:string,km:int}, km_par_an:int}|null
 */
function kilometrage_projection(array $points): ?array
{
    $n = count($points);
    if ($n < 2) {
        return null;
    }

    $premiereDate = new DateTime($points[0]['date_releve']);
    $sommeX = 0.0;
    $sommeY = 0.0;
    $sommeXY = 0.0;
    $sommeXX = 0.0;
    foreach ($points as $p) {
        $x = (float)$premiereDate->diff(new DateTime($p['date_releve']))->days;
        $y = (float)$p['kilometrage'];
        $sommeX += $x;
        $sommeY += $y;
        $sommeXY += $x * $y;
        $sommeXX += $x * $x;
    }

    $denominateur = $n * $sommeXX - $sommeX * $sommeX;
    if ($denominateur <= 0.0) {
        return null; // Tous les relevés à la même date : pas de pente calculable.
    }
    $pente = ($n * $sommeXY - $sommeX * $sommeY) / $denominateur; // km/jour
    if ($pente <= 0) {
        return null; // Kilométrage non croissant sur la période : rien de pertinent à projeter.
    }

    $dernier = $points[$n - 1];
    $dateCible = (new DateTime($dernier['date_releve']))->modify('+1 year');

    return [
        'depart' => ['date' => $dernier['date_releve'], 'km' => (int)$dernier['kilometrage']],
        'cible' => ['date' => $dateCible->format('Y-m-d'), 'km' => (int)round($dernier['kilometrage'] + $pente * 365)],
        'km_par_an' => (int)round($pente * 365),
    ];
}
