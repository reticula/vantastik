<?php

/**
 * Vocabulaire métier (statuts, priorités, carburants, catégories par défaut) indépendant de la langue.
 *
 * La base stocke ces valeurs sous forme de texte dans la langue choisie à l'installation (« Livré »
 * ou « Delivered »). Le code ne compare JAMAIS ce texte à un littéral : il passe par une clé stable
 * (`delivered`, `in_progress`, `high`…) qui accepte toutes les orthographes connues (français, anglais).
 *
 *   Vocab::is($row['statut'], 'delivered')                 // la valeur est-elle « Livré » / « Delivered » ?
 *   Vocab::isAny($row['statut'], ['delivered', 'refunded'])
 *   Vocab::sqlIn('statut', ['delivered', 'refunded'], true)   // statut NOT IN ('Livré','Delivered',…)
 *   Vocab::label($row['statut'])                           // libellé dans la langue de l'interface
 *   Vocab::stored($pdo, 'statut_tache', 'done')            // valeur à écrire en base (langue des données)
 *
 * Les libellés affichés passent aussi par __() : I18n::translate() sait traduire n'importe quelle
 * orthographe d'un terme du vocabulaire vers la langue de l'interface (voir I18n::translate).
 * Un terme que l'utilisateur a renommé n'est pas reconnu (clé null) et s'affiche tel quel.
 */
final class Vocab
{
    /**
     * clé => [français, anglais, ...variantes acceptées en lecture]. Les libellés anglais sont ceux de
     * locale/en.po (une entrée par terme) ; garder les deux fichiers alignés.
     */
    public const TERMS = [
        // Priorités
        'low' => ['Basse', 'Low'],
        'medium' => ['Moyenne', 'Medium'],
        'high' => ['Haute', 'High'],
        'urgent' => ['Urgente', 'Urgent'],
        // Statuts de tâche / phase / pièce / livraison
        'not_started' => ['Non commencé', 'Not started'],
        'scheduled' => ['Planifié', 'Scheduled'],
        'in_progress' => ['En cours', 'In progress'],
        'on_hold' => ['En attente', 'On hold'],
        'blocked' => ['Bloqué', 'Blocked'],
        'done' => ['Terminé', 'Done'],
        'to_plan' => ['À prévoir', 'To plan'],
        'ordered' => ['Commandé', 'Ordered'],
        'in_transit' => ['En transit', 'In transit'],
        'late' => ['En retard', 'Late'],
        'delivered' => ['Livré', 'Delivered'],
        'refund_pending' => ['Remb. en cours', 'Refund pending'],
        'refunded' => ['Remboursé', 'Refunded'],
        // Carburants
        'fuel_diesel' => ['Diesel', 'Diesel'],
        'fuel_gasoline' => ['Essence', 'Gasoline'],
        'fuel_electric' => ['Électrique', 'Electric'],
        'fuel_hybrid' => ['Hybride', 'Hybrid'],
        'fuel_lpg' => ['GPL', 'LPG'],
        // Catégories par défaut
        'cat_comfort' => ['Confort', 'Comfort'],
        'cat_consumables' => ['Consommable', 'Consumables'],
        'cat_documentation' => ['Documentation', 'Documentation'],
        'cat_electrical' => ['Électricité', 'Electrical'],
        'cat_appliances' => ['Électroménager', 'Appliances'],
        'cat_electronics' => ['Electronique', 'Electronics', 'Électronique'],
        'cat_maintenance' => ['Entretien', 'Maintenance'],
        'cat_exterior' => ['Extérieur', 'Exterior'],
        'cat_finishes' => ['Finitions', 'Finishes'],
        'cat_fasteners' => ['Fixations', 'Fasteners'],
        'cat_insulation' => ['Isolation', 'Insulation'],
        'cat_mechanics' => ['Mécanique', 'Mechanics'],
        'cat_furniture' => ['Mobilier', 'Furniture'],
        'cat_tools' => ['Outillage', 'Tools & equipment'],
        'cat_solar' => ['Panneaux solaires', 'Solar panels'],
        'cat_planning' => ['Planification', 'Planning'],
        'cat_plumbing' => ['Plomberie', 'Plumbing'],
        'cat_safety' => ['Sécurité', 'Safety'],
        'cat_flooring' => ['Sol', 'Flooring'],
        'cat_tests' => ['Tests', 'Tests'],
        'cat_ventilation' => ['Ventilation', 'Ventilation'],
        'cat_glazing' => ['Vitrage', 'Glazing'],
    ];

    /** Listes administrables (table listes_valeurs) : type => [[clé, couleur], …] dans l'ordre d'affichage. */
    public const LISTS = [
        'priorite' => [['low', '#d8b4fe'], ['medium', '#9333ea'], ['high', '#701a75'], ['urgent', '#2e1065']],
        'statut_tache' => [
            ['not_started', '#64748b'], ['on_hold', '#d97706'], ['scheduled', '#0ea5e9'],
            ['in_progress', '#2563eb'], ['blocked', '#dc2626'], ['done', '#16a34a'],
        ],
        'statut_piece' => [['to_plan', '#94a3b8'], ['ordered', '#0ea5e9'], ['delivered', '#16a34a']],
        'statut_livraison' => [
            ['ordered', '#0ea5e9'], ['on_hold', '#d97706'], ['in_transit', '#2563eb'], ['late', '#dc2626'],
            ['delivered', '#16a34a'], ['refund_pending', '#f472b6'], ['refunded', '#db2777'],
        ],
    ];

    /** Couleur de repérage par défaut de chaque catégorie par défaut (voir categorie_couleur_suivante()). */
    public const CATEGORY_COLORS = [
        'cat_comfort' => '#d98e73', 'cat_consumables' => '#9aa5b1', 'cat_documentation' => '#8a7f72',
        'cat_electrical' => '#e0a526', 'cat_appliances' => '#e07b39', 'cat_electronics' => '#7c5cbf',
        'cat_maintenance' => '#6aa84f', 'cat_exterior' => '#3d8b5f', 'cat_finishes' => '#d17a9b',
        'cat_fasteners' => '#7d8590', 'cat_insulation' => '#c9a66b', 'cat_mechanics' => '#4b6584',
        'cat_furniture' => '#9c6b45', 'cat_tools' => '#b8574a', 'cat_solar' => '#2f6fb3',
        'cat_planning' => '#6c7ae0', 'cat_plumbing' => '#36a2c4', 'cat_safety' => '#d6403b',
        'cat_flooring' => '#8f9e46', 'cat_tests' => '#b36bd1', 'cat_ventilation' => '#5fc2b4', 'cat_glazing' => '#8fc1e3',
    ];

    public const FUELS = ['fuel_diesel', 'fuel_gasoline', 'fuel_electric', 'fuel_hybrid', 'fuel_lpg'];

    /** Valeurs par défaut des colonnes de statut/priorité : table.colonne => clé. */
    public const COLUMN_DEFAULTS = [
        'phases.statut' => 'not_started',
        'tasks.statut' => 'not_started',
        'tasks.priorite' => 'medium',
        'pieces.statut' => 'to_plan',
        'livraisons.statut' => 'ordered',
    ];

    /** @var array<string,string>|null terme normalisé => clé */
    private static ?array $index = null;
    private static ?string $dataLang = null;

    /** Normalisation de comparaison : espaces rognés, minuscules (insensible à la casse). */
    private static function norm(string $v): string
    {
        return mb_strtolower(trim($v));
    }

    private static function index(): array
    {
        if (self::$index === null) {
            self::$index = [];
            foreach (self::TERMS as $key => $spellings) {
                foreach ($spellings as $s) {
                    self::$index[self::norm($s)] = $key;
                }
            }
        }
        return self::$index;
    }

    /** Clé d'une valeur stockée (français ou anglais), null si elle n'appartient pas au vocabulaire. */
    public static function key(?string $value): ?string
    {
        return $value === null || $value === '' ? null : (self::index()[self::norm($value)] ?? null);
    }

    public static function is(?string $value, string $key): bool
    {
        return self::key($value) === $key;
    }

    /** @param list<string> $keys */
    public static function isAny(?string $value, array $keys): bool
    {
        $k = self::key($value);
        return $k !== null && in_array($k, $keys, true);
    }

    /** Libellé d'une clé dans une langue (fr|en, défaut : langue de l'interface). */
    public static function term(string $key, ?string $lang = null): string
    {
        $t = self::TERMS[$key] ?? null;
        if ($t === null) {
            return $key;
        }
        return ($lang ?? I18n::lang()) === 'fr' ? $t[0] : $t[1];
    }

    /** Libellé dans la langue de l'interface d'une valeur stockée ; inchangée si elle n'est pas reconnue. */
    public static function label(?string $value): string
    {
        $k = self::key($value);
        return $k === null ? (string)$value : self::term($k);
    }

    /**
     * Toutes les orthographes connues d'une ou plusieurs clés (pour un IN SQL ou un in_array).
     * @param list<string> $keys
     * @return list<string>
     */
    public static function terms(array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            foreach (self::TERMS[$key] ?? [] as $s) {
                $out[$s] = $s;
            }
        }
        return array_values($out);
    }

    /**
     * Fragment SQL « colonne [NOT] IN ('…', '…') » couvrant toutes les orthographes des clés.
     * Valeurs issues de constantes (jamais d'une saisie) : sûres à inclure telles quelles.
     * @param list<string> $keys
     */
    public static function sqlIn(string $column, array $keys, bool $not = false): string
    {
        $q = array_map(fn(string $s): string => "'" . str_replace("'", "''", $s) . "'", self::terms($keys));
        return $column . ($not ? ' NOT IN (' : ' IN (') . implode(', ', $q) . ')';
    }

    /**
     * Langue du vocabulaire stocké en base : celle des valeurs de listes_valeurs si elle est reconnaissable,
     * sinon la langue de l'application (base encore vide : l'installation écrit APP_LANG avant le seed).
     */
    public static function dataLang(?PDO $pdo = null): string
    {
        if (self::$dataLang !== null) {
            return self::$dataLang;
        }
        $lang = I18n::lang();
        try {
            $pdo ??= function_exists('db') ? db() : null;
            if ($pdo !== null) {
                $rows = $pdo->query("SELECT valeur FROM listes_valeurs WHERE type IN ('statut_tache','statut_piece','statut_livraison') LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($rows as $v) {
                    $k = self::key((string)$v);
                    if ($k !== null && self::TERMS[$k][0] !== self::TERMS[$k][1]) {
                        $lang = self::norm((string)$v) === self::norm(self::TERMS[$k][0]) ? 'fr' : 'en';
                        break;
                    }
                }
            }
        } catch (Throwable $e) {
            // base pas encore prête : on garde la langue de l'application
        }
        return self::$dataLang = $lang;
    }

    /** Oublie la langue détectée (après une installation ou un changement de vocabulaire). */
    public static function resetCache(): void
    {
        self::$dataLang = null;
    }

    /**
     * Valeur à écrire en base pour une clé : l'orthographe déjà présente dans la liste (listes_valeurs.type
     * = $list) ou, pour une catégorie ($list = 'categories'), dans la table categories ; à défaut le terme
     * dans la langue des données. Garantit qu'une ligne créée par le code reste cohérente avec les listes.
     */
    public static function stored(PDO $pdo, string $list, string $key): string
    {
        static $cache = [];
        $ck = $list . '|' . $key;
        if (isset($cache[$ck])) {
            return $cache[$ck];
        }
        $rows = $list === 'categories'
            ? $pdo->query('SELECT nom FROM categories')->fetchAll(PDO::FETCH_COLUMN)
            : self::listValues($pdo, $list);
        foreach ($rows as $v) {
            if (self::key((string)$v) === $key) {
                return $cache[$ck] = (string)$v;
            }
        }
        return self::term($key, self::dataLang($pdo));
    }

    /** @return list<string> valeurs d'une liste administrable, dans l'ordre */
    private static function listValues(PDO $pdo, string $list): array
    {
        $stmt = $pdo->prepare('SELECT valeur FROM listes_valeurs WHERE type = ? ORDER BY ordre, id');
        $stmt->execute([$list]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Lignes à semer dans listes_valeurs : [type, valeur, couleur, ordre], dans la langue demandée.
     * @return list<array{0:string,1:string,2:string,3:int}>
     */
    public static function listeRows(string $lang): array
    {
        $rows = [];
        foreach (self::LISTS as $type => $items) {
            foreach ($items as $i => [$key, $color]) {
                $rows[] = [$type, self::term($key, $lang), $color, $i + 1];
            }
        }
        return $rows;
    }

    /**
     * Noms des catégories par défaut dans la langue demandée, triés alphabétiquement (l'ordre de départ).
     * @return array<string,string> clé => nom
     */
    public static function categories(string $lang): array
    {
        $names = [];
        foreach (self::TERMS as $key => $_) {
            if (str_starts_with($key, 'cat_')) {
                $names[$key] = self::term($key, $lang);
            }
        }
        uasort($names, fn(string $a, string $b): int => strcoll(self::sortKey($a), self::sortKey($b)));
        return $names;
    }

    /** Clé de tri sans accents ni casse (« Électricité » se range avec les E). */
    private static function sortKey(string $s): string
    {
        return strtolower(strtr($s, ['É' => 'E', 'È' => 'E', 'Ê' => 'E', 'À' => 'A', 'Ç' => 'C', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']));
    }

    /** Carburants proposés dans le formulaire véhicule, dans la langue des données. @return list<string> */
    public static function fuels(?string $lang = null): array
    {
        $lang ??= self::dataLang();
        return array_map(fn(string $k): string => self::term($k, $lang), self::FUELS);
    }

    /**
     * Couleur par défaut d'une catégorie (reconnue par sa clé, donc dans n'importe quelle langue), null sinon.
     */
    public static function categoryColor(string $name): ?string
    {
        $key = self::key($name);
        if ($key === null || !str_starts_with($key, 'cat_')) {
            return null;
        }
        return self::CATEGORY_COLORS[$key] ?? null;
    }

    /**
     * Aligne les valeurs par défaut des colonnes de statut sur la langue du vocabulaire (nouvelle
     * installation anglaise : « Not started » plutôt que « Non commencé » quand un INSERT omet la colonne).
     */
    public static function applyColumnDefaults(PDO $pdo, string $lang): void
    {
        foreach (self::COLUMN_DEFAULTS as $col => $key) {
            [$table, $column] = explode('.', $col);
            try {
                $pdo->exec('ALTER TABLE `' . $table . '` ALTER COLUMN `' . $column . "` SET DEFAULT '" . str_replace("'", "''", self::term($key, $lang)) . "'");
            } catch (Throwable $e) {
                // table absente : sans effet
            }
        }
    }

    /**
     * Données pour le navigateur (assets/i18n.js, I18N.vocab) : table terme normalisé => clé et libellé
     * de chaque clé dans la langue de l'interface.
     */
    public static function jsData(): array
    {
        $labels = [];
        foreach (array_keys(self::TERMS) as $key) {
            $labels[$key] = self::term($key);
        }
        return ['map' => (object)self::index(), 'labels' => (object)$labels];
    }
}
