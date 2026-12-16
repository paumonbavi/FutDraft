<?php
require __DIR__.'/datos.php';
// [posición, x, y] ; mod = [ataque, medio, defensa]
const FORMACIONES=[
'4-4-2'=>['mod'=>[0,0,1],'desc'=>'Equilibrada y sólida por bandas','p'=>[['POR',50,90],['LI',12,70],['DFC',36,74],['DFC',64,74],['LD',88,70],['MI',12,44],['MC',38,50],['MC',62,50],['MD',88,44],['DC',36,18],['DC',64,18]]],
'4-3-3'=>['mod'=>[3,0,-2],'desc'=>'Muy ofensiva, deja huecos atrás','p'=>[['POR',50,90],['LI',12,68],['DFC',36,74],['DFC',64,74],['LD',88,68],['MC',28,48],['MC',50,56],['MC',72,48],['EI',17,22],['DC',50,14],['ED',83,22]]],
'4-2-3-1'=>['mod'=>[0,3,0],'desc'=>'Domina el centro, delantero aislado','p'=>[['POR',50,90],['LI',12,70],['DFC',36,75],['DFC',64,75],['LD',88,70],['MCD',36,56],['MCD',64,56],['MI',17,34],['MCO',50,34],['MD',83,34],['DC',50,12]]],
'3-5-2'=>['mod'=>[1,3,-3],'desc'=>'Control del medio, frágil en bandas','p'=>[['POR',50,90],['DFC',26,73],['DFC',50,76],['DFC',74,73],['MI',10,45],['MCD',36,56],['MCD',64,56],['MD',90,45],['MCO',50,36],['DC',36,15],['DC',64,15]]],
'5-3-2'=>['mod'=>[-3,0,4],'desc'=>'Muro defensivo, poco gol','p'=>[['POR',50,90],['LI',10,62],['DFC',29,73],['DFC',50,76],['DFC',71,73],['LD',90,62],['MC',28,46],['MC',50,50],['MC',72,46],['DC',36,17],['DC',64,17]]]];
const SIMILAR=[['LD','LI'],['DFC','MCD'],['MCD','MC','MCO'],['MD','ED'],['MI','EI'],['MCO','DC']];
function encaje($a,$b){if($a==$b)return 2;foreach(SIMILAR as $g)if(in_array($a,$g)&&in_array($b,$g))return 1;return 0;}
function enlaces($f){ // cada puesto con sus 3 vecinos más cercanos
  $p=FORMACIONES[$f]['p'];$l=[];
  foreach($p as $i=>$a){$d=[];foreach($p as $j=>$b)if($i!=$j)$d[$j]=hypot($a[1]-$b[1],$a[2]-$b[2]);asort($d);
    foreach(array_slice(array_keys($d),0,3) as $j){$k=min($i,$j).'-'.max($i,$j);$l[$k]=[min($i,$j),max($i,$j)];}}
  return array_values($l);
}
function afinidad($a,$b){
  $n=$a['nat']==$b['nat'];$c=$a['club']==$b['club'];$l=$a['liga']==$b['liga']||$a['liga']=='Iconos'||$b['liga']=='Iconos';
  if($c&&$n)return 3; if($c||($l&&$n))return 2; return ($l||$n)?1:0;
}
function quimica($f,$sq,$mgr){
  $links=[];$vec=[];
  foreach(enlaces($f) as [$i,$j]){$v=($sq[$i]&&$sq[$j])?afinidad($sq[$i],$sq[$j]):null;$links[]=[$i,$j,$v];if($v!==null){$vec[$i][]=$v;$vec[$j][]=$v;}}
  $q=array_fill(0,11,0);
  foreach(FORMACIONES[$f]['p'] as $i=>$slot){
    if(!($p=$sq[$i]))continue;
    $e=encaje($p['pos'],$slot[0]);$m=isset($vec[$i])?array_sum($vec[$i])/count($vec[$i]):0;
    $v=[1,3,4][$e]+min(5,(int)round($m*5));
    if($e==0)$v=min(3,$v);
    if($mgr&&($mgr['nat']==$p['nat']||$mgr['liga']==$p['liga']))$v++;
    $q[$i]=min(10,$v);
  }
  return [$q,min(100,array_sum($q)),$links];
}
function media($sq){
  $t=0;$peso=0;
  foreach([[0,11,.8],[11,7,.14],[18,5,.06]] as [$ini,$n,$w]){
    $v=array_column(array_filter(array_slice($sq,$ini,$n)),'ovr');
    if($v){$t+=$w*array_sum($v)/count($v);$peso+=$w;}
  }
  return $peso?(int)round($t/$peso):0;
}
// fuerza [ataque, defensa] del equipo del usuario
function fuerza($d,$rojas){
  [$q]=quimica($d['f'],$d['sq'],$d['mgr']);$a=[];$def=[];$med=[];
  foreach(FORMACIONES[$d['f']]['p'] as $i=>$slot){
    $p=$d['sq'][$i];$k=(0.88+$q[$i]*0.018)*(in_array($p['id'],$d['les']??[])?0.75:1);
    [$rit,$tir,$pas,$reg,$df,$fis]=$p['s'];$z=$slot[0];
    if($z=='POR'){$def[]=$p['ovr']*$k;$def[]=$p['ovr']*$k;continue;}
    if(in_array($z,['DC','ED','EI','MCO','MD','MI']))$a[]=($rit+$tir*2+$reg+$pas)/5*$k;
    if(in_array($z,['DFC','LD','LI','MCD']))$def[]=($df*3+$fis+$rit)/5*$k;
    if(in_array($z,['MC','MCD','MCO','MD','MI']))$med[]=($pas*2+$reg+$fis)/4*$k;
  }
  $avg=fn($v)=>$v?array_sum($v)/count($v):60;
  [$ma,$mm,$md]=FORMACIONES[$d['f']]['mod'];$m=($avg($med)+$mm-75)/4;$b=(media($d['sq'])-80)/4;
  return [$avg($a)+$ma+$m+$b-$rojas*5,$avg($def)+$md+$m+$b-$rojas*5];
}
function prob($at,$df){return max(.004,min(.06,.015*exp(($at-$df)/13)));}
function simIA($a,$b){
  $g=[0,0];
  for($m=0;$m<90;$m++){if(mt_rand()/mt_getrandmax()<prob($a['r'],$b['r']))$g[0]++;if(mt_rand()/mt_getrandmax()<prob($b['r'],$a['r']))$g[1]++;}
  $gana=$g[0]==$g[1]?mt_rand(0,1):($g[0]>$g[1]?0:1);
  return ['g'=>$g,'w'=>$gana];
}
