<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once dirname(__DIR__) . '/src/datos.php';
require_once dirname(__DIR__) . '/src/motor.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const RANKING_RONDAS_PTS = [0, 15, 35, 60, 90, 130];
const MAX_CAMBIOS = 5;

function responder(array $payload, int $code = 200): never {
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function leerEntrada(): array {
    $raw = file_get_contents('php://input');
    $json = [];
    if (is_string($raw) && trim($raw) !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) {
            $json = $dec;
        }
    }
    return array_merge($_GET, $_POST, $json);
}

function rankingDb(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear la carpeta data/');
    }
    $pdo = new PDO('sqlite:' . $dir . '/ranking.db', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS ranking (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nombre TEXT NOT NULL,
            puntos INTEGER NOT NULL,
            rondas INTEGER NOT NULL,
            media INTEGER NOT NULL,
            quimica INTEGER NOT NULL,
            dif_goles INTEGER NOT NULL,
            formacion TEXT NOT NULL,
            fecha TEXT NOT NULL
        )
    ');
    return $pdo;
}

function draftVacio(): array {
    return [
        'fase'            => 'inicio',
        'nombre'          => '',
        'incluir_fem'     => true,
        'formacion'       => '4-4-2',
        'jugadores'       => array_fill(0, 23, null),
        'cap'             => null,
        'cap_elegido'     => false,
        'entrenador'      => null,
        'opciones'        => [],
        'op_hueco'        => null,
        'op_pos'          => '',
        'tac'             => 'int',
        'torneo'          => null,
        'partido'         => null,
        'ultimo_partido'  => null,
        'lesionados'      => [],
        'expulsados'      => [],
        'salidos'         => [],
        'amarillas'       => [],
        'cambios'         => 0,
        'rondas_ganadas'  => 0,
        'dif_goles'       => 0,
        'puntos'          => 0,
        'rank_id'         => null,
        'puede_nombrar'   => false,
        'ok_nombre'       => false,
    ];
}

function &draftActual(): array {
    if (!isset($_SESSION['futdraft']) || !is_array($_SESSION['futdraft'])) {
        $_SESSION['futdraft'] = draftVacio();
    }
    return $_SESSION['futdraft'];
}

function idsUsados(array $d): array {
    $ids = [];
    foreach (($d['jugadores'] ?? []) as $p) {
        if (is_array($p) && isset($p['id'])) {
            $ids[] = (int)$p['id'];
        }
    }
    return $ids;
}

function limpiarTexto(string $txt, int $maxLen = 20): string {
    $clean = trim((string)preg_replace('/\s+/', ' ', $txt));
    if (function_exists('mb_substr')) {
        return mb_substr($clean, 0, $maxLen, 'UTF-8');
    }
    return substr($clean, 0, $maxLen);
}

function rivalActual(array $d): ?array {
    $t = $d['torneo'] ?? null;
    if (!$t || !empty($t['fin'])) {
        return null;
    }
    $rIdx = (int)($t['ronda'] ?? 0);
    $match = $t['rondas'][$rIdx][0] ?? null;
    if (!$match) {
        return null;
    }
    if (!empty($match['a']) && empty($match['a']['user'])) {
        return $match['a'];
    }
    if (!empty($match['b']) && empty($match['b']['user'])) {
        return $match['b'];
    }
    return null;
}

function calcularPuntos(array $d, int $rondasGanadas, int $difGoles): int {
    $res = resumenEquipo($d);
    $rPts = RANKING_RONDAS_PTS[min(5, max(0, $rondasGanadas))] ?? 0;
    $dgPts = max(-15, min(35, $difGoles * 3));
    return max(0, $rPts + $res['media'] + $res['quimica'] + $dgPts);
}

function guardarRanking(array &$d): void {
    $res = resumenEquipo($d);
    $puntos = calcularPuntos($d, (int)$d['rondas_ganadas'], (int)$d['dif_goles']);
    $d['puntos'] = $puntos;

    $nombre = limpiarTexto((string)($d['nombre'] ?? ''), 20);
    if ($nombre === '') {
        $d['puede_nombrar'] = true;
        $d['ok_nombre'] = false;
        return;
    }

    $stmt = rankingDb()->prepare(
        'INSERT INTO ranking (nombre, puntos, rondas, media, quimica, dif_goles, formacion, fecha)
         VALUES (:nombre, :puntos, :rondas, :media, :quimica, :dif_goles, :formacion, :fecha)'
    );
    $stmt->execute([
        ':nombre'    => $nombre,
        ':puntos'    => $puntos,
        ':rondas'    => (int)$d['rondas_ganadas'],
        ':media'     => $res['media'],
        ':quimica'   => $res['quimica'],
        ':dif_goles' => (int)$d['dif_goles'],
        ':formacion' => (string)$d['formacion'],
        ':fecha'     => date('Y-m-d'),
    ]);
    $d['rank_id'] = (int)rankingDb()->lastInsertId();
    $d['puede_nombrar'] = false;
    $d['ok_nombre'] = true;
}

function elegirJugadorLinea(array $d, array $grupos, array $excluir = []): ?array {
    $les = array_flip($d['lesionados'] ?? []);
    $exp = array_flip($d['expulsados'] ?? []);
    $excl = array_flip($excluir);
    $jugs = $d['jugadores'] ?? [];
    $slots = FORMACIONES[$d['formacion'] ?? '4-4-2']['slots'] ?? FORMACIONES['4-4-2']['slots'];

    $cand = [];
    for ($i = 0; $i < 11; $i++) {
        $p = $jugs[$i] ?? null;
        if (!$p || isset($les[$i]) || isset($exp[$i]) || isset($excl[$i])) {
            continue;
        }
        $pos = $slots[$i][0] ?? 'MC';
        $g = GRUPO_POS[$pos] ?? 'MED';
        if (in_array($g, $grupos, true)) {
            $peso = ($g === 'ATA') ? 4 : (($g === 'MED') ? 2 : 1);
            $cand[] = ['slot' => $i, 'p' => $p, 'peso' => $peso];
        }
    }
    if (!$cand) {
        for ($i = 1; $i < 11; $i++) {
            $p = $jugs[$i] ?? null;
            if ($p && !isset($les[$i]) && !isset($exp[$i]) && !isset($excl[$i])) {
                $cand[] = ['slot' => $i, 'p' => $p, 'peso' => 1];
            }
        }
    }
    if (!$cand) {
        return null;
    }
    $tot = array_sum(array_column($cand, 'peso'));
    $r = random_int(1, max(1, $tot));
    $acc = 0;
    foreach ($cand as $c) {
        $acc += $c['peso'];
        if ($r <= $acc) {
            return $c;
        }
    }
    return $cand[0];
}

function nombreEstrellaRival(array $riv): string {
    $ests = $riv['estrellas'] ?? [];
    if ($ests && is_array($ests)) {
        return (string)$ests[random_int(0, count($ests) - 1)];
    }
    return (string)($riv['n'] ?? 'Rival');
}

function agregarEventoPartido(array &$p, int $min, string $eq, string $tipo, string $txt, string $jug = ''): void {
    $p['ev'][] = [
        'min'  => $min,
        'eq'   => $eq,
        'tipo' => $tipo,
        'txt'  => $txt,
        'jug'  => $jug,
    ];
}

function simularPenaltis(array $d, array $riv, float $diffFuerza): array {
    $yo = [];
    $rv = [];
    $gYo = 0;
    $gRv = 0;

    $lanzadores = [];
    $les = array_flip($d['lesionados'] ?? []);
    $exp = array_flip($d['expulsados'] ?? []);
    for ($i = 10; $i >= 0; $i--) {
        $pl = $d['jugadores'][$i] ?? null;
        if ($pl && !isset($les[$i]) && !isset($exp[$i])) {
            $lanzadores[] = (string)($pl['nc'] ?? $pl['n']);
        }
    }
    if (!$lanzadores) {
        $lanzadores = ['Jugador'];
    }

    $probYo = max(65, min(85, 76 + (int)round($diffFuerza * 0.7)));
    $probRv = max(65, min(85, 76 - (int)round($diffFuerza * 0.7)));

    // Ronda inicial de 5 con cierre anticipado matemático
    for ($k = 0; $k < 5; $k++) {
        $okY = (random_int(1, 100) <= $probYo);
        $yo[] = ['ok' => $okY, 'jug' => $lanzadores[$k % count($lanzadores)]];
        if ($okY) {
            $gYo++;
        }
        $restY = 5 - ($k + 1);
        $restR = 5 - $k;
        if ($gYo > $gRv + $restR || $gRv > $gYo + $restY) {
            break;
        }

        $okR = (random_int(1, 100) <= $probRv);
        $rv[] = ['ok' => $okR, 'jug' => nombreEstrellaRival($riv)];
        if ($okR) {
            $gRv++;
        }
        $restR = 5 - ($k + 1);
        if ($gYo > $gRv + $restR || $gRv > $gYo + $restY) {
            break;
        }
    }

    // Muerte súbita
    $k = 5;
    while ($gYo === $gRv && $k < 12) {
        $okY = (random_int(1, 100) <= $probYo);
        $okR = (random_int(1, 100) <= $probRv);
        $yo[] = ['ok' => $okY, 'jug' => $lanzadores[$k % count($lanzadores)]];
        $rv[] = ['ok' => $okR, 'jug' => nombreEstrellaRival($riv)];
        if ($okY) {
            $gYo++;
        }
        if ($okR) {
            $gRv++;
        }
        $k++;
    }

    if ($gYo === $gRv) {
        if (random_int(0, 1) === 0) {
            $gYo++;
            $yo[] = ['ok' => true, 'jug' => $lanzadores[0]];
            $rv[] = ['ok' => false, 'jug' => nombreEstrellaRival($riv)];
        } else {
            $gRv++;
            $yo[] = ['ok' => false, 'jug' => $lanzadores[0]];
            $rv[] = ['ok' => true, 'jug' => nombreEstrellaRival($riv)];
        }
    }

    return [
        'g'    => [$gYo, $gRv],
        'yo'   => $yo,
        'riv'  => $rv,
        'gana' => ($gYo > $gRv) ? 'yo' : 'riv',
    ];
}

function finalizarPartido(array &$d, array &$p, array $riv): void {
    $gYo = (int)$p['g'][0];
    $gRv = (int)$p['g'][1];
    $pen = null;
    $penData = null;

    if ($gYo > $gRv) {
        $gano = true;
    } elseif ($gRv > $gYo) {
        $gano = false;
    } else {
        $yoF = resumenEquipo($d);
        $rvF = fuerzaRival($riv);
        $diff = ($yoF['f_atq'] + $yoF['f_def']) - ($rvF['f_atq'] + $rvF['f_def']);
        $penData = simularPenaltis($d, $riv, $diff * 0.5);
        $pen = $penData['g'][0] . '-' . $penData['g'][1];
        $gano = ($penData['gana'] === 'yo');
        agregarEventoPartido(
            $p,
            90,
            $gano ? 'yo' : 'riv',
            'penaltis',
            $gano
                ? "Tanda de penaltis: ¡victoria $pen!"
                : "Tanda de penaltis: derrota $pen",
            ''
        );
    }

    agregarEventoPartido($p, 90, 'sys', 'fin', "Final del partido: $gYo - $gRv" . ($pen ? " (pen. $pen)" : ''), '');

    $rIdx = (int)($d['torneo']['ronda'] ?? 0);
    $rondaNombre = RONDAS[$rIdx]['nombre'] ?? 'Partido';

    $match =& $d['torneo']['rondas'][$rIdx][0];
    $match['ga'] = $gYo;
    $match['gb'] = $gRv;
    $match['pen'] = $pen;
    $match['win'] = $gano ? 'a' : 'b';
    unset($match);

    resolverRondaIA($d['torneo'], $rIdx);

    $d['dif_goles'] = (int)$d['dif_goles'] + ($gYo - $gRv);

    $d['ultimo_partido'] = [
        'ronda'    => $rondaNombre,
        'rival'    => $riv,
        'g'        => [$gYo, $gRv],
        'pen'      => $pen,
        'pen_data' => $penData,
        'gano'     => $gano,
        'stats'    => $p['stats'],
        'ev'       => $p['ev'],
    ];

    if ($gano) {
        $d['rondas_ganadas'] = $rIdx + 1;
        $sig = $rIdx + 1;
        if (isset($d['torneo']['rondas'][$sig])) {
            $d['torneo']['rondas'][$sig][0]['a'] = $d['torneo']['rondas'][$rIdx][0]['a'];
            $d['torneo']['ronda'] = $sig;
            $d['fase'] = 'torneo';
        } else {
            $d['torneo']['fin'] = true;
            $d['torneo']['campeon'] = true;
            $d['fase'] = 'fin';
            guardarRanking($d);
        }
    } else {
        $d['torneo']['fin'] = true;
        $d['torneo']['campeon'] = false;
        $d['fase'] = 'fin';
        guardarRanking($d);
    }

    $d['partido'] = null;
    $d['lesionados'] = [];
    $d['expulsados'] = [];
    $d['salidos'] = [];
    $d['amarillas'] = [];
    $d['cambios'] = 0;
}

function nuevoEstadoPartido(): array {
    return [
        'min'            => 0,
        'g'              => [0, 0],
        'descanso_hecho' => false,
        'ev'             => [
            [
                'min'  => 0,
                'eq'   => 'sys',
                'tipo' => 'inicio',
                'txt'  => '¡Comienza el partido!',
                'jug'  => '',
            ],
        ],
        'stats'          => [
            'pos'     => [50, 50],
            'tiros'   => [0, 0],
            'puerta'  => [0, 0],
            'corners' => [0, 0],
            'faltas'  => [0, 0],
            'am'      => [0, 0],
            'rojas'   => [0, 0],
            'paradas' => [0, 0],
            'xg'      => [0.0, 0.0],
        ],
        'pos_raw'        => 0.0,
        'goleadores'     => ['yo' => [], 'riv' => []],
        'lesion_hecha'   => false,
    ];
}

function avanzarMinuto(array &$d, string $tac): array {
    $riv = rivalActual($d);
    if (!$riv || !is_array($d['partido'])) {
        return ['evs' => [], 'acabado' => true];
    }
    if (!in_array($tac, ['def', 'int', 'ofe'], true)) {
        $tac = 'int';
    }
    $d['tac'] = $tac;

    $p =& $d['partido'];
    $prevEvCount = count($p['ev']);

    $p['min'] = (int)$p['min'] + 1;
    $min = $p['min'];

    $yo = resumenEquipo($d);
    $rvF = fuerzaRival($riv);
    [$pGolYo, $pGolRv] = probGolMinuto($yo, $rvF, $tac);

    $modTacPos = match ($tac) {
        'def'   => -4.0,
        'ofe'   => 3.0,
        default => 0.0,
    };
    $diffMed = ($yo['med'] - (float)($riv['med'] ?? $riv['r'])) + $modTacPos;
    $swing = $diffMed * 0.25 + (random_int(-10, 10) * 0.22);
    $p['pos_raw'] = (float)$p['pos_raw'] * 0.85 + $swing * 0.15;
    $posYo = (int)round(max(28, min(72, 50 + $p['pos_raw'] * 4.5)));
    $p['stats']['pos'] = [$posYo, 100 - $posYo];

    $pPuertaYo = min(0.14, $pGolYo * 3.15);
    $pFueraYo  = min(0.15, $pGolYo * 3.6);
    $pPuertaRv = min(0.14, $pGolRv * 3.15);
    $pFueraRv  = min(0.15, $pGolRv * 3.6);

    $rollYo = mt_rand(1, 100000) / 100000.0;
    if ($rollYo < $pGolYo) {
        $j = elegirJugadorLinea($d, ['ATA', 'MED']);
        $jn = $j ? (string)($j['p']['nc'] ?? $j['p']['n']) : 'Delantero';
        $p['g'][0]++;
        $p['stats']['tiros'][0]++;
        $p['stats']['puerta'][0]++;
        $p['stats']['xg'][0] = round($p['stats']['xg'][0] + (mt_rand(18, 42) / 100.0), 2);
        $p['goleadores']['yo'][] = ['min' => $min, 'jug' => $jn];
        agregarEventoPartido($p, $min, 'yo', 'gol', "¡GOL de $jn!", $jn);
    } elseif ($rollYo < $pGolYo + $pPuertaYo) {
        $j = elegirJugadorLinea($d, ['ATA', 'MED']);
        $jn = $j ? (string)($j['p']['nc'] ?? $j['p']['n']) : 'Atacante';
        $p['stats']['tiros'][0]++;
        $p['stats']['puerta'][0]++;
        $p['stats']['paradas'][1]++;
        $p['stats']['xg'][0] = round($p['stats']['xg'][0] + (mt_rand(8, 22) / 100.0), 2);
        agregarEventoPartido($p, $min, 'yo', 'tiro_puerta', "Disparo de $jn, buena parada del portero", $jn);
        if (random_int(1, 100) <= 35) {
            $p['stats']['corners'][0]++;
        }
    } elseif ($rollYo < $pGolYo + $pPuertaYo + $pFueraYo) {
        $j = elegirJugadorLinea($d, ['ATA', 'MED']);
        $jn = $j ? (string)($j['p']['nc'] ?? $j['p']['n']) : 'Atacante';
        $p['stats']['tiros'][0]++;
        $p['stats']['xg'][0] = round($p['stats']['xg'][0] + (mt_rand(3, 9) / 100.0), 2);
        if (random_int(1, 100) <= 55) {
            agregarEventoPartido($p, $min, 'yo', 'tiro_fuera', "Ocasión de $jn, se marcha fuera por poco", $jn);
        }
        if (random_int(1, 100) <= 22) {
            $p['stats']['corners'][0]++;
        }
    }

    $rollRv = mt_rand(1, 100000) / 100000.0;
    if ($rollRv < $pGolRv) {
        $rn = nombreEstrellaRival($riv);
        $p['g'][1]++;
        $p['stats']['tiros'][1]++;
        $p['stats']['puerta'][1]++;
        $p['stats']['xg'][1] = round($p['stats']['xg'][1] + (mt_rand(18, 42) / 100.0), 2);
        $p['goleadores']['riv'][] = ['min' => $min, 'jug' => $rn];
        agregarEventoPartido($p, $min, 'riv', 'gol', "Gol de $rn ({$riv['n']})", $rn);
    } elseif ($rollRv < $pGolRv + $pPuertaRv) {
        $rn = nombreEstrellaRival($riv);
        $gk = $d['jugadores'][0] ?? null;
        $gkN = $gk ? (string)($gk['nc'] ?? $gk['n']) : 'tu portero';
        $p['stats']['tiros'][1]++;
        $p['stats']['puerta'][1]++;
        $p['stats']['paradas'][0]++;
        $p['stats']['xg'][1] = round($p['stats']['xg'][1] + (mt_rand(8, 22) / 100.0), 2);
        agregarEventoPartido($p, $min, 'riv', 'parada', "¡Paradón de $gkN al tiro de $rn!", $rn);
        if (random_int(1, 100) <= 35) {
            $p['stats']['corners'][1]++;
        }
    } elseif ($rollRv < $pGolRv + $pPuertaRv + $pFueraRv) {
        $rn = nombreEstrellaRival($riv);
        $p['stats']['tiros'][1]++;
        $p['stats']['xg'][1] = round($p['stats']['xg'][1] + (mt_rand(3, 9) / 100.0), 2);
        if (random_int(1, 100) <= 55) {
            agregarEventoPartido($p, $min, 'riv', 'tiro_fuera', "Remate de $rn, fuera por poco", $rn);
        }
        if (random_int(1, 100) <= 22) {
            $p['stats']['corners'][1]++;
        }
    }

    $faltaProb = ($tac === 'def') ? 95 : (($tac === 'ofe') ? 80 : 75);
    if (random_int(1, 1000) <= $faltaProb) {
        $eq = (random_int(1, 100) <= 50) ? 'yo' : 'riv';
        $idxEq = ($eq === 'yo') ? 0 : 1;
        $p['stats']['faltas'][$idxEq]++;

        if (random_int(1, 100) <= 22) {
            if ($eq === 'yo') {
                $j = elegirJugadorLinea($d, ['DEF', 'MED']);
                if ($j) {
                    $sl = $j['slot'];
                    $jn = (string)($j['p']['nc'] ?? $j['p']['n']);
                    $curAm = (int)($d['amarillas'][$sl] ?? 0);
                    if ($curAm >= 1 && count($d['expulsados']) < 2) {
                        $d['amarillas'][$sl] = 2;
                        $d['expulsados'][] = $sl;
                        $p['stats']['am'][0]++;
                        $p['stats']['rojas'][0]++;
                        agregarEventoPartido($p, $min, 'yo', 'roja', "Segunda amarilla y ROJA para $jn", $jn);
                    } elseif ($curAm === 0) {
                        $d['amarillas'][$sl] = 1;
                        $p['stats']['am'][0]++;
                        agregarEventoPartido($p, $min, 'yo', 'amarilla', "Amarilla para $jn", $jn);
                    }
                }
            } else {
                $rn = nombreEstrellaRival($riv);
                if (random_int(1, 100) <= 4 && $p['stats']['rojas'][1] < 2) {
                    $p['stats']['rojas'][1]++;
                    agregarEventoPartido($p, $min, 'riv', 'roja', "Roja directa para $rn ({$riv['n']})", $rn);
                } else {
                    $p['stats']['am'][1]++;
                    agregarEventoPartido($p, $min, 'riv', 'amarilla', "Amarilla para $rn ({$riv['n']})", $rn);
                }
            }
        }
    }

    if (empty($p['lesion_hecha']) && $min >= 18 && $min <= 78 && count($d['lesionados']) === 0
        && (int)$d['cambios'] < MAX_CAMBIOS && random_int(1, 1000) <= 4) {
        $j = elegirJugadorLinea($d, ['ATA', 'MED', 'DEF']);
        if ($j && $j['slot'] > 0) {
            $sl = $j['slot'];
            $jn = (string)($j['p']['nc'] ?? $j['p']['n']);
            $d['lesionados'][] = $sl;
            $p['lesion_hecha'] = true;
            agregarEventoPartido($p, $min, 'yo', 'lesion', "Lesión de $jn: requiere cambio", $jn);
        }
    }

    if ($min === 45 && empty($p['descanso_hecho'])) {
        $p['descanso_hecho'] = true;
        agregarEventoPartido($p, 45, 'sys', 'descanso', 'Descanso: revisa táctica y haz cambios si quieres', '');
    }

    $acabado = false;
    if ($min >= 90) {
        $acabado = true;
        finalizarPartido($d, $p, $riv);
    }

    $evs = $acabado
        ? array_slice($d['ultimo_partido']['ev'] ?? [], $prevEvCount)
        : array_slice($d['partido']['ev'] ?? [], $prevEvCount);

    return ['evs' => $evs, 'acabado' => $acabado];
}

function construirRespuesta(array $d, array $extra = []): array {
    $form = (string)($d['formacion'] ?? '4-4-2');
    $qInfo = calcularQuimica($d);
    $res = resumenEquipo($d);
    $slots = FORMACIONES[$form]['slots'] ?? FORMACIONES['4-4-2']['slots'];
    $benchReq = [];
    for ($i = 11; $i < 18; $i++) {
        $benchReq[$i] = slotPos($d, $i);
    }

    $riv = rivalActual($d);
    $tac = (string)($d['tac'] ?? 'int');
    $previa = $riv ? probabilidadesPartido($d, $riv, $tac) : null;

    $formacionesMeta = [];
    foreach (FORMACIONES as $k => $info) {
        $formacionesMeta[$k] = $info['slots'];
    }

    $payload = [
        'fase'           => (string)($d['fase'] ?? 'inicio'),
        'nombre'         => (string)($d['nombre'] ?? ''),
        'incluir_fem'    => (bool)($d['incluir_fem'] ?? true),
        'f'              => $form,
        'formaciones'    => $formacionesMeta,
        'pos'            => $slots,
        'pos_compat'     => POS_COMPAT,
        'bench_req'      => $benchReq,
        'sq'             => $d['jugadores'],
        'cap'            => $d['cap'],
        'cap_elegido'    => (bool)($d['cap_elegido'] ?? false),
        'mgr'            => $d['entrenador'],
        'op'             => $d['opciones'],
        'op_hueco'       => $d['op_hueco'],
        'op_pos'         => (string)($d['op_pos'] ?? ''),
        'q'              => $qInfo['ind'],
        'encajes'        => $qInfo['encajes'],
        'links'          => $qInfo['enlaces'],
        'quimica'        => $res['quimica'],
        'media'          => $res['media'],
        'mi_eq'          => $res,
        'tac'            => $tac,
        'rival'          => $riv,
        'previa'         => $previa,
        't'              => $d['torneo'],
        'rondas_info'    => RONDAS,
        'p'              => $d['partido'],
        'ultimo_partido' => $d['ultimo_partido'],
        'les'            => array_values($d['lesionados'] ?? []),
        'exp'            => array_values($d['expulsados'] ?? []),
        'salidos'        => array_values($d['salidos'] ?? []),
        'amarillas'      => (object)($d['amarillas'] ?? []),
        'cambios'        => (int)($d['cambios'] ?? 0),
        'max_cambios'    => MAX_CAMBIOS,
        'rondas_ganadas' => (int)($d['rondas_ganadas'] ?? 0),
        'dif_goles'      => (int)($d['dif_goles'] ?? 0),
        'puntos'         => (int)($d['puntos'] ?? 0),
        'puede_nombrar'  => (bool)($d['puede_nombrar'] ?? false),
        'ok_nombre'      => (bool)($d['ok_nombre'] ?? false),
        'banderas'       => banderasIso(),
    ];

    return array_merge($payload, $extra);
}

try {
    $in = leerEntrada();
    $accion = (string)($in['a'] ?? 'ver');
    $d =& draftActual();

    switch ($accion) {
        case 'ver':
            responder(construirRespuesta($d));

        case 'ranking':
            $rows = rankingDb()->query(
                'SELECT nombre, puntos, rondas, media, quimica, dif_goles, formacion, fecha
                 FROM ranking
                 ORDER BY puntos DESC, rondas DESC, media DESC, id DESC
                 LIMIT 50'
            )->fetchAll();
            responder($rows);

        case 'nuevo':
            $nombre = limpiarTexto((string)($in['nombre'] ?? ''), 20);
            $incluirFem = !array_key_exists('incluir_fem', $in) || filter_var($in['incluir_fem'], FILTER_VALIDATE_BOOLEAN);
            $_SESSION['futdraft'] = draftVacio();
            $d =& draftActual();
            $d['fase'] = 'formacion';
            $d['nombre'] = $nombre;
            $d['incluir_fem'] = $incluirFem;
            responder(construirRespuesta($d));

        case 'formacion':
            $f = (string)($in['f'] ?? '4-4-2');
            if (!isset(FORMACIONES[$f])) {
                responder(['error' => 'Formación no válida'], 400);
            }
            $d['formacion'] = $f;
            $d['jugadores'] = array_fill(0, 23, null);
            $d['cap'] = null;
            $d['cap_elegido'] = false;
            $d['entrenador'] = null;
            $d['fase'] = 'draft';
            $capSlot = random_int(1, 10);
            $reqPos = slotPos($d, $capSlot);
            $pool = jugadores((bool)$d['incluir_fem']);
            $d['op_hueco'] = $capSlot;
            $d['op_pos'] = $reqPos;
            $d['opciones'] = generarOpciones($pool, [], $reqPos, true, true);
            responder(construirRespuesta($d));

        case 'abrir_hueco':
            if (($d['fase'] ?? '') !== 'draft') {
                responder(['error' => 'No estás en la fase de draft'], 400);
            }
            $slot = (int)($in['i'] ?? -1);
            if ($slot < 0 || $slot > 22) {
                responder(['error' => 'Hueco no válido'], 400);
            }
            if ($d['jugadores'][$slot] !== null) {
                responder(construirRespuesta($d));
            }
            $esCap = (!$d['cap_elegido'] && $slot < 11);
            $reqPos = slotPos($d, $slot);
            if ($d['op_hueco'] === $slot && !empty($d['opciones'])) {
                responder(construirRespuesta($d));
            }
            $pool = jugadores((bool)$d['incluir_fem']);
            $d['op_hueco'] = $slot;
            $d['op_pos'] = $reqPos;
            $d['opciones'] = generarOpciones($pool, idsUsados($d), $reqPos, $esCap, $slot < 11);
            responder(construirRespuesta($d));

        case 'cerrar_hueco':
            responder(construirRespuesta($d, ['cerrar_picker' => true]));

        case 'elegir':
            $idx = (int)($in['i'] ?? -1);
            $fase = (string)($d['fase'] ?? '');

            if ($fase === 'draft') {
                $slot = $d['op_hueco'];
                if ($slot === null || !isset($d['opciones'][$idx])) {
                    responder(['error' => 'Selección no válida'], 400);
                }
                $d['jugadores'][$slot] = $d['opciones'][$idx];
                if (!$d['cap_elegido'] && $slot < 11) {
                    $d['cap'] = $slot;
                    $d['cap_elegido'] = true;
                }
                $d['opciones'] = [];
                $d['op_hueco'] = null;
                $d['op_pos'] = '';

                $llenos = 0;
                foreach ($d['jugadores'] as $pl) {
                    if ($pl !== null) {
                        $llenos++;
                    }
                }
                if ($llenos >= 23) {
                    $d['fase'] = 'mister';
                    $d['opciones'] = entrenadoresDraft((bool)$d['incluir_fem'], array_slice($d['jugadores'], 0, 11));
                }
                responder(construirRespuesta($d));
            }

            if ($fase === 'mister') {
                if (!isset($d['opciones'][$idx])) {
                    responder(['error' => 'Entrenador no válido'], 400);
                }
                $d['entrenador'] = $d['opciones'][$idx];
                $d['opciones'] = [];
                $d['op_hueco'] = null;
                $d['op_pos'] = '';
                $d['torneo'] = crearCuadroTorneo(equiposRivales());
                $d['fase'] = 'torneo';
                responder(construirRespuesta($d));
            }

            responder(['error' => 'No hay selección activa'], 400);

        case 'cambiar':
            $i = (int)($in['i'] ?? -1);
            $j = (int)($in['j'] ?? -1);
            if ($i < 0 || $i > 22 || $j < 0 || $j > 22 || $i === $j) {
                responder(['error' => 'Cambio no válido'], 400);
            }
            $fase = (string)($d['fase'] ?? '');
            if (!in_array($fase, ['draft', 'mister', 'torneo', 'partido'], true)) {
                responder(['error' => 'No se pueden hacer cambios en esta fase'], 400);
            }
            if ($d['jugadores'][$i] === null && $d['jugadores'][$j] === null) {
                responder(construirRespuesta($d));
            }

            if ($fase === 'partido') {
                if ($i >= 18 || $j >= 18) {
                    responder(['error' => 'Los reservas no pueden entrar durante el partido'], 400);
                }
                $exp = array_flip($d['expulsados'] ?? []);
                $sal = array_flip($d['salidos'] ?? []);

                $iCampo = ($i < 11);
                $jCampo = ($j < 11);

                if ($iCampo !== $jCampo) {
                    $campo = $iCampo ? $i : $j;
                    $banq  = $iCampo ? $j : $i;

                    if (isset($exp[$campo])) {
                        responder(['error' => 'No puedes sustituir a un jugador expulsado'], 400);
                    }
                    if (isset($sal[$banq])) {
                        responder(['error' => 'Ese jugador ya salió del campo'], 400);
                    }
                    if ($d['jugadores'][$banq] === null) {
                        responder(['error' => 'No hay jugador en ese hueco del banquillo'], 400);
                    }
                    if ((int)$d['cambios'] >= MAX_CAMBIOS) {
                        responder(['error' => 'Ya has agotado los ' . MAX_CAMBIOS . ' cambios'], 400);
                    }

                    $sale = $d['jugadores'][$campo];
                    $entra = $d['jugadores'][$banq];
                    $d['jugadores'][$campo] = $entra;
                    $d['jugadores'][$banq] = $sale;
                    $d['cambios'] = (int)$d['cambios'] + 1;
                    $d['salidos'][] = $banq;
                    $d['lesionados'] = array_values(array_filter($d['lesionados'], fn(int $x) => $x !== $campo));
                    unset($d['amarillas'][$campo]);
                    if ($d['cap'] === $campo) {
                        $d['cap'] = $banq;
                    }
                    if (is_array($d['partido'])) {
                        $nSale = (string)($sale['nc'] ?? $sale['n'] ?? '');
                        $nEntra = (string)($entra['nc'] ?? $entra['n'] ?? '');
                        agregarEventoPartido($d['partido'], (int)$d['partido']['min'], 'yo', 'cambio', "Cambio: entra $nEntra por $nSale", $nEntra);
                    }
                    responder(construirRespuesta($d));
                }

                if ($iCampo && $jCampo) {
                    $tmp = $d['jugadores'][$i];
                    $d['jugadores'][$i] = $d['jugadores'][$j];
                    $d['jugadores'][$j] = $tmp;

                    if ($d['cap'] === $i) {
                        $d['cap'] = $j;
                    } elseif ($d['cap'] === $j) {
                        $d['cap'] = $i;
                    }
                    $swapFlag = function (array $arr) use ($i, $j): array {
                        return array_values(array_map(fn(int $x) => $x === $i ? $j : ($x === $j ? $i : $x), $arr));
                    };
                    $d['lesionados'] = $swapFlag($d['lesionados']);
                    $d['expulsados'] = $swapFlag($d['expulsados']);
                    $ai = $d['amarillas'][$i] ?? null;
                    $aj = $d['amarillas'][$j] ?? null;
                    unset($d['amarillas'][$i], $d['amarillas'][$j]);
                    if ($aj !== null) {
                        $d['amarillas'][$i] = $aj;
                    }
                    if ($ai !== null) {
                        $d['amarillas'][$j] = $ai;
                    }
                    responder(construirRespuesta($d));
                }
            }

            $tmp = $d['jugadores'][$i];
            $d['jugadores'][$i] = $d['jugadores'][$j];
            $d['jugadores'][$j] = $tmp;
            if ($d['cap'] === $i) {
                $d['cap'] = $j;
            } elseif ($d['cap'] === $j) {
                $d['cap'] = $i;
            }
            if ($fase === 'draft' && $d['op_hueco'] !== null && $d['jugadores'][$d['op_hueco']] !== null) {
                $d['opciones'] = [];
                $d['op_hueco'] = null;
                $d['op_pos'] = '';
            }
            responder(construirRespuesta($d));

        case 'tactica':
            $t = (string)($in['tac'] ?? 'int');
            if (!in_array($t, ['def', 'int', 'ofe'], true)) {
                responder(['error' => 'Táctica no válida'], 400);
            }
            $d['tac'] = $t;
            responder(construirRespuesta($d));

        case 'jugar':
            if (($d['fase'] ?? '') !== 'torneo') {
                responder(['error' => 'No hay partido pendiente'], 400);
            }
            for ($i = 0; $i < 11; $i++) {
                if ($d['jugadores'][$i] === null) {
                    responder(['error' => 'Necesitas los 11 titulares para jugar'], 400);
                }
            }
            $riv = rivalActual($d);
            if (!$riv) {
                responder(['error' => 'No se encontró rival para esta ronda'], 400);
            }
            $d['lesionados'] = [];
            $d['expulsados'] = [];
            $d['salidos'] = [];
            $d['amarillas'] = [];
            $d['cambios'] = 0;
            $d['partido'] = nuevoEstadoPartido();
            $d['fase'] = 'partido';
            responder(construirRespuesta($d));

        case 'minuto':
            if (($d['fase'] ?? '') !== 'partido' || !is_array($d['partido'])) {
                responder(construirRespuesta($d, ['acabado' => true, 'ev' => []]));
            }
            $t = (string)($in['tac'] ?? $d['tac'] ?? 'int');
            $step = avanzarMinuto($d, $t);
            responder(construirRespuesta($d, [
                'ev'      => $step['evs'],
                'acabado' => $step['acabado'],
            ]));

        case 'guardar_nombre':
            if (($d['fase'] ?? '') !== 'fin') {
                responder(['error' => 'El torneo aún no ha terminado'], 400);
            }
            $nombre = limpiarTexto((string)($in['nombre'] ?? ''), 20);
            if ($nombre === '') {
                responder(['error' => 'Escribe un nombre válido'], 400);
            }
            $d['nombre'] = $nombre;
            if (!empty($d['rank_id'])) {
                $stmt = rankingDb()->prepare('UPDATE ranking SET nombre = :n WHERE id = :id');
                $stmt->execute([':n' => $nombre, ':id' => (int)$d['rank_id']]);
                $d['ok_nombre'] = true;
                $d['puede_nombrar'] = false;
            } else {
                guardarRanking($d);
            }
            responder(construirRespuesta($d));

        default:
            responder(['error' => 'Acción desconocida'], 400);
    }
} catch (Throwable $e) {
    responder(['error' => 'Error del servidor: ' . $e->getMessage()], 500);
}