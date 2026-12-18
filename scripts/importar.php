<?php
declare(strict_types=1);

/**
 * Importa raw/fc27_players_database.csv a data/players.db (SQLite).
 * Uso: php scripts/importar.php
 */

$root = dirname(__DIR__);
$csvPath = $root . '/raw/fc27_players_database.csv';
$dbDir = $root . '/data';
$dbPath = $dbDir . '/players.db';

if (!is_file($csvPath)) {
    fwrite(STDERR, "No se encontró el CSV en: $csvPath\n");
    exit(1);
}
if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
    fwrite(STDERR, "No se pudo crear la carpeta: $dbDir\n");
    exit(1);
}

const POS_MAP = [
    'GK'  => 'POR',
    'CB'  => 'DFC',
    'RB'  => 'LD',
    'LB'  => 'LI',
    'CDM' => 'MCD',
    'CM'  => 'MC',
    'CAM' => 'MCO',
    'RM'  => 'MD',
    'LM'  => 'MI',
    'RW'  => 'ED',
    'LW'  => 'EI',
    'ST'  => 'DC',
];

const WOMEN_LEAGUES = [
    'Arkema Première Ligue',
    'Barclays Women’s Super League',
    "Barclays Women's Super League",
    'Calcio A Femminile',
    'Ceska Liga Žen',
    'Google Pixel Frauen-Bundesliga',
    'Liga F',
    'Liga Portugal Feminino',
    "National Women's Soccer League",
    'Nederland Vrouwen Liga',
    'Norge Kvinner Liga',
    'Schweizer Damen Liga',
    "Scottish Women's League",
    'Ísland Kvennadeild',
];

// Mapa exacto de las 149 nacionalidades del CSV a código ISO 3166-1 alpha-2 (para banderas reales)
const NAT_ISO = [
    'Albania' => 'al', 'Algeria' => 'dz', 'Andorra' => 'ad', 'Angola' => 'ao',
    'Antigua & Barbuda' => 'ag', 'Argentina' => 'ar', 'Armenia' => 'am', 'Australia' => 'au',
    'Austria' => 'at', 'Azerbaijan' => 'az', 'Barbados' => 'bb', 'Belarus' => 'by',
    'Belgium' => 'be', 'Benin' => 'bj', 'Bolivia' => 'bo', 'Bosnia Herzegovina' => 'ba',
    'Brazil' => 'br', 'Bulgaria' => 'bg', 'Burkina Faso' => 'bf', 'Burundi' => 'bi',
    'CAR' => 'cf', 'Cameroon' => 'cm', 'Canada' => 'ca', 'Cape Verde Islands' => 'cv',
    'Chad' => 'td', 'Chile' => 'cl', 'China PR' => 'cn', 'Chinese Taipei' => 'tw',
    'Colombia' => 'co', 'Comoros' => 'km', 'Congo' => 'cg', 'Costa Rica' => 'cr',
    'Croatia' => 'hr', 'Cuba' => 'cu', 'Cyprus' => 'cy', 'Czech Republic' => 'cz',
    'DR Congo' => 'cd', 'Denmark' => 'dk', 'Dominican Republic' => 'do', 'Ecuador' => 'ec',
    'Egypt' => 'eg', 'El Salvador' => 'sv', 'England' => 'gb-eng', 'Equatorial Guinea' => 'gq',
    'Eritrea' => 'er', 'Estonia' => 'ee', 'FYR Macedonia' => 'mk', 'Faroe Islands' => 'fo',
    'Finland' => 'fi', 'France' => 'fr', 'Gabon' => 'ga', 'Gambia' => 'gm',
    'Georgia' => 'ge', 'Germany' => 'de', 'Ghana' => 'gh', 'Greece' => 'gr',
    'Grenada' => 'gd', 'Guatemala' => 'gt', 'Guinea' => 'gn', 'Guinea Bissau' => 'gw',
    'Guyana' => 'gy', 'Haiti' => 'ht', 'Honduras' => 'hn', 'Hong Kong' => 'hk',
    'Hungary' => 'hu', 'Iceland' => 'is', 'India' => 'in', 'Indonesia' => 'id',
    'Iran' => 'ir', 'Iraq' => 'iq', 'Israel' => 'il', 'Italy' => 'it',
    'Ivory Coast' => 'ci', 'Jamaica' => 'jm', 'Japan' => 'jp', 'Jordan' => 'jo',
    'Kazakhstan' => 'kz', 'Kenya' => 'ke', 'Korea Republic' => 'kr', 'Kosovo' => 'xk',
    'Latvia' => 'lv', 'Lebanon' => 'lb', 'Liberia' => 'lr', 'Libya' => 'ly',
    'Lithuania' => 'lt', 'Luxemburg' => 'lu', 'Madagascar' => 'mg', 'Malawi' => 'mw',
    'Mali' => 'ml', 'Malta' => 'mt', 'Mauritania' => 'mr', 'Mexico' => 'mx',
    'Moldova' => 'md', 'Montenegro' => 'me', 'Morocco' => 'ma', 'Mozambique' => 'mz',
    'Namibia' => 'na', 'Netherlands' => 'nl', 'Netherlands Antilles' => '',
    'New Caledonia' => 'nc', 'New Zealand' => 'nz', 'Niger' => 'ne', 'Nigeria' => 'ng',
    'Northern Ireland' => 'gb-nir', 'Norway' => 'no', 'Pakistan' => 'pk',
    'Palestinian Authority' => 'ps', 'Panama' => 'pa', 'Paraguay' => 'py', 'Peru' => 'pe',
    'Philippines' => 'ph', 'Poland' => 'pl', 'Portugal' => 'pt',
    'Republic of Ireland' => 'ie', 'Romania' => 'ro', 'Russia' => 'ru',
    'Saudi Arabia' => 'sa', 'Scotland' => 'gb-sct', 'Senegal' => 'sn', 'Serbia' => 'rs',
    'Sierra Leone' => 'sl', 'Slovakia' => 'sk', 'Slovenia' => 'si', 'Somalia' => 'so',
    'South Africa' => 'za', 'Spain' => 'es', 'St Kitts Nevis' => 'kn', 'St Lucia' => 'lc',
    'Suriname' => 'sr', 'Sweden' => 'se', 'Switzerland' => 'ch', 'Syria' => 'sy',
    'Tanzania' => 'tz', 'Thailand' => 'th', 'Togo' => 'tg', 'Trinidad & Tobago' => 'tt',
    'Tunisia' => 'tn', 'Türkiye' => 'tr', 'Uganda' => 'ug', 'Ukraine' => 'ua',
    'United Arab Emirates' => 'ae', 'United States' => 'us', 'Uruguay' => 'uy',
    'Uzbekistan' => 'uz', 'Vanuatu' => 'vu', 'Venezuela' => 've', 'Wales' => 'gb-wls',
    'Zambia' => 'zm', 'Zimbabwe' => 'zw',
];

// Colores [primario, secundario] de clubes conocidos + leyenda
const CLUB_COLORS = [
    'ICON'                 => ['#d4b05e', '#1e1b18'],
    'HERO'                 => ['#7c3aed', '#22d3ee'],
    'HALL OF FUT'          => ['#14b8a6', '#0f172a'],
    'Real Madrid'          => ['#f5f5f5', '#eab308'],
    'FC Barcelona'         => ['#a50044', '#004d98'],
    'Atlético de Madrid'   => ['#cb3524', '#f8fafc'],
    'Valencia CF'          => ['#f8fafc', '#f97316'],
    'Villarreal CF'        => ['#facc15', '#1d4ed8'],
    'Athletic Club'        => ['#d61f26', '#f8fafc'],
    'Real Sociedad'        => ['#1d4ed8', '#f8fafc'],
    'Real Betis'           => ['#0f7a3d', '#f8fafc'],
    'Sevilla FC'           => ['#f8fafc', '#dc2626'],
    'Girona FC'            => ['#dc2626', '#f8fafc'],
    'Arsenal'              => ['#ef0107', '#f8fafc'],
    'Liverpool'            => ['#c8102e', '#f8fafc'],
    'Manchester City'      => ['#6cabdd', '#1c2c5b'],
    'Man Utd'              => ['#da291c', '#facc15'],
    'Chelsea'              => ['#034694', '#f8fafc'],
    'Spurs'                => ['#f1f5f9', '#132257'],
    'Newcastle Utd'        => ['#111827', '#f8fafc'],
    'Aston Villa'          => ['#670e36', '#95bfe5'],
    'Brighton'             => ['#0057b8', '#f8fafc'],
    'Brentford'            => ['#d20000', '#f8fafc'],
    'West Ham'             => ['#7a263a', '#1bb1e7'],
    'FC Bayern München'    => ['#dc052d', '#0066b2'],
    'Borussia Dortmund'    => ['#fde100', '#111827'],
    'Leverkusen'           => ['#e32221', '#111827'],
    'RB Leipzig'           => ['#dd0741', '#f8fafc'],
    'VfB Stuttgart'        => ['#f8fafc', '#e32219'],
    'VfL Wolfsburg'        => ['#65b32e', '#f8fafc'],
    'PSG'                  => ['#004170', '#da291c'],
    'OM'                   => ['#2faee0', '#f8fafc'],
    'OL'                   => ['#f8fafc', '#1d4ed8'],
    'AS Monaco'            => ['#e51d2e', '#f8fafc'],
    'Inter'                => ['#010e80', '#111827'],
    'AC Milan'             => ['#fb090b', '#111827'],
    'Juventus FC'          => ['#f8fafc', '#111827'],
    'Napoli'               => ['#006bb6', '#f8fafc'],
    'AS Roma'              => ['#8e1f2f', '#f0bc42'],
    'Lazio'                => ['#87d8f7', '#f8fafc'],
    'Atalanta'             => ['#1d4ed8', '#111827'],
    'SL Benfica'           => ['#e32219', '#f8fafc'],
    'FC Porto'             => ['#003893', '#f8fafc'],
    'Sporting CP'          => ['#008057', '#f8fafc'],
    'Ajax'                 => ['#f8fafc', '#d2122e'],
    'PSV'                  => ['#ed1c24', '#f8fafc'],
    'Inter Miami CF'       => ['#f472b6', '#111827'],
];

const FALLBACK_PALETTE = [
    ['#c8102e', '#f8fafc'], ['#1d4ed8', '#e2e8f0'], ['#0f7a3d', '#f8fafc'],
    ['#f59e0b', '#111827'], ['#6d28d9', '#e2e8f0'], ['#0284c7', '#f8fafc'],
    ['#ea580c', '#111827'], ['#be123c', '#f8fafc'], ['#0f766e', '#f8fafc'],
    ['#334155', '#f8fafc'],
];

// Apodos futbolísticos para nombres legales largos del CSV
const NAME_ALIASES = [
    'Edson Arantes Nascimento'         => 'Pelé',
    'Ronaldo Luís Nazário de Lima'     => 'Ronaldo',
    'Ronaldo de Assis Moreira'         => 'Ronaldinho',
    'Manuel Franc. dos Santos'         => 'Garrincha',
    'Marcos de Morais'                 => 'Cafu',
    'Roberto Carlos da Silva Rocha'    => 'R. Carlos',
    'Xavier Hernández Creus'           => 'Xavi',
    'Andrés Iniesta Luján'             => 'Iniesta',
    'Lamine Yamal Nasraoui Ebana'      => 'Lamine Yamal',
    'Raphael Dias Belloli'             => 'Raphinha',
    'Vinícius José de Oliveira Júnior' => 'Vini Jr.',
    'Francisca Ramos Nazareth Sousa'   => 'Kika Nazareth',
    'Alexia Putellas Segura'           => 'Alexia',
    'Athenea del Castillo'             => 'Athenea',
    'Diego Armando Maradona'           => 'Maradona',
    'Evander da Silva Ferreira'        => 'Evander',
    'Eusébio da Silva Ferreira'        => 'Eusébio',
];

// Helpers UTF-8 con respaldo si mbstring no estuviera activa
function uLen(string $s): int {
    return function_exists('mb_strlen')
        ? mb_strlen($s, 'UTF-8')
        : (int)preg_match_all('/./us', $s);
}

function uLower(string $s): string {
    return function_exists('mb_strtolower')
        ? mb_strtolower($s, 'UTF-8')
        : strtolower($s);
}

function uSub(string $s, int $start, int $len): string {
    if (function_exists('mb_substr')) {
        return mb_substr($s, $start, $len, 'UTF-8');
    }
    preg_match_all('/./us', $s, $m);
    return implode('', array_slice($m[0] ?? [], $start, $len));
}

function nombreCorto(string $name): string {
    $n = trim($name);
    if (isset(NAME_ALIASES[$n])) {
        return NAME_ALIASES[$n];
    }
    if (uLen($n) <= 13) {
        return $n;
    }
    $parts = preg_split('/\s+/', $n);
    if (!$parts || count($parts) === 1) {
        return $n;
    }
    $particles = ['van', 'von', 'der', 'den', 'de', 'del', 'la', 'el', 'da', 'do', 'dos', 'das', 'di', 'du', 'al'];
    $count = count($parts);
    $last = $parts[$count - 1];

    // Partículas dobles ("van der Sar", "de la Fuente")
    if ($count >= 4
        && in_array(uLower($parts[$count - 2]), $particles, true)
        && in_array(uLower($parts[$count - 3]), $particles, true)) {
        $cand = $parts[$count - 3] . ' ' . $parts[$count - 2] . ' ' . $last;
        if (uLen($cand) <= 15) {
            return $cand;
        }
    }
    // Partícula simple ("van Dijk", "van Nistelrooy", "de Bruyne")
    if ($count >= 3 && in_array(uLower($parts[$count - 2]), $particles, true)) {
        $cand = $parts[$count - 2] . ' ' . $last;
        if (uLen($cand) <= 15) {
            return $cand;
        }
        return $last;
    }
    // Nombres brasileños/portugueses largos ("X da Silva Y")
    if ($count >= 3) {
        for ($i = 1; $i < $count - 1; $i++) {
            if (in_array(uLower($parts[$i]), ['da', 'do', 'dos', 'das'], true)
                && uLen($parts[0]) <= 12) {
                return $parts[0];
            }
        }
    }
    if (uLen($last) <= 14) {
        return $last;
    }
    return uSub($last, 0, 12) . '.';
}

function clampStat(int $v): int {
    return max(15, min(99, $v));
}

function clasificarTipo(string $rarity, int $ovr): string {
    $r = trim($rarity);
    if ($r === 'Base Icon' || $r === 'Debut International Icon' || $r === 'Base Hall of FUT') {
        return 'icono';
    }
    if ($r === 'Base Hero') {
        return 'heroe';
    }
    if ($r === 'Team of the week') {
        return 'if';
    }
    if ($r === 'Future Stars') {
        return 'future';
    }
    if ($r === 'Destined for Glory') {
        return 'dfg';
    }
    if ($r === 'Star Performer') {
        return 'star';
    }
    if (strpos($r, 'POTM') === 0) {
        return 'potm';
    }
    if ($r !== 'Rare') {
        return 'especial';
    }
    if ($ovr >= 75) {
        return 'brillante';
    }
    return $ovr >= 65 ? 'plata' : 'bronce';
}

$tmpPath = $dbDir . '/players.tmp.db';
if (is_file($tmpPath)) {
    unlink($tmpPath);
}

$pdo = new PDO('sqlite:' . $tmpPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA journal_mode = OFF;');
$pdo->exec('PRAGMA synchronous = OFF;');

$pdo->exec('
    CREATE TABLE players (
        id INTEGER PRIMARY KEY,
        ea_id INTEGER NOT NULL,
        nombre TEXT NOT NULL,
        nombre_corto TEXT NOT NULL,
        ovr INTEGER NOT NULL,
        rarity TEXT NOT NULL,
        tipo TEXT NOT NULL,
        pos TEXT NOT NULL,
        pos_alt TEXT NOT NULL,
        es_por INTEGER NOT NULL,
        es_fem INTEGER NOT NULL,
        nat TEXT NOT NULL,
        nat_iso TEXT NOT NULL,
        liga TEXT NOT NULL,
        club TEXT NOT NULL,
        color TEXT NOT NULL,
        color2 TEXT NOT NULL,
        s0 INTEGER NOT NULL,
        s1 INTEGER NOT NULL,
        s2 INTEGER NOT NULL,
        s3 INTEGER NOT NULL,
        s4 INTEGER NOT NULL,
        s5 INTEGER NOT NULL
    )
');

$fh = fopen($csvPath, 'r');
if ($fh === false) {
    fwrite(STDERR, "No se pudo abrir: $csvPath\n");
    exit(1);
}

$header = fgetcsv($fh, 0, ',', '"', '');
if (!$header) {
    fwrite(STDERR, "El CSV está vacío o tiene cabecera inválida.\n");
    exit(1);
}
$header[0] = (string)preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
$col = array_flip($header);

$reqCols = [
    'eaId', 'player_name', 'overall', 'rarity', 'positions', 'nation', 'league', 'club',
    'face_pace', 'face_shooting', 'face_passing', 'face_dribbling', 'face_defending', 'face_physicality',
    'stat_acceleration', 'stat_positioning', 'stat_reactions',
];
foreach ($reqCols as $rc) {
    if (!isset($col[$rc])) {
        fwrite(STDERR, "Falta la columna '$rc' en el CSV.\n");
        exit(1);
    }
}

$stmt = $pdo->prepare('
    INSERT INTO players (
        id, ea_id, nombre, nombre_corto, ovr, rarity, tipo, pos, pos_alt, es_por, es_fem,
        nat, nat_iso, liga, club, color, color2, s0, s1, s2, s3, s4, s5
    ) VALUES (
        :id, :ea_id, :nombre, :nombre_corto, :ovr, :rarity, :tipo, :pos, :pos_alt, :es_por, :es_fem,
        :nat, :nat_iso, :liga, :club, :color, :color2, :s0, :s1, :s2, :s3, :s4, :s5
    )
');

$womenSet = array_flip(WOMEN_LEAGUES);
$pdo->beginTransaction();

$id = 0;
$gkCount = 0;
$missingIso = [];

while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
    $eaId = (int)($row[$col['eaId']] ?? 0);
    $nombre = trim((string)($row[$col['player_name']] ?? ''));
    if ($nombre === '') {
        continue;
    }

    $ovr = (int)round((float)($row[$col['overall']] ?? 0));
    $rarity = trim((string)($row[$col['rarity']] ?? 'Rare'));
    $liga = trim((string)($row[$col['league']] ?? ''));
    $nat = trim((string)($row[$col['nation']] ?? ''));
    $clubRaw = trim((string)($row[$col['club']] ?? ''));

    if ($clubRaw === '—' || $rarity === 'Base Hero') {
        $club = 'HERO';
    } elseif ($rarity === 'Base Icon' || $rarity === 'Debut International Icon') {
        $club = 'ICON';
    } elseif ($rarity === 'Base Hall of FUT') {
        $club = 'HALL OF FUT';
    } else {
        $club = $clubRaw;
    }

    $rawPosStr = (string)($row[$col['positions']] ?? '');
    $rawPos = array_values(array_filter(array_map('trim', explode(',', $rawPosStr))));
    $paceRaw = trim((string)($row[$col['face_pace']] ?? ''));
    $sinPace = ($paceRaw === '');

    // Detectar porteros (incluye anomalías del CSV como "ST, GK, CF, CM" sin face_pace)
    $esPor = 0;
    if (in_array('GK', $rawPos, true) && (($rawPos[0] ?? '') === 'GK' || $sinPace)) {
        $esPor = 1;
        $pos = 'POR';
        $posAlt = [];
        $gkCount++;
    } else {
        $mapped = [];
        foreach ($rawPos as $rp) {
            if (isset(POS_MAP[$rp]) && $rp !== 'GK' && !in_array(POS_MAP[$rp], $mapped, true)) {
                $mapped[] = POS_MAP[$rp];
            }
        }
        $pos = $mapped[0] ?? 'MC';
        $posAlt = array_slice($mapped, 1);
    }

    if ($esPor === 1) {
        $acc = (int)round((float)($row[$col['stat_acceleration']] ?: ($ovr - 38)));
        $posStat = (int)round((float)($row[$col['stat_positioning']] ?: ($ovr - 1)));
        $reac = (int)round((float)($row[$col['stat_reactions']] ?: ($ovr - 2)));
        $hash = abs(crc32($eaId . ':' . $nombre));
        $s0 = clampStat($ovr + (($hash % 5) - 2));
        $s1 = clampStat((int)round(($ovr + $posStat) / 2) + ((($hash >> 3) % 5) - 2));
        $s2 = clampStat($ovr - 2 + ((($hash >> 6) % 7) - 3));
        $s3 = clampStat((int)round(($ovr + $reac) / 2) + ((($hash >> 9) % 5) - 2));
        $s4 = clampStat($acc);
        $s5 = clampStat($posStat);
    } else {
        $s0 = clampStat((int)round((float)($row[$col['face_pace']] ?: $ovr)));
        $s1 = clampStat((int)round((float)($row[$col['face_shooting']] ?: $ovr)));
        $s2 = clampStat((int)round((float)($row[$col['face_passing']] ?: $ovr)));
        $s3 = clampStat((int)round((float)($row[$col['face_dribbling']] ?: $ovr)));
        $s4 = clampStat((int)round((float)($row[$col['face_defending']] ?: $ovr)));
        $s5 = clampStat((int)round((float)($row[$col['face_physicality']] ?: $ovr)));
    }

    $natIso = NAT_ISO[$nat] ?? '';
    if (!array_key_exists($nat, NAT_ISO)) {
        $missingIso[$nat] = true;
    }

    if (isset(CLUB_COLORS[$club])) {
        [$color, $color2] = CLUB_COLORS[$club];
    } else {
        $idx = abs(crc32($club)) % count(FALLBACK_PALETTE);
        [$color, $color2] = FALLBACK_PALETTE[$idx];
    }

    $tipo = clasificarTipo($rarity, $ovr);
    $esFem = isset($womenSet[$liga]) ? 1 : 0;

    $stmt->execute([
        ':id'           => $id++,
        ':ea_id'        => $eaId,
        ':nombre'       => $nombre,
        ':nombre_corto' => nombreCorto($nombre),
        ':ovr'          => $ovr,
        ':rarity'       => $rarity,
        ':tipo'         => $tipo,
        ':pos'          => $pos,
        ':pos_alt'      => json_encode($posAlt, JSON_UNESCAPED_UNICODE),
        ':es_por'       => $esPor,
        ':es_fem'       => $esFem,
        ':nat'          => $nat,
        ':nat_iso'      => $natIso,
        ':liga'         => $liga,
        ':club'         => $club,
        ':color'        => $color,
        ':color2'       => $color2,
        ':s0'           => $s0,
        ':s1'           => $s1,
        ':s2'           => $s2,
        ':s3'           => $s3,
        ':s4'           => $s4,
        ':s5'           => $s5,
    ]);
}

fclose($fh);
$pdo->commit();

$pdo->exec('CREATE INDEX idx_players_pos_ovr ON players (pos, ovr)');
$pdo->exec('CREATE INDEX idx_players_tipo_ovr ON players (tipo, ovr)');
$pdo->exec('CREATE INDEX idx_players_fem_pos ON players (es_fem, pos, ovr)');
$pdo->exec('CREATE INDEX idx_players_liga ON players (liga)');

if (is_file($dbPath)) {
    unlink($dbPath);
}
rename($tmpPath, $dbPath);

echo "Importación completada: $id jugadores ($gkCount porteros) -> data/players.db\n";
if ($missingIso) {
    echo "Aviso - nacionalidades sin código ISO: " . implode(', ', array_keys($missingIso)) . "\n";
}