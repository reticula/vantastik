<?php

/**
 * Petits graphiques SVG générés côté serveur (pas de dépendance JS externe).
 */
final class Charts
{
    /**
     * @param array<int, array{label:string, value:float, color:string}> $segments
     */
    public static function donut(array $segments, int $size = 200, ?string $centerValue = null, string $centerLabel = 'au total'): string
    {
        $total = array_sum(array_column($segments, 'value'));
        $r = $size / 2 - 18;
        $cx = $size / 2;
        $cy = $size / 2;
        $circumference = 2 * M_PI * $r;

        $svg = sprintf('<svg class="chart-svg" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" role="img">', $size, $size + 10);
        $svg .= sprintf(
            '<circle cx="%d" cy="%d" r="%d" fill="none" stroke="#e2e8f0" stroke-width="22" />',
            $cx,
            $cy,
            $r
        );

        if ($total <= 0) {
            $svg .= sprintf(
                '<text x="%d" y="%d" text-anchor="middle" font-size="13" class="chart-text-muted">Aucune donnée</text>',
                $cx,
                $cy
            );
            return $svg . '</svg>';
        }

        $offset = 0.0;
        foreach ($segments as $seg) {
            if ($seg['value'] <= 0) {
                continue;
            }
            $fraction = $seg['value'] / $total;
            $dash = $fraction * $circumference;
            $svg .= sprintf(
                '<circle cx="%d" cy="%d" r="%d" fill="none" stroke="%s" stroke-width="22" ' .
                'stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" transform="rotate(-90 %d %d)" class="donut-slice" data-tooltip="%s" />',
                $cx,
                $cy,
                $r,
                h($seg['color']),
                $dash,
                $circumference - $dash,
                -$offset,
                $cx,
                $cy,
                h($seg['tooltip'] ?? ($seg['label'] . ' : ' . round($fraction * 100, 1) . ' %'))
            );
            $offset += $dash;
        }

        $svg .= sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="' . ($centerValue !== null ? 16 : 22) . '" font-weight="700" class="chart-text">%s</text>',
            $cx,
            $cy - 2,
            $centerValue ?? (string)(int)$total
        );
        $svg .= sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="11" class="chart-text-muted">%s</text>',
            $cx,
            $cy + 16,
            h($centerLabel)
        );

        return $svg . '</svg>';
    }

    /**
     * Jauge d'avancement façon compteur de combiné d'instruments (type Volkswagen T6) : cadran noir
     * à bague chromée, balayage de 270° gradué de 0 à 100 avec chiffres, aiguille rouge lumineuse
     * qui sort d'un moyeu central affichant le pourcentage. Un liseré coloré (dégradé rouge →
     * orange → vert, vert uni avec halo à 100 %) s'allume le long du cadran jusqu'à la valeur.
     * Arc et aiguille s'animent au chargement (voir .progress-gauge dans style.css — angle et
     * remplissage pilotés par la variable CSS --pct).
     */
    public static function progressGauge(int $pct, string $label): string
    {
        $pct = max(0, min(100, $pct));
        // Valeur 0..100 -> point du cadran : 0 en bas à gauche (225°), 100 en bas à droite (-45°).
        $pt = static function (float $r, float $v): array {
            $a = deg2rad(225 - 2.7 * $v);
            return [100 + $r * cos($a), 100 - $r * sin($a)];
        };
        [$x0, $y0] = $pt(88, 0);
        [$x1, $y1] = $pt(88, 100);
        $arc = sprintf('M%.2f %.2f A88 88 0 1 1 %.2f %.2f', $x0, $y0, $x1, $y1);

        $svg = sprintf(
            '<svg class="progress-gauge%s" viewBox="0 0 200 200" role="img" aria-label="%s" style="--pct:%d">',
            $pct >= 100 ? ' is-full' : '',
            h($label),
            $pct
        );
        $svg .= '<defs>' .
            sprintf('<linearGradient id="progress-gauge-grad" gradientUnits="userSpaceOnUse" x1="%.1f" y1="0" x2="%.1f" y2="0">', $x0, $x1) .
            '<stop offset="0" style="stop-color:var(--danger)" />' .
            '<stop offset="0.5" style="stop-color:var(--warning)" />' .
            '<stop offset="1" style="stop-color:var(--success)" />' .
            '</linearGradient>' .
            '<radialGradient id="progress-gauge-face" cx="50%" cy="45%" r="60%">' .
            '<stop offset="0" stop-color="#2b2d32" /><stop offset="1" stop-color="#08090a" />' .
            '</radialGradient></defs>';
        $svg .= '<circle class="progress-gauge-bezel" cx="100" cy="100" r="97" fill="url(#progress-gauge-face)" />';
        $svg .= '<circle class="progress-gauge-ring" cx="100" cy="100" r="92.5" />';
        $svg .= sprintf('<path class="progress-gauge-track" d="%s" pathLength="100" />', $arc);
        if ($pct > 0) {
            $svg .= sprintf('<path class="progress-gauge-arc" d="%s" pathLength="100" />', $arc);
        }
        // Graduations tous les 5 (longues et numérotées tous les 10).
        for ($v = 0; $v <= 100; $v += 5) {
            $major = $v % 10 === 0;
            [$ax, $ay] = $pt(80, $v);
            [$bx, $by] = $pt($major ? 71 : 75.5, $v);
            $svg .= sprintf(
                '<line class="progress-gauge-tick%s" x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" />',
                $major ? ' is-major' : '',
                $ax, $ay, $bx, $by
            );
            if ($major) {
                [$tx, $ty] = $pt(60, $v);
                $svg .= sprintf('<text class="progress-gauge-num" x="%.1f" y="%.1f">%d</text>', $tx, $ty, $v);
            }
        }
        $svg .= '<text class="progress-gauge-unit" x="100" y="172">AVANCEMENT</text>';
        // Aiguille : dessinée vers la gauche (axe -x), puis tournée par CSS depuis la position 0.
        $svg .= '<g class="progress-gauge-needle"><polygon points="112,97.4 16,99.4 16,100.6 112,102.6" /></g>';
        $svg .= '<circle class="progress-gauge-hub" cx="100" cy="100" r="27" />';
        $svg .= '<circle class="progress-gauge-hub-ring" cx="100" cy="100" r="23" />';
        $svg .= sprintf(
            '<text class="progress-gauge-value" x="100" y="101"><tspan data-count-up="%1$d">%1$d</tspan><tspan class="progress-gauge-pct" dx="1.5">%%</tspan></text>',
            $pct
        );

        return $svg . '</svg>';
    }

    /**
     * Graphique en barres horizontales, une paire prévu/réel par ligne.
     * @param array<int, array{label:string, prevu:float, reel:float}> $rows
     */
    public static function barsComparison(array $rows, int $width = 480): string
    {
        if (empty($rows)) {
            return sprintf(
                '<svg class="chart-svg" viewBox="0 0 %d 60" xmlns="http://www.w3.org/2000/svg" role="img">' .
                '<text x="0" y="30" font-size="13" class="chart-text-muted">Aucune donnée</text></svg>',
                $width
            );
        }

        $rowHeight = 34;
        $labelWidth = 130;
        $chartWidth = $width - $labelWidth - 60;
        $height = count($rows) * $rowHeight + 10;
        $maxValue = max(1.0, ...array_map(fn($r) => max($r['prevu'], $r['reel']), $rows));

        $svg = sprintf('<svg class="chart-svg" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" role="img">', $width, $height);

        foreach ($rows as $i => $row) {
            $y = $i * $rowHeight + 8;
            $wPrevu = ($row['prevu'] / $maxValue) * $chartWidth;
            $wReel = ($row['reel'] / $maxValue) * $chartWidth;
            $overBudget = $row['reel'] > $row['prevu'];

            $svg .= sprintf(
                '<text x="0" y="%d" font-size="12" class="chart-text">%s</text>',
                $y + 20,
                h(mb_strimwidth($row['label'], 0, 18, '…'))
            );
            $svg .= sprintf(
                '<rect x="%d" y="%d" width="%.1f" height="10" rx="3" fill="#cbd5e1" />',
                $labelWidth,
                $y + 3,
                max(2, $wPrevu)
            );
            $svg .= sprintf(
                '<rect x="%d" y="%d" width="%.1f" height="10" rx="3" fill="%s" />',
                $labelWidth,
                $y + 16,
                max(2, $wReel),
                $overBudget ? '#dc2626' : '#2563eb'
            );
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Courbe d'évolution du kilométrage, avec segment en pointillés pour la projection à un an
     * (voir kilometrage_projection() dans VehiculeController.php). $historique doit être trié
     * par date croissante et contenir au moins deux relevés pour qu'une ligne soit tracée. La
     * période antérieure à $dateAchat (si renseignée), exclue de la projection, est grisée avec
     * une limite en pointillés pour la distinguer du reste de la courbe.
     * @param array<int, array{date_releve:string, kilometrage:int|string}> $historique
     * @param array{depart: array{date:string,km:int}, cible: array{date:string,km:int}}|null $projection
     */
    public static function mileageLine(
        array $historique,
        ?array $projection,
        ?string $dateAchat = null,
        int $width = 640,
        int $height = 210
    ): string {
        if (count($historique) < 2) {
            return sprintf(
                '<svg class="chart-svg" viewBox="0 0 %d 60" xmlns="http://www.w3.org/2000/svg" role="img">' .
                '<text x="0" y="30" font-size="11" class="chart-text-muted">Ajoutez au moins deux relevés pour visualiser l\'évolution du kilométrage.</text></svg>',
                $width
            );
        }

        $padLeft = 6;
        $padRight = 6;
        $padTop = 16;
        $padBottom = 16;
        $plotWidth = $width - $padLeft - $padRight;
        $plotHeight = $height - $padTop - $padBottom;

        $dateDebut = new DateTime($historique[0]['date_releve']);
        $dateFin = $projection
            ? new DateTime($projection['cible']['date'])
            : new DateTime($historique[count($historique) - 1]['date_releve']);
        $totalJours = max(1, $dateDebut->diff($dateFin)->days);

        $kmValeurs = array_map('floatval', array_column($historique, 'kilometrage'));
        if ($projection) {
            $kmValeurs[] = (float)$projection['cible']['km'];
        }
        // Échelle bornée à l'amplitude réelle des valeurs (pas à zéro) : avec un kilométrage qui
        // se compte en dizaines de milliers, une échelle démarrant à 0 écraserait toute variation
        // visible dans la courbe. La marge au-dessus du maximum reste juste assez large pour la
        // légende du dernier point (voir plus bas) — trop large, elle laisse un grand vide en haut
        // du graphique avant que la courbe n'y arrive.
        $kmSpanBrut = max(1.0, max($kmValeurs) - min($kmValeurs));
        $kmMin = max(0.0, min($kmValeurs) - $kmSpanBrut * 0.12);
        $kmMax = max($kmValeurs) + $kmSpanBrut * 0.1;
        $kmSpan = max(1.0, $kmMax - $kmMin);

        $posX = fn (DateTime $d): float => $padLeft + ($dateDebut->diff($d)->days / $totalJours) * $plotWidth;
        $posY = fn (float $km): float => $padTop + $plotHeight - (($km - $kmMin) / $kmSpan) * $plotHeight;

        $svg = sprintf('<svg class="chart-svg" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" role="img">', $width, $height);

        // Repères horizontaux tous les 10 000 km, en arrière-plan.
        $premierRepere = (int)(ceil($kmMin / 10000) * 10000);
        for ($kmRepere = $premierRepere; $kmRepere <= $kmMax; $kmRepere += 10000) {
            $svg .= sprintf(
                '<line x1="%d" y1="%.1f" x2="%d" y2="%.1f" stroke="#e2e8f0" stroke-width=".5" />',
                $padLeft,
                $posY((float)$kmRepere),
                $width - $padRight,
                $posY((float)$kmRepere)
            );
        }

        // Repères verticaux : un trait pointillé par mois (jusqu'à un historique raisonnable,
        // au-delà ce serait juste du bruit visuel), un trait plein par année.
        $diffMois = $dateDebut->diff($dateFin);
        $nbMois = $diffMois->y * 12 + $diffMois->m;
        $afficherMois = $nbMois <= 60;
        $curseur = (clone $dateDebut)->modify('first day of this month');
        if ($curseur < $dateDebut) {
            $curseur->modify('first day of next month');
        }
        while ($curseur <= $dateFin) {
            $estDebutAnnee = $curseur->format('n') === '1';
            if ($estDebutAnnee || $afficherMois) {
                $x = $posX($curseur);
                $svg .= sprintf(
                    '<line x1="%.1f" y1="%d" x2="%.1f" y2="%d" stroke="#e2e8f0" stroke-width=".5"%s />',
                    $x,
                    $padTop,
                    $x,
                    $padTop + $plotHeight,
                    $estDebutAnnee ? '' : ' stroke-dasharray="2 3"'
                );
            }
            $curseur->modify('first day of next month');
        }

        // Période antérieure à l'achat (précédent propriétaire, exclue de la projection) :
        // bande grisée + limite en pointillés.
        if ($dateAchat !== null) {
            $dtAchat = new DateTime($dateAchat);
            if ($dtAchat > $dateDebut && $dtAchat <= $dateFin) {
                $xAchat = $posX($dtAchat);
                $svg .= sprintf(
                    '<rect x="%.1f" y="%d" width="%.1f" height="%d" fill="#2563eb" opacity=".06" />',
                    $padLeft,
                    $padTop,
                    $xAchat - $padLeft,
                    $plotHeight
                );
                $svg .= sprintf(
                    '<line x1="%.1f" y1="%d" x2="%.1f" y2="%d" stroke="#93c5fd" stroke-width="1" stroke-dasharray="2 3" />',
                    $xAchat,
                    $padTop,
                    $xAchat,
                    $padTop + $plotHeight
                );
                $svg .= sprintf(
                    '<text x="%.1f" y="%d" font-size="6" text-anchor="middle" fill="#60a5fa">achat</text>',
                    $xAchat,
                    $height - 3
                );
            }
        }

        // Courbe lissée (spline de Catmull-Rom, voir smoothPath()) reliant les relevés existants.
        $pointsHistorique = array_map(
            fn ($p) => [$posX(new DateTime($p['date_releve'])), $posY((float)$p['kilometrage'])],
            $historique
        );
        $svg .= sprintf(
            '<path d="%s" fill="none" stroke="#2563eb" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />',
            self::smoothPath($pointsHistorique)
        );

        // Points cliquables (voir .chart-point dans assets/app.js) : la valeur ne s'affiche en
        // permanence que pour le relevé à l'achat, le dernier enregistré et la projection
        // (ci-dessous) — les autres restent consultables via l'infobulle au clic.
        $dernierIndex = count($historique) - 1;
        foreach ($pointsHistorique as $i => [$x, $y]) {
            $kmFormate = number_format((float)$historique[$i]['kilometrage'], 0, ',', ' ');
            $svg .= sprintf(
                '<circle cx="%.1f" cy="%.1f" r="2.5" fill="#fff" stroke="#2563eb" stroke-width="1.5" class="chart-point"' .
                ' data-date="%s" data-km="%s km" tabindex="0" />' .
                '<circle cx="%.1f" cy="%.1f" r="9" fill="transparent" class="chart-point" data-date="%s" data-km="%s km" />',
                $x,
                $y,
                h(french_date($historique[$i]['date_releve'])),
                $kmFormate,
                $x,
                $y,
                h(french_date($historique[$i]['date_releve'])),
                $kmFormate
            );

            $estAchat = $dateAchat !== null && $historique[$i]['date_releve'] === $dateAchat;
            if ($estAchat || $i === $dernierIndex) {
                $ancre = $i === 0 ? 'start' : ($i === $dernierIndex ? 'end' : 'middle');
                $svg .= sprintf(
                    '<text x="%.1f" y="%.1f" font-size="5" text-anchor="%s" font-weight="700" class="chart-text">%s km</text>',
                    $x,
                    max((float)($padTop - 4), $y - 9),
                    $ancre,
                    $kmFormate
                );
            }
        }

        // Segment de projection, en pointillés, du dernier relevé pris en compte jusqu'au
        // kilométrage cible à un an.
        if ($projection) {
            $xDepart = $posX(new DateTime($projection['depart']['date']));
            $yDepart = $posY((float)$projection['depart']['km']);
            $xCible = $posX(new DateTime($projection['cible']['date']));
            $yCible = $posY((float)$projection['cible']['km']);
            $svg .= sprintf(
                '<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-dasharray="6 5" opacity=".6" />',
                $xDepart,
                $yDepart,
                $xCible,
                $yCible
            );
            $kmCibleFormate = number_format($projection['cible']['km'], 0, ',', ' ');
            $svg .= sprintf(
                '<circle cx="%.1f" cy="%.1f" r="2.5" fill="#fff" stroke="#2563eb" stroke-width="1.5" stroke-dasharray="2 2" class="chart-point"' .
                ' data-date="%s" data-km="%s km" data-note="(projection)" tabindex="0" />' .
                '<circle cx="%.1f" cy="%.1f" r="9" fill="transparent" class="chart-point" data-date="%s" data-km="%s km" data-note="(projection)" />',
                $xCible,
                $yCible,
                h(french_date($projection['cible']['date'])),
                $kmCibleFormate,
                $xCible,
                $yCible,
                h(french_date($projection['cible']['date'])),
                $kmCibleFormate
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" font-size="5" text-anchor="end" font-weight="700" class="chart-text">%s km</text>',
                min((float)($width - $padRight), $xCible),
                max((float)($padTop - 4), $yCible - 9),
                $kmCibleFormate
            );
        }

        // Repère "aujourd'hui" (si dans le domaine affiché).
        $aujourdhui = new DateTime('today');
        if ($aujourdhui >= $dateDebut && $aujourdhui <= $dateFin) {
            $xAujourdhui = $posX($aujourdhui);
            $svg .= sprintf(
                '<line x1="%.1f" y1="%d" x2="%.1f" y2="%d" stroke="#94a3b8" stroke-width="1" stroke-dasharray="2 3" />',
                $xAujourdhui,
                $padTop,
                $xAujourdhui,
                $padTop + $plotHeight
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%d" font-size="6" text-anchor="middle" fill="#94a3b8">aujourd\'hui</text>',
                $xAujourdhui,
                $height - 3
            );
        }

        // Repères d'années sous l'axe (uniquement l'année, une fois par an) — la première,
        // éventuellement incomplète, est ancrée au début réel du domaine plutôt qu'au 1er
        // janvier ; ancrage adapté aux deux repères d'extrémité pour ne pas déborder du cadre.
        $anneesListe = range((int)$dateDebut->format('Y'), (int)$dateFin->format('Y'));
        $nbAnnees = count($anneesListe);
        foreach ($anneesListe as $i => $annee) {
            $dateRepere = max($dateDebut, new DateTime($annee . '-01-01'));
            $x = $posX($dateRepere);
            $ancre = $i === 0 ? 'start' : ($i === $nbAnnees - 1 ? 'end' : 'middle');
            $svg .= sprintf(
                '<text x="%.1f" y="%d" font-size="6" text-anchor="%s" class="chart-text-muted">%d</text>',
                $x,
                $height - 3,
                $ancre,
                $annee
            );
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Chemin SVG lissé (interpolation cubique monotone de Fritsch-Carlson, convertie en courbes
     * de Bézier) passant par tous les points fournis — utilisé par mileageLine() pour une courbe
     * arrondie plutôt qu'une ligne brisée. Contrairement à un Catmull-Rom classique (tangente
     * calculée sur les points voisins, sans egard à la pente locale), la méthode de Fritsch-Carlson
     * ramène la tangente à zéro à chaque extremum local et la limite sinon pour ne jamais dépasser
     * les valeurs des deux points du segment : avec des relevés très inégalement espacés (ex. deux
     * relevés proches suivis d'un long trou), un Catmull-Rom classique fait "boucler" ou "bosseler"
     * la courbe au-delà des points ; ici, chaque segment reste borné entre ses deux points. Suppose
     * les points triés par abscisse strictement croissante (relevés triés par date).
     * @param array<int, array{0:float,1:float}> $points
     */
    private static function smoothPath(array $points): string
    {
        $n = count($points);
        if ($n < 2) {
            return '';
        }
        $d = sprintf('M%.1f,%.1f', $points[0][0], $points[0][1]);
        if ($n === 2) {
            return $d . sprintf(' L%.1f,%.1f', $points[1][0], $points[1][1]);
        }

        // Pentes de chaque segment (sécante) et tangente initiale à chaque point : moyenne des
        // deux sécantes voisines, ou la sécante elle-même aux extrémités.
        $pentes = [];
        for ($i = 0; $i < $n - 1; $i++) {
            $dx = max(1e-6, $points[$i + 1][0] - $points[$i][0]);
            $pentes[] = ($points[$i + 1][1] - $points[$i][1]) / $dx;
        }
        $tangentes = [$pentes[0]];
        for ($i = 1; $i < $n - 1; $i++) {
            // Sécantes de signe opposé : $i est un minimum/maximum local, la tangente doit être
            // nulle pour que la courbe s'y aplatisse plutôt que de le dépasser.
            $tangentes[] = $pentes[$i - 1] * $pentes[$i] <= 0 ? 0.0 : ($pentes[$i - 1] + $pentes[$i]) / 2;
        }
        $tangentes[] = $pentes[$n - 2];

        // Limitation de Fritsch-Carlson : ramène chaque tangente à au plus 3x la sécante du
        // segment, seule garantie que la courbe ne dépasse pas les points aux deux bouts du segment.
        for ($i = 0; $i < $n - 1; $i++) {
            if ($pentes[$i] === 0.0) {
                $tangentes[$i] = 0.0;
                $tangentes[$i + 1] = 0.0;
                continue;
            }
            $alpha = $tangentes[$i] / $pentes[$i];
            $beta = $tangentes[$i + 1] / $pentes[$i];
            $normeCarree = $alpha ** 2 + $beta ** 2;
            if ($normeCarree > 9) {
                $tau = 3 / sqrt($normeCarree);
                $tangentes[$i] = $tau * $alpha * $pentes[$i];
                $tangentes[$i + 1] = $tau * $beta * $pentes[$i];
            }
        }

        for ($i = 0; $i < $n - 1; $i++) {
            $p1 = $points[$i];
            $p2 = $points[$i + 1];
            $dx = ($p2[0] - $p1[0]) / 3;
            $cp1x = $p1[0] + $dx;
            $cp1y = $p1[1] + $tangentes[$i] * $dx;
            $cp2x = $p2[0] - $dx;
            $cp2y = $p2[1] - $tangentes[$i + 1] * $dx;
            $d .= sprintf(' C%.1f,%.1f %.1f,%.1f %.1f,%.1f', $cp1x, $cp1y, $cp2x, $cp2y, $p2[0], $p2[1]);
        }
        return $d;
    }

    /**
     * Schéma du van avec le poids réparti affiché sur chaque zone (mêmes coordonnées
     * que van_schema_picker(), pour rester visuellement identique au sélecteur du formulaire),
     * complété par les totaux par rangée (avant/arrière) et par colonne (gauche/centre/droite).
     * $zoneLinks (optionnel) rend chaque zone cliquable — voir zone_filter_href() dans helpers.php,
     * utilisé par la page Répartition des masses pour filtrer la liste par zone ; $selectedZoneIds
     * grossit le contour des zones actuellement filtrées. Sans lien (usage dashboard), le schéma
     * reste un simple affichage, comme avant.
     * @param array<string,float> $repartitionZones poids en kg indexé par id de zone (ex. 'G1')
     * @param array<int,string> $selectedZoneIds ids de zone actuellement filtrées, à mettre en évidence
     * @param array<string,string> $zoneLinks URL de bascule du filtre, indexée par id de zone
     * @param bool $pivote true pour le tableau de bord : van pivoté de 90° antihoraire (avant à
     *        gauche, côté gauche du véhicule en bas), comme van_schema_mini(). Seule la géométrie
     *        pivote — les textes restent horizontaux, d'où des coordonnées recalculées plutôt
     *        qu'un rotate() sur tout le groupe. false (page Répartition des masses) : portrait.
     */
    public static function vanSchemaWeights(array $repartitionZones, array $selectedZoneIds = [], array $zoneLinks = [], bool $pivote = false): string
    {
        $maxPoids = max(1.0, ...array_values($repartitionZones));
        $vanLargeur = 332;
        $vanLongueur = 620;
        $leftMargin = $pivote ? 112 : 100;
        $bottomMargin = 100;
        $width = ($pivote ? $vanLongueur : $vanLargeur) + $leftMargin;
        $height = ($pivote ? $vanLargeur : $vanLongueur) + $bottomMargin;

        $svg = sprintf(
            '<svg class="chart-svg van-schema-chart%s" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" role="img">',
            $pivote ? ' van-schema-chart-pivote' : '',
            $width,
            $height
        );

        $svg .= sprintf('<g transform="translate(%d,0)">', $leftMargin);
        $svg .= $pivote
            ? sprintf('<g transform="translate(0,%d) rotate(-90)">%s</g>', $vanLargeur, van_schema_shell())
            : van_schema_shell();

        foreach (ZONES_MASSE as $zone) {
            $poids = $repartitionZones[$zone['id']] ?? 0.0;
            $intensite = min(1, $poids / $maxPoids);
            $fill = $poids > 0
                ? sprintf('rgba(37, 99, 235, %.2f)', 0.15 + $intensite * 0.55)
                : '#f5f5f5';
            $selectionnee = in_array($zone['id'], $selectedZoneIds, true);
            $lien = $zoneLinks[$zone['id']] ?? null;

            if ($pivote) {
                [$rx, $ry, $rw, $rh] = [$zone['y'], $vanLargeur - $zone['x'] - $zone['w'], $zone['h'], $zone['w']];
            } else {
                [$rx, $ry, $rw, $rh] = [$zone['x'], $zone['y'], $zone['w'], $zone['h']];
            }

            $svg .= $lien !== null
                ? sprintf('<a href="%s" class="van-schema-zone-link%s" aria-label="Filtrer sur %s">', h($lien), $selectionnee ? ' is-selected' : '', h($zone['label']))
                : '<g>';
            $svg .= sprintf(
                '<rect x="%d" y="%d" width="%d" height="%d" rx="10" fill="%s" stroke="%s" stroke-width="%s" />',
                $rx,
                $ry,
                $rw,
                $rh,
                $fill,
                $selectionnee ? '#2563eb' : '#cbd5e1',
                $selectionnee ? '3' : '1'
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" font-weight="700" fill="#1e293b">%s</text>',
                $rx + $rw / 2,
                $ry + $rh / 2 + 8,
                $pivote ? 23 : 22,
                $poids > 0 ? number_format($poids, 1, ',', ' ') . ' kg' : '—'
            );
            if ($selectionnee) {
                // Pastille + coche au-dessus du poids : le contour bleu seul (voir stroke ci-dessus)
                // se distinguait trop peu du remplissage, lui aussi bleu, une fois la zone chargée.
                $cx = $rx + $rw / 2;
                $cy = $ry + ($pivote ? 20 : 24);
                $svg .= sprintf('<circle cx="%.1f" cy="%.1f" r="11" fill="#2563eb" />', $cx, $cy);
                $svg .= sprintf(
                    '<path d="M%.1f,%.1f L%.1f,%.1f L%.1f,%.1f" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />',
                    $cx - 5, $cy, $cx - 1.5, $cy + 3.5, $cx + 5.5, $cy - 4.5
                );
            }
            $svg .= $lien !== null ? '</a>' : '</g>';
        }
        $svg .= '</g>';

        $total = fn(array $ids) => array_sum(array_map(fn($id) => $repartitionZones[$id] ?? 0.0, $ids));
        $grandTotal = array_sum($repartitionZones);
        $percent = fn(float $value) => $grandTotal > 0 ? $value / $grandTotal * 100 : 0.0;

        // Tailles de texte et décalages verticaux (label / valeur / pourcentage) : agrandis une
        // fois pivoté, le schéma paysage étant réduit plus fortement dans sa carte.
        $t = $pivote
            ? ['label' => 17, 'valeur' => 21, 'pct' => 16, 'dy' => [-17, 6, 28], 'dyBas' => [24, 48, 70]]
            : ['label' => 14, 'valeur' => 16, 'pct' => 13, 'dy' => [-15, 5, 22], 'dyBas' => [20, 38, 54]];

        // Totaux le long de l'axe vertical du schéma, accolade verticale dans la marge de gauche —
        // texte horizontal empilé (label / valeur / pourcentage), même traitement que les totaux
        // le long de l'axe horizontal plus bas. Portrait : avant / arrière ; pivoté : droite /
        // centre / gauche (de haut en bas).
        $rowGroups = $pivote
            ? [
                ['label' => 'Droite', 'ids' => ['D1', 'D2', 'D3', 'D4'], 'yTop' => 23, 'yBottom' => 111],
                ['label' => 'Centre', 'ids' => ['C1', 'C2', 'C3', 'C4'], 'yTop' => 121, 'yBottom' => 209],
                ['label' => 'Gauche', 'ids' => ['G1', 'G2', 'G3', 'G4'], 'yTop' => 219, 'yBottom' => 307],
            ]
            : [
                ['label' => 'Avant', 'ids' => ['G1', 'C1', 'D1', 'G2', 'C2', 'D2'], 'yTop' => 92, 'yBottom' => 337],
                ['label' => 'Arrière', 'ids' => ['G3', 'C3', 'D3', 'G4', 'C4', 'D4'], 'yTop' => 346, 'yBottom' => 591],
            ];
        $bracketX = $leftMargin - 15;
        $tick = 8;
        $rowTextX = $bracketX - ($pivote ? 48 : 35);
        foreach ($rowGroups as $group) {
            $svg .= sprintf(
                '<path d="M%.1f,%.1f h%.1f M%.1f,%.1f v%.1f M%.1f,%.1f h%.1f" stroke="#94a3b8" stroke-width="2" fill="none" stroke-linecap="round" />',
                $bracketX, $group['yTop'], $tick,
                $bracketX, $group['yTop'], $group['yBottom'] - $group['yTop'],
                $bracketX, $group['yBottom'], $tick
            );
            $groupTotal = $total($group['ids']);
            $yMid = ($group['yTop'] + $group['yBottom']) / 2;
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" class="chart-text-muted">%s</text>',
                $rowTextX, $yMid + $t['dy'][0], $t['label'], h($group['label'])
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" font-weight="700" class="chart-text">%s</text>',
                $rowTextX, $yMid + $t['dy'][1], $t['valeur'], number_format($groupTotal, 1, ',', ' ') . ' kg'
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" class="chart-text-muted">(%s %%)</text>',
                $rowTextX, $yMid + $t['dy'][2], $t['pct'], number_format($percent($groupTotal), 0)
            );
        }

        // Totaux le long de l'axe horizontal, accolade horizontale sous le schéma. Portrait :
        // gauche / centre / droite ; pivoté : avant / arrière.
        $colGroups = $pivote
            ? [
                ['label' => 'Avant', 'ids' => ['G1', 'C1', 'D1', 'G2', 'C2', 'D2'], 'x' => 92, 'w' => 245],
                ['label' => 'Arrière', 'ids' => ['G3', 'C3', 'D3', 'G4', 'C4', 'D4'], 'x' => 346, 'w' => 245],
            ]
            : [
                ['label' => 'Gauche', 'ids' => ['G1', 'G2', 'G3', 'G4'], 'x' => 25, 'w' => 88],
                ['label' => 'Centre', 'ids' => ['C1', 'C2', 'C3', 'C4'], 'x' => 123, 'w' => 88],
                ['label' => 'Droite', 'ids' => ['D1', 'D2', 'D3', 'D4'], 'x' => 221, 'w' => 88],
            ];
        $yBase = ($pivote ? $vanLargeur : $vanLongueur) + 16;
        foreach ($colGroups as $group) {
            $x0 = $group['x'] + $leftMargin;
            $x1 = $x0 + $group['w'];
            $svg .= sprintf(
                '<path d="M%.1f,%.1f v-%.1f M%.1f,%.1f h%.1f M%.1f,%.1f v-%.1f" stroke="#94a3b8" stroke-width="2" fill="none" stroke-linecap="round" />',
                $x0, $yBase, $tick,
                $x0, $yBase, $group['w'],
                $x1, $yBase, $tick
            );
            $groupTotal = $total($group['ids']);
            $xMid = ($x0 + $x1) / 2;
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" class="chart-text-muted">%s</text>',
                $xMid, $yBase + $t['dyBas'][0], $t['label'], h($group['label'])
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" font-weight="700" class="chart-text">%s</text>',
                $xMid, $yBase + $t['dyBas'][1], $t['valeur'], number_format($groupTotal, 1, ',', ' ') . ' kg'
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" class="chart-text-muted">(%s %%)</text>',
                $xMid, $yBase + $t['dyBas'][2], $t['pct'], number_format($percent($groupTotal), 0)
            );
        }

        $svg .= '</svg>';
        return $svg;
    }

    private const MOIS_COURTS = [
        1 => 'Janv.', 2 => 'Févr.', 3 => 'Mars', 4 => 'Avr.', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juil.', 8 => 'Août', 9 => 'Sept.', 10 => 'Oct.', 11 => 'Nov.', 12 => 'Déc.',
    ];

    /** Éclaircit une couleur hex vers le blanc (0 = inchangée, 1 = blanc). */
    private static function tint(string $hex, float $amount): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            $hex = '64748b';
        }
        [$r, $g, $b] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        $mix = fn(int $c) => (int)round($c + (255 - $c) * $amount);
        return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
    }

    /**
     * Calcule le domaine de dates (arrondi aux bornes du mois), la largeur totale de la
     * frise, les cellules d'en-tête par mois et par jour, le fond des week-ends et le marqueur
     * "aujourd'hui", communs aux deux diagrammes de Gantt (tâches et phases).
     * @param DateTime[] $starts
     * @param DateTime[] $ends
     * @return array{domainStart: DateTime, timelineWidth: int, months: array, days: array, weekendMarkers: string, todayMarker: string}
     */
    private static function timelineMeta(array $starts, array $ends, int $dayWidth): array
    {
        $domainStart = (clone min($starts))->modify('first day of this month');
        $domainEnd = (clone max($ends))->modify('last day of this month');
        $timelineWidth = ((int)$domainStart->diff($domainEnd)->days + 1) * $dayWidth;

        $months = [];
        $cursor = clone $domainStart;
        while ($cursor <= $domainEnd) {
            $monthEnd = min((clone $cursor)->modify('last day of this month'), $domainEnd);
            $months[] = [
                'label' => self::MOIS_COURTS[(int)$cursor->format('n')] . ' ' . $cursor->format('Y'),
                'left' => $domainStart->diff($cursor)->days * $dayWidth,
                'width' => ($cursor->diff($monthEnd)->days + 1) * $dayWidth,
            ];
            $cursor = $cursor->modify('first day of next month');
        }

        // Cellules jour par jour (numéro du jour) + fond des week-ends (samedi/dimanche, format('N')
        // 6/7) dessiné en amont des barres — voir gantt()/ganttPhases(), où $weekendMarkers est
        // injecté dans chaque ligne au même titre que $todayMarker.
        $days = [];
        $weekendMarkers = '';
        $dayCursor = clone $domainStart;
        while ($dayCursor <= $domainEnd) {
            $left = $domainStart->diff($dayCursor)->days * $dayWidth;
            $isWeekend = in_array((int)$dayCursor->format('N'), [6, 7], true);
            $days[] = ['label' => $dayCursor->format('j'), 'left' => $left, 'isWeekend' => $isWeekend];
            if ($isWeekend) {
                $weekendMarkers .= sprintf('<div class="gantt-weekend" style="left:%dpx;width:%dpx"></div>', $left, $dayWidth);
            }
            $dayCursor = $dayCursor->modify('+1 day');
        }

        $today = new DateTime('today');
        $todayLeft = ($today >= $domainStart && $today <= $domainEnd)
            ? $domainStart->diff($today)->days * $dayWidth
            : null;
        $todayMarker = $todayLeft !== null ? sprintf('<div class="gantt-today" style="left:%dpx"></div>', $todayLeft) : '';

        return [
            'domainStart' => $domainStart,
            'timelineWidth' => $timelineWidth,
            'months' => $months,
            'days' => $days,
            'weekendMarkers' => $weekendMarkers,
            'todayMarker' => $todayMarker,
        ];
    }

    /**
     * Diagramme de Gantt (HTML/CSS, pas de SVG) : une ligne par phase (regroupement, fond teinté)
     * suivie de ses tâches, chaque barre positionnée selon date_debut/echeance et colorée par statut.
     * @param array<string, array<int, array<string,mixed>>> $groups tâches groupées par nom de phase (voir task_index())
     * @param array<string,string> $statutColors couleur hex par valeur de statut (listes_valeurs('statut_tache'))
     */
    public static function gantt(array $groups, array $statutColors): string
    {
        $dayWidth = 22;
        $dated = [];
        foreach ($groups as $phaseTasks) {
            foreach ($phaseTasks as $t) {
                if ($t['date_debut'] || $t['echeance']) {
                    $dated[] = $t;
                }
            }
        }
        if (!$dated) {
            return '<div class="empty-state">Aucune tâche avec une période renseignée : ajoutez une date de début ou une échéance à vos tâches pour afficher le diagramme de Gantt.</div>';
        }

        $starts = [];
        $ends = [];
        foreach ($dated as $t) {
            $starts[] = new DateTime($t['date_debut'] ?: $t['echeance']);
            $ends[] = new DateTime($t['echeance'] ?: $t['date_debut']);
        }
        ['domainStart' => $domainStart, 'timelineWidth' => $timelineWidth, 'months' => $months, 'days' => $days, 'weekendMarkers' => $weekendMarkers, 'todayMarker' => $todayMarker]
            = self::timelineMeta($starts, $ends, $dayWidth);

        ob_start();
        ?>
        <div class="gantt-chart" data-day-width="<?= $dayWidth ?>">
            <div class="table-scroll gantt-sticky-header">
                <div class="gantt-inner">
                    <div class="gantt-row gantt-header-row">
                        <div class="gantt-label-col">Tâche</div>
                        <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                            <?php foreach ($months as $m): ?>
                                <div class="gantt-month" style="left:<?= $m['left'] ?>px;width:<?= $m['width'] ?>px"><?= h($m['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="gantt-row gantt-days-row">
                        <div class="gantt-label-col"></div>
                        <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                            <?= $weekendMarkers ?>
                            <?php foreach ($days as $d): ?>
                                <div class="gantt-day<?= $d['isWeekend'] ? ' is-weekend' : '' ?>" style="left:<?= $d['left'] ?>px;width:<?= $dayWidth ?>px"><?= h($d['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-scroll gantt-body">
                <div class="gantt-inner">
                    <?php foreach ($groups as $phaseNom => $phaseTasks): ?>
                        <div class="gantt-row gantt-phase-row">
                            <div class="gantt-label-col"><?= h($phaseNom) ?></div>
                            <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px"><?= $weekendMarkers . $todayMarker ?></div>
                        </div>
                        <?php foreach ($phaseTasks as $t):
                            if (!$t['date_debut'] && !$t['echeance']) {
                                continue;
                            }
                            $s = new DateTime($t['date_debut'] ?: $t['echeance']);
                            $e = new DateTime($t['echeance'] ?: $t['date_debut']);
                            if ($e < $s) {
                                [$s, $e] = [$e, $s];
                            }
                            $left = $domainStart->diff($s)->days * $dayWidth;
                            $width = max($dayWidth - 2, ($s->diff($e)->days + 1) * $dayWidth - 2);
                            $couleur = $statutColors[$t['statut']] ?? '#64748b';
                            $pct = max(0, min(100, (int)$t['pct_termine']));
                        ?>
                            <div class="gantt-row gantt-task-row">
                                <div class="gantt-label-col gantt-label-clickable" data-open-popover="edit-task-<?= $t['id'] ?>" title="<?= h($t['titre']) ?> — modifier la tâche">
                                    <?= h($t['titre']) ?>
                                </div>
                                <div class="gantt-timeline gantt-timeline-clickable" style="width:<?= $timelineWidth ?>px" data-open-popover="edit-task-<?= $t['id'] ?>" title="<?= h($t['titre']) ?> — <?= h($t['statut']) ?> (<?= $pct ?> %) — cliquer pour modifier la tâche, glisser la barre pour ajuster la période">
                                    <?= $weekendMarkers . $todayMarker ?>
                                    <div class="gantt-bar" data-task-id="<?= $t['id'] ?>" data-date-debut="<?= h($s->format('Y-m-d')) ?>" data-echeance="<?= h($e->format('Y-m-d')) ?>" style="left:<?= $left ?>px;width:<?= $width ?>px;--bar-track:<?= self::tint($couleur, .78) ?>;--bar-border:<?= h($couleur) ?>">
                                        <div class="gantt-bar-handle gantt-bar-handle-start"></div>
                                        <div class="gantt-bar-fill" style="width:<?= $pct ?>%;background:<?= h($couleur) ?>"></div>
                                        <?php if (!empty($t['alerte_active'])): ?><span class="gantt-bar-alerte" title="Alerte activée"><?= icon('bell') ?></span><?php endif; ?>
                                        <div class="gantt-bar-handle gantt-bar-handle-end"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Diagramme de Gantt niveau phases (HTML/CSS) : une ligne par phase, barre positionnée selon
     * date_debut/date_fin et colorée par statut, remplissage = tâches terminées / total.
     * @param array<int, array<string,mixed>> $phases lignes de phases (id, nom, ordre, statut, date_debut, date_fin, nb_taches, nb_terminees)
     * @param array<string,string> $statutColors couleur hex par valeur de statut (listes_valeurs('statut_tache'))
     */
    public static function ganttPhases(array $phases, array $statutColors): string
    {
        $dayWidth = 22;
        $dated = array_values(array_filter($phases, fn($p) => $p['date_debut'] || $p['date_fin']));
        if (!$dated) {
            return '<div class="empty-state">Aucune phase avec une période renseignée : ajoutez une date de début ou de fin à vos phases pour afficher le diagramme de Gantt.</div>';
        }

        $starts = [];
        $ends = [];
        foreach ($dated as $p) {
            $starts[] = new DateTime($p['date_debut'] ?: $p['date_fin']);
            $ends[] = new DateTime($p['date_fin'] ?: $p['date_debut']);
        }
        ['domainStart' => $domainStart, 'timelineWidth' => $timelineWidth, 'months' => $months, 'days' => $days, 'weekendMarkers' => $weekendMarkers, 'todayMarker' => $todayMarker]
            = self::timelineMeta($starts, $ends, $dayWidth);

        ob_start();
        ?>
        <div class="gantt-chart" data-day-width="<?= $dayWidth ?>">
            <div class="table-scroll gantt-sticky-header">
                <div class="gantt-inner">
                    <div class="gantt-row gantt-header-row">
                        <div class="gantt-label-col">Phase</div>
                        <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                            <?php foreach ($months as $m): ?>
                                <div class="gantt-month" style="left:<?= $m['left'] ?>px;width:<?= $m['width'] ?>px"><?= h($m['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="gantt-row gantt-days-row">
                        <div class="gantt-label-col"></div>
                        <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                            <?= $weekendMarkers ?>
                            <?php foreach ($days as $d): ?>
                                <div class="gantt-day<?= $d['isWeekend'] ? ' is-weekend' : '' ?>" style="left:<?= $d['left'] ?>px;width:<?= $dayWidth ?>px"><?= h($d['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-scroll gantt-body">
                <div class="gantt-inner">
                    <?php foreach ($phases as $p):
                        if (!$p['date_debut'] && !$p['date_fin']) {
                            continue;
                        }
                        $s = new DateTime($p['date_debut'] ?: $p['date_fin']);
                        $e = new DateTime($p['date_fin'] ?: $p['date_debut']);
                        if ($e < $s) {
                            [$s, $e] = [$e, $s];
                        }
                        $left = $domainStart->diff($s)->days * $dayWidth;
                        $width = max($dayWidth - 2, ($s->diff($e)->days + 1) * $dayWidth - 2);
                        $couleur = $statutColors[$p['statut']] ?? '#64748b';
                        $total = (int)$p['nb_taches'];
                        $done = (int)$p['nb_terminees'];
                        $pct = $total > 0 ? (int)round($done / $total * 100) : 0;
                        // Dès qu'une tâche liée a une date, les dates de la phase sont calculées à
                        // partir d'elles (voir phase_recalculer_dates() dans PhaseController.php) :
                        // la barre n'est alors plus glissable (pas de data-phase-id, ignorée par le
                        // sélecteur de assets/app.js) ni redimensionnable (poignées omises).
                        $datesCalculees = !empty($p['dates_calculees']);
                    ?>
                        <div class="gantt-row gantt-task-row">
                            <div class="gantt-label-col gantt-label-clickable" data-open-popover="edit-phase-<?= $p['id'] ?>" title="<?= h($p['nom']) ?> — cliquer pour modifier la phase et voir ses tâches liées">
                                <?= h($p['nom']) ?>
                            </div>
                            <div class="gantt-timeline gantt-timeline-clickable" style="width:<?= $timelineWidth ?>px" data-open-popover="edit-phase-<?= $p['id'] ?>" title="<?= h($p['nom']) ?> — <?= h($p['statut']) ?> (<?= $pct ?> %) — <?= $datesCalculees ? 'dates calculées à partir des tâches liées, cliquer pour modifier la phase' : 'cliquer pour modifier la phase, glisser la barre pour ajuster la période' ?>">
                                <?= $weekendMarkers . $todayMarker ?>
                                <div class="gantt-bar<?= $datesCalculees ? ' gantt-bar-readonly' : '' ?>" <?= $datesCalculees ? '' : 'data-phase-id="' . $p['id'] . '"' ?> data-date-debut="<?= h($s->format('Y-m-d')) ?>" data-date-fin="<?= h($e->format('Y-m-d')) ?>" style="left:<?= $left ?>px;width:<?= $width ?>px;--bar-track:<?= self::tint($couleur, .78) ?>;--bar-border:<?= h($couleur) ?>">
                                    <?php if (!$datesCalculees): ?><div class="gantt-bar-handle gantt-bar-handle-start"></div><?php endif; ?>
                                    <div class="gantt-bar-fill" style="width:<?= $pct ?>%;background:<?= h($couleur) ?>"></div>
                                    <?php if (!$datesCalculees): ?><div class="gantt-bar-handle gantt-bar-handle-end"></div><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
