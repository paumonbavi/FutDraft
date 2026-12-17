<?php
// Uso (desde la raíz de FutDraft): php scripts/importar.php

$csvPath = __DIR__ . '/../raw/fc27_players_database.csv';
$dataDir = __DIR__ . '/../data';
$dbPath  = $dataDir . '/players.db';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Error: falta la extensión pdo_sqlite de PHP.\n");
    fwrite(STDERR, "Si usas XAMPP, abre C:\\xampp\\php\\php.ini y quita el ';' de extension=pdo_sqlite.\n");
    exit(1);
}
if (!is_file($csvPath)) {
    fwrite(STDERR, "Error: no encuentro el CSV en {$csvPath}\n");
    fwrite(STDERR, "Crea la carpeta 'raw' en la raíz de FutDraft y mete ahí fc27_players_database.csv.\n");
    exit(1);
}
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}
if (is_file($dbPath)) {
    unlink($dbPath);
}

const POS_MAP = [
    'GK'  => 'POR', 'CB'  => 'DFC', 'LB'  => 'LI',  'LWB' => 'CAI',
    'RB'  => 'LD',  'RWB' => 'CAD', 'CDM' => 'MCD', 'CM'  => 'MC',
    'CAM' => 'MCO', 'LM'  => 'MI',  'RM'  => 'MD',  'LW'  => 'EI',
    'RW'  => 'ED',  'CF'  => 'SD',  'ST'  => 'DC',
];

const NICKNAME_MAP = [
    'Edson Arantes Nascimento'          => 'Pelé',
    'Ronaldo Luís Nazário de Lima'      => 'Ronaldo',
    'Ronaldo de Assis Moreira'          => 'Ronaldinho',
    'Manuel Franc. dos Santos'          => 'Garrincha',
    'Arthur Antunes Coimbra'            => 'Zico',
    'Jair Ventura Filho'                => 'Jairzinho',
    'Miraildes Maciel Mota'             => 'Formiga',
    'Ricardo Izecson dos Santos Leite'  => 'Kaká',
    'Marcos de Morais'                  => 'Cafu',
    'Carlos Caetano Bledorn Verri'      => 'Dunga',
    'Lucimar da Silva Ferreira'         => 'Lúcio',
    'Képler Laveran Lima Ferreira'      => 'Pepe',
    'Sisleide Lima do Amor'             => 'Sissi',
    'Roberto Carlos da Silva Rocha'     => 'Roberto Carlos',
    'Rivaldo Vítor Borba Ferreira'      => 'Rivaldo',
    'Sócrates Vieira de Oliveira'       => 'Sócrates',
    'Maicon Douglas Sisenando'          => 'Maicon',
    'Eusébio da Silva Ferreira'         => 'Eusébio',
    'Luís Filipe Madeira Caeiro Figo'   => 'Luís Figo',
    'Xavier Hernández Creus'            => 'Xavi',
    'Andrés Iniesta Luján'              => 'Iniesta',
    'Iker Casillas Fernández'           => 'Casillas',
    'Xabier Alonso Olano'               => 'Xabi Alonso',
    'Fernando José Torres Sanz'         => 'Fernando Torres',
    'Raúl González Blanco'              => 'Raúl',
    'Emilio Butragueño Santos'          => 'Butragueño',
    'Fernando Hierro Ruiz'              => 'Hierro',
    'Carles Puyol Saforcada'            => 'Puyol',
    'Marcelo Vieira da Silva'           => 'Marcelo',
    'Diego Armando Maradona'            => 'Maradona',
    'Bum Kun Cha'                       => 'Cha Bum-kun',
    'Paulo Jorge dos Santos Futre'      => 'Paulo Futre',
    'José María Gutiérrez Hernández'    => 'Guti',
    'Miguel Ángel Salgado Fernández'    => 'Míchel Salgado',
    'Fernando Morientes Sánchez'        => 'Morientes',
    'Joan Capdevila Méndez'             => 'Capdevila',
    'Francesc Fàbregas Soler'           => 'Cesc Fàbregas',
    'Ramires Santos do Nascimen.'       => 'Ramires',
    'José Roberto da Silva Júnior'      => 'Zé Roberto',
    'Gilberto Aparecido da Silva'       => 'Gilberto Silva',
    'Rui Manuel César Costa'            => 'Rui Costa',
    'Ricardo Alberto Silveira Carvalho' => 'Ricardo Carvalho',
    'Ricardo Andrade Quaresma Bernardo' => 'Quaresma',
    'Alexandre Rodrigues da Silva'      => 'Pato',
    'Givanildo Vieira de Sousa'         => 'Hulk',
    'Gervais Yao Kouassi'               => 'Gervinho',
    'David Luiz Moreira Marinho'        => 'David Luiz',
    'Allan Marques Loureiro'            => 'Allan',
    'David De Gea Quintana'             => 'De Gea',
    'Abedi Ayew'                        => 'Abedi Pelé',
];

const NATION_ISO = [
    'Albania'=>'AL','Algeria'=>'DZ','Andorra'=>'AD','Angola'=>'AO','Antigua & Barbuda'=>'AG',
    'Argentina'=>'AR','Armenia'=>'AM','Australia'=>'AU','Austria'=>'AT','Azerbaijan'=>'AZ',
    'Barbados'=>'BB','Belarus'=>'BY','Belgium'=>'BE','Benin'=>'BJ','Bolivia'=>'BO',
    'Bosnia Herzegovina'=>'BA','Brazil'=>'BR','Bulgaria'=>'BG','Burkina Faso'=>'BF','Burundi'=>'BI',
    'CAR'=>'CF','Cameroon'=>'CM','Canada'=>'CA','Cape Verde Islands'=>'CV','Chad'=>'TD',
    'Chile'=>'CL','China PR'=>'CN','Chinese Taipei'=>'TW','Colombia'=>'CO','Comoros'=>'KM',
    'Congo'=>'CG','Costa Rica'=>'CR','Croatia'=>'HR','Cuba'=>'CU','Cyprus'=>'CY',
    'Czech Republic'=>'CZ','DR Congo'=>'CD','Denmark'=>'DK','Dominican Republic'=>'DO','Ecuador'=>'EC',
    'Egypt'=>'EG','El Salvador'=>'SV','England'=>'GB-ENG','Equatorial Guinea'=>'GQ','Eritrea'=>'ER',
    'Estonia'=>'EE','FYR Macedonia'=>'MK','Faroe Islands'=>'FO','Finland'=>'FI','France'=>'FR',
    'Gabon'=>'GA','Gambia'=>'GM','Georgia'=>'GE','Germany'=>'DE','Ghana'=>'GH',
    'Greece'=>'GR','Grenada'=>'GD','Guatemala'=>'GT','Guinea'=>'GN','Guinea Bissau'=>'GW',
    'Guyana'=>'GY','Haiti'=>'HT','Honduras'=>'HN','Hong Kong'=>'HK','Hungary'=>'HU',
    'Iceland'=>'IS','India'=>'IN','Indonesia'=>'ID','Iran'=>'IR','Iraq'=>'IQ',
    'Israel'=>'IL','Italy'=>'IT','Ivory Coast'=>'CI','Jamaica'=>'JM','Japan'=>'JP',
    'Jordan'=>'JO','Kazakhstan'=>'KZ','Kenya'=>'KE','Korea Republic'=>'KR','Kosovo'=>'XK',
    'Latvia'=>'LV','Lebanon'=>'LB','Liberia'=>'LR','Libya'=>'LY','Lithuania'=>'LT',
    'Luxemburg'=>'LU','Madagascar'=>'MG','Malawi'=>'MW','Mali'=>'ML','Malta'=>'MT',
    'Mauritania'=>'MR','Mexico'=>'MX','Moldova'=>'MD','Montenegro'=>'ME','Morocco'=>'MA',
    'Mozambique'=>'MZ','Namibia'=>'NA','Netherlands'=>'NL','Netherlands Antilles'=>'CW','New Caledonia'=>'NC',
    'New Zealand'=>'NZ','Niger'=>'NE','Nigeria'=>'NG','Northern Ireland'=>'GB-NIR','Norway'=>'NO',
    'Pakistan'=>'PK','Palestinian Authority'=>'PS','Panama'=>'PA','Paraguay'=>'PY','Peru'=>'PE',
    'Philippines'=>'PH','Poland'=>'PL','Portugal'=>'PT','Republic of Ireland'=>'IE','Romania'=>'RO',
    'Russia'=>'RU','Saudi Arabia'=>'SA','Scotland'=>'GB-SCT','Senegal'=>'SN','Serbia'=>'RS',
    'Sierra Leone'=>'SL','Slovakia'=>'SK','Slovenia'=>'SI','Somalia'=>'SO','South Africa'=>'ZA',
    'Spain'=>'ES','St Kitts Nevis'=>'KN','St Lucia'=>'LC','Suriname'=>'SR','Sweden'=>'SE',
    'Switzerland'=>'CH','Syria'=>'SY','Tanzania'=>'TZ','Thailand'=>'TH','Togo'=>'TG',
    'Trinidad & Tobago'=>'TT','Tunisia'=>'TN','Türkiye'=>'TR','Uganda'=>'UG','Ukraine'=>'UA',
    'United Arab Emirates'=>'AE','United States'=>'US','Uruguay'=>'UY','Uzbekistan'=>'UZ','Vanuatu'=>'VU',
    'Venezuela'=>'VE','Wales'=>'GB-WLS','Zambia'=>'ZM','Zimbabwe'=>'ZW',
];

const WOMEN_LEAGUES = [
    'National Women\'s Soccer League',
    'Google Pixel Frauen-Bundesliga',
    'Barclays Women’s Super League',
    'Liga F',
    'Arkema Première Ligue',
    'Calcio A Femminile',
    'Nederland Vrouwen Liga',
    'Liga Portugal Feminino',
    'Ceska Liga Žen',
    'Scottish Women\'s League',
    'Norge Kvinner Liga',
    'Ísland Kvennadeild',
    'Schweizer Damen Liga',
    'Sverige Liga',
];

const WOMEN_ICONS = [
    'Mia Hamm','Alex Morgan','Christine Sinclair','Birgit Prinz','Nadine Angerer',
    'Homare Sawa','Camille Abily','Tobin Heath','Aya Miyama','Hege Riise',
    'Julie Foudy','Miraildes Maciel Mota','Lotta Schelin','Caroline Seger',
    'Kelly Smith','Steffi Jones','Sisleide Lima do Amor','Marinette Pichon',
    'Yuki Nagasato','Ellen White','Louisa Necib',
];

const CLUB_COLORS = [
    'ICON'=>'#e8dec1','HERO'=>'#991b1b','HALL OF FUT'=>'#1e293b',
    'Real Madrid'=>'#f8fafc','FC Barcelona'=>'#1e3a8a','Atlético de Madrid'=>'#dc2626',
    'Valencia CF'=>'#f8fafc','Villarreal CF'=>'#facc15','Real Betis'=>'#16a34a',
    'Sevilla FC'=>'#f8fafc','Athletic Club'=>'#dc2626','Real Sociedad'=>'#1d4ed8',
    'Celta'=>'#38bdf8','RCD Espanyol'=>'#2563eb','Getafe CF'=>'#1d4ed8',
    'Rayo Vallecano'=>'#f8fafc','CA Osasuna'=>'#b91c1c','D. Alavés'=>'#1d4ed8',
    'Elche CF'=>'#f8fafc','Levante UD'=>'#1e3a8a','RCD Mallorca'=>'#dc2626',
    'Girona FC'=>'#dc2626','UD Las Palmas'=>'#facc15','Málaga CF'=>'#38bdf8',
    'Arsenal'=>'#dc2626','Liverpool'=>'#b91c1c','Manchester City'=>'#38bdf8',
    'Chelsea'=>'#1d4ed8','Man Utd'=>'#dc2626','Spurs'=>'#f8fafc',
    'Newcastle Utd'=>'#111827','Aston Villa'=>'#7f1d3f','Brighton'=>'#2563eb',
    'Everton'=>'#1d4ed8','Nott\'m Forest'=>'#dc2626','Bayern'=>'#dc2626',
    'FC Bayern München'=>'#dc2626','Borussia Dortmund'=>'#facc15','Leverkusen'=>'#dc2626',
    'Bayer 04 Leverkusen'=>'#dc2626','PSG'=>'#1e3a8a','OL'=>'#f8fafc',
    'OM'=>'#38bdf8','Inter'=>'#1d4ed8','Milan'=>'#dc2626',
    'Juventus'=>'#111827','Napoli'=>'#0ea5e9','Roma'=>'#991b1b','AS Roma'=>'#991b1b',
];

const PALETTE = ['#c8102e','#1d4ed8','#e2e8f0','#0f7a3d','#f5c518','#6d28d9','#1e293b','#38bdf8','#ea580c','#7f1d3f','#0d9488','#be123c'];

function clampVal(float $v, int $lo = 1, int $hi = 99): int {
    return (int) max($lo, min($hi, round($v)));
}

function detOffset(int $id, string $salt, int $lo, int $hi): int {
    $h = hexdec(substr(md5($id . ':' . $salt), 0, 7));
    return $lo + ($h % ($hi - $lo + 1));
}

function clubColor(string $club): string {
    if (isset(CLUB_COLORS[$club])) return CLUB_COLORS[$club];
    $h = hexdec(substr(md5($club), 0, 7));
    return PALETTE[$h % count(PALETTE)];
}

function mapTipo(string $rarity, int $ovr): string {
    return match (true) {
        $rarity === 'Base Icon' || $rarity === 'Debut International Icon' => 'icono',
        $rarity === 'Base Hero'          => 'heroe',
        $rarity === 'Base Hall of FUT'   => 'hall',
        $rarity === 'Team of the week'   => 'if',
        $rarity === 'Future Stars'       => 'future',
        $rarity === 'Ones to Watch'      => 'otw',
        $rarity === 'FC Heritage'        => 'heritage',
        $rarity === 'Destined for Glory' => 'dfg',
        $rarity === 'Squad Foundations'  => 'sf',
        $rarity === 'Star Performer'     => 'star',
        $rarity === 'Partnerships'       => 'partner',
        str_starts_with($rarity, 'POTM') => 'potm',
        $ovr >= 75                       => 'brillante',
        $ovr >= 65                       => 'plata',
        default                          => 'bronce',
    };
}

$fp = fopen($csvPath, 'r');
if (!$fp) {
    fwrite(STDERR, "Error al abrir {$csvPath}\n");
    exit(1);
}

$headers = fgetcsv($fp, 0, ',', '"', '');
if (!$headers) {
    fwrite(STDERR, "El CSV está vacío.\n");
    exit(1);
}
// Quitar BOM UTF-8 del inicio de la primera columna
$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
$idx = array_flip($headers);

$requeridas = [
    'eaId','player_name','full_name','overall','rarity','positions','nation','league','club',
    'face_pace','face_shooting','face_passing','face_dribbling','face_defending','face_physicality',
    'stat_acceleration','stat_sprint_speed','stat_positioning','stat_reactions',
];
foreach ($requeridas as $col) {
    if (!isset($idx[$col])) {
        fwrite(STDERR, "Falta la columna obligatoria: {$col}\n");
        exit(1);
    }
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('
CREATE TABLE players (
    id INTEGER PRIMARY KEY,
    n TEXT NOT NULL,
    n_full TEXT NOT NULL,
    pos TEXT NOT NULL,
    pos_alt TEXT NOT NULL,
    ovr INTEGER NOT NULL,
    nat TEXT NOT NULL,
    nat_name TEXT NOT NULL,
    liga TEXT NOT NULL,
    club TEXT NOT NULL,
    tipo TEXT NOT NULL,
    rarity TEXT NOT NULL,
    color TEXT NOT NULL,
    s TEXT NOT NULL,
    es_por INTEGER NOT NULL DEFAULT 0,
    base_key TEXT NOT NULL,
    fem INTEGER NOT NULL DEFAULT 0
)');

$stmt = $pdo->prepare('
INSERT INTO players (id, n, n_full, pos, pos_alt, ovr, nat, nat_name, liga, club, tipo, rarity, color, s, es_por, base_key, fem)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
');

$total = 0; $porteros = 0; $iconos = 0; $heroes = 0;
$pdo->beginTransaction();

while (($row = fgetcsv($fp, 0, ',', '"', '')) !== false) {
    if (count($row) < count($headers)) continue;

    $eaId     = (int) $row[$idx['eaId']];
    $rawName  = trim((string) $row[$idx['player_name']]);
    $display  = NICKNAME_MAP[$rawName] ?? $rawName;
    $fullName = trim((string) $row[$idx['full_name']]);
    $ovr      = (int) $row[$idx['overall']];
    $rarity   = trim((string) $row[$idx['rarity']]);
    $natName  = trim((string) $row[$idx['nation']]);
    $nat      = NATION_ISO[$natName] ?? strtoupper(substr($natName, 0, 2));
    $liga     = trim((string) $row[$idx['league']]);
    if ($liga === 'Icons') $liga = 'Iconos'; // compatible con motor.php / api.php
    $rawClub  = trim((string) $row[$idx['club']]);
    $club     = ($rawClub === '—' || $rawClub === '') ? 'HERO' : $rawClub;
    $tipo     = mapTipo($rarity, $ovr);
    $color    = clubColor($club);
    $fem      = (in_array($liga, WOMEN_LEAGUES, true) || in_array($rawName, WOMEN_ICONS, true)) ? 1 : 0;
    $lower    = function_exists('mb_strtolower') ? mb_strtolower($fullName, 'UTF-8') : strtolower($fullName);
    $baseKey  = $lower . '|' . $nat;

    $isGk = trim((string) ($row[$idx['face_pace']] ?? '')) === '';
    if ($isGk) {
        $esPor  = 1;
        $pos    = 'POR';
        $posAlt = [];
        $acc    = (float) $row[$idx['stat_acceleration']];
        $spr    = (float) $row[$idx['stat_sprint_speed']];
        $gkPos  = (float) $row[$idx['stat_positioning']];
        $reac   = (float) $row[$idx['stat_reactions']];

        // [EST, PAR, SAQ, REF, VEL, POS] -> VEL y POS salen directos del CSV
        $stats = [
            clampVal($ovr + detOffset($eaId, 'est', -2, 3)),
            clampVal($ovr - 2 + detOffset($eaId, 'par', -3, 3)),
            clampVal($ovr - 4 + detOffset($eaId, 'saq', -6, 6)),
            clampVal(0.65 * $ovr + 0.35 * $reac + detOffset($eaId, 'ref', -1, 4)),
            clampVal(0.45 * $acc + 0.55 * $spr),
            clampVal($gkPos),
        ];
        $porteros++;
    } else {
        $esPor = 0;
        $tokens = [];
        foreach (explode(',', (string) $row[$idx['positions']]) as $tok) {
            $tok = trim($tok);
            if ($tok === '' || $tok === 'GK') continue;
            if (isset(POS_MAP[$tok]) && !in_array(POS_MAP[$tok], $tokens, true)) {
                $tokens[] = POS_MAP[$tok];
            }
        }
        if (!$tokens) continue;
        $pos    = array_shift($tokens);
        $posAlt = $tokens;
        $stats  = [
            clampVal((float) $row[$idx['face_pace']]),
            clampVal((float) $row[$idx['face_shooting']]),
            clampVal((float) $row[$idx['face_passing']]),
            clampVal((float) $row[$idx['face_dribbling']]),
            clampVal((float) $row[$idx['face_defending']]),
            clampVal((float) $row[$idx['face_physicality']]),
        ];
    }

    if ($liga === 'Iconos') $iconos++;
    if ($tipo === 'heroe')  $heroes++;

    $stmt->execute([
        $eaId, $display, $fullName, $pos, json_encode($posAlt, JSON_UNESCAPED_UNICODE),
        $ovr, $nat, $natName, $liga, $club, $tipo, $rarity, $color,
        json_encode($stats), $esPor, $baseKey, $fem,
    ]);
    $total++;
}
fclose($fp);

$pdo->exec('CREATE INDEX idx_players_pos_ovr ON players (pos, ovr)');
$pdo->exec('CREATE INDEX idx_players_ovr ON players (ovr)');
$pdo->exec('CREATE INDEX idx_players_liga ON players (liga)');
$pdo->exec('CREATE INDEX idx_players_tipo ON players (tipo)');
$pdo->exec('CREATE INDEX idx_players_base_key ON players (base_key)');
$pdo->commit();

$mb = round(filesize($dbPath) / (1024 * 1024), 2);
echo "OK! Base creada: {$dbPath} ({$mb} MB)\n";
echo "Total: {$total} | Liga Iconos: {$iconos} | Heroes: {$heroes} | Porteros: {$porteros}\n";