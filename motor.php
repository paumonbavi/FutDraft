<?php
require __DIR__.'/../src/motor.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','lifetime'=>604800]);
ini_set('session.gc_maxlifetime','604800');
session_start();
header('Content-Type: application/json');
$in=json_decode(file_get_contents('php://input'),true)?:[];
$a=$in['a']??'ver';
$d=&$_SESSION['d'];
function db(){$p=new PDO('sqlite:'.__DIR__.'/../data/ranking.db');$p->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
  $p->exec('CREATE TABLE IF NOT EXISTS r(nombre TEXT,puntos INT,rondas INT,media INT,quimica INT,fecha TEXT)');return $p;}
function rnd(){return mt_rand()/mt_getrandmax();}
function hueco($d){ // índice que toca elegir
  if($d['sq'][$d['cap']??0]===null&&!isset($d['cap']))return null;
  foreach($d['sq'] as $i=>$p)if(!$p)return $i;return null;}
function opciones(&$d){
  $db=jugadores();$usados=array_column(array_filter($d['sq']),'n');
  $libres=array_filter($db,fn($p)=>!in_array($p['n'],$usados));
  if(!isset($d['cap'])){$pool=array_filter($libres,fn($p)=>$p['ovr']>=85);}
  else{$i=hueco($d);if($i===null){$d['op']=[];return;}
    $min=mt_rand(1,100)<=30?80:($i<11?73:66);
    if($i<11){$z=FORMACIONES[$d['f']]['p'][$i][0];$libres=array_filter($libres,fn($p)=>$p['pos']==$z);}
    $pool=array_filter($libres,fn($p)=>$p['ovr']>=$min);if(count($pool)<5)$pool=$libres;}
  shuffle($pool);$d['op']=array_slice($pool,0,5);
}
function entrenadores(){
  $db=jugadores();shuffle($db);$n=['Míster Ferrer','Coach Walker','Mister Conti','Trainer Vogel','Coach Moreau'];$o=[];
  foreach(array_slice(array_values(array_filter($db,fn($p)=>$p['liga']!='Iconos')),0,5) as $k=>$p)$o[]=['n'=>$n[$k],'nat'=>$p['nat'],'liga'=>$p['liga']];
  return $o;
}
function torneo(){
  $n=['Atlètic Torrent','Dynamo Turia','Sporting Albufera','Racing Norte','Unión Sur','Inter Puerto','Real Huerta','CF Mestalla','Olímpic Safor','Deportivo Sierra',
  'Rovers','United Docks','Borussia Nord','Virtus Roma','Olympique Azur','Benfica Sul','Ajax Oost','Boca Sur','River Norte','Santos Praia','Celtic Park','Lobos FC',
  'Halcones','Titanes','Cometas','Ciclones','Dragones','Toros','Águilas','Tiburones','Panteras'];
  shuffle($n);$t=[['n'=>'TU EQUIPO','yo'=>1,'r'=>0]];
  foreach($n as $x)$t[]=['n'=>$x,'r'=>mt_rand(72,84)];
  return ['ronda'=>0,'vivos'=>$t,'hist'=>[],'fin'=>false];
}
function cerrarRonda(&$d,$g,$gano,$pen){
  $T=&$d['t'];$v=$T['vivos'];$sig=[];$res=[];
  for($i=0;$i<count($v);$i+=2){
    if($i==0){$r=['g'=>$g,'w'=>$gano?0:1];}else $r=simIA($v[$i],$v[$i+1]);
    $res[]=[$v[$i]['n'],$v[$i+1]['n'],$r['g'],$r['w'],$i==0?$pen:($r['g'][0]==$r['g'][1])];
    $sig[]=$v[$i+$r['w']];
  }
  $T['hist'][]=$res;$T['vivos']=$sig;if($gano)$T['ronda']++;
  if(!$gano||$T['ronda']==5){
    $T['fin']=$gano?'campeon':'eliminado';$d['fase']='fin';
    [,$q]=quimica($d['f'],$d['sq'],$d['mgr']);$m=media($d['sq']);
    $base=$T['ronda']*100+($gano?500:0);$d['puntos']=(int)round($base*(1+max(0,$m-70)/50+$q/200));
    db()->prepare("INSERT INTO r VALUES(?,?,?,?,?,date('now'))")->execute([$d['nombre'],$d['puntos'],$T['ronda'],$m,$q]);
  }
}
function minuto(&$d,$tac){
  $P=&$d['p'];$P['min']++;$m=$P['min'];$ev=[];
  [$atk,$def]=fuerza($d,$P['rojas']);$riv=$d['t']['vivos'][1];
  [$ka,$kd]=['def'=>[.65,.65],'int'=>[1,1],'ofe'=>[1.45,1.4]][$tac]??[1,1];
  $once=array_slice($d['sq'],0,11);$ataq=array_slice($once,5);
  $quien=$ataq[array_rand($ataq)]['n'];$otro=$once[mt_rand(1,10)];
  if(rnd()<prob($atk,$riv['r'])*$ka){$P['g'][0]++;$ev[]="⚽ $m' GOL de $quien";}
  elseif(rnd()<.05*$ka)$ev[]="$m' Ocasión de $quien, fuera por poco";
  if(rnd()<prob($riv['r'],$def)*$kd){$P['g'][1]++;$ev[]="🥅 $m' Gol de {$riv['n']}".($tac=='ofe'?' al contraataque':'');}
  elseif(rnd()<.04*$kd)$ev[]="$m' Parada de tu portero ante {$riv['n']}";
  if(rnd()<.025){if(rnd()<.06){$P['rojas']++;$ev[]="🟥 $m' Roja a {$otro['n']}";}else $ev[]="🟨 $m' Amarilla a {$otro['n']}";}
  if(rnd()<.004){$d['les'][]=$otro['id'];$ev[]="🚑 $m' {$otro['n']} se lesiona: cámbialo";}
  return $ev;
}
$extra=[];
if($a=='nuevo'){
  $f=array_keys(FORMACIONES);shuffle($f);
  $d=['fase'=>'formacion','nombre'=>mb_substr(trim($in['nombre']??'')?:'Anónimo',0,20),'formaciones'=>array_slice($f,0,4),'sq'=>array_fill(0,23,null),'mgr'=>null,'les'=>[]];
}elseif($a=='ranking'){
  echo json_encode(db()->query('SELECT * FROM r ORDER BY puntos DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC));exit;
}elseif($d){
  $k=(int)($in['i']??0);
  if($a=='formacion'&&$d['fase']=='formacion'&&in_array($in['f']??'',$d['formaciones'])){$d['f']=$in['f'];$d['fase']='draft';opciones($d);}
  elseif($a=='elegir'&&$d['fase']=='draft'&&isset($d['op'][$k])){
    $p=$d['op'][$k];
    if(!isset($d['cap'])){$z=array_column(FORMACIONES[$d['f']]['p'],0);$mejor=0;$v=-1;
      foreach($z as $i=>$s)if(encaje($p['pos'],$s)>$v){$v=encaje($p['pos'],$s);$mejor=$i;}
      $d['cap']=$mejor;$d['sq'][$mejor]=$p;}
    else $d['sq'][hueco($d)]=$p;
    opciones($d);if(!$d['op']){$d['fase']='mister';$d['op']=entrenadores();}
  }elseif($a=='elegir'&&$d['fase']=='mister'&&isset($d['op'][$k])){$d['mgr']=$d['op'][$k];$d['op']=[];$d['t']=torneo();$d['fase']='equipo';}
  elseif($a=='cambiar'&&in_array($d['fase'],['equipo','partido'])){
    $j=(int)($in['j']??0);
    if($k>=0&&$k<23&&$j>=0&&$j<23)[$d['sq'][$k],$d['sq'][$j]]=[$d['sq'][$j],$d['sq'][$k]];
  }elseif($a=='jugar'&&$d['fase']=='equipo'){$d['fase']='partido';$d['p']=['min'=>0,'g'=>[0,0],'rojas'=>0];}
  elseif($a=='minuto'&&$d['fase']=='partido'){
    $extra['ev']=minuto($d,$in['tac']??'int');
    if($d['p']['min']>=90){
      $g=$d['p']['g'];$pen=$g[0]==$g[1];$gano=$pen?mt_rand(0,1)==1:$g[0]>$g[1];
      $extra['ev'][]="Final: {$g[0]}-{$g[1]}".($pen?($gano?'. Ganas en los penaltis':'. Caes en los penaltis'):'');
      $d['fase']='equipo';$d['les']=[];$extra['acabado']=true;cerrarRonda($d,$g,$gano,$pen);
    }
  }
}
if(!$d){echo json_encode(['fase'=>'inicio']);exit;}
$v=$d+$extra;
if(isset($d['f'])){[$q,$total,$l]=quimica($d['f'],$d['sq'],$d['mgr']);$v+=['q'=>$q,'quimica'=>$total,'links'=>$l,'pos'=>FORMACIONES[$d['f']]['p']];}
$v['media']=media($d['sq']);$v['hueco']=isset($d['cap'])?hueco($d):null;
$v['info']=array_map(fn($f)=>FORMACIONES[$f],array_combine($d['formaciones'],$d['formaciones']));
$v['banderas']=BANDERAS;
echo json_encode($v);
