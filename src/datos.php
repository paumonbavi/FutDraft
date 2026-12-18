<?php
declare(strict_types=1);

/**
 * Capa de acceso a datos de FutDraft (SQLite: data/players.db).
 * Lee los jugadores reales importados por scripts/importar.php.
 */

const COLORES_FALLBACK = [
    '#c8102e', '#1d4ed8', '#0f7a3d', '#f59e0b', '#6d28d9',
    '#0284c7', '#ea580c', '#be123c', '#0f766e', '#334155',
];

// Nombres comerciales/limpios para mostrar en pantalla sin romper el valor exacto de 'club' usado en química
const CLUB_DISPLAY = [
    'ICON'           => 'Icono',
    'HERO'           => 'Héroe',
    'HALL OF FUT'    => 'Hall of FUT',
    'Lombardia FC'   => 'Inter de Milán',
    'Milano FC'      => 'AC Milan',
    'Bergamo Calcio' => 'Atalanta',
    'SSC Napoli'     => 'Napoli',
    'SS Lazio'       => 'Lazio',
    'Man Utd'        => 'Manchester Utd',
    'Spurs'          => 'Tottenham',
    "Nott'm Forest"  => 'Nottingham Forest',
    'LOSC'           => 'Lille OSC',
    'OL'             => 'Olympique Lyon',
    'OM'             => 'Olympique Marseille',
    'Frankfurt'      => 'Eintracht Frankfurt',
    'Leverkusen'     => 'Bayer Leverkusen',
    "M'gladbach"     => 'B. Mönchengladbach',
    'Celta'          => 'RC Celta',
    'D. Alavés'      => 'Deportivo Alavés',
];

// Corrección de colores para clubes licenciados bajo nombre alternativo en el CSV
const CLUB_COLOR_FIX = [
    'Lombardia FC'    => ['#010e80', '#111827'],
    'Milano FC'       => ['#fb090b', '#111827'],
    'Bergamo Calcio'  => ['#1d4ed8', '#111827'],
    'SSC Napoli'      => ['#006bb6', '#f8fafc'],
    'SS Lazio'        => ['#87d8f7', '#f8fafc'],
    "Nott'm Forest"   => ['#e53233', '#f8fafc'],
    'LOSC'            => ['#e01e13', '#1c2c5b'],
    'Frankfurt'       => ['#e1000f', '#111827'],
    'Newcastle Utd'   => ['#111827', '#f8fafc'],
    'Real Sociedad'   => ['#0067b1', '#f8fafc'],
    'Celta'           => ['#8ac3ee', '#f8fafc'],
    'D. Alavés'       => ['#0761af', '#f8fafc'],
    'RCD Espanyol'    => ['#007fc8', '#f8fafc'],
    'RC Deportivo'    => ['#0055a5', '#f8fafc'],
    'Levante UD'      => ['#004d98', '#b5003e'],
    'Málaga CF'       => ['#0092d1', '#f8fafc'],
    'CA Osasuna'      => ['#d91a21', '#0a346f'],
    'Getafe CF'       => ['#005999', '#f8fafc'],
    'Rayo Vallecano'  => ['#f8fafc', '#e51b24'],
    'Elche CF'        => ['#f8fafc', '#007a33'],
    'R. Racing Club'  => ['#f8fafc', '#008c45'],
    'Al Hilal'        => ['#0052a5', '#f8fafc'],
    'Al Nassr'        => ['#facc15', '#003893'],
    'ACF Fiorentina'  => ['#4d2c91', '#f8fafc'],
    'Bologna FC'      => ['#1a2f48', '#a21c26'],
    'Fenerbahçe'      => ['#ffed00', '#00205b'],
    'Galatasaray'     => ['#a90432', '#fdb912'],
    'Beşiktaş'        => ['#111827', '#f8fafc'],
    'Trabzonspor'     => ['#8b1d3f', '#60a5fa'],
    'RC Lens'         => ['#ec1c24', '#ffd100'],
    'West Ham'        => ['#7a263a', '#1bb1e7'],
    'Fulham'          => ['#f8fafc', '#111827'],
    'Everton'         => ['#003399', '#f8fafc'],
    'Crystal Palace'  => ['#1b458f', '#c4122e'],
    'AFC Bournemouth' => ['#da291c', '#111827'],
    'SC Freiburg'     => ['#111827', '#e30613'],
    'Union Berlin'    => ['#d4011d', '#f8fafc'],
    'TSG Hoffenheim'  => ['#1c63b7', '#f8fafc'],
    '1. FSV Mainz 05' => ['#c3141e', '#f8fafc'],
];

// Nombres de entrenadores por país para el selector de míster
const NOMBRES_MISTER = [
    'Spain'       => ['Míster Ferrer', 'Míster Navarro', 'Míster Soler', 'Míster Valverde', 'Míster Alcaraz'],
    'England'     => ['Coach Walker', 'Coach Bennett', 'Coach Foster', 'Coach Brooks', 'Coach Dawson'],
    'Italy'       => ['Mister Conti', 'Mister Moretti', 'Mister Bellini', 'Mister Galli', 'Mister Esposito'],
    'Germany'     => ['Trainer Vogel', 'Trainer Richter', 'Trainer Krüger', 'Trainer Bauer', 'Trainer Hartmann'],
    'France'      => ['Coach Moreau', 'Coach Girard', 'Coach Laurent', 'Coach Duval', 'Coach Roussel'],
    'Brazil'      => ['Técnico Silva', 'Técnico Duarte', 'Técnico Ribeiro', 'Técnico Barbosa'],
    'Argentina'   => ['DT Acosta', 'DT Molina', 'DT Pereyra', 'DT Romero'],
    'Portugal'    => ['Mister Mendes', 'Mister Oliveira', 'Mister Nogueira', 'Mister Monteiro'],
    'Netherlands' => ['Coach de Vries', 'Coach Bakker', 'Coach Jansen', 'Coach Bos'],
];

function playersDb(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $path = dirname(__DIR__) . '/data/players.db';
    if (!is_file($path)) {
        throw new RuntimeException('No se encuentra data/players.db. Ejecuta: php scripts/importar.php');
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function nombreClubVisible(string $club): string {
    return CLUB_DISPLAY[$club] ?? $club;
}

function coloresClub(string $club, string $fallback1 = '', string $fallback2 = ''): array {
    if (isset(CLUB_COLOR_FIX[$club])) {
        return CLUB_COLOR_FIX[$club];
    }
    if ($fallback1 !== '' && $fallback2 !== '') {
        return [$fallback1, $fallback2];
    }
    $idx = abs(crc32($club)) % count(COLORES_FALLBACK);
    return [COLORES_FALLBACK[$idx], '#f8fafc'];
}

function rowToJugador(array $r): array {
    $club = (string)$r['club'];
    [$c1, $c2] = coloresClub($club, (string)$r['color'], (string)$r['color2']);
    $posAlt = json_decode((string)$r['pos_alt'], true);
    if (!is_array($posAlt)) {
        $posAlt = [];
    }
    $tipo = (string)$r['tipo'];

    return [
        'id'        => (int)$r['id'],
        'ea_id'     => (int)$r['ea_id'],
        'n'         => (string)$r['nombre'],
        'nc'        => (string)$r['nombre_corto'],
        'ovr'       => (int)$r['ovr'],
        'rarity'    => (string)$r['rarity'],
        'tipo'      => $tipo,
        'tipo_real' => $tipo,
        'pos'       => (string)$r['pos'],
        'pos_alt'   => array_values(array_map('strval', $posAlt)),
        'es_por'    => ((int)$r['es_por']) === 1,
        'es_fem'    => ((int)$r['es_fem']) === 1,
        'nat'       => (string)$r['nat'],
        'nat_iso'   => (string)$r['nat_iso'],
        'liga'      => (string)$r['liga'],
        'club'      => $club,
        'club_vis'  => nombreClubVisible($club),
        'color'     => $c1,
        'color2'    => $c2,
        's'         => [
            (int)$r['s0'], (int)$r['s1'], (int)$r['s2'],
            (int)$r['s3'], (int)$r['s4'], (int)$r['s5'],
        ],
    ];
}

/**
 * Devuelve todos los jugadores de data/players.db (cacheados en memoria por petición).
 */
function jugadores(bool $incluirFem = true): array {
    static $cache = [];
    $key = $incluirFem ? 1 : 0;
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    $sql = 'SELECT id, ea_id, nombre, nombre_corto, ovr, rarity, tipo, pos, pos_alt, es_por, es_fem,
                   nat, nat_iso, liga, club, color, color2, s0, s1, s2, s3, s4, s5
            FROM players'
         . ($incluirFem ? '' : ' WHERE es_fem = 0')
         . ' ORDER BY ovr DESC, id ASC';

    $rows = playersDb()->query($sql)->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = rowToJugador($r);
    }
    $cache[$key] = $out;
    return $out;
}

function jugadorPorId(int $id): ?array {
    $stmt = playersDb()->prepare(
        'SELECT id, ea_id, nombre, nombre_corto, ovr, rarity, tipo, pos, pos_alt, es_por, es_fem,
                nat, nat_iso, liga, club, color, color2, s0, s1, s2, s3, s4, s5
         FROM players WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ? rowToJugador($row) : null;
}

/**
 * Mapa nacionalidad => código ISO 3166-1 alpha-2 (para banderas reales en el cliente).
 */
function banderasIso(): array {
    static $map = null;
    if (is_array($map)) {
        return $map;
    }
    $map = [];
    $rows = playersDb()->query('SELECT DISTINCT nat, nat_iso FROM players')->fetchAll();
    foreach ($rows as $r) {
        $map[(string)$r['nat']] = (string)$r['nat_iso'];
    }
    return $map;
}

/**
 * Genera 5 entrenadores de ligas distintas basados en nacionalidades y ligas reales del CSV.
 * Si se pasa $titulares, prioriza que 2-3 entrenadores ayuden en química al equipo.
 */
function entrenadoresDraft(bool $incluirFem = true, array $titulares = []): array {
    $whereFem = $incluirFem ? '' : ' AND es_fem = 0';
    $rows = playersDb()->query(
        "SELECT nat, nat_iso, liga, COUNT(*) AS cnt
         FROM players
         WHERE liga != 'Icons' $whereFem
         GROUP BY nat, nat_iso, liga
         HAVING cnt >= 5
         ORDER BY cnt DESC"
    )->fetchAll();

    if (!$rows) {
        return [];
    }

    $prefLigas = [];
    $prefNats = [];
    foreach ($titulares as $p) {
        if (!$p) {
            continue;
        }
        if (($p['liga'] ?? '') !== 'Icons') {
            $prefLigas[$p['liga']] = ($prefLigas[$p['liga']] ?? 0) + 1;
        }
        if (!empty($p['nat'])) {
            $prefNats[$p['nat']] = ($prefNats[$p['nat']] ?? 0) + 1;
        }
    }

    $elegidos = [];
    $ligasUsadas = [];
    $natsUsadas = [];
    $nombresUsados = [];
    $genericos = ['Coach Miller', 'Míster Ortega', 'Mister Bianchi', 'Trainer Weber', 'Coach Dupont', 'Técnico Costa', 'Coach Novak'];

    $crearMgr = function (array $r) use (&$nombresUsados, $genericos): array {
        $nat = (string)$r['nat'];
        $pool = NOMBRES_MISTER[$nat] ?? $genericos;
        $disponibles = array_values(array_diff($pool, $nombresUsados));
        if (!$disponibles) {
            $disponibles = $pool;
        }
        $nombre = $disponibles[array_rand($disponibles)];
        $nombresUsados[] = $nombre;

        return [
            'n'       => $nombre,
            'nat'     => $nat,
            'nat_iso' => (string)$r['nat_iso'],
            'liga'    => (string)$r['liga'],
        ];
    };

    $poolUtiles = [];
    $poolOtros = [];
    foreach ($rows as $r) {
        $esUtil = isset($prefLigas[$r['liga']]) && isset($prefNats[$r['nat']]);
        if ($esUtil || (($prefLigas[$r['liga']] ?? 0) >= 2)) {
            $poolUtiles[] = $r;
        } else {
            $poolOtros[] = $r;
        }
    }
    shuffle($poolUtiles);
    shuffle($poolOtros);

    $candidatos = array_merge(array_slice($poolUtiles, 0, 3), $poolOtros, $poolUtiles);
    foreach ($candidatos as $r) {
        if (count($elegidos) >= 5) {
            break;
        }
        $liga = (string)$r['liga'];
        $nat = (string)$r['nat'];
        if (isset($ligasUsadas[$liga]) || (isset($natsUsadas[$nat]) && count($candidatos) > 15)) {
            continue;
        }
        $elegidos[] = $crearMgr($r);
        $ligasUsadas[$liga] = true;
        $natsUsadas[$nat] = true;
    }

    shuffle($elegidos);
    return $elegidos;
}

/**
 * Catálogo de clubes rivales reales calculado desde players.db (cartas base masculinas).
 * Incluye media real del mejor once, ataque/medio/defensa, colores y 3 estrellas.
 */
function equiposRivales(): array {
    static $clubes = null;
    if (is_array($clubes)) {
        return $clubes;
    }

    $rows = playersDb()->query(
        "SELECT club, liga, nombre_corto, ovr, pos, color, color2
         FROM players
         WHERE rarity = 'Rare' AND liga != 'Icons' AND es_fem = 0
         ORDER BY club, liga, ovr DESC"
    )->fetchAll();

    $agrup = [];
    foreach ($rows as $r) {
        $key = $r['club'] . '||' . $r['liga'];
        $agrup[$key][] = $r;
    }

    $lista = [];
    $yaUsados = [];
    $atqPos = ['DC' => 1, 'ED' => 1, 'EI' => 1, 'MCO' => 1, 'MD' => 1, 'MI' => 1];
    $medPos = ['MC' => 1, 'MCD' => 1, 'MCO' => 1, 'MD' => 1, 'MI' => 1];
    $defPos = ['DFC' => 1, 'LD' => 1, 'LI' => 1, 'MCD' => 1, 'POR' => 1];

    foreach ($agrup as $jugs) {
        if (count($jugs) < 11) {
            continue;
        }
        $club = (string)$jugs[0]['club'];
        $liga = (string)$jugs[0]['liga'];
        $top11 = array_slice($jugs, 0, 11);
        $ovr = (int)round(array_sum(array_column($top11, 'ovr')) / 11);

        // Si un club aparece en dos ligas (p. ej. Nacional), nos quedamos con la plantilla más fuerte
        if (isset($yaUsados[$club]) && $yaUsados[$club]['r'] >= $ovr) {
            continue;
        }

        $atq = [];
        $med = [];
        $def = [];
        foreach ($jugs as $j) {
            $pos = (string)$j['pos'];
            if (isset($atqPos[$pos]) && count($atq) < 4) {
                $atq[] = (int)$j['ovr'];
            }
            if (isset($medPos[$pos]) && count($med) < 4) {
                $med[] = (int)$j['ovr'];
            }
            if (isset($defPos[$pos]) && count($def) < 5) {
                $def[] = (int)$j['ovr'];
            }
        }

        [$c1, $c2] = coloresClub($club, (string)$jugs[0]['color'], (string)$jugs[0]['color2']);
        $estrellas = array_values(array_unique(array_column(array_slice($jugs, 0, 4), 'nombre_corto')));
        $estrellas = array_slice($estrellas, 0, 3);

        $yaUsados[$club] = [
            'n'         => nombreClubVisible($club),
            'club'      => $club,
            'liga'      => $liga,
            'r'         => $ovr,
            'atq'       => $atq ? (int)round(array_sum($atq) / count($atq)) : $ovr,
            'med'       => $med ? (int)round(array_sum($med) / count($med)) : $ovr,
            'def'       => $def ? (int)round(array_sum($def) / count($def)) : $ovr,
            'color'     => $c1,
            'color2'    => $c2,
            'estrellas' => $estrellas,
        ];
    }

    foreach ($yaUsados as $c) {
        if ($c['r'] >= 72) {
            $lista[] = $c;
        }
    }
    usort($lista, fn(array $a, array $b) => $b['r'] <=> $a['r']);
    $clubes = $lista;
    return $clubes;
}