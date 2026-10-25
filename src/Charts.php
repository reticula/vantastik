<?php

/**
 * Petits graphiques SVG générés côté serveur (pas de dépendance JS externe).
 */
final class Charts
{
    /**
     * @param array<int, array{label:string, value:float, color:string}> $segments
     */
    public static function donut(array $segments, int $size = 200, ?string $centerValue = null, ?string $centerLabel = null): string
    {
        $centerLabel ??= __('au total');
        $total = array_sum(array_column($segments, 'value'));
        $r = $size / 2 - 18;
        $cx = $size / 2;
        $cy = $size / 2;

        $svg = sprintf('<svg class="chart-svg" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" role="img">', $size, $size + 10);
        $svg .= sprintf(
            '<circle cx="%d" cy="%d" r="%d" fill="none" stroke="#e2e8f0" stroke-width="22" />',
            $cx,
            $cy,
            $r
        );

        if ($total <= 0) {
            $svg .= sprintf(
                '<text x="%d" y="%d" text-anchor="middle" font-size="13" class="chart-text-muted">%s</text>',
                $cx,
                $cy,
                __h('Aucune donnée')
            );
            return $svg . '</svg>';
        }

        // Chaque tranche est un arc (et non un cercle en pointillés) : ses extrémités sont de vrais
        // rayons, donc la jonction reste nette quand le survol élargit le trait.
        $debut = 0.0;
        foreach ($segments as $seg) {
            if ($seg['value'] <= 0) {
                continue;
            }
            $fraction = $seg['value'] / $total;
            $tooltip = h($seg['tooltip'] ?? __f('%s : %s %%', $seg['label'], round($fraction * 100, 1)));
            if ($fraction >= 0.9999) {
                $svg .= sprintf(
                    '<circle cx="%d" cy="%d" r="%d" fill="none" stroke="%s" stroke-width="22" class="donut-slice" data-tooltip="%s" />',
                    $cx,
                    $cy,
                    $r,
                    h($seg['color']),
                    $tooltip
                );
                continue;
            }
            $a1 = 2 * M_PI * $debut - M_PI / 2;
            $a2 = 2 * M_PI * ($debut + $fraction) - M_PI / 2;
            $svg .= sprintf(
                '<path d="M %.3f %.3f A %d %d 0 %d 1 %.3f %.3f" fill="none" stroke="%s" stroke-width="22" class="donut-slice" data-tooltip="%s" />',
                $cx + $r * cos($a1),
                $cy + $r * sin($a1),
                $r,
                $r,
                $fraction > 0.5 ? 1 : 0,
                $cx + $r * cos($a2),
                $cy + $r * sin($a2),
                h($seg['color']),
                $tooltip
            );
            $debut += $fraction;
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
        $svg .= '<text class="progress-gauge-unit" x="100" y="172">' . __h('AVANCEMENT') . '</text>';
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
                '<text x="0" y="30" font-size="13" class="chart-text-muted">%s</text></svg>',
                $width,
                __h('Aucune donnée')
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
        int $height = 160
    ): string {
        if (count($historique) < 2) {
            return sprintf(
                '<svg class="chart-svg" viewBox="0 0 %d 60" xmlns="http://www.w3.org/2000/svg" role="img">' .
                '<text x="0" y="30" font-size="11" class="chart-text-muted">%s</text></svg>',
                $width,
                htmlspecialchars(__("Ajoutez au moins deux relevés pour visualiser l'évolution du kilométrage."), ENT_NOQUOTES, 'UTF-8')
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
                    '<text x="%.1f" y="%d" font-size="6" text-anchor="middle" fill="#60a5fa">%s</text>',
                    $xAchat,
                    $height - 3,
                    __h('achat')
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
            $kmFormate = unit_fmt('distance', (float)$historique[$i]['kilometrage'], 0);
            $svg .= sprintf(
                '<circle cx="%.1f" cy="%.1f" r="2.5" fill="#fff" stroke="#2563eb" stroke-width="1.5" class="chart-point"' .
                ' data-date="%s" data-km="%s" tabindex="0" />' .
                '<circle cx="%.1f" cy="%.1f" r="9" fill="transparent" class="chart-point" data-date="%s" data-km="%s" />',
                $x,
                $y,
                h(french_date($historique[$i]['date_releve'])),
                h($kmFormate),
                $x,
                $y,
                h(french_date($historique[$i]['date_releve'])),
                h($kmFormate)
            );

            $estAchat = $dateAchat !== null && $historique[$i]['date_releve'] === $dateAchat;
            if ($estAchat || $i === $dernierIndex) {
                $ancre = $i === 0 ? 'start' : ($i === $dernierIndex ? 'end' : 'middle');
                $svg .= sprintf(
                    '<text x="%.1f" y="%.1f" font-size="5" text-anchor="%s" font-weight="700" class="chart-text">%s</text>',
                    $x,
                    max((float)($padTop - 4), $y - 9),
                    $ancre,
                    h($kmFormate)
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
            $kmCibleFormate = unit_fmt('distance', $projection['cible']['km'], 0);
            $noteProjection = __h('(projection)');
            $svg .= sprintf(
                '<circle cx="%.1f" cy="%.1f" r="2.5" fill="#fff" stroke="#2563eb" stroke-width="1.5" stroke-dasharray="2 2" class="chart-point"' .
                ' data-date="%s" data-km="%s" data-note="%s" tabindex="0" />' .
                '<circle cx="%.1f" cy="%.1f" r="9" fill="transparent" class="chart-point" data-date="%s" data-km="%s" data-note="%s" />',
                $xCible,
                $yCible,
                h(french_date($projection['cible']['date'])),
                h($kmCibleFormate),
                $noteProjection,
                $xCible,
                $yCible,
                h(french_date($projection['cible']['date'])),
                h($kmCibleFormate),
                $noteProjection
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" font-size="5" text-anchor="end" font-weight="700" class="chart-text">%s</text>',
                min((float)($width - $padRight), $xCible),
                max((float)($padTop - 4), $yCible - 9),
                h($kmCibleFormate)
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
                '<text x="%.1f" y="%d" font-size="6" text-anchor="middle" fill="#94a3b8">%s</text>',
                $xAujourdhui,
                $height - 3,
                htmlspecialchars(__("aujourd'hui"), ENT_NOQUOTES, 'UTF-8')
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
                ? sprintf('<a href="%s" class="van-schema-zone-link%s" aria-label="%s">', h($lien), $selectionnee ? ' is-selected' : '', h(__f('Filtrer sur %s', __($zone['label']))))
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
                $poids > 0 ? unit_fmt('mass', $poids, 1) : '—'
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
                ['label' => __('Droite'), 'ids' => ['D1', 'D2', 'D3', 'D4'], 'yTop' => 23, 'yBottom' => 111],
                ['label' => __('Centre'), 'ids' => ['C1', 'C2', 'C3', 'C4'], 'yTop' => 121, 'yBottom' => 209],
                ['label' => __('Gauche'), 'ids' => ['G1', 'G2', 'G3', 'G4'], 'yTop' => 219, 'yBottom' => 307],
            ]
            : [
                ['label' => _x('Avant', 'zone du van'), 'ids' => ['G1', 'C1', 'D1', 'G2', 'C2', 'D2'], 'yTop' => 92, 'yBottom' => 337],
                ['label' => __('Arrière'), 'ids' => ['G3', 'C3', 'D3', 'G4', 'C4', 'D4'], 'yTop' => 346, 'yBottom' => 591],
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
                $rowTextX, $yMid + $t['dy'][1], $t['valeur'], unit_fmt('mass', $groupTotal, 1)
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" class="chart-text-muted">%s</text>',
                $rowTextX, $yMid + $t['dy'][2], $t['pct'], __f('(%s %%)', format_number($percent($groupTotal), 0))
            );
        }

        // Totaux le long de l'axe horizontal, accolade horizontale sous le schéma. Portrait :
        // gauche / centre / droite ; pivoté : avant / arrière.
        $colGroups = $pivote
            ? [
                ['label' => _x('Avant', 'zone du van'), 'ids' => ['G1', 'C1', 'D1', 'G2', 'C2', 'D2'], 'x' => 92, 'w' => 245],
                ['label' => __('Arrière'), 'ids' => ['G3', 'C3', 'D3', 'G4', 'C4', 'D4'], 'x' => 346, 'w' => 245],
            ]
            : [
                ['label' => __('Gauche'), 'ids' => ['G1', 'G2', 'G3', 'G4'], 'x' => 25, 'w' => 88],
                ['label' => __('Centre'), 'ids' => ['C1', 'C2', 'C3', 'C4'], 'x' => 123, 'w' => 88],
                ['label' => __('Droite'), 'ids' => ['D1', 'D2', 'D3', 'D4'], 'x' => 221, 'w' => 88],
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
                $xMid, $yBase + $t['dyBas'][1], $t['valeur'], unit_fmt('mass', $groupTotal, 1)
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="%d" class="chart-text-muted">%s</text>',
                $xMid, $yBase + $t['dyBas'][2], $t['pct'], __f('(%s %%)', format_number($percent($groupTotal), 0))
            );
        }

        $svg .= '</svg>';
        return $svg;
    }

    /** Initiale du jour (1 = lundi … 7 = dimanche), selon la langue : L M M J V S D / M T W T F S S. */
    private static function jourInitiale(int $isoDay): string
    {
        return mb_strtoupper(mb_substr(weekday_name($isoDay, true), 0, 1));
    }

    /** Nom de mois abrégé avec majuscule initiale (Janv., Févr., Mars… / Jan, Feb, Mar…). */
    private static function moisCourt(int $month): string
    {
        $nom = month_name($month, true);
        return mb_strtoupper(mb_substr($nom, 0, 1)) . mb_substr($nom, 1);
    }

    /** Date sans l'année, dans l'ordre choisi dans les réglages (31/12, 12/31, 12-31, 31.12). */
    private static function dateCourte(DateTime $d): string
    {
        return $d->format(match (I18n::dateFormat()) {
            'mdy' => 'm/d',
            'ymd' => 'm-d',
            'dmy-dot' => 'd.m',
            default => 'd/m',
        });
    }

    /** Largeur (px) estimée de l'intitulé d'une barre de tâche, bornée à 240 px (voir le rangement en couloirs de gantt()). */
    private static function largeurLibelle(array $t): int
    {
        return min(240, 24 + 7 * mb_strlen((string)$t['titre']));
    }

    /** Largeur (px) du titre écrit à droite d'une barre étroite, bornée à 220 px (max-width de .gantt-bar-text). */
    private static function largeurTexte(array $t): int
    {
        return min(220, (int)round(6.5 * mb_strlen((string)$t['titre'])) + 4);
    }

    /**
     * Picto de priorité d'une tâche : un rond de la couleur de la priorité (texte blanc ou foncé selon le fond)
     * contenant un point d'exclamation (Urgente), une flèche haut (Haute), un « = » (Moyenne) ou une flèche bas
     * (Basse) — par nom, sinon d'après le rang dans la liste. Posé à droite de la barre (voir style.css).
     */
    private static function prioPicto(array $t, array $prioriteColors): string
    {
        $priorite = (string)($t['priorite'] ?? '');
        if ($priorite === '') {
            return '';
        }
        $couleur = $prioriteColors[$priorite] ?? '#64748b';
        $cles = array_keys($prioriteColors);
        $rang = (int)array_search($priorite, $cles, true);
        $derniers = count($cles) - 1 - $rang;
        $icone = match (Vocab::key($priorite)) {
            'low' => 'prio-bas',
            'medium' => 'prio-moyen',
            'high' => 'prio-haut',
            'urgent' => 'prio-urgent',
            default => $derniers === 0 && $rang >= 3 ? 'prio-urgent' : ($rang === 0 ? 'prio-bas' : ($derniers === 0 ? 'prio-haut' : 'prio-moyen')),
        };
        $libelle = h(__f('Priorité %s', mb_strtolower(__($priorite))));
        return sprintf(
            '<span class="gantt-bar-prio" style="--prio-color:%s;--prio-ink:%s" title="%s">%s<span class="sr-only">%s</span></span>',
            h($couleur),
            couleur_texte_sur($couleur),
            $libelle,
            icon($icone),
            $libelle
        );
    }

    /** Même rouge que --danger (assets/style.css), pour les barres de Gantt échues. */
    private const COULEUR_RETARD = '#e92426';

    /** Tâche échue : échéance dépassée et pas encore "Terminé" (même règle que row-en-retard dans taches/index.php). */
    private static function tacheEchue(array $t): bool
    {
        return !Vocab::is($t['statut'], 'done') && !empty($t['echeance']) && $t['echeance'] < date('Y-m-d');
    }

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
                'label' => self::moisCourt((int)$cursor->format('n')) . ' ' . $cursor->format('Y'),
                'left' => $domainStart->diff($cursor)->days * $dayWidth,
                'width' => ($cursor->diff($monthEnd)->days + 1) * $dayWidth,
            ];
            $cursor = $cursor->modify('first day of next month');
        }

        // Cellules jour par jour (numéro du jour) + fond des week-ends (samedi/dimanche, format('N')
        // 6/7) dessiné en amont des barres — voir gantt()/ganttPhases(), où $weekendMarkers est
        // injecté dans chaque ligne au même titre que $todayMarker.
        // 'dow' (initiale du jour) et 'week' (n° de semaine ISO, lundis seulement) alimentent l'en-tête
        // "L 19" du Gantt des tâches ; $weekLines (trait vertical à chaque lundi) est injecté en plus
        // de $weekendMarkers par gantt() uniquement.
        $days = [];
        $weekendMarkers = '';
        $weekLines = '';
        $dayCursor = clone $domainStart;
        while ($dayCursor <= $domainEnd) {
            $left = $domainStart->diff($dayCursor)->days * $dayWidth;
            $isoDow = (int)$dayCursor->format('N');
            $isWeekend = in_array($isoDow, [6, 7], true);
            $days[] = [
                'label' => $dayCursor->format('j'),
                'left' => $left,
                'isWeekend' => $isWeekend,
                'dow' => self::jourInitiale($isoDow),
                'week' => $isoDow === 1 ? (int)$dayCursor->format('W') : null,
            ];
            if ($isWeekend) {
                $weekendMarkers .= sprintf('<div class="gantt-weekend" style="left:%dpx;width:%dpx"></div>', $left, $dayWidth);
            }
            if ($isoDow === 1) {
                $weekLines .= sprintf('<div class="gantt-week-line" style="left:%dpx"></div>', $left);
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
            'weekLines' => $weekLines,
            'todayMarker' => $todayMarker,
        ];
    }

    /** Couleur de texte lisible (blanc ou ardoise) sur un fond hex, pour les barres pleines du Gantt. */
    private static function inkOn(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
            return '#fff';
        }
        $lin = fn(string $c) => (($v = hexdec($c) / 255) <= .03928) ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
        $lum = .2126 * $lin(substr($hex, 0, 2)) + .7152 * $lin(substr($hex, 2, 2)) + .0722 * $lin(substr($hex, 4, 2));
        return $lum > .45 ? '#1e293b' : '#fff';
    }

    /**
     * Diagramme de Gantt (HTML/CSS, pas de SVG) : une ligne par phase (regroupement, fond teinté)
     * suivie de ses tâches, chaque barre positionnée selon date_debut/echeance et colorée par statut.
     * @param array<string, array<int, array<string,mixed>>> $groups tâches groupées par nom de phase (voir task_index())
     * @param array<string,string> $statutColors couleur hex par valeur de statut (listes_valeurs('statut_tache'))
     * @param array<string,string> $prioriteColors couleur hex par valeur de priorité (listes_valeurs('priorite')), pour la fiche au survol
     */
    public static function gantt(array $groups, array $statutColors, array $prioriteColors = [], string $zoom = 'mois'): string
    {
        // Niveaux de zoom (barre flottante, voir taches/index.php) : largeur d'un jour en pixels.
        $niveaux = ['semaine' => 72, 'mois' => 40, 'trimestre' => 16, 'annee' => 5];
        $zoom = isset($niveaux[$zoom]) ? $zoom : 'mois';
        $dayWidth = $niveaux[$zoom];
        $dated = [];
        foreach ($groups as $phaseTasks) {
            foreach ($phaseTasks as $t) {
                if ($t['date_debut'] || $t['echeance']) {
                    $dated[] = $t;
                }
            }
        }
        // Aucune tâche datée : la frise couvre quand même le mois courant, pour que les tâches sans date
        // (rangées sous leur phase, voir plus bas) restent affichées et qu'on puisse en ajouter une au clic.
        // La frise couvre aussi, au minimum, du mois dernier à dans deux mois : on peut toujours aller à
        // "aujourd'hui" et naviguer de mois en mois autour (barre flottante).
        $starts = [new DateTime('today -1 month')];
        $ends = [new DateTime('today +2 months')];
        foreach ($dated as $t) {
            $starts[] = new DateTime($t['date_debut'] ?: $t['echeance']);
            $ends[] = new DateTime($t['echeance'] ?: $t['date_debut']);
        }
        ['domainStart' => $domainStart, 'timelineWidth' => $timelineWidth, 'months' => $months, 'days' => $days, 'weekendMarkers' => $weekendMarkers, 'weekLines' => $weekLines, 'todayMarker' => $todayMarker]
            = self::timelineMeta($starts, $ends, $dayWidth);
        $domainEnd = (clone $domainStart)->modify('+' . (intdiv($timelineWidth, $dayWidth) - 1) . ' days');
        // Frise très comprimée : ni week-ends ni traits de semaine, illisibles à quelques pixels par jour.
        if ($dayWidth < 12) {
            $weekendMarkers = '';
            $weekLines = '';
        }
        // En-tête des jours selon la place : "L 19", numéro seul, numéro des lundis ("S43" avec le n° de semaine), rien.
        $modeJour = $dayWidth >= 30 ? 'complet' : ($dayWidth >= 20 ? 'numero' : ($dayWidth >= 12 ? 'lundis' : 'aucun'));
        // Marge à droite de la frise : le titre d'une barre étroite s'écrit à sa droite (groupe "Sans phase"),
        // y compris pour les dernières tâches de la frise.
        $timelineWidth += 240;
        // Fond commun des lignes : week-ends, traits de semaine (lundis), repère "aujourd'hui".
        $bg = $weekendMarkers . $weekLines . $todayMarker;

        ob_start();
        ?>
        <div class="gantt-chart gantt-tasks" data-statuts="<?= h(json_encode(array_map(null, array_keys($statutColors), array_values($statutColors)), JSON_UNESCAPED_UNICODE)) ?>" data-priorites="<?= h(json_encode(array_map(null, array_keys($prioriteColors), array_values($prioriteColors)), JSON_UNESCAPED_UNICODE)) ?>" data-zoom="<?= h($zoom) ?>" data-day-width="<?= $dayWidth ?>" data-domain-start="<?= h($domainStart->format('Y-m-d')) ?>" data-domain-end="<?= h($domainEnd->format('Y-m-d')) ?>"<?= $dayWidth >= 24 ? ' data-pack-libelle="1"' : '' ?> style="--day-width:<?= $dayWidth ?>px">
            <div class="table-scroll gantt-sticky-header">
                <div class="gantt-inner">
                    <div class="gantt-row gantt-header-row">
                        <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                            <?php foreach ($months as $m): ?>
                                <div class="gantt-month" style="left:<?= $m['left'] ?>px;width:<?= $m['width'] ?>px"><?= h($m['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="gantt-row gantt-days-row">
                        <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                            <?= $weekendMarkers . $weekLines ?>
                            <?php foreach ($days as $d):
                                if ($modeJour === 'aucun' || ($modeJour === 'lundis' && $d['week'] === null)) {
                                    continue;
                                } ?>
                                <div class="gantt-day<?= $d['isWeekend'] ? ' is-weekend' : '' ?><?= $modeJour === 'lundis' ? ' is-lundi' : '' ?>" style="left:<?= $d['left'] ?>px;width:<?= $dayWidth ?>px"><?php if ($modeJour === 'lundis'): ?><?= h(__f('S%s', $d['week'])) ?><?php else: ?><?php if ($d['week'] !== null): ?><sup class="gantt-week-num"><?= $d['week'] ?></sup><?php endif; ?><?php if ($modeJour === 'complet'): ?><span class="gantt-day-dow"><?= $d['dow'] ?></span> <?php endif; ?><?= h($d['label']) ?><?php endif; ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-scroll gantt-body">
                <div class="gantt-inner">
                    <?php foreach ($groups as $phaseNom => $phaseTasks):
                        // Barre récapitulative de la phase : de la plus ancienne date de début à la plus
                        // tardive échéance de ses tâches, remplie selon l'avancement moyen. Lecture seule
                        // (pas de data-task-id → ignorée par le glisser-déposer de assets/app.js) ; rouge
                        // dès que l'une de ses tâches non terminées est échue.
                        $phStart = $phEnd = null;
                        $phPctSum = $phCount = 0;
                        foreach ($phaseTasks as $pt) {
                            if (!$pt['date_debut'] && !$pt['echeance']) {
                                continue;
                            }
                            $ps = new DateTime($pt['date_debut'] ?: $pt['echeance']);
                            $pe = new DateTime($pt['echeance'] ?: $pt['date_debut']);
                            if ($pe < $ps) {
                                [$ps, $pe] = [$pe, $ps];
                            }
                            $phStart = $phStart === null || $ps < $phStart ? $ps : $phStart;
                            $phEnd = $phEnd === null || $pe > $phEnd ? $pe : $phEnd;
                            $phPctSum += Vocab::is($pt['statut'], 'done') ? 100 : max(0, min(100, (int)$pt['pct_termine']));
                            $phCount++;
                        }
                    ?>
                        <?php
                        $phLabel = $phaseNom === 'Sans phase' ? __('Sans phase') : __f('Phase %s', $phaseNom);
                        // Gélule façon page Phases : couleur du statut de la phase, comme sur la page Phases (neutre pour "Sans phase") —
                        // texte à l'intérieur, étendue = de la plus ancienne date de début à la plus tardive
                        // échéance de ses tâches ; sans tâche datée, gélule compacte calée à gauche.
                        $phPct = $phStart !== null ? (int)round($phPctSum / $phCount) : null;
                        $phCompte = _nf('%d tâche', '%d tâches', count($phaseTasks));
                        $phCouleur = $statutColors[$phaseTasks[0]['phase_statut'] ?? ''] ?? '#64748b';
                        $phVars = '--bar-color:' . h($phCouleur) . ';--bar-ink:' . self::inkOn($phCouleur);
                        // Phase repliable (flèche de la gélule, voir assets/app.js) : une phase entièrement passée dont toutes
                        // les tâches sont terminées est repliée d'office — seule sa ligne reste, au lieu de plusieurs lignes
                        // vides à gauche de l'écran. Le choix de l'utilisateur, mémorisé dans le navigateur, l'emporte.
                        $aujourdhui ??= new DateTime('today');
                        $replie = $phStart !== null && $phEnd < $aujourdhui
                            && !array_filter($phaseTasks, static fn($x) => !Vocab::is($x['statut'], 'done'));
                        // Phase terminée (statut de la phase, ou toutes ses tâches terminées) : le bouton « Masquer les phases
                        // terminées » de la barre flottante masque toutes ses lignes (data-terminee, voir style.css) ; pas "Sans phase".
                        $terminee = $phaseNom !== 'Sans phase' && (
                            Vocab::is((string)($phaseTasks[0]['phase_statut'] ?? ''), 'done')
                            || !array_filter($phaseTasks, static fn($x) => !Vocab::is($x['statut'], 'done'))
                        );
                        $attrTerminee = $terminee ? ' data-terminee="1"' : '';
                        $libelleReplier = __f('Replier : %s', $phLabel);
                        $libelleDeplier = __f('Déplier : %s', $phLabel);
                        $phToggle = '<button type="button" class="gantt-phase-toggle" aria-expanded="' . ($replie ? 'false' : 'true') . '"'
                            . ' data-label-replier="' . h($libelleReplier) . '" data-label-deplier="' . h($libelleDeplier) . '"'
                            . ' aria-label="' . h($replie ? $libelleDeplier : $libelleReplier) . '" title="' . h($replie ? $libelleDeplier : $libelleReplier) . '">'
                            . icon('chevron-down') . '</button>';
                        ?>
                        <div class="gantt-row gantt-phase-row<?= $replie ? ' is-replie' : '' ?>" data-groupe="<?= h($phaseNom) ?>" data-replie="<?= $replie ? 1 : 0 ?>"<?= $attrTerminee ?>>
                            <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px" data-add-phase="<?= (int)($phaseTasks[0]['phase_id'] ?? 0) ?>">
                                <?= $bg ?>
                                <?php if ($phStart !== null):
                                    $phLeft = $domainStart->diff($phStart)->days * $dayWidth;
                                    $phWidth = max($dayWidth - 2, ($phStart->diff($phEnd)->days + 1) * $dayWidth - 2);
                                ?>
                                    <div class="gantt-bar gantt-bar-phase gantt-bar-readonly" title="<?= h($phLabel) ?> — <?= pct($phPct) ?> — <?= h(french_date($phStart->format('Y-m-d'))) ?> → <?= h(french_date($phEnd->format('Y-m-d'))) ?>" style="left:<?= $phLeft ?>px;width:<?= $phWidth ?>px;<?= $phVars ?>">
                                        <span class="gantt-bar-content"><?= $phToggle ?><span class="gantt-phase-title"><?= h($phLabel) ?></span><span class="gantt-phase-pct" style="--p:<?= $phPct ?>%"><span><?= pct($phPct) ?></span></span><span class="gantt-phase-count"><?= $phCompte ?></span></span>
                                    </div>
                                <?php else: ?>
                                    <span class="gantt-phase-pill" style="<?= $phVars ?>"><?= $phToggle ?><span class="gantt-phase-title"><?= h($phLabel) ?></span><span class="gantt-phase-count"><?= $phCompte ?></span></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php
                        // Rangement en couloirs, façon Toggl Plan : les tâches de la phase se partagent des
                        // lignes — chacune va dans le premier couloir dont la dernière tâche est terminée
                        // avant son début — au lieu d'une ligne par tâche.
                        $tachesDatees = [];
                        foreach ($phaseTasks as $t) {
                            if (!$t['date_debut'] && !$t['echeance']) {
                                continue;
                            }
                            $s = new DateTime($t['date_debut'] ?: $t['echeance']);
                            $e = new DateTime($t['echeance'] ?: $t['date_debut']);
                            if ($e < $s) {
                                [$s, $e] = [$e, $s];
                            }
                            $tachesDatees[] = [$t, $s, $e];
                        }
                        usort($tachesDatees, static fn($a, $b) => [$a[1], $a[2]] <=> [$b[1], $b[2]]);
                        // Positions en pixels. Groupe "Sans phase" (tâches sans lien entre elles) : une barre réserve
                        // aussi la place de son intitulé (voir $largeurLibelle), plus 4 px d'écart, pour que deux
                        // tâches voisines ne se masquent pas le titre — même règle dans assets/app.js (repackGanttGroupe).
                        $packLibelle = $phaseNom === 'Sans phase' && $dayWidth >= 24;
                        $ecart = $packLibelle ? 4 : 0;
                        // Une tâche à ligne choisie à la main (colonne ligne, glisser vertical) va dans cette ligne même si
                        // elle en recouvre une autre ; les autres prennent la première ligne sans conflit. Les lignes
                        // restées vides sont supprimées. Même règle dans assets/app.js (repackGanttGroupe).
                        $couloirs = [];
                        $intervalles = [];
                        $ordrePlacement = array_merge(
                            array_filter($tachesDatees, static fn($td) => $td[0]['ligne'] !== null),
                            array_filter($tachesDatees, static fn($td) => $td[0]['ligne'] === null)
                        );
                        foreach ($ordrePlacement as $td) {
                            $tdLeft = $domainStart->diff($td[1])->days * $dayWidth;
                            $tdWidth = max($dayWidth - 2, ($td[1]->diff($td[2])->days + 1) * $dayWidth - 2);
                            // "Sans phase" : la barre s'élargit visuellement (min-width) pour contenir son intitulé,
                            // et réserve cette largeur dans son couloir.
                            $tdFin = $tdLeft + ($packLibelle ? max($tdWidth, self::largeurLibelle($td[0])) : $tdWidth);
                            if ($td[0]['ligne'] !== null) {
                                $i = (int)$td[0]['ligne'];
                            } else {
                                $i = 0;
                                while (true) {
                                    $libre = true;
                                    foreach ($intervalles[$i] ?? [] as [$gauche, $droite]) {
                                        if ($tdLeft <= $droite + $ecart && $tdFin + $ecart >= $gauche) {
                                            $libre = false;
                                            break;
                                        }
                                    }
                                    if ($libre) {
                                        break;
                                    }
                                    $i++;
                                }
                            }
                            $couloirs[$i][] = $td;
                            $intervalles[$i][] = [$tdLeft, $tdFin];
                        }
                        ksort($couloirs);
                        $couloirs = array_values($couloirs);
                        ?>
                        <?php foreach ($couloirs as $couloir): ?>
                        <div class="gantt-row gantt-task-row<?= $replie ? ' is-masquee' : '' ?>" data-groupe="<?= h($phaseNom) ?>"<?= $attrTerminee ?><?= $packLibelle ? ' data-pack-libelle="1"' : '' ?>>
                            <div class="gantt-timeline gantt-timeline-addable" style="width:<?= $timelineWidth ?>px" data-add-phase="<?= (int)($phaseTasks[0]['phase_id'] ?? 0) ?>">
                                <?= $bg ?>
                                <?php foreach ($couloir as [$t, $s, $e]):
                            $left = $domainStart->diff($s)->days * $dayWidth;
                            $width = max($dayWidth - 2, ($s->diff($e)->days + 1) * $dayWidth - 2);
                            $echue = self::tacheEchue($t);
                            $termine = Vocab::is($t['statut'], 'done');
                            $couleur = $echue ? self::COULEUR_RETARD : ($statutColors[$t['statut']] ?? '#64748b');
                            $pct = max(0, min(100, (int)$t['pct_termine']));
                            // Style "carte" façon Toggl Plan : pleine pour une tâche en cours ou échue, blanche
                            // à liseré de couleur sinon, estompée une fois terminée.
                            $barClass = match (true) {
                                $termine => 'is-done',
                                $echue => 'is-solid is-late',
                                Vocab::is($t['statut'], 'in_progress') => 'is-solid',
                                default => '',
                            };
                            $hasAlerte = !empty($t['alerte_active']);
                            $notes = trim((string)($t['notes'] ?? ''));
                            $poste = (string)($t['categorie_nom'] ?? '');
                        ?>
                                    <div class="gantt-bar <?= $barClass ?><?= $hasAlerte ? ' has-alerte' : '' ?><?= $notes !== '' ? ' has-notes' : '' ?><?= $packLibelle && $width < self::largeurLibelle($t) ? ' is-elargie' : '' ?>" data-open-popover="edit-task-<?= $t['id'] ?>" data-task-id="<?= $t['id'] ?>"<?= $t['ligne'] !== null ? ' data-ligne="' . (int)$t['ligne'] . '"' : '' ?> data-largeur-libelle="<?= self::largeurLibelle($t) ?>" data-date-debut="<?= h($s->format('Y-m-d')) ?>" data-echeance="<?= h($e->format('Y-m-d')) ?>"
                                         data-tip-titre="<?= h($t['titre']) ?>" data-tip-statut="<?= h($t['statut']) ?>" data-tip-pct="<?= $pct ?>" data-tip-phase="<?= h((string)($t['phase_nom'] ?? '')) ?>" data-tip-poste="<?= h($poste) ?>" data-tip-priorite="<?= h((string)$t['priorite']) ?>" data-tip-priorite-couleur="<?= h($prioriteColors[$t['priorite']] ?? '#64748b') ?>" data-tip-priorite-encre="<?= h(couleur_texte_sur($prioriteColors[$t['priorite']] ?? '#64748b')) ?>" data-tip-statut-couleur="<?= h($statutColors[$t['statut']] ?? '#64748b') ?>" data-tip-notes="<?= h(mb_strimwidth($notes, 0, 200, '…')) ?>" data-tip-couleur="<?= h($couleur) ?>"<?= $echue ? ' data-tip-echue="1"' : '' ?><?= $hasAlerte ? ' data-tip-alerte="1"' : '' ?>
                                         style="left:<?= $left ?>px;width:<?= $width ?>px;<?= $packLibelle ? 'min-width:' . self::largeurLibelle($t) . 'px;' : '' ?>--bar-color:<?= h($couleur) ?>;--bar-ink:<?= self::inkOn($couleur) ?>">
                                        <div class="gantt-bar-handle gantt-bar-handle-start"></div>
                                        <span class="gantt-bar-content">
                                            <?php if ($termine): ?><span class="gantt-bar-check"><?= icon('check') ?></span><?php endif; ?>
                                            <span class="gantt-bar-text">
                                                <span class="gantt-bar-title"><?= h($t['titre']) ?></span>
                                                <span class="gantt-bar-sub"><?= h(__($t['statut'])) ?><?= $pct > 0 && !$termine ? ' · ' . pct($pct) : '' ?></span>
                                            </span>
                                        </span>
                                        <?php if ($pct > 0 && !$termine): ?><div class="gantt-bar-fill" style="width:<?= $pct ?>%"></div><?php endif; ?>
                                        <?= $termine ? '' : self::prioPicto($t, $prioriteColors) ?><?php if ($hasAlerte): ?><span class="gantt-bar-alerte<?= $echue ? ' is-late' : '' ?>"><?= icon('bell') ?></span><?php endif; ?>
                                        <div class="gantt-bar-handle gantt-bar-handle-end"></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php
                        // Tâches sans date : pas de position sur la frise, donc rangées en cartes dans une ligne
                        // propre à la phase (suit le défilement horizontal, voir .gantt-undated-list) ; un clic
                        // ouvre l'édition, où l'on peut leur donner une période.
                        $sansDate = array_values(array_filter($phaseTasks, fn($x) => !$x['date_debut'] && !$x['echeance']));
                        ?>
                        <?php if ($sansDate): ?>
                        <div class="gantt-row gantt-undated-row<?= $replie ? ' is-masquee' : '' ?>" data-groupe="<?= h($phaseNom) ?>"<?= $attrTerminee ?>>
                            <div class="gantt-timeline" style="width:<?= $timelineWidth ?>px">
                                <?= $weekendMarkers ?>
                                <?php // Calée sur la limite gauche de la phase (début de sa gélule) ; sans tâche datée, au bord gauche visible.
                                $ancre = $phStart !== null ? $domainStart->diff($phStart)->days * $dayWidth : null; ?>
                                <div class="gantt-undated-list<?= $ancre !== null ? ' is-anchored' : '' ?>"<?= $ancre !== null ? ' style="left:' . $ancre . 'px;max-width:' . max(220, $timelineWidth - $ancre) . 'px"' : '' ?>>
                                    <span class="gantt-undated-label"><?= __h('Sans date') ?></span>
                                    <?php foreach ($sansDate as $t):
                                        $termine = Vocab::is($t['statut'], 'done');
                                        $couleur = $statutColors[$t['statut']] ?? '#64748b';
                                        $pct = max(0, min(100, (int)$t['pct_termine']));
                                        $notes = trim((string)($t['notes'] ?? ''));
                                        $hasAlerte = !empty($t['alerte_active']);
                                        $barClass = $termine ? 'is-done' : (Vocab::is($t['statut'], 'in_progress') ? 'is-solid' : '');
                                    ?>
                                        <div class="gantt-bar gantt-bar-undated <?= $barClass ?><?= $hasAlerte ? ' has-alerte' : '' ?><?= $notes !== '' ? ' has-notes' : '' ?>" data-open-popover="edit-task-<?= $t['id'] ?>"
                                             data-tip-titre="<?= h($t['titre']) ?>" data-tip-statut="<?= h($t['statut']) ?>" data-tip-pct="<?= $pct ?>" data-tip-phase="<?= h((string)($t['phase_nom'] ?? '')) ?>" data-tip-poste="<?= h((string)($t['categorie_nom'] ?? '')) ?>" data-tip-priorite="<?= h((string)$t['priorite']) ?>" data-tip-priorite-couleur="<?= h($prioriteColors[$t['priorite']] ?? '#64748b') ?>" data-tip-priorite-encre="<?= h(couleur_texte_sur($prioriteColors[$t['priorite']] ?? '#64748b')) ?>" data-tip-statut-couleur="<?= h($statutColors[$t['statut']] ?? '#64748b') ?>" data-tip-notes="<?= h(mb_strimwidth($notes, 0, 200, '…')) ?>" data-tip-couleur="<?= h($couleur) ?>"<?= $hasAlerte ? ' data-tip-alerte="1"' : '' ?>
                                             style="--bar-color:<?= h($couleur) ?>;--bar-ink:<?= self::inkOn($couleur) ?>">
                                            <span class="gantt-bar-content">
                                                <?php if ($termine): ?><span class="gantt-bar-check"><?= icon('check') ?></span><?php endif; ?>
                                                <span class="gantt-bar-text">
                                                    <span class="gantt-bar-title"><?= h($t['titre']) ?></span>
                                                    <span class="gantt-bar-sub"><?= h(__($t['statut'])) ?><?= $pct > 0 && !$termine ? ' · ' . pct($pct) : '' ?></span>
                                                </span>
                                            </span>
                                            <?= $termine ? '' : self::prioPicto($t, $prioriteColors) ?><?php if ($hasAlerte): ?><span class="gantt-bar-alerte"><?= icon('bell') ?></span><?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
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
        $dated = array_values(array_filter($phases, fn($p) => $p['date_debut'] || $p['date_fin']));
        if (!$dated) {
            return '<div class="empty-state">' . __h('Aucune phase avec une période renseignée : ajoutez une date de début ou de fin à vos phases pour afficher le diagramme de Gantt.') . '</div>';
        }

        $starts = [];
        $ends = [];
        foreach ($dated as $p) {
            $starts[] = new DateTime($p['date_debut'] ?: $p['date_fin']);
            $ends[] = new DateTime($p['date_fin'] ?: $p['date_debut']);
        }

        // Frise "zoom automatique" : toutes les positions sont des pourcentages de la durée totale
        // (mois entiers), donc la frise tient à la largeur disponible quelle que soit la durée. Pas
        // de rangée de jours (illisible quand la frise est comprimée) : seuls les mois sont gradués.
        // Sur mobile, le CSS redonne une largeur fixe proportionnelle (--jours) et la frise défile.
        $domainStart = (clone min($starts))->modify('first day of this month');
        $domainEnd = (clone max($ends))->modify('last day of this month');
        $totalDays = (int)$domainStart->diff($domainEnd)->days + 1;
        $pct = fn(float $jours): string => number_format($jours / $totalDays * 100, 4, '.', '');

        $months = [];
        $cursor = clone $domainStart;
        while ($cursor <= $domainEnd) {
            $monthEnd = min((clone $cursor)->modify('last day of this month'), $domainEnd);
            $months[] = [
                'label' => self::moisCourt((int)$cursor->format('n')) . ' ' . $cursor->format('Y'),
                'left' => $pct($domainStart->diff($cursor)->days),
                'width' => $pct($cursor->diff($monthEnd)->days + 1),
            ];
            $cursor = $cursor->modify('first day of next month');
        }
        $traitsMois = '';
        foreach (array_slice($months, 1) as $m) {
            $traitsMois .= sprintf('<div class="gantt-mois-trait" style="left:%s%%"></div>', $m['left']);
        }

        $today = new DateTime('today');
        $todayMarker = ($today >= $domainStart && $today <= $domainEnd)
            ? sprintf('<div class="gantt-today" style="left:%s%%"></div>', $pct($domainStart->diff($today)->days))
            : '';

        ob_start();
        ?>
        <div class="gantt-chart gantt-phases" data-total-days="<?= $totalDays ?>" style="--jours:<?= $totalDays ?>">
            <div class="table-scroll gantt-sticky-header">
                <div class="gantt-inner">
                    <div class="gantt-row gantt-header-row">
                        <div class="gantt-label-col"><?= __h('Phase') ?></div>
                        <div class="gantt-timeline">
                            <?php foreach ($months as $m): ?>
                                <div class="gantt-month" style="left:<?= $m['left'] ?>%;width:<?= $m['width'] ?>%"><?= h($m['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-scroll gantt-body">
                <div class="gantt-inner" data-reorder-url="/phases/reordonner">
                    <?php foreach ($phases as $i => $p):
                        if (!$p['date_debut'] && !$p['date_fin']) {
                            continue;
                        }
                        $s = new DateTime($p['date_debut'] ?: $p['date_fin']);
                        $e = new DateTime($p['date_fin'] ?: $p['date_debut']);
                        if ($e < $s) {
                            [$s, $e] = [$e, $s];
                        }
                        $left = $pct($domainStart->diff($s)->days);
                        $widthPct = $pct($s->diff($e)->days + 1);
                        $couleur = $statutColors[$p['statut']] ?? '#64748b';
                        $total = (int)$p['nb_taches'];
                        $done = (int)$p['nb_terminees'];
                        $avancement = $total > 0 ? (int)round($done / $total * 100) : 0;
                        // Même pastille que le parcours de la vue liste (numéro, coche, point d'exclamation).
                        $pastille = match (Vocab::key($p['statut'])) {
                            'done' => '✓',
                            'blocked' => '!',
                            default => (string)($i + 1),
                        };
                        $classeLigne = match (Vocab::key($p['statut'])) {
                            'done' => ' is-terminee',
                            'blocked' => ' is-bloquee',
                            default => '',
                        };
                        // Texte sous la barre ancré à droite pour les barres de fin de frise (sinon il
                        // déborderait de la frise et ferait défiler la page).
                        $ancreDroite = (float)$left > 55;
                        // Dès qu'une tâche liée a une date, les dates de la phase sont calculées à
                        // partir d'elles (voir phase_recalculer_dates() dans PhaseController.php) :
                        // la barre n'est alors plus glissable (pas de data-phase-id, ignorée par le
                        // sélecteur de assets/app.js) ni redimensionnable (poignées omises).
                        $datesCalculees = !empty($p['dates_calculees']);
                    ?>
                        <div class="gantt-row gantt-task-row gantt-phase-ligne<?= $classeLigne ?>" data-id="<?= $p['id'] ?>" style="--etape-couleur:<?= h($couleur) ?>">
                            <div class="gantt-label-col gantt-label-clickable" data-open-popover="edit-phase-<?= $p['id'] ?>" title="<?= h(__f('%s — cliquer pour modifier la phase et voir ses tâches liées', $p['nom'])) ?>">
                                <span class="drag-handle gantt-phase-poignee" title="<?= __h('Glisser pour réordonner') ?>"><?= icon('grip-vertical') ?></span>
                                <span class="gantt-phase-pastille" aria-hidden="true"<?= ctype_digit($pastille) ? ' data-numero="' . h($pastille) . '"' : '' ?>><?= $pastille ?></span>
                                <span class="gantt-phase-nom"><?= h($p['nom']) ?></span>
                            </div>
                            <div class="gantt-timeline gantt-timeline-clickable" data-open-popover="edit-phase-<?= $p['id'] ?>" title="<?= h($datesCalculees
                                ? __f('%1$s — %2$s (%3$s) — dates calculées à partir des tâches liées, cliquer pour modifier la phase', $p['nom'], __($p['statut']), pct($avancement))
                                : __f('%1$s — %2$s (%3$s) — cliquer pour modifier la phase, glisser la barre pour ajuster la période', $p['nom'], __($p['statut']), pct($avancement))) ?>">
                                <?= $traitsMois . $todayMarker ?>
                                <div class="gantt-bar<?= $datesCalculees ? ' gantt-bar-readonly' : '' ?>" <?= $datesCalculees ? '' : 'data-phase-id="' . $p['id'] . '"' ?> data-date-debut="<?= h($s->format('Y-m-d')) ?>" data-date-fin="<?= h($e->format('Y-m-d')) ?>" style="left:<?= $left ?>%;width:calc(<?= $widthPct ?>% - 2px);--bar-track:<?= self::tint($couleur, .78) ?>;--bar-border:<?= h($couleur) ?>">
                                    <div class="gantt-bar-piste">
                                        <div class="gantt-bar-fill" style="width:<?= $avancement ?>%;background:<?= h($couleur) ?>"></div>
                                    </div>
                                    <?php if (!$datesCalculees): ?><div class="gantt-bar-handle gantt-bar-handle-start"></div><?php endif; ?>
                                    <?php if (!$datesCalculees): ?><div class="gantt-bar-handle gantt-bar-handle-end"></div><?php endif; ?>
                                    <div class="gantt-phase-info<?= $ancreDroite ? ' is-droite' : '' ?>">
                                        <strong><?= pct($avancement) ?></strong>
                                        <span><?= h(__f('%d / %d tâches', $done, $total)) ?></span>
                                        <span><?= h(self::dateCourte($s)) ?> → <?= h(self::dateCourte($e)) ?></span>
                                    </div>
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
