<?php
const BANDERAS = [
    'AD'=>'🇦🇩','AE'=>'🇦🇪','AG'=>'🇦🇬','AL'=>'AL','AM'=>'🇦🇲','AO'=>'🇦🇴','AR'=>'🇦🇷','AT'=>'🇦🇹','AU'=>'🇦🇺','AZ'=>'🇦🇿',
    'BA'=>'🇧🇦','BB'=>'🇧🇧','BE'=>'🇧🇪','BF'=>'🇧🇫','BG'=>'🇧🇬','BI'=>'🇧🇮','BJ'=>'🇧🇯','BO'=>'🇧🇴','BR'=>'🇧🇷','BY'=>'🇧🇾',
    'CA'=>'🇨🇦','CD'=>'🇨🇩','CF'=>'🇨🇫','CG'=>'🇨🇬','CH'=>'🇨🇭','CI'=>'🇨🇮','CL'=>'CL','CM'=>'🇨🇲','CN'=>'🇨🇳','CO'=>'🇨🇴',
    'CR'=>'🇨🇷','CU'=>'CU','CV'=>'🇨🇻','CW'=>'🇨🇼','CY'=>'🇨🇾','CZ'=>'🇨🇿','DE'=>'🇩🇪','DK'=>'DK','DO'=>'DO','DZ'=>'DZ',
    'EC'=>'🇪🇨','EE'=>'🇪🇪','EG'=>'🇪🇬','ER'=>'🇪🇷','ES'=>'🇪🇸','FI'=>'🇫🇮','FO'=>'🇫🇴','FR'=>'🇫🇷','GA'=>'🇬🇦','GB-ENG'=>'🏴󠁧󠁢󠁥󠁮󠁧󠁿',
    'GB-NIR'=>'🇬🇧','GB-SCT'=>'🏴󠁧󠁢󠁳󠁣󠁴󠁿','GB-WLS'=>'🏴󠁧󠁢󠁷󠁬󠁳󠁿','GD'=>'🇬🇩','GE'=>'🇬🇪','GH'=>'🇬🇭','GM'=>'🇬🇲','GN'=>'🇬🇳','GQ'=>'🇬🇶','GR'=>'🇬🇷',
    'GT'=>'🇬🇹','GW'=>'🇬🇼','GY'=>'🇬🇾','HK'=>'🇭🇰','HN'=>'🇭🇳','HR'=>'🇭🇷','HT'=>'🇭🇹','HU'=>'🇭🇺','ID'=>'🇮🇩','IE'=>'🇮🇪',
    'IL'=>'🇮🇱','IN'=>'🇮🇳','IQ'=>'🇮🇶','IR'=>'🇮🇷','IS'=>'🇮🇸','IT'=>'🇮🇹','JM'=>'🇯🇲','JO'=>'JO','JP'=>'🇯🇵','KE'=>'🇰🇪',
    'KM'=>'🇰🇲','KN'=>'KN','KR'=>'KR','KZ'=>'🇰🇿','LB'=>'🇱🇧','LC'=>'LC','LR'=>'LR','LT'=>'LT','LU'=>'LU','LV'=>'LV',
    'LY'=>'🇱🇾','MA'=>'MA','MD'=>'MD','ME'=>'ME','MG'=>'MG','MK'=>'MK','ML'=>'ML','MR'=>'MR','MT'=>'MT','MW'=>'MW',
    'MX'=>'MX','MZ'=>'MZ','NA'=>'NA','NC'=>'NC','NE'=>'NE','NG'=>'NG','NL'=>'🇳🇱','NO'=>'NO','NZ'=>'NZ','PA'=>'PA',
    'PE'=>'PE','PH'=>'PH','PK'=>'PK','PL'=>'PL','PS'=>'PS','PT'=>'🇵🇹','PY'=>'PY','RO'=>'RO','RS'=>'RS','RU'=>'RU',
    'SA'=>'SA','SE'=>'SE','SI'=>'SI','SK'=>'SK','SL'=>'SL','SN'=>'SN','SO'=>'SO','SR'=>'SR','SV'=>'SV','SY'=>'SY',
    'TD'=>'TD','TG'=>'TG','TH'=>'TH','TN'=>'TN','TR'=>'TR','TT'=>'TT','TW'=>'TW','TZ'=>'TZ','UA'=>'UA','UG'=>'UG',
    'US'=>'US','UY'=>'UY','UZ'=>'UZ','VE'=>'VE','VU'=>'VU','XK'=>'XK','ZA'=>'ZA','ZM'=>'ZM','ZW'=>'ZW',
];

function dbJugadores(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = __DIR__ . '/../data/players.db';
    if (!is_file($path)) {
        throw new RuntimeException('Falta data/players.db. Ejecuta: php scripts/importar.php');
    }
    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $pdo;
}

// Temporal mientras llegamos al rediseño de cartas: mantiene los 4 estilos actuales de style.css
function tipoCssCompat(string $tipoReal): string {
    return match ($tipoReal) {
        'icono'     => 'icono',
        'brillante' => 'brillante',
        'plata', 'bronce' => 'comun',
        default     => 'if',
    };
}

function jugadores(): array {
    static $db = null;
    if ($db !== null) return $db;

    $stmt = dbJugadores()->query('SELECT * FROM players ORDER BY ovr DESC');
    $db = [];
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $db[] = [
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
            's'         => json_decode($r['s'], true) ?: [50,50,50,50,50,50],
            'es_por'    => (int) $r['es_por'],
            'base_key'  => $r['base_key'],
            'fem'       => (int) $r['fem'],
        ];
    }
    return $db;
}