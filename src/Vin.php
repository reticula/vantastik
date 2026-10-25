<?php

/**
 * Décodage local (sans API externe) du numéro de châssis (VIN / WMI, ISO 3780).
 * Donne uniquement une indication de pays + constructeur à partir des 3
 * premiers caractères — pas de données personnelles, pas de service tiers.
 * Couverture volontairement centrée sur les marques courantes en van life.
 */

const VIN_WMI_TABLE = [
    // Allemagne
    'WV1' => 'Volkswagen (véhicules utilitaires)',
    'WV2' => 'Volkswagen (véhicules utilitaires)',
    'WVG' => 'Volkswagen',
    'WVW' => 'Volkswagen',
    'WDB' => 'Mercedes-Benz',
    'WDF' => 'Mercedes-Benz (véhicules utilitaires)',
    'WDD' => 'Mercedes-Benz',
    'W0L' => 'Opel',
    'WF0' => 'Ford (Allemagne)',
    // France
    'VF1' => 'Renault',
    'VF6' => 'Renault (véhicules utilitaires)',
    'VF3' => 'Peugeot',
    'VF7' => 'Citroën',
    // Italie
    'ZFA' => 'Fiat',
    'ZCF' => 'Iveco',
    'ZFF' => 'Ferrari',
    // Espagne
    'VSS' => 'SEAT',
    // Royaume-Uni
    'SAJ' => 'Jaguar',
    'SAL' => 'Land Rover',
    // Suède
    'YV1' => 'Volvo',
    'YS3' => 'Saab',
    // Japon
    'JN1' => 'Nissan',
    'JN6' => 'Nissan (véhicules utilitaires)',
    'JT2' => 'Toyota',
    'JT3' => 'Toyota',
    'JTM' => 'Toyota',
    'JHM' => 'Honda',
    // Corée du Sud
    'KMH' => 'Hyundai',
    'KNA' => 'Kia',
];

const VIN_COUNTRY_PREFIXES = [
    'W' => 'Allemagne',
    'V' => 'France',
    'Z' => 'Italie',
    'S' => 'Royaume-Uni',
    'Y' => 'Suède / Finlande',
    'J' => 'Japon',
    'K' => 'Corée du Sud',
    'T' => 'Suisse / Tchéquie',
];

/**
 * @return array{pays: string, constructeur: ?string}|null
 */
function vin_decode(string $vin): ?array
{
    $vin = strtoupper(trim($vin));
    if (strlen($vin) < 3) {
        return null;
    }

    $wmi = substr($vin, 0, 3);
    $pays = VIN_COUNTRY_PREFIXES[$vin[0]] ?? null;

    if (!$pays) {
        return null;
    }

    return [
        // Valeurs affichées : déclarées dans src/i18n-declare/vehicule.php.
        'pays' => __($pays),
        'constructeur' => isset(VIN_WMI_TABLE[$wmi]) ? __(VIN_WMI_TABLE[$wmi]) : null,
    ];
}
