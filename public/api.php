<?php
require __DIR__ . '/../src/motor.php';

$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', '604800');
session_set_cookie_params([
    'httponly' => true,
    'secure'   => $esHttps,
    'samesite' => 'Strict',
    'lifetime' => 604800,
    'path'     => '/',
]);
session_start();
header('Content-Type: application/json; charset=utf-8');

const BENCH_REQ = [
    11 => 'POR',
    12 => 'DEF',
    13 => 'DEF',
    14 => 'MED',
    15 => 'MED',
    16 => 'ATA',
    17 => 'ATA',
];

const BLOQUE_POS = [
    'POR' => ['POR'],
    'DEF' => ['DFC', 'LI', 'LD', 'CAI', 'CAD'],
    'MED' => ['MCD', 'MC', 'MCO', 'MI', 'MD'],
    'ATA' => ['EI', 'ED', 'SD', 'DC'],
];

const NOMBRES_MGR = [
    'ES'     => ['C. Ancelotti', 'L. Enrique', 'X. Alonso', 'M. Arteta', 'M. Marcelino'],
    'GB-ENG' => ['G. Southgate', 'E. Howe', 'F. Lampard', 'S. Gerrard', 'M. Carrick'],
    'IT'     => ['S. Inzaghi', 'A. Conte', 'L. Spalletti', 'R. De Zerbi', 'T. Motta'],
    'DE'     => ['J. Nagelsmann', 'T. Tuchel', 'H. Flick', 'J. Klopp', 'M. Rose'],
    'FR'     => ['Z. Zidane', 'D. Deschamps', 'T. Henry', 'B. Genesio', 'F. Haise'],
    'PT'     => ['R. Amorim', 'S. Conceição', 'J. Jesus', 'P. Fonseca', 'R. Martínez'],
    'NL'     => ['A. Slot', 'R. Koeman', 'P. Bosz', 'E. ten Hag', 'F. Rijkaard'],
    'AR'     => ['L. Scaloni', 'D. Simeone', 'M. Bielsa', 'M. Gallardo', 'M. Pochettino'],
    'BR'     => ['C. Taffarel', 'D. Júnior', 'F. Diniz', 'T. Motta', 'F. Luís'],
    'DEF'    => ['Míster Ferrer', 'Coach Walker', 'Mister Conti', 'Trainer Vogel', 'Coach Moreau'],
];

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) $in = [];
$a = (string) ($in['a'] ?? 'ver');
$d = &$_SESSION['d'];
$extra = [];

function rnd(): float {
    return mt_rand() / mt_getrandmax();
}

function cortarTexto(string $txt, int $max = 20): string {
    $txt = trim(preg_replace('/\s+/', ' ', $txt) ?? '');
    if ($txt === '') return 'Anónimo';
    return function_exists('mb_substr') ? mb_substr($txt, 0, $max, 'UTF-8') : substr($txt, 0, $max);
}

function dbRanking(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $pdo = new PDO('sqlite:' . $dir . '/ranking.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE IF NOT EXISTS r (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre TEXT NOT NULL,
        puntos INT NOT NULL,
        rondas INT NOT NULL,
        media INT NOT NULL,
        quimica INT NOT NULL,
        dif_goles INT NOT NULL DEFAULT 0,
        formacion TEXT NOT NULL DEFAULT "",
        fecha TEXT NOT NULL
    )');

    // Migración automática si ya había una ranking.db antigua sin las columnas nuevas
    $cols = array_column($pdo->query('PRAGMA table_info(r)')->fetchAll(PDO::FETCH_ASSOC), 'name');
    if (!in_array('dif_goles', $cols, true)) {
        $pdo->exec('ALTER TABLE r ADD COLUMN dif_goles INT NOT NULL DEFAULT 0');
    }
    if (!in_array('formacion', $cols, true)) {
        $pdo->exec('ALTER TABLE r ADD COLUMN formacion TEXT NOT NULL DEFAULT ""');
    }
    if (!in_array('id', $cols, true)) {
        // Tabla antigua sin columna id explícita (rowid sigue funcionando)
        return $pdo;
    }
    return $pdo;
}

function filaAJugador(array $r): array {
    return [
        'id'        => (int) $r['id'],
        'n'         => $r['n'],
        'pos'       => $r['pos'],
        'pos_alt'   => json_decode($r['pos_alt'], true) ?: [],
        'ovr'       => (int) $r['ovr'],
        'nat'       => $r['nat'],
        'nat_name'  => $r['nat_name'],
        'liga'      => $r['liga'],
        'club'      => $r['club'],
        'tipo'      => tipoCssCompat($r['tipo']),
        'tipo_real' => $r['tipo'],
        'rarity'    => $r['rarity'],
        'color'     => $r['color'],
        's'         => json_decode($r['s'], true) ?: [50, 50, 50, 50, 50, 50],
        'es_por'    => (int) $r['es_por'],
        'base_key'  => $r['base_key'],
        'fem'       => (int) $r['fem'],
    ];
}

function baseKeysUsadas(array $d, array $extraKeys = []): array {
    $keys = [];
    foreach ($d['sq'] as $p) {
        if ($p && !empty($p['base_key'])) $keys[$p['base_key']] = true;
    }
    foreach ($extraKeys as $k) {
        if ($k !== '') $keys[$k] = true;
    }
    return array_keys($keys);
}

// Consulta un jugador al azar en SQLite con filtros limpios y sin repetir base_key
function sacarUno(array $where, array $params, array $excluidos, bool $incluirFem = true): ?array {
    if (!$incluirFem) {
        $where[] = 'fem = 0';
    }
    if ($excluidos) {
        $ph = implode(',', array_fill(0, count($excluidos), '?'));
        $where[] = "base_key NOT IN ($ph)";
        $params = array_merge($params, $excluidos);
    }
    $sql = 'SELECT * FROM players' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY RANDOM() LIMIT 1';
    $st = dbJugadores()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ? filaAJugador($row) : null;
}

function elegirBandaOvr(string $zona): array {
    $r = mt_rand(1, 100);
    if ($zona === 'xi') {
        if ($r <= 15) return [86, 99, true];   // Élite / Iconos / Especiales
        if ($r <= 43) return [82, 86, false];  // Oro alto
        if ($r <= 80) return [76, 81, false];  // Oro medio
        return [68, 75, false];                // Plata / Oro bajo
    }
    if ($zona === 'banquillo') {
        if ($r <= 10) return [85, 99, true];
        if ($r <= 34) return [81, 85, false];
        if ($r <= 72) return [75, 80, false];
        return [66, 74, false];
    }
    // Reservas
    if ($r <= 6)  return [84, 99, true];
    if ($r <= 22) return [79, 84, false];
    if ($r <= 56) return [73, 78, false];
    return [62, 72, false];
}

function generarCapitan(array $d): array {
    $fem = (bool) ($d['incluir_fem'] ?? true);
    $excl = baseKeysUsadas($d);
    $ops = [];
    $iconos = 0;
    $posUsadas = [];

    for ($k = 0; $k < 5; $k++) {
        $wantSpecial = ($k < 2) || (mt_rand(1, 100) <= 35);
        $p = null;
        $where = ['ovr >= 86'];
        $params = [];

        if ($iconos >= 2) {
            $where[] = "tipo != 'icono'";
        } elseif ($wantSpecial && $k === 0) {
            $where[] = "tipo IN ('icono','heroe','if','future','dfg','potm','star')";
        } elseif (!$wantSpecial) {
            $where[] = "tipo IN ('brillante','if','heroe')";
        }

        if ($posUsadas) {
            $ph = implode(',', array_fill(0, count($posUsadas), '?'));
            $wPos = array_merge($where, ["pos NOT IN ($ph)"]);
            $p = sacarUno($wPos, array_merge($params, $posUsadas), $excl, $fem);
        }
        if (!$p) $p = sacarUno($where, $params, $excl, $fem);
        if (!$p) $p = sacarUno(['ovr >= 85'], [], $excl, $fem);
        if (!$p) $p = sacarUno([], [], $excl, $fem);

        if ($p) {
            $ops[] = $p;
            $excl[] = $p['base_key'];
            $posUsadas[] = $p['pos'];
            if ($p['tipo_real'] === 'icono') $iconos++;
        }
    }
    return $ops;
}

function generarOpcionesHueco(array $d, int $slot): array {
    $fem = (bool) ($d['incluir_fem'] ?? true);
    $excl = baseKeysUsadas($d);
    $ops = [];
    $iconos = 0;

    $esXi = $slot < 11;
    $esBanq = $slot >= 11 && $slot < 18;
    $zona = $esXi ? 'xi' : ($esBanq ? 'banquillo' : 'reserva');

    $posObj = $esXi ? FORMACIONES[$d['f']]['p'][$slot][0] : null;
    $bloqueObj = $esBanq ? (BENCH_REQ[$slot] ?? null) : null;

    for ($k = 0; $k < 5; $k++) {
        [$lo, $hi, $soloTop] = elegirBandaOvr($zona);
        $baseWhere = ["ovr BETWEEN ? AND ?"];
        $baseParams = [$lo, $hi];
        if ($iconos >= 2) {
            $baseWhere[] = "tipo != 'icono'";
        } elseif ($soloTop && mt_rand(1, 100) <= 40) {
            $baseWhere[] = "tipo NOT IN ('bronce','plata','brillante')";
        }

        $p = null;
        if ($esXi && $posObj !== null) {
            if ($posObj === 'POR') {
                $p = sacarUno(array_merge($baseWhere, ['es_por = 1']), $baseParams, $excl, $fem);
                if (!$p) $p = sacarUno(['es_por = 1'], [], $excl, $fem);
            } else {
                // 25% de probabilidad de buscar por posición secundaria real (pos_alt)
                if (mt_rand(1, 100) <= 25) {
                    $p = sacarUno(array_merge($baseWhere, ['es_por = 0', 'pos_alt LIKE ?']), array_merge($baseParams, ['%"' . $posObj . '"%']), $excl, $fem);
                }
                if (!$p) {
                    $p = sacarUno(array_merge($baseWhere, ['pos = ?']), array_merge($baseParams, [$posObj]), $excl, $fem);
                }
                if (!$p) {
                    $p = sacarUno(array_merge($baseWhere, ['es_por = 0', 'pos_alt LIKE ?']), array_merge($baseParams, ['%"' . $posObj . '"%']), $excl, $fem);
                }
                if (!$p) {
                    $p = sacarUno(['pos = ?'], [$posObj], $excl, $fem);
                }
                if (!$p && !empty(POS_CERCANAS[$posObj])) {
                    $cerc = POS_CERCANAS[$posObj];
                    $ph = implode(',', array_fill(0, count($cerc), '?'));
                    $p = sacarUno(["pos IN ($ph)"], $cerc, $excl, $fem);
                }
            }
        } elseif ($esBanq && $bloqueObj !== null) {
            $listaPos = BLOQUE_POS[$bloqueObj] ?? ['DC'];
            $ph = implode(',', array_fill(0, count($listaPos), '?'));
            $p = sacarUno(array_merge($baseWhere, ["pos IN ($ph)"]), array_merge($baseParams, $listaPos), $excl, $fem);
            if (!$p) $p = sacarUno(["pos IN ($ph)"], $listaPos, $excl, $fem);
        } else {
            // Reservas: mayoría jugadores de campo, pequeña opción de portero
            $filtroCampo = mt_rand(1, 100) <= 10 ? 'es_por = 1' : 'es_por = 0';
            $p = sacarUno(array_merge($baseWhere, [$filtroCampo]), $baseParams, $excl, $fem);
            if (!$p) $p = sacarUno([$filtroCampo], [], $excl, $fem);
        }

        if (!$p) $p = sacarUno(['es_por = 0'], [], $excl, $fem);
        if (!$p) $p = sacarUno([], [], $excl, $fem);

        if ($p) {
            $ops[] = $p;
            $excl[] = $p['base_key'];
            if ($p['tipo_real'] === 'icono') $iconos++;
        }
    }
    return $ops;
}

function primerHuecoVacio(array $sq): ?int {
    foreach ($sq as $i => $p) {
        if (!$p) return $i;
    }
    return null;
}

function entrenadores(array $d): array {
    $ligasCount = [];
    $natsCount = [];
    foreach (array_slice($d['sq'], 0, 11) as $p) {
        if (!$p) continue;
        if ($p['liga'] !== 'Iconos') $ligasCount[$p['liga']] = ($ligasCount[$p['liga']] ?? 0) + 1;
        $natsCount[$p['nat']] = ($natsCount[$p['nat']] ?? 0) + 1;
    }
    arsort($ligasCount);
    arsort($natsCount);
    $topLigas = array_keys(array_slice($ligasCount, 0, 3, true));
    $topNats = array_keys(array_slice($natsCount, 0, 3, true));

    // Completar con ligas reales de SQLite para variedad
    $otrasLigas = dbJugadores()->query("SELECT liga FROM players WHERE liga != 'Iconos' GROUP BY liga ORDER BY COUNT(*) DESC LIMIT 12")->fetchAll(PDO::FETCH_COLUMN);
    shuffle($otrasLigas);
    $natsBase = ['ES', 'GB-ENG', 'IT', 'DE', 'FR', 'PT', 'NL', 'AR', 'BR'];
    shuffle($natsBase);

    $pares = [];
    $usados = [];
    $intento = 0;
    while (count($pares) < 5 && $intento < 40) {
        $intento++;
        if (count($pares) < 3 && isset($topLigas[count($pares)])) {
            $liga = $topLigas[count($pares)];
            $nat = $topNats[count($pares)] ?? $natsBase[array_rand($natsBase)];
        } else {
            $liga = $otrasLigas[array_rand($otrasLigas)];
            $nat = $natsBase[array_rand($natsBase)];
        }
        $key = $liga . '|' . $nat;
        if (isset($usados[$key])) continue;
        $usados[$key] = true;

        $poolNombres = NOMBRES_MGR[$nat] ?? NOMBRES_MGR['DEF'];
        $nombre = $poolNombres[count($pares) % count($poolNombres)];
        $pares[] = ['n' => $nombre, 'nat' => $nat, 'liga' => $liga];
    }
    return $pares;
}

function torneo(): array {
    $nombres = [
        'Atlètic Torrent','Dynamo Turia','Sporting Albufera','Racing Norte','Unión Sur',
        'Inter Puerto','Real Huerta','CF Mestalla','Olímpic Safor','Deportivo Sierra',
        'Rovers FC','United Docks','Borussia Nord','Virtus Roma','Olympique Azur',
        'Benfica Sul','Ajax Oost','Boca Sur','River Norte','Santos Praia',
        'Celtic Park','Lobos FC','Halcones CF','Titanes FC','Cometas FC',
        'Ciclones FC','Dragones FC','Toros CF','Águilas FC','Tiburones FC','Panteras FC',
    ];
    shuffle($nombres);
    $vivos = [['n' => 'TU EQUIPO', 'yo' => 1, 'r' => 0]];
    foreach ($nombres as $nom) {
        $vivos[] = ['n' => $nom, 'r' => mt_rand(73, 86)];
    }
    return ['ronda' => 0, 'vivos' => $vivos, 'hist' => [], 'fin' => false];
}

function simularPenaltis(array $d, array $riv): array {
    [, $q] = quimica($d['f'], $d['sq'], $d['mgr']);
    $por = $d['sq'][0] ?? null;
    $ovrPor = ($por && ($por['es_por'] ?? 0) === 1) ? $por['ovr'] : 55;
    $pYo = max(0.58, min(0.84, 0.72 + ($ovrPor - 78) * 0.004 + ($q - 75) * 0.001));
    $pRiv = max(0.58, min(0.82, 0.72 + ($riv['r'] - 78) * 0.004));

    $a = 0; $b = 0;
    for ($t = 0; $t < 5; $t++) {
        if (rnd() < $pYo) $a++;
        if (rnd() < $pRiv) $b++;
        $quedan = 4 - $t;
        if (abs($a - $b) > $quedan) break;
    }
    while ($a === $b) {
        $ga = rnd() < $pYo;
        $gb = rnd() < $pRiv;
        if ($ga) $a++;
        if ($gb) $b++;
    }
    return [$a, $b, $a > $b];
}

function cerrarRonda(array &$d, array $g, bool $gano, bool $pen, ?array $penScore): void {
    $T = &$d['t'];
    $v = $T['vivos'];
    $sig = [];
    $res = [];
    $d['dif_goles'] = (int) ($d['dif_goles'] ?? 0) + ($g[0] - $g[1]);

    for ($i = 0; $i < count($v); $i += 2) {
        if ($i === 0) {
            $r = ['g' => $g, 'w' => $gano ? 0 : 1];
            $pSc = $penScore;
        } else {
            $r = simIA($v[$i], $v[$i + 1]);
            $pSc = null;
        }
        $res[] = [$v[$i]['n'], $v[$i + 1]['n'], $r['g'], $r['w'], $i === 0 ? $pen : ($r['g'][0] === $r['g'][1]), $pSc];
        $sig[] = $v[$i + $r['w']];
    }

    $T['hist'][] = $res;
    $T['vivos'] = $sig;
    if ($gano) $T['ronda']++;

    if (!$gano || $T['ronda'] >= 5) {
        $T['fin'] = $gano ? 'campeon' : 'eliminado';
        $d['fase'] = 'fin';
        [, $q] = quimica($d['f'], $d['sq'], $d['mgr']);
        $m = media($d['sq']);
        $d['puntos'] = calcularPuntos($T['ronda'], $gano, $m, $q, $d['dif_goles']);
        $d['nombre_guardado'] = ($d['nombre'] !== '' && $d['nombre'] !== 'Anónimo');

        try {
            $pdo = dbRanking();
            $st = $pdo->prepare("INSERT INTO r (nombre, puntos, rondas, media, quimica, dif_goles, formacion, fecha) VALUES (?,?,?,?,?,?,?,date('now'))");
            $st->execute([$d['nombre'], $d['puntos'], $T['ronda'], $m, $q, $d['dif_goles'], $d['f']]);
            $d['ranking_id'] = (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            $d['ranking_err'] = 'No se pudo guardar en el ranking.';
        }
    }
}

function elegirGoleador(array $d): ?array {
    $pesos = [];
    $exp = $d['exp'] ?? [];
    foreach (FORMACIONES[$d['f']]['p'] as $i => $slot) {
        $p = $d['sq'][$i] ?? null;
        if (!$p || in_array($p['id'], $exp, true)) continue;
        $z = $slot[0];
        $w = match ($z) {
            'DC'        => 35,
            'ED', 'EI'  => 20,
            'MCO', 'SD' => 18,
            'MD', 'MI'  => 12,
            'MC'        => 10,
            'MCD'       => 4,
            'DFC', 'LD', 'LI', 'CAD', 'CAI' => 2,
            default     => 0, // POR
        };
        if ($w > 0) $pesos[] = [$p, $w];
    }
    if (!$pesos) return null;
    $suma = array_sum(array_column($pesos, 1));
    $r = mt_rand(1, $suma);
    foreach ($pesos as [$p, $w]) {
        $r -= $w;
        if ($r <= 0) return $p;
    }
    return $pesos[0][0];
}

function elegirJugadorCampo(array $d, array $excluirIds = []): ?array {
    $pool = [];
    foreach (array_slice($d['sq'], 0, 11) as $i => $p) {
        if (!$p || $i === 0) continue;
        if (in_array($p['id'], $excluirIds, true)) continue;
        $pool[] = $p;
    }
    return $pool ? $pool[array_rand($pool)] : null;
}

function evObj(int $min, string $tipo, string $lado, string $jugador, string $txt): array {
    return ['min' => $min, 'tipo' => $tipo, 'lado' => $lado, 'jugador' => $jugador, 'txt' => $txt];
}

function minuto(array &$d, string $tac): array {
    $P = &$d['p'];
    $P['min']++;
    $m = $P['min'];
    $P['tac'] = in_array($tac, ['def', 'int', 'ofe'], true) ? $tac : 'int';
    $ev = [];

    [$atk, $def] = fuerza($d, $P['rojas'][0] ?? 0);
    $riv = $d['t']['vivos'][1];
    $rivR = (float) ($P['riv_r'] ?? $riv['r']);

    [$ka, $kd] = match ($P['tac']) {
        'def' => [0.70, 0.68],
        'ofe' => [1.38, 1.35],
        default => [1.0, 1.0],
    };

    // Posesión dinámica alrededor de la diferencia de nivel y mentalidad
    $posObj = max(32, min(68, (int) round(50 + ($atk - $rivR) * 1.1 + ($P['tac'] === 'def' ? -5 : ($P['tac'] === 'ofe' ? 4 : 0)))));
    $P['pos_yo'] = (int) round($P['pos_yo'] * 0.85 + $posObj * 0.15);

    $tirador = elegirGoleador($d);
    $noDisp = array_merge($d['exp'] ?? [], $d['les'] ?? []);

    // Ataque del usuario
    if ($tirador && rnd() < prob($atk, $rivR) * $ka) {
        $P['g'][0]++;
        $P['tiros'][0]++;
        $P['puerta'][0]++;
        $ev[] = evObj($m, 'gol_yo', 'yo', $tirador['n'], "$m' GOL de {$tirador['n']}");
    } elseif ($tirador && rnd() < 0.055 * $ka) {
        $P['tiros'][0]++;
        if (rnd() < 0.45) {
            $P['puerta'][0]++;
            $ev[] = evObj($m, 'ocasion_yo', 'yo', $tirador['n'], "$m' Paradón al tiro de {$tirador['n']}");
        } else {
            $ev[] = evObj($m, 'ocasion_yo', 'yo', $tirador['n'], "$m' Ocasión de {$tirador['n']}, fuera por poco");
        }
    }

    // Ataque del rival
    if (rnd() < prob($rivR, $def) * $kd) {
        $P['g'][1]++;
        $P['tiros'][1]++;
        $P['puerta'][1]++;
        $extraTxt = $P['tac'] === 'ofe' ? ' al contraataque' : '';
        $ev[] = evObj($m, 'gol_riv', 'riv', $riv['n'], "$m' Gol de {$riv['n']}{$extraTxt}");
    } elseif (rnd() < 0.048 * $kd) {
        $P['tiros'][1]++;
        if (rnd() < 0.5) {
            $P['puerta'][1]++;
            $ev[] = evObj($m, 'parada_yo', 'riv', $riv['n'], "$m' Buena parada de tu portero ante {$riv['n']}");
        } else {
            $ev[] = evObj($m, 'parada_yo', 'riv', $riv['n'], "$m' Remate desviado de {$riv['n']}");
        }
    }

    // Tarjetas (sin expulsar dos veces al mismo jugador)
    if (rnd() < 0.022) {
        $otro = elegirJugadorCampo($d, $d['exp'] ?? []);
        if ($otro) {
            if (rnd() < 0.06 && count($d['exp'] ?? []) < 3) {
                $d['exp'][] = $otro['id'];
                $P['rojas'][0]++;
                $ev[] = evObj($m, 'roja', 'yo', $otro['n'], "$m' Roja directa a {$otro['n']}");
            } else {
                $P['amarillas'][0]++;
                $ev[] = evObj($m, 'amarilla', 'yo', $otro['n'], "$m' Amarilla a {$otro['n']}");
            }
        }
    } elseif (rnd() < 0.015) {
        $P['amarillas'][1]++;
    }

    // Lesiones (nunca repite sobre un jugador ya lesionado o expulsado)
    if (rnd() < 0.0045 && count($d['les'] ?? []) < 2) {
        $otro = elegirJugadorCampo($d, $noDisp);
        if ($otro) {
            $d['les'][] = $otro['id'];
            $ev[] = evObj($m, 'lesion', 'yo', $otro['n'], "$m' {$otro['n']} se lesiona: cámbialo");
        }
    }

    if ($m === 45) {
        $ev[] = evObj(45, 'descanso', 'sis', '', 'Descanso: puedes hacer cambios y ajustar la táctica');
    }

    foreach ($ev as $item) {
        $P['log'][] = $item;
    }
    return $ev;
}

// ---------- RUTEO DE ACCIONES ----------

if ($a === 'ranking') {
    try {
        $rows = dbRanking()->query('SELECT nombre, puntos, rondas, media, quimica, dif_goles, formacion, fecha FROM r ORDER BY puntos DESC, id DESC LIMIT 30')->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($rows);
    } catch (Throwable $e) {
        echo json_encode(['error' => 'No se pudo cargar el ranking: ' . $e->getMessage()]);
    }
    exit;
}

if ($a === 'nuevo') {
    $forms = array_keys(FORMACIONES);
    shuffle($forms);
    $nombre = isset($in['nombre']) && trim((string) $in['nombre']) !== ''
        ? cortarTexto((string) $in['nombre'])
        : 'Anónimo';
    $incluirFem = array_key_exists('incluir_fem', $in) ? (bool) $in['incluir_fem'] : true;

    $d = [
        'fase'            => 'formacion',
        'nombre'          => $nombre,
        'incluir_fem'     => $incluirFem,
        'formaciones'     => array_slice($forms, 0, 5),
        'sq'              => array_fill(0, 23, null),
        'cap'             => null,
        'cap_elegido'     => false,
        'op'              => [],
        'op_hueco'        => null,
        'op_cache'        => [],
        'mgr'             => null,
        'les'             => [],
        'exp'             => [],
        'dif_goles'       => 0,
        'ultimo_log'      => [],
        'ultimo_partido'  => null,
        'ranking_id'      => null,
        'nombre_guardado' => false,
    ];
} elseif ($d) {
    $k = (int) ($in['i'] ?? -1);

    if ($a === 'formacion' && $d['fase'] === 'formacion' && in_array($in['f'] ?? '', $d['formaciones'], true)) {
        $d['f'] = $in['f'];
        $d['fase'] = 'draft';
        $d['op_hueco'] = 'cap';
        $d['op'] = generarCapitan($d);
    } elseif ($a === 'abrir_hueco' && $d['fase'] === 'draft' && !empty($d['cap_elegido'])) {
        if ($k >= 0 && $k < 23 && $d['sq'][$k] === null) {
            if (!isset($d['op_cache'][$k])) {
                $d['op_cache'][$k] = generarOpcionesHueco($d, $k);
            }
            $d['op_hueco'] = $k;
            $d['op'] = $d['op_cache'][$k];
        } else {
            $extra['err'] = 'Ese hueco ya está ocupado.';
        }
    } elseif ($a === 'cerrar_hueco' && $d['fase'] === 'draft' && !empty($d['cap_elegido'])) {
        $d['op'] = [];
        $d['op_hueco'] = null;
    } elseif ($a === 'elegir' && $d['fase'] === 'draft' && isset($d['op'][$k])) {
        $p = $d['op'][$k];

        if (empty($d['cap_elegido'])) {
            $slots = array_column(FORMACIONES[$d['f']]['p'], 0);
            $mejor = 0;
            $val = -1;
            foreach ($slots as $si => $sPos) {
                $e = encaje($p, $sPos);
                if ($e > $val) {
                    $val = $e;
                    $mejor = $si;
                }
            }
            $d['cap'] = $mejor;
            $d['cap_elegido'] = true;
            $d['sq'][$mejor] = $p;
            $d['op'] = [];
            $d['op_hueco'] = null;
            $d['op_cache'] = [];
        } elseif (is_int($d['op_hueco']) && $d['sq'][$d['op_hueco']] === null) {
            $slot = $d['op_hueco'];
            $d['sq'][$slot] = $p;
            unset($d['op_cache'][$slot]);

            // Limpia cachés de otros huecos que contuvieran al mismo futbolista (base_key)
            foreach ($d['op_cache'] as $ci => $lista) {
                foreach ($lista as $cand) {
                    if ($cand['base_key'] === $p['base_key']) {
                        unset($d['op_cache'][$ci]);
                        break;
                    }
                }
            }

            $d['op'] = [];
            $d['op_hueco'] = null;

            if (primerHuecoVacio($d['sq']) === null) {
                $d['fase'] = 'mister';
                $d['op_hueco'] = 'mgr';
                $d['op'] = entrenadores($d);
                $d['op_cache'] = [];
            }
        }
    } elseif ($a === 'elegir' && $d['fase'] === 'mister' && isset($d['op'][$k])) {
        $d['mgr'] = $d['op'][$k];
        $d['op'] = [];
        $d['op_hueco'] = null;
        $d['t'] = torneo();
        $d['fase'] = 'equipo';
    } elseif ($a === 'cambiar' && in_array($d['fase'], ['draft', 'mister', 'equipo', 'partido'], true)) {
        $j = (int) ($in['j'] ?? -1);
        if ($k < 0 || $k >= 23 || $j < 0 || $j >= 23 || $k === $j) {
            $extra['err'] = 'Selección no válida.';
        } elseif ($d['fase'] === 'partido') {
            $pK = $d['sq'][$k];
            $pJ = $d['sq'][$j];
            $exp = $d['exp'] ?? [];
            $sal = $d['p']['salidos'] ?? [];

            if (!$pK || !$pJ) {
                $extra['err'] = 'No puedes mover huecos vacíos durante el partido.';
            } elseif ($k >= 18 || $j >= 18) {
                $extra['err'] = 'Los reservas no pueden entrar durante el partido.';
            } elseif (in_array($pK['id'], $exp, true) || in_array($pJ['id'], $exp, true)) {
                $extra['err'] = 'Un jugador expulsado no puede ser sustituido.';
            } elseif ($k < 11 && $j < 11) {
                // Reordenación táctica entre titulares (no gasta cambio)
                [$d['sq'][$k], $d['sq'][$j]] = [$d['sq'][$j], $d['sq'][$k]];
                if ($d['cap'] === $k) $d['cap'] = $j;
                elseif ($d['cap'] === $j) $d['cap'] = $k;
            } elseif ($k >= 11 && $j >= 11) {
                [$d['sq'][$k], $d['sq'][$j]] = [$d['sq'][$j], $d['sq'][$k]];
            } else {
                // Sustitución titular <-> suplente
                $iTit = $k < 11 ? $k : $j;
                $iSup = $k < 11 ? $j : $k;
                $sale = $d['sq'][$iTit];
                $entra = $d['sq'][$iSup];
                if (($d['p']['cambios'] ?? 0) >= ($d['p']['max_cambios'] ?? 5)) {
                    $extra['err'] = 'Ya has agotado los 5 cambios.';
                } elseif (in_array($entra['id'], $sal, true)) {
                    $extra['err'] = 'Ese jugador ya salió del campo.';
                } else {
                    [$d['sq'][$iTit], $d['sq'][$iSup]] = [$d['sq'][$iSup], $d['sq'][$iTit]];
                    if ($d['cap'] === $iTit) $d['cap'] = $iSup;
                    $d['p']['cambios']++;
                    $d['p']['salidos'][] = $sale['id'];
                    $evSub = evObj($d['p']['min'], 'cambio', 'yo', $entra['n'], "{$d['p']['min']}' Cambio: sale {$sale['n']}, entra {$entra['n']}");
                    $d['p']['log'][] = $evSub;
                    $extra['ev'] = [$evSub];
                }
            }
        } else {
            // En draft, mister y equipo: intercambio libre total (incluso con huecos vacíos)
            [$d['sq'][$k], $d['sq'][$j]] = [$d['sq'][$j], $d['sq'][$k]];
            if ($d['cap'] === $k) $d['cap'] = $j;
            elseif ($d['cap'] === $j) $d['cap'] = $k;

            // Si movimos una carta a un hueco que tenía opciones cacheadas, limpiar ese caché
            if ($d['sq'][$k] !== null && isset($d['op_cache'][$k])) unset($d['op_cache'][$k]);
            if ($d['sq'][$j] !== null && isset($d['op_cache'][$j])) unset($d['op_cache'][$j]);
            if (is_int($d['op_hueco']) && $d['sq'][$d['op_hueco']] !== null) {
                $d['op'] = [];
                $d['op_hueco'] = null;
            }
        }
    } elseif ($a === 'jugar' && $d['fase'] === 'equipo') {
        $riv = $d['t']['vivos'][1];
        [$rLo, $rHi] = rondaRivalRango((int) $d['t']['ronda']);
        $rivBlend = (int) max($rLo, min($rHi, round(($riv['r'] + mt_rand($rLo, $rHi)) / 2)));

        $d['fase'] = 'partido';
        $d['les'] = [];
        $d['exp'] = [];
        $d['p'] = [
            'min'         => 0,
            'g'           => [0, 0],
            'tac'         => 'int',
            'riv_r'       => $rivBlend,
            'pos_yo'      => 50,
            'tiros'       => [0, 0],
            'puerta'      => [0, 0],
            'amarillas'   => [0, 0],
            'rojas'       => [0, 0],
            'cambios'     => 0,
            'max_cambios' => 5,
            'salidos'     => [],
            'log'         => [],
        ];
    } elseif ($a === 'minuto' && $d['fase'] === 'partido') {
        $extra['ev'] = minuto($d, (string) ($in['tac'] ?? 'int'));
        if ($d['p']['min'] >= 90) {
            $g = $d['p']['g'];
            $riv = $d['t']['vivos'][1];
            $pen = ($g[0] === $g[1]);
            $penScore = null;

            if ($pen) {
                [$pa, $pb, $gano] = simularPenaltis($d, $riv);
                $penScore = [$pa, $pb];
                $evFin = evObj(90, 'final', 'sis', '', "Final: {$g[0]}-{$g[1]}");
                $evPen = evObj(90, 'penaltis', $gano ? 'yo' : 'riv', '', "Penaltis: {$pa}-{$pb}" . ($gano ? ' ¡Ganas la tanda!' : ' · Caes en penaltis'));
                $extra['ev'][] = $evFin;
                $extra['ev'][] = $evPen;
                $d['p']['log'][] = $evFin;
                $d['p']['log'][] = $evPen;
            } else {
                $gano = $g[0] > $g[1];
                $evFin = evObj(90, 'final', 'sis', '', "Final: {$g[0]}-{$g[1]}" . ($gano ? ' · ¡Victoria!' : ' · Derrota'));
                $extra['ev'][] = $evFin;
                $d['p']['log'][] = $evFin;
            }

            $d['ultimo_log'] = $d['p']['log'];
            $d['ultimo_partido'] = [
                'rival'     => $riv['n'],
                'g'         => $g,
                'pen'       => $pen,
                'pen_score' => $penScore,
                'gano'      => $gano,
                'pos_yo'    => $d['p']['pos_yo'],
                'tiros'     => $d['p']['tiros'],
                'puerta'    => $d['p']['puerta'],
                'amarillas' => $d['p']['amarillas'],
                'rojas'     => $d['p']['rojas'],
            ];

            $d['fase'] = 'equipo';
            $d['les'] = [];
            $d['exp'] = [];
            $d['p'] = null;
            $extra['acabado'] = true;
            cerrarRonda($d, $g, $gano, $pen, $penScore);
        }
    } elseif ($a === 'guardar_nombre' && $d['fase'] === 'fin' && !empty($d['ranking_id'])) {
        $nuevoNombre = cortarTexto((string) ($in['nombre'] ?? ''));
        $d['nombre'] = $nuevoNombre;
        $d['nombre_guardado'] = true;
        try {
            $st = dbRanking()->prepare('UPDATE r SET nombre = ? WHERE id = ?');
            $st->execute([$nuevoNombre, (int) $d['ranking_id']]);
            $extra['ok_nombre'] = true;
        } catch (Throwable $e) {
            $extra['err'] = 'No se pudo actualizar el nombre.';
        }
    }
}

if (!$d) {
    echo json_encode(['fase' => 'inicio', 'bench_req' => BENCH_REQ]);
    exit;
}

$v = $d + $extra;
// No filtrar opciones cacheadas ni IDs internos al navegador
unset($v['op_cache'], $v['ranking_id']);

if (isset($d['f'])) {
    [$q, $total, $l] = quimica($d['f'], $d['sq'], $d['mgr']);
    $v['q'] = $q;
    $v['quimica'] = $total;
    $v['links'] = $l;
    $v['pos'] = FORMACIONES[$d['f']]['p'];
}

$v['media'] = media($d['sq']);
$v['hueco'] = !empty($d['cap_elegido']) ? primerHuecoVacio($d['sq']) : null;
$v['bench_req'] = BENCH_REQ;
$v['info'] = array_map(fn($f) => ['mod' => FORMACIONES[$f]['mod'], 'desc' => FORMACIONES[$f]['desc']], array_combine($d['formaciones'], $d['formaciones']));
$v['banderas'] = BANDERAS;
$v['puede_nombrar'] = ($d['fase'] === 'fin' && !empty($d['ranking_id']) && empty($d['nombre_guardado']));

echo json_encode($v, JSON_UNESCAPED_UNICODE);