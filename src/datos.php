<?php
const BANDERAS=['ES'=>'🇪🇸','EN'=>'🏴󠁧󠁢󠁥󠁮󠁧󠁿','IT'=>'🇮🇹','DE'=>'🇩🇪','FR'=>'🇫🇷','BR'=>'🇧🇷','AR'=>'🇦🇷','PT'=>'🇵🇹','NL'=>'🇳🇱'];
const COLORES=['#c8102e','#1d4ed8','#f5f5f5','#0f7a3d','#f5c518','#6d28d9','#111827','#38bdf8','#ea580c','#7f1d3f'];
function jugadores(){
  static $db=null; if($db) return $db;
  $f=__DIR__.'/../data/players.json';
  if(is_file($f)){$db=json_decode(file_get_contents($f),true);foreach($db as $i=>&$p){$p+=['id'=>$i,'tipo'=>$p['ovr']>=75?'brillante':'comun','color'=>COLORES[crc32($p['club'])%10]];}return $db;}
  $ligas=[
   ['LaLiga','ES',1,'Valencia CF,Real Madrid,FC Barcelona,Atlético,Villarreal'],
   ['LaLiga Hypermotion','ES',2,'Levante B,Sporting,Real Zaragoza,CD Castellón'],
   ['Premier League','EN',1,'Arsenal,Liverpool,Man City,Chelsea,Newcastle'],
   ['Championship','EN',2,'Norwich,Middlesbrough,Watford,Bristol City'],
   ['Serie A','IT',1,'Inter,Milan,Juventus,Napoli'],['Serie B','IT',2,'Palermo,Bari,Modena,Cesena'],
   ['Bundesliga','DE',1,'Bayern,Dortmund,Leverkusen,Leipzig'],['2. Bundesliga','DE',2,'Hertha,Nürnberg,Hannover,Karlsruhe'],
   ['Ligue 1','FR',1,'PSG,Marseille,Monaco,Lyon'],['Ligue 2','FR',2,'Bastia,Amiens,Grenoble,Guingamp']];
  $nom=['ES'=>['Hugo,Pablo,Iker,Marc,Álex,Dani','García,Ferrer,Soler,Navarro,Ruiz,Vidal,Ortega'],'EN'=>['Jack,Harry,Mason,Ollie,Kyle','Smith,Walker,Hughes,Carter,Brooks,Reid'],
   'IT'=>['Luca,Marco,Matteo,Davide','Rossi,Ferrari,Conti,Greco,Riva,Moretti'],'DE'=>['Jonas,Lukas,Felix,Niklas','Becker,Wagner,Braun,Vogel,Krüger,Frank'],
   'FR'=>['Lucas,Théo,Enzo,Hugo','Martin,Dubois,Moreau,Girard,Roux,Faure'],'BR'=>['João,Vitor,Caio,Luan','Silva,Souza,Ramos,Lima,Barbosa'],
   'AR'=>['Tomás,Nico,Lautaro,Facu','Gómez,Acosta,Molina,Sosa,Paz'],'PT'=>['Rui,Tiago,Gonçalo,Diogo','Costa,Pereira,Lopes,Neves'],'NL'=>['Daan,Sem,Milan,Bram','de Vries,Bakker,Visser,Smit']];
  $pos=['POR','LD','DFC','DFC','LI','MCD','MC','MC','MCO','MD','MI','ED','EI','DC','DC'];
  $mod=['POR'=>[-30,-55,-8,-25,-50,0],'LD'=>[6,-22,-5,-4,-1,-3],'LI'=>[6,-22,-5,-4,-1,-3],'DFC'=>[-10,-30,-14,-13,4,5],
   'MCD'=>[-8,-14,-1,-3,2,3],'MC'=>[-5,-6,4,2,-11,-4],'MCO'=>[0,-1,4,5,-30,-10],'MD'=>[7,-5,0,3,-22,-8],'MI'=>[7,-5,0,3,-22,-8],
   'ED'=>[9,-2,-4,5,-35,-12],'EI'=>[9,-2,-4,5,-35,-12],'DC'=>[3,4,-10,0,-38,2]];
  mt_srand(7);$db=[];$usados=[];$id=0;
  $add=function($n,$p,$o,$nat,$liga,$club,$tipo,$color)use(&$db,&$id,$mod){
    $s=array_map(fn($m)=>max(20,min(99,$o+$m+mt_rand(-4,4))),$mod[$p]);
    $db[$id]=['id'=>$id,'n'=>$n,'pos'=>$p,'ovr'=>$o,'nat'=>$nat,'liga'=>$liga,'club'=>$club,'tipo'=>$tipo,'color'=>$color,'s'=>$s];$id++;};
  $c=0;
  foreach($ligas as [$liga,$pais,$div,$clubes]) foreach(explode(',',$clubes) as $club){
    $color=COLORES[$c++%10];
    foreach($pos as $p){
      $nat=mt_rand(1,100)<=65?$pais:array_rand($nom);
      [$a,$b]=array_map(fn($x)=>explode(',',$x),$nom[$nat]);
      do{$n=$a[mt_rand(0,count($a)-1)].' '.$b[mt_rand(0,count($b)-1)];if(isset($usados[$n]))$n.=' '.$b[mt_rand(0,count($b)-1)];}while(isset($usados[$n]));
      $usados[$n]=1;
      $o=$div==1?mt_rand(72,86):mt_rand(62,76);
      $if=mt_rand(1,100)<=6; if($if)$o+=3;
      $add($n,$p,$o,$nat,$liga,$club,$if?'if':($o>=75?'brillante':'comun'),$color);
    }
  }
  foreach([['Pelé','DC',95,'BR'],['Maradona','MCO',95,'AR'],['Cruyff','DC',94,'NL'],['Zidane','MC',94,'FR'],['Ronaldinho','EI',93,'BR'],['Maldini','DFC',93,'IT'],
   ['Yashin','POR',92,'DE'],['Cafu','LD',91,'BR'],['R. Carlos','LI',91,'BR'],['Beckenbauer','DFC',93,'DE'],['Xavi','MC',91,'ES'],['Figo','ED',91,'PT'],['Casillas','POR',91,'ES'],['Makélélé','MCD',90,'FR']] as [$n,$p,$o,$nat])
    $add($n,$p,$o,$nat,'Iconos','Leyendas','icono','#eee3c0');
  mt_srand();return $db;
}
