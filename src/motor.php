<?php
require __DIR__ . '/datos.php';

// [posición, x, y] ; mod = [ataque, medio, defensa] ; l = enlaces simétricos tácticos
const FORMACIONES = [
    '4-4-2' => [
        'mod' => [0, 0, 1],
        'desc' => 'Equilibrada y sólida por bandas',
        'p' => [
            ['POR',50,89],['LI',14,70],['DFC',38,74],['DFC',62,74],['LD',86,70],
            ['MI',14,44],['MC',38,49],['MC',62,49],['MD',86,44],
            ['DC',38,18],['DC',62,18],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[1,5],[2,6],[3,7],[4,8],[5,6],[6,7],[7,8],[5,9],[6,9],[7,10],[8,10],[9,10]],
    ],
    '4-3-3' => [
        'mod' => [2, 1, -1],
        'desc' => 'Clásica de posesión y extremos',
        'p' => [
            ['POR',50,89],['LI',14,69],['DFC',38,74],['DFC',62,74],['LD',86,69],
            ['MC',28,47],['MC',50,55],['MC',72,47],
            ['EI',18,22],['DC',50,15],['ED',82,22],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[1,5],[2,6],[3,6],[4,7],[5,6],[6,7],[5,8],[5,9],[7,9],[7,10],[8,9],[9,10]],
    ],
    '4-3-3 (4)' => [
        'mod' => [4, 0, -3],
        'desc' => 'Muy ofensiva con MCO, deja huecos atrás',
        'p' => [
            ['POR',50,89],['LI',14,70],['DFC',38,74],['DFC',62,74],['LD',86,70],
            ['MC',30,52],['MC',70,52],['MCO',50,34],
            ['EI',18,20],['DC',50,14],['ED',82,20],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[1,5],[2,5],[3,6],[4,6],[5,6],[5,7],[6,7],[5,8],[6,10],[7,8],[7,9],[7,10],[8,9],[9,10]],
    ],
    '4-2-3-1' => [
        'mod' => [0, 3, 1],
        'desc' => 'Doble pivote sólido y dominio interior',
        'p' => [
            ['POR',50,89],['LI',14,70],['DFC',38,75],['DFC',62,75],['LD',86,70],
            ['MCD',36,56],['MCD',64,56],
            ['MI',18,35],['MCO',50,34],['MD',82,35],['DC',50,14],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[1,5],[2,5],[3,6],[4,6],[5,6],[5,7],[5,8],[6,8],[6,9],[7,8],[8,9],[7,10],[8,10],[9,10]],
    ],
    '4-1-2-1-2 (2)' => [
        'mod' => [2, 3, -1],
        'desc' => 'Rombo estrecho letal por el carril central',
        'p' => [
            ['POR',50,89],['LI',14,70],['DFC',38,75],['DFC',62,75],['LD',86,70],
            ['MCD',50,59],['MC',28,45],['MC',72,45],['MCO',50,32],
            ['DC',37,15],['DC',63,15],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[2,5],[3,5],[1,6],[4,7],[5,6],[5,7],[6,8],[7,8],[6,9],[7,10],[8,9],[8,10],[9,10]],
    ],
    '4-2-2-2' => [
        'mod' => [2, 1, 0],
        'desc' => 'Presión alta y juego vertical con 2 puntas',
        'p' => [
            ['POR',50,89],['LI',14,70],['DFC',38,75],['DFC',62,75],['LD',86,70],
            ['MCD',35,55],['MCD',65,55],
            ['MCO',27,34],['MCO',73,34],
            ['DC',37,15],['DC',63,15],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[1,5],[2,5],[3,6],[4,6],[5,6],[5,7],[6,8],[7,8],[7,9],[8,10],[9,10]],
    ],
    '4-3-2-1' => [
        'mod' => [2, 2, -1],
        'desc' => 'Muy compacta por dentro y peligrosa al espacio',
        'p' => [
            ['POR',50,89],['LI',14,70],['DFC',38,75],['DFC',62,75],['LD',86,70],
            ['MC',26,50],['MC',50,55],['MC',74,50],
            ['MCO',33,31],['MCO',67,31],['DC',50,14],
        ],
        'l' => [[0,2],[0,3],[1,2],[2,3],[3,4],[1,5],[2,6],[3,6],[4,7],[5,6],[6,7],[5,8],[6,8],[6,9],[7,9],[8,9],[8,10],[9,10]],
    ],
    '3-5-2' => [
        'mod' => [1, 3, -2],
        'desc' => 'Control del mediocampo, exige a los costados',
        'p' => [
            ['POR',50,89],['DFC',25,73],['DFC',50,76],['DFC',75,73],
            ['MI',12,46],['MCD',36,56],['MCD',64,56],['MD',88,46],
            ['MCO',50,35],['DC',37,15],['DC',63,15],
        ],
        'l' => [[0,1],[0,2],[0,3],[1,2],[2,3],[1,4],[1,5],[2,5],[2,6],[3,6],[3,7],[4,5],[5,6],[6,7],[4,9],[5,8],[6,8],[7,10],[8,9],[8,10],[9,10]],
    ],
    '5-3-2' => [
        'mod' => [-2, 0, 4],
        'desc' => 'Muro defensivo ideal para salir a la contra',
        'p' => [
            ['POR',50,89],['LI',12,62],['DFC',30,73],['DFC',50,76],['DFC',70,73],['LD',88,62],
            ['MC',28,47],['MC',50,51],['MC',72,47],
            ['DC',37,17],['DC',63,17],
        ],
        'l' => [[0,2],[0,3],[0,4],[1,2],[2,3],[3,4],[4,5],[1,6],[2,6],[3,7],[4,8],[5,8],[6,7],[7,8],[6,9],[7,9],[7,10],[8,10],[9,10]],
    ],
];

// Posiciones muy cercanas (nivel 2: max 7 sin míster / 8 con míster)
const POS_CERCANAS = [
    'POR' => [],
    'DFC' => [],
    'LI'  => ['CAI'],
    'LD'  => ['CAD'],
    'CAI' => ['LI', 'MI'],
    'CAD' => ['LD', 'MD'],
    'MCD' => ['MC'],
    'MC'  => ['MCD', 'MCO'],
    'MCO' => ['MC', 'SD'],
    'MI'  => ['EI', 'CAI'],
    'MD'  => ['ED', 'CAD'],
    'EI'  => ['MI'],
    'ED'  => ['MD'],
    'SD'  => ['DC', 'MCO'],
    'DC'  => ['SD'],
];

// Posiciones afines / reconvertibles (nivel 1: max 6 sin míster / 7 con míster, ej. MD<->LD)
const POS_AFINES = [
    'POR' => [],
    'DFC' => ['LI', 'LD', 'CAI', 'CAD', 'MCD', 'MC'],
    'LI'  => ['DFC', 'LD', 'CAD', 'MCD', 'MI', 'EI'],
    'LD'  => ['DFC', 'LI', 'CAI', 'MCD', 'MD', 'ED'],
    'CAI' => ['DFC', 'LD', 'CAD'],
    'CAD' => ['DFC', 'LI', 'CAI'],
    'MCD' => ['DFC', 'LI', 'LD', 'MCO'],
    'MC'  => ['DFC', 'MD', 'MI', 'SD'],
    'MCO' => ['MCD', 'MD', 'MI', 'ED', 'EI', 'DC'],
    'MI'  => ['LI', 'MD', 'MC', 'MCO', 'ED', 'SD', 'DC'],
    'MD'  => ['LD', 'MI', 'MC', 'MCO', 'EI', 'SD', 'DC'],
    'EI'  => ['LI', 'MD', 'ED', 'MCO', 'SD', 'DC'],
    'ED'  => ['LD', 'MI', 'EI', 'MCO', 'SD', 'DC'],
    'SD'  => ['MC', 'MI', 'MD', 'EI', 'ED'],
    'DC'  => ['MCO', 'MI', 'MD', 'EI', 'ED'],
];

// Agrupación para el banquillo guiado estilo FIFA (POR / DEF / MED / ATA)
function bloquePos(string $pos): string {
    return match ($pos) {
        'POR' => 'POR',
        'DFC', 'LI', 'LD', 'CAI', 'CAD' => 'DEF',
        'MCD', 'MC', 'MCO', 'MI', 'MD' => 'MED',
        default => 'ATA',
    };
}

// Dificultad escalada de los rivales IA desde 16avos (ronda 0) hasta la Final (ronda 4)
function rondaRivalRango(int $ronda): array {
    return match ($ronda) {
        0 => [73, 78], // Dieciseisavos
        1 => [76, 81], // Octavos
        2 => [79, 84], // Cuartos
        3 => [82, 87], // Semifinal
        default => [85, 90], // Final
    };
}

// Fórmula de ranking: premia rondas, título, diferencia de goles, media y química
function calcularPuntos(int $rondas, bool $gano, int $media, int $quimica, int $difGoles = 0): int {
    $base = 60 + $rondas * 140 + ($gano ? 600 : 0) + max(0, $difGoles) * 15;
    $mult = 1.0 + max(0, $media - 70) / 50.0 + $quimica / 200.0;
    return (int) round($base * $mult);
}

// Nivel de encaje: 3=natural, 2=secundaria real o cercana, 1=afín, 0=fuera de sitio
function encaje(array|string $p, string $slotPos): int {
    $pos  = is_array($p) ? $p['pos'] : $p;
    $alts = is_array($p) ? ($p['pos_alt'] ?? []) : [];
    if ($pos === $slotPos) return 3;
    if ($pos === 'POR' || $slotPos === 'POR') return 0;
    if (in_array($slotPos, $alts, true) || in_array($slotPos, POS_CERCANAS[$pos] ?? [], true)) return 2;
    if (in_array($slotPos, POS_AFINES[$pos] ?? [], true)) return 1;
    return 0;
}

function enlaces(string $f): array {
    return FORMACIONES[$f]['l'] ?? [];
}

// 0=rojo, 1=naranja, 2=verde, 3=verde brillante (hiperlink)
function afinidad(array $a, array $b): int {
    $mismaNat = $a['nat'] === $b['nat'];
    $aIcono   = ($a['liga'] === 'Iconos' || ($a['tipo_real'] ?? '') === 'icono');
    $bIcono   = ($b['liga'] === 'Iconos' || ($b['tipo_real'] ?? '') === 'icono');
    if ($aIcono && $bIcono) return $mismaNat ? 3 : 2;
    if ($aIcono || $bIcono) return $mismaNat ? 2 : 1;

    $mismaLiga = $a['liga'] === $b['liga'];
    $aHeroe    = (($a['tipo_real'] ?? '') === 'heroe' || $a['club'] === 'HERO');
    $bHeroe    = (($b['tipo_real'] ?? '') === 'heroe' || $b['club'] === 'HERO');
    if ($aHeroe || $bHeroe) {
        if ($mismaLiga && $mismaNat) return 3;
        if ($mismaLiga) return 2;
        return $mismaNat ? 1 : 0;
    }

    $mismoClub = ($a['club'] === $b['club']) && !in_array($a['club'], ['', 'HERO', 'ICON'], true);
    if ($mismoClub && $mismaNat) return 3;
    if ($mismoClub || ($mismaLiga && $mismaNat)) return 2;
    return ($mismaLiga || $mismaNat) ? 1 : 0;
}

function quimica(string $f, array $sq, ?array $mgr): array {
    $links = [];
    $vec = [];
    foreach (enlaces($f) as [$i, $j]) {
        $v = (!empty($sq[$i]) && !empty($sq[$j])) ? afinidad($sq[$i], $sq[$j]) : null;
        $links[] = [$i, $j, $v];
        if ($v !== null) {
            $vec[$i][] = $v;
            $vec[$j][] = $v;
        }
    }

    $q = array_fill(0, 11, 0);
    foreach (FORMACIONES[$f]['p'] as $i => $slot) {
        $p = $sq[$i] ?? null;
        if (!$p) continue;
        $e = encaje($p, $slot[0]);
        $m = isset($vec[$i]) ? array_sum($vec[$i]) / count($vec[$i]) : 0.0;

        // Escala estilo FUT clásico: media >= 1.0 (todo naranja o verdes tapando rojos) = +5
        $bonus = $m >= 1.0 ? 5 : ($m >= 0.5 ? 3 : ($m > 0 ? 1 : 0));
        if ($e === 0) $bonus = min(1, $bonus);

        $base = [1, 1, 2, 4][$e];
        $cap  = [3, 7, 8, 10][$e];
        $v    = $base + $bonus;
        if ($mgr && ($mgr['nat'] === $p['nat'] || $mgr['liga'] === $p['liga'])) $v++;
        $q[$i] = min($cap, $v);
    }

    return [$q, min(100, array_sum($q)), $links];
}

function media(array $sq): int {
    $t = 0.0; $peso = 0.0;
    foreach ([[0, 11, 0.80], [11, 7, 0.14], [18, 5, 0.06]] as [$ini, $n, $w]) {
        $v = array_column(array_filter(array_slice($sq, $ini, $n)), 'ovr');
        if ($v) {
            $t += $w * array_sum($v) / count($v);
            $peso += $w;
        }
    }
    return $peso > 0 ? (int) round($t / $peso) : 0;
}

// Fuerza ponderada [ataque, defensa] usando química, lesiones, expulsiones y stats reales (incluyendo POR)
function fuerza(array $d, int $rojas = 0): array {
    [$q] = quimica($d['f'], $d['sq'], $d['mgr'] ?? null);
    $les = $d['les'] ?? [];
    $exp = $d['exp'] ?? [];
    $sA = 0.0; $wA = 0.0;
    $sD = 0.0; $wD = 0.0;
    $sM = 0.0; $wM = 0.0;

    $addA = function (float $v, float $w = 1.0) use (&$sA, &$wA) { $sA += $v * $w; $wA += $w; };
    $addD = function (float $v, float $w = 1.0) use (&$sD, &$wD) { $sD += $v * $w; $wD += $w; };
    $addM = function (float $v, float $w = 1.0) use (&$sM, &$wM) { $sM += $v * $w; $wM += $w; };

    foreach (FORMACIONES[$d['f']]['p'] as $i => $slot) {
        $p = $d['sq'][$i] ?? null;
        if (!$p || in_array($p['id'], $exp, true)) continue;

        $k = (0.87 + $q[$i] * 0.017) * (in_array($p['id'], $les, true) ? 0.78 : 1.0);
        $z = $slot[0];
        $esPor = (int) ($p['es_por'] ?? ($p['pos'] === 'POR' ? 1 : 0));

        if ($z === 'POR') {
            if ($esPor === 1) {
                [$est, $par, , $ref, , $posGk] = $p['s'];
                $val = (($est + $par * 2 + $ref * 2 + $posGk) / 6.0) * $k;
            } else {
                $val = 40.0 * $k; // Jugador de campo bajo palos
            }
            $addD($val, 2.0);
            continue;
        }

        if ($esPor === 1) {
            $pen = 45.0 * $k; // Portero jugando de campo
            $addA($pen, 0.5);
            $addD($pen, 0.5);
            continue;
        }

        [$rit, $tir, $pas, $reg, $df, $fis] = $p['s'];
        $atkStat = ($rit + $tir * 2 + $reg + $pas) / 5.0 * $k;
        $defStat = ($df * 3 + $fis + $rit) / 5.0 * $k;
        $medStat = ($pas * 2 + $reg + $fis) / 4.0 * $k;

        if (in_array($z, ['DC', 'ED', 'EI'], true)) {
            $addA($atkStat, 1.2);
        } elseif (in_array($z, ['MCO', 'MD', 'MI'], true)) {
            $addA($atkStat, 0.9);
            $addM($medStat, 0.9);
        } elseif ($z === 'MC') {
            $addA($atkStat, 0.45);
            $addD($defStat, 0.45);
            $addM($medStat, 1.1);
        } elseif ($z === 'MCD') {
            $addD($defStat, 0.95);
            $addM($medStat, 0.95);
        } elseif (in_array($z, ['LD', 'LI'], true)) {
            $addD($defStat, 0.95);
            $addM($medStat, 0.35);
        } else { // DFC
            $addD($defStat, 1.15);
        }
    }

    $atk = $wA > 0 ? $sA / $wA : 60.0;
    $def = $wD > 0 ? $sD / $wD : 60.0;
    $med = $wM > 0 ? $sM / $wM : 65.0;

    [$ma, $mm, $md] = FORMACIONES[$d['f']]['mod'];
    $m = ($med + $mm - 75.0) / 4.0;
    $b = (media($d['sq']) - 80.0) / 4.0;
    $penRojas = (count($exp) > 0 ? count($exp) : $rojas) * 4.5;

    return [$atk + $ma + $m + $b - $penRojas, $def + $md + $m + $b - $penRojas];
}

function prob(float $at, float $df): float {
    return max(0.004, min(0.048, 0.0145 * exp(($at - $df) / 14.0)));
}

function simIA(array $a, array $b): array {
    $g = [0, 0];
    for ($m = 0; $m < 90; $m++) {
        if (mt_rand() / mt_getrandmax() < prob((float) $a['r'], (float) $b['r'])) $g[0]++;
        if (mt_rand() / mt_getrandmax() < prob((float) $b['r'], (float) $a['r'])) $g[1]++;
    }
    $gana = $g[0] === $g[1] ? mt_rand(0, 1) : ($g[0] > $g[1] ? 0 : 1);
    return ['g' => $g, 'w' => $gana];
}