<?php
declare(strict_types=1);

/**
 * Motor de reglas de FutDraft v2:
 *  - Formaciones y enlaces de química
 *  - Posiciones exactas, alternativas reales del CSV y compatibilidades clásicas estilo FIFA
 *  - Tandas de draft equilibradas (oro >= 78 homogéneo, sin platas ni mezclas raras)
 *  - Cálculo de química, valoración real, fuerzas ataque/medio/defensa
 *  - Probabilidad previa exacta (Poisson) y generación del cuadro eliminatorio (32 equipos)
 */

const FORMACIONES = [
    '4-4-2' => [
        'nombre' => '4-4-2',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 71], ['DFC', 38, 74], ['DFC', 62, 74], ['LD', 86, 71],
            ['MI', 14, 46], ['MC', 38, 49],  ['MC', 62, 49],  ['MD', 86, 46],
            ['DC', 37, 20], ['DC', 63, 20],
        ],
    ],
    '4-3-3' => [
        'nombre' => '4-3-3',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 72], ['DFC', 38, 75], ['DFC', 62, 75], ['LD', 86, 72],
            ['MC', 25, 49], ['MCD', 50, 54], ['MC', 75, 49],
            ['EI', 18, 22], ['DC', 50, 17],  ['ED', 82, 22],
        ],
    ],
    '4-3-3 (4)' => [
        'nombre' => '4-3-3 (4)',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 72], ['DFC', 38, 75], ['DFC', 62, 75], ['LD', 86, 72],
            ['MC', 28, 53], ['MCO', 50, 39], ['MC', 72, 53],
            ['EI', 18, 22], ['DC', 50, 16],  ['ED', 82, 22],
        ],
    ],
    '4-2-3-1' => [
        'nombre' => '4-2-3-1',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 72], ['DFC', 38, 75], ['DFC', 62, 75], ['LD', 86, 72],
            ['MCD', 34, 57], ['MCD', 66, 57],
            ['MCO', 22, 37], ['MCO', 50, 34], ['MCO', 78, 37],
            ['DC', 50, 16],
        ],
    ],
    '4-1-2-1-2 (2)' => [
        'nombre' => '4-1-2-1-2 (2)',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 72], ['DFC', 38, 75], ['DFC', 62, 75], ['LD', 86, 72],
            ['MCD', 50, 58],
            ['MC', 26, 45], ['MC', 74, 45],
            ['MCO', 50, 32],
            ['DC', 37, 17], ['DC', 63, 17],
        ],
    ],
    '4-2-2-2' => [
        'nombre' => '4-2-2-2',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 72], ['DFC', 38, 75], ['DFC', 62, 75], ['LD', 86, 72],
            ['MCD', 36, 56], ['MCD', 64, 56],
            ['MCO', 24, 36], ['MCO', 76, 36],
            ['DC', 37, 18], ['DC', 63, 18],
        ],
    ],
    '4-3-2-1' => [
        'nombre' => '4-3-2-1',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 14, 72], ['DFC', 38, 75], ['DFC', 62, 75], ['LD', 86, 72],
            ['MC', 25, 52], ['MCD', 50, 56], ['MC', 75, 52],
            ['MCO', 33, 31], ['MCO', 67, 31],
            ['DC', 50, 16],
        ],
    ],
    '3-5-2' => [
        'nombre' => '3-5-2',
        'slots'  => [
            ['POR', 50, 90],
            ['DFC', 25, 73], ['DFC', 50, 76], ['DFC', 75, 73],
            ['MI', 12, 47], ['MCD', 35, 54], ['MCO', 50, 36], ['MCD', 65, 54], ['MD', 88, 47],
            ['DC', 37, 19], ['DC', 63, 19],
        ],
    ],
    '5-3-2' => [
        'nombre' => '5-3-2',
        'slots'  => [
            ['POR', 50, 90],
            ['LI', 12, 69], ['DFC', 31, 75], ['DFC', 50, 76], ['DFC', 69, 75], ['LD', 88, 69],
            ['MC', 26, 46], ['MCD', 50, 51], ['MC', 74, 46],
            ['DC', 37, 19], ['DC', 63, 19],
        ],
    ],
];

// Compatibilidades lógicas clásicas estilo FIFA (cuando NO viene ya en pos_alt del CSV)
const POS_COMPAT = [
    'POR' => [],
    'DFC' => ['LD', 'LI', 'MCD'],
    'LD'  => ['DFC', 'MD', 'LI'],
    'LI'  => ['DFC', 'MI', 'LD'],
    'MCD' => ['MC', 'DFC'],
    'MC'  => ['MCD', 'MCO'],
    'MCO' => ['MC', 'DC', 'MD', 'MI'],
    'MD'  => ['ED', 'LD', 'MI', 'MCO'],
    'MI'  => ['EI', 'LI', 'MD', 'MCO'],
    'ED'  => ['MD', 'EI', 'DC'],
    'EI'  => ['MI', 'ED', 'DC'],
    'DC'  => ['MCO', 'ED', 'EI'],
];

const GRUPO_POS = [
    'POR' => 'POR',
    'DFC' => 'DEF', 'LD' => 'DEF', 'LI' => 'DEF',
    'MCD' => 'MED', 'MC' => 'MED', 'MCO' => 'MED', 'MD' => 'MED', 'MI' => 'MED',
    'ED'  => 'ATA', 'EI' => 'ATA', 'DC' => 'ATA',
];

const RONDAS = [
    ['nombre' => 'Dieciseisavos', 'corto' => '1/16', 'pts' => 0],
    ['nombre' => 'Octavos',       'corto' => '1/8',  'pts' => 10],
    ['nombre' => 'Cuartos',       'corto' => '1/4',  'pts' => 25],
    ['nombre' => 'Semifinal',     'corto' => 'SF',   'pts' => 45],
    ['nombre' => 'Final',         'corto' => 'FIN',  'pts' => 75],
];

/**
 * Devuelve la etiqueta de posición requerida para un slot:
 *  - 0..10: posición exacta de la formación
 *  - 11..17: banquillo (1 POR, 2 DEF, 2 MED, 2 ATA)
 *  - 18..22: reservas (RES)
 */
function slotPos(array $d, int $slot): string {
    if ($slot < 11) {
        $f = $d['formacion'] ?? '4-4-2';
        $slots = FORMACIONES[$f]['slots'] ?? FORMACIONES['4-4-2']['slots'];
        return $slots[$slot][0] ?? 'MC';
    }
    $bench = ['POR', 'DEF', 'DEF', 'MED', 'MED', 'ATA', 'ATA'];
    if ($slot < 18) {
        return $bench[$slot - 11];
    }
    return 'RES';
}

function esGrupo(string $pos, string $grupo): bool {
    if ($grupo === 'RES') {
        return true;
    }
    if ($grupo === 'POR') {
        return $pos === 'POR';
    }
    return (GRUPO_POS[$pos] ?? '') === $grupo;
}

/**
 * Evalúa qué tal encaja un jugador en una posición de campo:
 *  - 3: posición principal exacta (verde brillante, hasta 10 de química)
 *  - 2: posición secundaria real del CSV (verde, hasta 10 de química)
 *  - 1: compatible lógica estilo FIFA (naranja, tope 7 de química)
 *  - 0: fuera de posición (rojo, tope 3 de química)
 */
function encajePosicion(array $p, string $slotPos): int {
    $slotPos = strtoupper($slotPos);
    if ($slotPos === 'RES') {
        return 3;
    }
    $main = (string)($p['pos'] ?? '');
    if ($slotPos === 'POR' || $main === 'POR') {
        return ($slotPos === 'POR' && $main === 'POR') ? 3 : 0;
    }
    if (in_array($slotPos, ['DEF', 'MED', 'ATA'], true)) {
        if (esGrupo($main, $slotPos)) {
            return 3;
        }
        foreach (($p['pos_alt'] ?? []) as $alt) {
            if (esGrupo((string)$alt, $slotPos)) {
                return 2;
            }
        }
        foreach ((POS_COMPAT[$main] ?? []) as $c) {
            if (esGrupo($c, $slotPos)) {
                return 1;
            }
        }
        return 0;
    }
    if ($main === $slotPos) {
        return 3;
    }
    if (in_array($slotPos, $p['pos_alt'] ?? [], true)) {
        return 2;
    }
    if (in_array($slotPos, POS_COMPAT[$main] ?? [], true)) {
        return 1;
    }
    return 0;
}

/**
 * Enlaces visuales y de química entre los 11 titulares de una formación.
 * Conecta cada puesto con sus vecinos más cercanos manteniendo líneas limpias.
 */
function enlaces(string $formacion): array {
    static $cache = [];
    if (isset($cache[$formacion])) {
        return $cache[$formacion];
    }
    $slots = FORMACIONES[$formacion]['slots'] ?? FORMACIONES['4-4-2']['slots'];
    $pares = [];
    $add = function (int $a, int $b) use (&$pares): void {
        if ($a === $b) {
            return;
        }
        $k = $a < $b ? "$a-$b" : "$b-$a";
        $pares[$k] = $a < $b ? [$a, $b] : [$b, $a];
    };

    $grupos = ['por' => [0], 'def' => [], 'med' => [], 'ata' => []];
    for ($i = 1; $i < 11; $i++) {
        $y = $slots[$i][2];
        if ($y >= 64) {
            $grupos['def'][] = $i;
        } elseif ($y >= 30) {
            $grupos['med'][] = $i;
        } else {
            $grupos['ata'][] = $i;
        }
    }

    $defs = $grupos['def'];
    usort($defs, fn(int $a, int $b) => abs($slots[$a][1] - 50) <=> abs($slots[$b][1] - 50));
    foreach (array_slice($defs, 0, min(2, count($defs))) as $dIdx) {
        $add(0, $dIdx);
    }

    foreach (['def', 'med', 'ata'] as $lk) {
        $arr = $grupos[$lk];
        usort($arr, fn(int $a, int $b) => $slots[$a][1] <=> $slots[$b][1]);
        $n = count($arr);
        for ($i = 0; $i < $n - 1; $i++) {
            $dy = abs($slots[$arr[$i]][2] - $slots[$arr[$i + 1]][2]);
            if ($dy <= 24) {
                $add($arr[$i], $arr[$i + 1]);
            }
        }
    }

    $conectarLineas = function (array $l1, array $l2) use ($slots, $add): void {
        foreach ($l1 as $a) {
            $dist = [];
            foreach ($l2 as $b) {
                $dx = $slots[$a][1] - $slots[$b][1];
                $dy = $slots[$a][2] - $slots[$b][2];
                $dist[] = [$b, sqrt($dx * $dx + $dy * $dy)];
            }
            usort($dist, fn(array $x, array $y) => $x[1] <=> $y[1]);
            if ($dist) {
                $add($a, $dist[0][0]);
                if (isset($dist[1]) && $dist[1][1] <= 38) {
                    $add($a, $dist[1][0]);
                }
            }
        }
    };

    $conectarLineas($grupos['def'], $grupos['med']);
    $conectarLineas($grupos['med'], $grupos['ata']);

    $res = array_values($pares);
    $cache[$formacion] = $res;
    return $res;
}

/**
 * Afinidad entre dos jugadores (0 rojo, 1 naranja, 2 verde, 3 hiperlink).
 */
function afinidad(array $a, array $b): int {
    $aIcon = (($a['club'] ?? '') === 'ICON');
    $bIcon = (($b['club'] ?? '') === 'ICON');
    $mismaNat = (($a['nat'] ?? '') !== '' && ($a['nat'] ?? '') === ($b['nat'] ?? ''));

    if ($aIcon || $bIcon) {
        return $mismaNat ? 3 : 2;
    }

    $aHero = (($a['club'] ?? '') === 'HERO' || ($a['club'] ?? '') === 'HALL OF FUT');
    $bHero = (($b['club'] ?? '') === 'HERO' || ($b['club'] ?? '') === 'HALL OF FUT');
    $mismaLiga = (($a['liga'] ?? '') !== '' && ($a['liga'] ?? '') === ($b['liga'] ?? ''));

    if ($aHero || $bHero) {
        if ($mismaLiga && $mismaNat) {
            return 3;
        }
        if ($mismaLiga || $mismaNat) {
            return 2;
        }
        return 1;
    }

    $mismoClub = (($a['club'] ?? '') !== '' && ($a['club'] ?? '') === ($b['club'] ?? ''));
    if ($mismoClub && $mismaNat) {
        return 3;
    }
    if ($mismoClub || ($mismaLiga && $mismaNat)) {
        return 2;
    }
    if ($mismaLiga || $mismaNat) {
        return 1;
    }
    return 0;
}

/**
 * Calcula la química individual (0..10), los colores de enlaces y la química total (0..100).
 */
function calcularQuimica(array $d): array {
    $form = $d['formacion'] ?? '4-4-2';
    $slots = FORMACIONES[$form]['slots'] ?? FORMACIONES['4-4-2']['slots'];
    $jugs = $d['jugadores'] ?? [];
    $mgr = $d['entrenador'] ?? null;
    $edges = enlaces($form);

    $vecinos = array_fill(0, 11, []);
    $enlacesInfo = [];
    foreach ($edges as [$a, $b]) {
        $ja = $jugs[$a] ?? null;
        $jb = $jugs[$b] ?? null;
        if ($ja && $jb) {
            $af = afinidad($ja, $jb);
            $vecinos[$a][] = $af;
            $vecinos[$b][] = $af;
            $enlacesInfo[] = ['a' => $a, 'b' => $b, 'v' => $af];
        } else {
            $enlacesInfo[] = ['a' => $a, 'b' => $b, 'v' => -1];
        }
    }

    $qInd = array_fill(0, 11, null);
    $encajes = array_fill(0, 11, 3);
    $total = 0;
    for ($i = 0; $i < 11; $i++) {
        $p = $jugs[$i] ?? null;
        if (!$p) {
            continue;
        }
        $enc = encajePosicion($p, $slots[$i][0]);
        $encajes[$i] = $enc;

        $vList = $vecinos[$i];
        $media = $vList ? (array_sum($vList) / count($vList)) : 0.0;
        $bonusLinks = min(5, (int)round($media * 2.5));
        $bonusMgr = 0;
        if ($mgr) {
            $mNat = (($mgr['nat'] ?? '') !== '' && ($mgr['nat'] ?? '') === ($p['nat'] ?? ''));
            $mLig = (($mgr['liga'] ?? '') !== '' && ($mgr['liga'] ?? '') === ($p['liga'] ?? '') && ($p['liga'] ?? '') !== 'Icons');
            if ($mNat || $mLig) {
                $bonusMgr = 1;
            }
        }

        if ($enc === 3 || $enc === 2) {
            $q = min(10, 4 + $bonusLinks + $bonusMgr);
        } elseif ($enc === 1) {
            $q = min(7, 2 + $bonusLinks + $bonusMgr);
        } else {
            $q = min(3, min(2, $bonusLinks) + $bonusMgr);
        }
        $qInd[$i] = $q;
        $total += $q;
    }

    return [
        'total'   => min(100, $total),
        'ind'     => $qInd,
        'encajes' => $encajes,
        'enlaces' => $enlacesInfo,
    ];
}

/**
 * Resumen completo del once actual (media, química, ataque/medio/defensa efectivos).
 */
function resumenEquipo(array $d): array {
    $form = $d['formacion'] ?? '4-4-2';
    $slots = FORMACIONES[$form]['slots'] ?? FORMACIONES['4-4-2']['slots'];
    $jugs = $d['jugadores'] ?? [];
    $qInfo = calcularQuimica($d);
    $les = array_flip($d['lesionados'] ?? []);
    $exp = array_flip($d['expulsados'] ?? []);

    $sumaOvr = 0;
    $cnt = 0;
    $atq = [];
    $med = [];
    $def = [];

    for ($i = 0; $i < 11; $i++) {
        $p = $jugs[$i] ?? null;
        if (!$p) {
            continue;
        }
        $ovr = (int)$p['ovr'];
        $sumaOvr += $ovr;
        $cnt++;

        if (isset($exp[$i]) || isset($les[$i])) {
            $eff = $ovr * 0.35;
        } else {
            $q = $qInfo['ind'][$i] ?? 5;
            $eff = $ovr + ($q - 5) * 0.45;
            if (($qInfo['encajes'][$i] ?? 3) === 0) {
                $eff -= 3.0;
            } elseif (($qInfo['encajes'][$i] ?? 3) === 1) {
                $eff -= 0.8;
            }
        }

        $y = $slots[$i][2];
        if ($y <= 34) {
            $atq[] = $eff;
        } elseif ($y <= 60) {
            $med[] = $eff;
        } else {
            $def[] = $eff;
        }
    }

    $media = $cnt > 0 ? (int)round($sumaOvr / $cnt) : 0;
    $avgAtq = $atq ? (array_sum($atq) / count($atq)) : (float)$media;
    $avgMed = $med ? (array_sum($med) / count($med)) : (float)$media;
    $avgDef = $def ? (array_sum($def) / count($def)) : (float)$media;

    $fAtq = $avgAtq * 0.72 + $avgMed * 0.28;
    $fDef = $avgDef * 0.72 + $avgMed * 0.28;

    return [
        'media'   => $media,
        'quimica' => $qInfo['total'],
        'atq'     => (int)round($avgAtq),
        'med'     => (int)round($avgMed),
        'def'     => (int)round($avgDef),
        'f_atq'   => round($fAtq, 2),
        'f_def'   => round($fDef, 2),
        'valor'   => $media + (int)round($qInfo['total'] * 0.08),
    ];
}

function fuerzaRival(array $riv): array {
    $ovr = (float)($riv['r'] ?? 78);
    $atq = (float)($riv['atq'] ?? $ovr);
    $med = (float)($riv['med'] ?? $ovr);
    $def = (float)($riv['def'] ?? $ovr);
    return [
        'f_atq' => round($atq * 0.72 + $med * 0.28, 2),
        'f_def' => round($def * 0.72 + $med * 0.28, 2),
    ];
}

/**
 * Probabilidad por minuto de marcar (compartida entre el motor de simulación y la previa analítica).
 */
function probGolMinuto(array $yoF, array $rvF, string $tac = 'int'): array {
    $mult = match ($tac) {
        'def'   => [0.76, 0.76],
        'ofe'   => [1.24, 1.24],
        default => [1.00, 1.00],
    };
    $base = 0.0152;
    $pYo = $base * exp(($yoF['f_atq'] - $rvF['f_def']) * 0.052) * $mult[0];
    $pRv = $base * exp(($rvF['f_atq'] - $yoF['f_def']) * 0.052) * $mult[1];
    return [
        max(0.0028, min(0.060, $pYo)),
        max(0.0028, min(0.060, $pRv)),
    ];
}

function poissonPmf(float $lambda, int $k): float {
    if ($lambda <= 0.0) {
        return $k === 0 ? 1.0 : 0.0;
    }
    $fact = 1.0;
    for ($i = 2; $i <= $k; $i++) {
        $fact *= $i;
    }
    return exp(-$lambda) * ($lambda ** $k) / $fact;
}

/**
 * Calcula las probabilidades previas exactas (victoria / empate / derrota / pase / xG)
 * usando la misma tasa por minuto del motor de partido (modelo Poisson a 92' efectivos).
 */
function probabilidadesPartido(array $d, array $riv, string $tac = 'int'): array {
    $yo = resumenEquipo($d);
    $rvF = fuerzaRival($riv);
    [$pYo, $pRv] = probGolMinuto($yo, $rvF, $tac);
    $lYo = $pYo * 92.0;
    $lRv = $pRv * 92.0;

    $win = 0.0;
    $draw = 0.0;
    $loss = 0.0;
    for ($i = 0; $i <= 10; $i++) {
        $pi = poissonPmf($lYo, $i);
        for ($j = 0; $j <= 10; $j++) {
            $p = $pi * poissonPmf($lRv, $j);
            if ($i > $j) {
                $win += $p;
            } elseif ($i === $j) {
                $draw += $p;
            } else {
                $loss += $p;
            }
        }
    }
    $sum = $win + $draw + $loss;
    if ($sum <= 0.0) {
        $sum = 1.0;
    }
    $wPct = (int)round(100 * $win / $sum);
    $dPct = (int)round(100 * $draw / $sum);
    $lPct = max(0, 100 - $wPct - $dPct);

    return [
        'win'    => $wPct,
        'draw'   => $dPct,
        'loss'   => $lPct,
        'pase'   => (int)round(100 * ($win + 0.5 * $draw) / $sum),
        'xg_yo'  => round($lYo, 2),
        'xg_riv' => round($lRv, 2),
    ];
}

/**
 * Elige una banda equilibrada estilo FIFA para las 5 cartas de un turno.
 * Nunca mezcla cartas de plata con cartas especiales ni iconos.
 */
function elegirBandaDraft(bool $esCapitan, bool $esTitular): array {
    $roll = random_int(1, 100);

    if ($esCapitan) {
        if ($roll <= 25) {
            return ['nombre' => 'Iconos / Héroes', 'tipos' => ['icono', 'heroe'], 'lo' => 85, 'hi' => 94, 'spread' => 4];
        }
        if ($roll <= 45) {
            return ['nombre' => 'Especiales Élite', 'tipos' => ['if', 'future', 'dfg', 'star', 'potm', 'especial'], 'lo' => 84, 'hi' => 92, 'spread' => 4];
        }
        return ['nombre' => 'Oro Élite', 'tipos' => ['brillante'], 'lo' => 85, 'hi' => 91, 'spread' => 3];
    }

    if ($esTitular) {
        if ($roll <= 55) {
            return ['nombre' => 'Oro Único', 'tipos' => ['brillante'], 'lo' => 78, 'hi' => 81, 'spread' => 3];
        }
        if ($roll <= 80) {
            return ['nombre' => 'Oro Alto', 'tipos' => ['brillante'], 'lo' => 81, 'hi' => 84, 'spread' => 3];
        }
        if ($roll <= 90) {
            return ['nombre' => 'Oro Top', 'tipos' => ['brillante'], 'lo' => 84, 'hi' => 90, 'spread' => 3];
        }
        if ($roll <= 96) {
            return ['nombre' => 'Especiales', 'tipos' => ['if', 'future', 'dfg', 'star', 'potm', 'especial'], 'lo' => 81, 'hi' => 89, 'spread' => 3];
        }
        return ['nombre' => 'Iconos / Héroes', 'tipos' => ['icono', 'heroe'], 'lo' => 85, 'hi' => 93, 'spread' => 4];
    }

    // Banquillo y reservas: siempre oro >= 78 (sin platas ni bronces) o tanda especial puntual
    if ($roll <= 70) {
        return ['nombre' => 'Oro Único', 'tipos' => ['brillante'], 'lo' => 78, 'hi' => 81, 'spread' => 3];
    }
    if ($roll <= 92) {
        return ['nombre' => 'Oro Alto', 'tipos' => ['brillante'], 'lo' => 80, 'hi' => 84, 'spread' => 3];
    }
    if ($roll <= 98) {
        return ['nombre' => 'Oro Top', 'tipos' => ['brillante'], 'lo' => 83, 'hi' => 88, 'spread' => 3];
    }
    return ['nombre' => 'Especiales', 'tipos' => ['if', 'future', 'dfg', 'star', 'potm', 'especial'], 'lo' => 80, 'hi' => 88, 'spread' => 4];
}

/**
 * Genera 5 cartas equilibradas y del mismo nivel para el hueco indicado.
 * Prioriza estrictamente la posición principal exacta para no colar extremos/MCO en otros puestos.
 */
function generarOpciones(array $pool, array $usadosIds, string $reqPos, bool $esCapitan = false, bool $esTitular = true): array {
    $usadosSet = array_flip($usadosIds);
    $banda = elegirBandaDraft($esCapitan, $esTitular);
    $tiposSet = array_flip($banda['tipos']);
    $esGrupoReq = in_array($reqPos, ['DEF', 'MED', 'ATA', 'RES'], true);

    $exactPos = [];
    $altPos = [];
    foreach ($pool as $p) {
        if (isset($usadosSet[$p['id']])) {
            continue;
        }
        $main = (string)$p['pos'];
        if ($reqPos === 'RES') {
            if ($main !== 'POR') {
                $exactPos[] = $p;
            }
            continue;
        }
        if ($reqPos === 'POR') {
            if ($main === 'POR') {
                $exactPos[] = $p;
            }
            continue;
        }
        if ($esGrupoReq) {
            if (esGrupo($main, $reqPos)) {
                $exactPos[] = $p;
            }
            continue;
        }
        if ($main === $reqPos) {
            $exactPos[] = $p;
        } elseif (in_array($reqPos, $p['pos_alt'] ?? [], true)) {
            $altPos[] = $p;
        }
    }

    $recoger = function (array $src, array $filtroTipos, int $lo, int $hi, int $spread) {
        $candidatos = [];
        foreach ($src as $p) {
            if (isset($filtroTipos[$p['tipo_real']]) && $p['ovr'] >= $lo && $p['ovr'] <= $hi) {
                $candidatos[] = $p;
            }
        }
        if (count($candidatos) < 5) {
            return null;
        }
        $minStart = $lo;
        $maxStart = max($lo, $hi - $spread);
        for ($t = 0; $t < 4; $t++) {
            $s = $maxStart > $minStart ? random_int($minStart, $maxStart) : $minStart;
            $e = $s + $spread;
            $sub = array_values(array_filter($candidatos, fn(array $p) => $p['ovr'] >= $s && $p['ovr'] <= $e));
            if (count($sub) >= 5) {
                shuffle($sub);
                return array_slice($sub, 0, 5);
            }
        }
        shuffle($candidatos);
        return array_slice($candidatos, 0, 5);
    };

    $minBase = isset($tiposSet['brillante']) ? 78 : 75;
    $elegidos =
        $recoger($exactPos, $tiposSet, $banda['lo'], $banda['hi'], $banda['spread'])
        ?? $recoger($exactPos, $tiposSet, max($minBase, $banda['lo'] - 3), $banda['hi'] + 4, 6)
        ?? $recoger($exactPos, ['brillante' => 1], 82, 91, 4)
        ?? $recoger($exactPos, ['brillante' => 1], 78, 91, 6)
        ?? $recoger(array_merge($exactPos, $altPos), ['brillante' => 1], 78, 91, 6);

    if (!$elegidos) {
        $fallback = array_values(array_filter(
            array_merge($exactPos, $altPos),
            fn(array $p) => $p['ovr'] >= 75
        ));
        if (!$fallback) {
            $fallback = array_merge($exactPos, $altPos);
        }
        shuffle($fallback);
        $elegidos = array_slice($fallback, 0, 5);
    }

    usort($elegidos, fn(array $a, array $b) => $b['ovr'] <=> $a['ovr']);
    return $elegidos;
}

/**
 * Crea un cuadro eliminatorio real de 32 equipos (16 cruces de Dieciseisavos):
 *  - Posición 0 = TU EQUIPO
 *  - Tu rival de Dieciseisavos suele ser de 74-78, con un 20% de probabilidad de cruce sorpresa (83-87)
 *  - Los rivales de rondas posteriores están escalados progresivamente:
 *      Octavos ~78-81 | Cuartos ~80-83 | Semis ~82-85 | Final ~84-88
 */
function crearCuadroTorneo(array $clubes): array {
    $rng = function (array $lista, int $lo, int $hi, array $usados) {
        $cand = array_values(array_filter(
            $lista,
            fn(array $c) => $c['r'] >= $lo && $c['r'] <= $hi && !isset($usados[$c['club']])
        ));
        if (!$cand) {
            $cand = array_values(array_filter($lista, fn(array $c) => !isset($usados[$c['club']])));
        }
        if (!$cand) {
            return $lista[array_rand($lista)];
        }
        return $cand[random_int(0, count($cand) - 1)];
    };

    $usados = [];
    $pick = function (int $lo, int $hi) use ($clubes, &$usados, $rng): array {
        $c = $rng($clubes, $lo, $hi, $usados);
        $usados[$c['club']] = true;
        return $c;
    };

    $sorpresa = (random_int(1, 100) <= 20);
    $r1Rival = $sorpresa ? $pick(83, 87) : $pick(74, 78);

    $tuRamaOct  = [$pick(78, 81), $pick(72, 76)];
    $tuRamaCua  = [$pick(80, 83), $pick(74, 77), $pick(74, 77), $pick(72, 75)];
    $tuRamaSemi = [
        $pick(82, 85), $pick(74, 77),
        $pick(76, 79), $pick(73, 76),
        $pick(79, 82), $pick(73, 76),
        $pick(75, 78), $pick(72, 75),
    ];

    $otraMitad = [
        $pick(85, 88), $pick(74, 77),
        $pick(77, 80), $pick(73, 76),
        $pick(80, 83), $pick(73, 76),
        $pick(76, 79), $pick(72, 75),
        $pick(83, 86), $pick(74, 77),
        $pick(77, 80), $pick(73, 76),
        $pick(79, 82), $pick(73, 76),
        $pick(75, 78), $pick(72, 75),
    ];

    $tuEquipo = [
        'n'      => 'TU EQUIPO',
        'club'   => '__USER__',
        'liga'   => 'Draft',
        'r'      => 0,
        'color'  => '#f5c542',
        'color2' => '#111827',
        'user'   => true,
    ];

    $seed32 = array_merge([$tuEquipo, $r1Rival], $tuRamaOct, $tuRamaCua, $tuRamaSemi, $otraMitad);

    $rondas = [];
    $r0 = [];
    for ($i = 0; $i < 16; $i++) {
        $r0[] = [
            'a'    => $seed32[$i * 2],
            'b'    => $seed32[$i * 2 + 1],
            'ga'   => null,
            'gb'   => null,
            'pen'  => null,
            'win'  => null,
            'user' => ($i === 0),
        ];
    }
    $rondas[] = $r0;

    foreach ([8, 4, 2, 1] as $nMatches) {
        $arr = [];
        for ($i = 0; $i < $nMatches; $i++) {
            $arr[] = [
                'a'    => null,
                'b'    => null,
                'ga'   => null,
                'gb'   => null,
                'pen'  => null,
                'win'  => null,
                'user' => ($i === 0),
            ];
        }
        $rondas[] = $arr;
    }

    return [
        'ronda'    => 0,
        'sorpresa' => $sorpresa,
        'rondas'   => $rondas,
    ];
}

/**
 * Simula un partido entre dos equipos de la IA (sesgado por OVR para progresión real).
 */
function simularCruceIA(array $a, array $b): array {
    $ra = (int)($a['r'] ?? 76);
    $rb = (int)($b['r'] ?? 76);
    $diff = $ra - $rb;
    $lamA = max(0.45, 1.35 + $diff * 0.14);
    $lamB = max(0.45, 1.35 - $diff * 0.14);

    $goles = function (float $lam): int {
        $L = exp(-$lam);
        $k = 0;
        $p = 1.0;
        do {
            $k++;
            $p *= (mt_rand(1, 100000) / 100000.0);
        } while ($p > $L && $k < 8);
        return $k - 1;
    };

    $ga = $goles($lamA);
    $gb = $goles($lamB);
    $pen = null;
    if ($ga > $gb) {
        $win = 'a';
    } elseif ($gb > $ga) {
        $win = 'b';
    } else {
        $pWinA = max(35, min(65, 50 + $diff * 2));
        $win = (random_int(1, 100) <= $pWinA) ? 'a' : 'b';
        $pa = random_int(3, 5);
        $pb = ($win === 'a') ? max(1, $pa - random_int(1, 2)) : $pa;
        if ($win === 'b') {
            $pb = $pa + random_int(1, 2);
            if ($pb > 6) {
                $pa = 4;
                $pb = 5;
            }
        }
        $pen = "$pa-$pb";
    }

    return ['ga' => $ga, 'gb' => $gb, 'pen' => $pen, 'win' => $win];
}

/**
 * Avanza todos los partidos IA de la ronda $rIdx y coloca los ganadores en la siguiente ronda.
 */
function resolverRondaIA(array &$torneo, int $rIdx): void {
    if (!isset($torneo['rondas'][$rIdx])) {
        return;
    }
    $sig = $rIdx + 1;
    foreach ($torneo['rondas'][$rIdx] as $mIdx => &$m) {
        if ($mIdx === 0 && !empty($m['user'])) {
            continue;
        }
        if ($m['win'] !== null || !$m['a'] || !$m['b']) {
            continue;
        }
        $res = simularCruceIA($m['a'], $m['b']);
        $m['ga'] = $res['ga'];
        $m['gb'] = $res['gb'];
        $m['pen'] = $res['pen'];
        $m['win'] = $res['win'];

        if (isset($torneo['rondas'][$sig])) {
            $destM = intdiv($mIdx, 2);
            $lado = ($mIdx % 2 === 0) ? 'a' : 'b';
            $torneo['rondas'][$sig][$destM][$lado] = ($res['win'] === 'a') ? $m['a'] : $m['b'];
        }
    }
    unset($m);
}