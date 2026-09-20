<?php

/**
 * Petits graphiques SVG générés côté serveur (pas de dépendance JS externe).
 */
final class Charts
{
    /**
     * @param array<int, array{label:string, value:float, color:string}> $segments
     */
    public static function donut(array $segments, int $size = 200): string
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
                'stroke-dasharray="%.2f %.2f" stroke-dashoffset="%.2f" transform="rotate(-90 %d %d)" />',
                $cx,
                $cy,
                $r,
                h($seg['color']),
                $dash,
                $circumference - $dash,
                -$offset,
                $cx,
                $cy
            );
            $offset += $dash;
        }

        $svg .= sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="22" font-weight="700" class="chart-text">%d</text>',
            $cx,
            $cy - 2,
            (int)$total
        );
        $svg .= sprintf(
            '<text x="%d" y="%d" text-anchor="middle" font-size="11" class="chart-text-muted">au total</text>',
            $cx,
            $cy + 16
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
     * Schéma du van avec le poids réparti affiché sur chaque zone (mêmes coordonnées
     * que van_schema_picker(), pour rester visuellement identique au sélecteur du formulaire),
     * complété par les totaux par rangée (avant/arrière) et par colonne (gauche/centre/droite).
     * @param array<string,float> $repartitionZones poids en kg indexé par id de zone (ex. 'G1')
     */
    public static function vanSchemaWeights(array $repartitionZones): string
    {
        $maxPoids = max(1.0, ...array_values($repartitionZones));
        $leftMargin = 100;
        $bottomMargin = 100;
        $width = 332 + $leftMargin;
        $height = 620 + $bottomMargin;

        $svg = sprintf('<svg class="chart-svg van-schema-chart" viewBox="0 0 %d %d" xmlns="http://www.w3.org/2000/svg" role="img">', $width, $height);

        $svg .= sprintf('<g transform="translate(%d,0)">', $leftMargin);
        $svg .= van_schema_shell();

        foreach (ZONES_MASSE as $zone) {
            $poids = $repartitionZones[$zone['id']] ?? 0.0;
            $intensite = min(1, $poids / $maxPoids);
            $fill = $poids > 0
                ? sprintf('rgba(37, 99, 235, %.2f)', 0.15 + $intensite * 0.55)
                : '#f5f5f5';

            $svg .= sprintf(
                '<rect x="%d" y="%d" width="%d" height="%d" rx="10" fill="%s" stroke="#cbd5e1" stroke-width="1" />',
                $zone['x'],
                $zone['y'],
                $zone['w'],
                $zone['h'],
                $fill
            );
            $svg .= sprintf(
                '<text x="%d" y="%d" text-anchor="middle" font-size="20" font-weight="700" fill="#1e293b">%s</text>',
                $zone['x'] + $zone['w'] / 2,
                $zone['y'] + $zone['h'] / 2 + 7,
                $poids > 0 ? number_format($poids, 1, ',', ' ') . ' kg' : '—'
            );
        }
        $svg .= '</g>';

        $total = fn(array $ids) => array_sum(array_map(fn($id) => $repartitionZones[$id] ?? 0.0, $ids));
        $grandTotal = array_sum($repartitionZones);
        $percent = fn(float $value) => $grandTotal > 0 ? $value / $grandTotal * 100 : 0.0;

        // Totaux par rangée (avant / arrière), accolade verticale dans la marge de gauche —
        // texte horizontal empilé (label / valeur / pourcentage), même traitement que les
        // totaux par colonne (gauche / centre / droite) ci-dessous.
        $rowGroups = [
            ['label' => 'Avant', 'ids' => ['G1', 'C1', 'D1', 'G2', 'C2', 'D2'], 'yTop' => 92, 'yBottom' => 337],
            ['label' => 'Arrière', 'ids' => ['G3', 'C3', 'D3', 'G4', 'C4', 'D4'], 'yTop' => 346, 'yBottom' => 591],
        ];
        $bracketX = $leftMargin - 15;
        $tick = 8;
        $rowTextX = $bracketX - 35;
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
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="11" class="chart-text-muted">%s</text>',
                $rowTextX, $yMid - 12, h($group['label'])
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="13" font-weight="700" class="chart-text">%s</text>',
                $rowTextX, $yMid + 4, number_format($groupTotal, 1, ',', ' ') . ' kg'
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="10" class="chart-text-muted">(%s %%)</text>',
                $rowTextX, $yMid + 18, number_format($percent($groupTotal), 0)
            );
        }

        // Totaux par colonne (gauche / centre / droite), accolade horizontale sous le schéma.
        $colGroups = [
            ['label' => 'Gauche', 'ids' => ['G1', 'G2', 'G3', 'G4'], 'x' => 25],
            ['label' => 'Centre', 'ids' => ['C1', 'C2', 'C3', 'C4'], 'x' => 123],
            ['label' => 'Droite', 'ids' => ['D1', 'D2', 'D3', 'D4'], 'x' => 221],
        ];
        $colWidth = 88;
        $yBase = 620 + 16;
        foreach ($colGroups as $group) {
            $x0 = $group['x'] + $leftMargin;
            $x1 = $x0 + $colWidth;
            $svg .= sprintf(
                '<path d="M%.1f,%.1f v-%.1f M%.1f,%.1f h%.1f M%.1f,%.1f v-%.1f" stroke="#94a3b8" stroke-width="2" fill="none" stroke-linecap="round" />',
                $x0, $yBase, $tick,
                $x0, $yBase, $colWidth,
                $x1, $yBase, $tick
            );
            $groupTotal = $total($group['ids']);
            $xMid = ($x0 + $x1) / 2;
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="11" class="chart-text-muted">%s</text>',
                $xMid, $yBase + 18, h($group['label'])
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="13" font-weight="700" class="chart-text">%s</text>',
                $xMid, $yBase + 34, number_format($groupTotal, 1, ',', ' ') . ' kg'
            );
            $svg .= sprintf(
                '<text x="%.1f" y="%.1f" text-anchor="middle" font-size="10" class="chart-text-muted">(%s %%)</text>',
                $xMid, $yBase + 48, number_format($percent($groupTotal), 0)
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
            return '<div class="empty-state">Aucune tâche avec une période renseignée : ajoute une date de début ou une échéance à tes tâches pour afficher le diagramme de Gantt.</div>';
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
        <div class="gantt-chart">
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
                        <div class="gantt-timeline gantt-timeline-clickable" style="width:<?= $timelineWidth ?>px" data-open-popover="edit-task-dates-<?= $t['id'] ?>" title="<?= h($t['titre']) ?> — <?= h($t['statut']) ?> (<?= $pct ?> %) — cliquer pour modifier la période">
                            <?= $weekendMarkers . $todayMarker ?>
                            <div class="gantt-bar" style="left:<?= $left ?>px;width:<?= $width ?>px;--bar-track:<?= self::tint($couleur, .78) ?>;--bar-border:<?= h($couleur) ?>">
                                <div class="gantt-bar-fill" style="width:<?= $pct ?>%;background:<?= h($couleur) ?>"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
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
            return '<div class="empty-state">Aucune phase avec une période renseignée : ajoute une date de début ou de fin à tes phases pour afficher le diagramme de Gantt.</div>';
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
        <div class="gantt-chart">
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
            ?>
                <div class="gantt-row gantt-task-row">
                    <div class="gantt-label-col gantt-label-clickable" data-open-popover="taches-phase-<?= $p['id'] ?>" title="<?= h($p['nom']) ?> — voir les tâches liées">
                        <?= h($p['nom']) ?>
                    </div>
                    <div class="gantt-timeline gantt-timeline-clickable" style="width:<?= $timelineWidth ?>px" data-open-popover="edit-phase-dates-<?= $p['id'] ?>" title="<?= h($p['nom']) ?> — <?= h($p['statut']) ?> (<?= $pct ?> %) — cliquer pour modifier la période">
                        <?= $weekendMarkers . $todayMarker ?>
                        <div class="gantt-bar" style="left:<?= $left ?>px;width:<?= $width ?>px;--bar-track:<?= self::tint($couleur, .78) ?>;--bar-border:<?= h($couleur) ?>">
                            <div class="gantt-bar-fill" style="width:<?= $pct ?>%;background:<?= h($couleur) ?>"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
