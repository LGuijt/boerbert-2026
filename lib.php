<?php
//* info: CONFIG 
//todo (aanpassen!)
const BERT_MAIL   = 'bert@example.com';     //* info: e-mailadres van Bert
const FROM_MAIL   = 'camping@example.com';  //* info: afzender (liefst een adres op jullie eigen domein)
const SCANNER_KEY = 'verander-mij-ook';     //* info: sleutel voor de pasjeslezers
const LAT = 52.09; const LON = 5.12;        //* info: locatie camping (voor zonsondergang)
const WEB_OCCUPANCY_TIMEOUT = 14400;         //* info: website-check-ins vervallen na vier uur
const WASH_MIN_MINUTES = 60;   //* info: minimale duur van een wasbeurt (nog afstemmen met team)
//* info: ADMIN_KEY en STAFF_KEY zijn weg: inloggen gaat nu via accounts (auth.php + auth_store.php)
// ===============================
date_default_timezone_set('Europe/Amsterdam');
require_once __DIR__.'/auth_store.php'; //* info: voor pass_by_uid() in de scan-actie

//* info: cap = max tegelijk (0/leeg = geen limiet) | u = groep losse units, cap = aantal werkende units
//* info: man = Bert kan open/dicht zetten | sun = dicht na zonsondergang | always = altijd open
const FACILITIES = [
  'douche'  => ['n'=>'Douches',                 'i'=>'shower',     'u'=>'d'],
  'wc'      => ['n'=>'Toiletten',               'i'=>'toilet',     'u'=>'w'],
  'inv'     => ['n'=>'Invalidetoilet',          'i'=>'wheelchair', 'cap'=>1, 'always'=>1],
  'stal'    => ['n'=>'Melkstal (max 8 tegelijk)','i'=>'cow',       'cap'=>8, 'man'=>1],
  'zwem'    => ['n'=>'Buitenzwembad',           'i'=>'pool',       'sun'=>1],
  'kantine' => ['n'=>'Kantine (oude melkstal)', 'i'=>'beer',       'man'=>1],
];
//* info: Losse units: sleutel = letter + nummer (d0..d11, w0..w13, m0..m5)
const UNITS = ['d'=>['n'=>12,'name'=>'Douche'], 'w'=>['n'=>14,'name'=>'Toilet'], 'm'=>['n'=>6,'name'=>'Wasmachine']];

//* info: opslag 
function state_open(){
  global $S,$fh,$poolOpen,$sunrise,$sunriseTime,$sunset,$sunsetTime,$poolOpensAt,$poolOpensDay,$poolScheduleChanged;
  $dir = __DIR__.'/data';
  if(!is_dir($dir)){ mkdir($dir,0750); file_put_contents("$dir/.htaccess","Require all denied\n"); }
  $fh = fopen("$dir/state.json",'c+'); flock($fh,LOCK_EX);
  $S = (json_decode(stream_get_contents($fh),true) ?: []) + ['in'=>[],'web_in'=>[],'occupancy_log'=>[],'vis'=>[],'def'=>[],'u'=>[],'open'=>['stal'=>1,'kantine'=>1],'meld'=>[],'hok'=>[],'clean'=>[],'rl'=>[],'usage_alerts'=>[],'meld_id'=>0, 'wash'=>[]];
  foreach(UNITS as $g=>$u){ //* info: oude 'mach' wordt overgenomen
    $old = $S['u'][$g] ?? ($g=='m' ? ($S['mach'] ?? []) : []);
    $S['u'][$g] = array_pad(array_slice($old,0,$u['n']),$u['n'],1);
  }
  unset($S['mach']);
  if(!is_array($S['web_in'])) $S['web_in']=[];
  if(!is_array($S['occupancy_log'])) $S['occupancy_log']=[];
  foreach($S['web_in'] as $facilityId=>$occupants){
    if(!isset(FACILITIES[$facilityId]) || !is_array($occupants)){ unset($S['web_in'][$facilityId]); continue; }
    foreach($occupants as $uid=>$startedAt){
      if(!is_numeric($startedAt) || (int)$startedAt < time()-WEB_OCCUPANCY_TIMEOUT){
        unset($S['web_in'][$facilityId][$uid]);
        $S['in'][$facilityId]=array_values(array_diff($S['in'][$facilityId] ?? [],[(string)$uid]));
      }
    }
    if(!$S['web_in'][$facilityId]) unset($S['web_in'][$facilityId]);
  }
  $today = date('Y-m-d');
  $times = pool_solar_times($today);
  $schedule = $S['pool_schedule'][$today] ?? null;
  $poolScheduleChanged = is_array($schedule) && isset($schedule['open'],$schedule['close']);
  if($poolScheduleChanged) $times = $schedule;
  $rise = strtotime($today.' '.$times['open']);
  $sun = strtotime($today.' '.$times['close']);
  $now = time();
  $poolOpen = $now >= $rise && $now < $sun;
  $sunriseTime = $rise; $sunsetTime = $sun;
  $sunrise = date('H:i',$rise); $sunset = date('H:i',$sun);
  if(!$poolOpen){
    if($now < $rise){
      $poolOpensAt = $sunrise;
      $poolOpensDay = 'vandaag';
    } else {
      $tomorrow = date('Y-m-d',strtotime('tomorrow'));
      $nextSchedule = $S['pool_schedule'][$tomorrow] ?? pool_solar_times($tomorrow);
      $poolOpensAt = $nextSchedule['open'];
      $poolOpensDay = 'morgen';
    }
  }
  if(!$poolOpen){ $S['in']['zwem'] = []; $S['web_in']['zwem'] = []; } // buiten openingstijden: zwembad leeg
}
function save(){ global $fh,$S; ftruncate($fh,0); rewind($fh); fwrite($fh,json_encode($S)); }

//* info: helpers 
function h($s){ return htmlspecialchars((string)$s,ENT_QUOTES); }

function icon($name,$cls='icon'){
  return '<img src="assets/icons/'.h($name).'.png" alt="" class="'.h($cls).'">';
}

function valid_pool_date($date){
  if(!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) return false;
  $parsed = DateTimeImmutable::createFromFormat('!Y-m-d',$date);
  return $parsed && $parsed->format('Y-m-d')===$date;
}
function parse_pool_date_input($date){
  if(!is_string($date) || !preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/',$date,$parts)) return false;
  $iso = $parts[3].'-'.$parts[2].'-'.$parts[1];
  return valid_pool_date($iso) ? $iso : false;
}
function pool_solar_times($date){
  $solar = date_sun_info(strtotime($date.' 12:00:00'),LAT,LON);
  return [
    'open'=>date('H:i',$solar['sunrise'] ?: strtotime($date.' 06:00')),
    'close'=>date('H:i',$solar['sunset'] ?: strtotime($date.' 20:30')),
  ];
}
function short_name($id){ return explode(' (',FACILITIES[$id]['n'])[0]; }
//* info Schoonmaakhok: items die nog buiten het hok zijn (een 'terug' haalt de oudste 'uit' met hetzelfde middel weg, liefst van dezelfde persoon)
function hok_open(){
  global $S; $open=[];
  foreach($S['hok'] as $x){
    if($x['a']=='uit'){ $open[]=$x; continue; }
    foreach([true,false] as $strict) foreach($open as $i=>$o)
      if(strtolower($o['m'])==strtolower($x['m']) && (!$strict || $o['w']==$x['w'])){ unset($open[$i]); continue 3; }
  }
  return $open;
}
function unit($k){ return (preg_match('/^([dwm])(\d+)$/',$k,$x) && $x[2]<UNITS[$x[1]]['n']) ? [$x[1],(int)$x[2]] : null; }
function valid_key($k){ return unit($k) || (isset(FACILITIES[$k]) && !isset(FACILITIES[$k]['u'])); }
function label($k){ $u=unit($k); return $u ? UNITS[$u[0]]['name'].' '.($u[1]+1) : (isset(FACILITIES[$k]) ? short_name($k) : $k); }
function working($g){ global $S; return array_sum($S['u'][$g]); }
function capacity($id){ $f=FACILITIES[$id]; return isset($f['u']) ? working($f['u']) : ($f['cap'] ?? 0); }
function facility_occupants($id){
  global $S;
  return array_values(array_unique(array_merge($S['in'][$id] ?? [],array_keys($S['web_in'][$id] ?? [])),SORT_STRING));
}
function occupant_since($id,$uid){
  global $S;
  $startedAt=$S['web_in'][$id][$uid] ?? ($S['lastscan'][$id][$uid] ?? null);
  return is_numeric($startedAt) ? (int)$startedAt : null;
}
function occupant_label($uid){
  foreach(passes_all() as $nr=>$pass)
    if(strtoupper((string)($pass['uid'] ?? ''))===strtoupper((string)$uid))
      return 'Pas '.(string)$nr.(!empty($pass['note']) ? ' ('.(string)$pass['note'].')' : '');
  return 'Onbekende pas …'.substr((string)$uid,-4);
}
function is_closed($id){ global $S; return !empty(FACILITIES[$id]['man']) && empty($S['open'][$id]); }
function pressure_spike($id){
  global $S;
  if(!in_array($id,['douche','wc'],true)) return false;
  $cap=capacity($id);
  return $cap>0 && count(facility_occupants($id))/$cap>=0.8;
}
function facility_checkin_error($id){
  global $poolOpen,$S;
  $f=FACILITIES[$id]; $cap=capacity($id);
  if(!empty($S['def'][$id]) || (isset($f['u']) && !$cap)) return ['Defect',409];
  if(is_closed($id)) return ['Gesloten',409];
  if($id=='zwem' && !$poolOpen) return ['Zwembad gesloten',409];
  if($cap && count(facility_occupants($id))>=$cap) return ['Faciliteit vol',409];
  return null;
}
function weekly_usage_last_30_days(){
  $path=__DIR__.'/data/analytics-sample.json';
  $json=file_get_contents($path);
  if($json===false) throw new RuntimeException('Analytics sample data could not be read: '.$path);
  $sample=json_decode($json,true,512,JSON_THROW_ON_ERROR);
  if(!is_array($sample)) throw new UnexpectedValueException('Analytics sample data must contain a JSON object.');
  $weekly=$sample['facility_usage_last_30_days'] ?? null;
  $days=['Maandag','Dinsdag','Woensdag','Donderdag','Vrijdag','Zaterdag','Zondag'];
  if(!is_array($weekly) || !is_array($weekly['weekday_factors'] ?? null) ||
     array_keys($weekly['weekday_factors'])!==$days ||
     !is_array($weekly['daily_variations'] ?? null) || count($weekly['daily_variations'])!==30 ||
     !is_array($weekly['facilities'] ?? null)){
    throw new UnexpectedValueException('Facility sample data must define weekday factors, 30 daily variations, and facility profiles.');
  }
  foreach($weekly['weekday_factors'] as $factor){
    if(!is_numeric($factor) || $factor<0 || $factor>2){
      throw new UnexpectedValueException('Weekday sample factors must be numbers between 0 and 2.');
    }
  }
  foreach($weekly['daily_variations'] as $factor){
    if(!is_numeric($factor) || $factor<0 || $factor>2){
      throw new UnexpectedValueException('Daily sample variations must be numbers between 0 and 2.');
    }
  }
  $dailyMultipliers=array_fill_keys($days,[]);
  $today=new DateTimeImmutable('today');
  for($daysAgo=0;$daysAgo<30;$daysAgo++){
    $date=$today->modify('-'.$daysAgo.' days');
    $day=$days[(int)$date->format('N')-1];
    $dailyMultipliers[$day][]=$weekly['weekday_factors'][$day]*$weekly['daily_variations'][$daysAgo];
  }
  $period=$today->modify('-29 days')->format('d-m-Y').' t/m '.$today->format('d-m-Y');
  $usage=[];
  foreach(array_merge(array_keys(FACILITIES),['wasruimte']) as $facilityId){
    $profile=$weekly['facilities'][$facilityId] ?? null;
    if(!is_array($profile) || !isset($profile['scale_max'],$profile['hourly_average']) ||
       !is_numeric($profile['scale_max']) || $profile['scale_max']<=0 ||
       !is_array($profile['hourly_average']) || count($profile['hourly_average'])!==24){
      throw new UnexpectedValueException('30-day sample data is missing a valid 24-hour profile for '.$facilityId.'.');
    }
    foreach($profile['hourly_average'] as $value){
      if(!is_numeric($value) || $value<0 || $value>$profile['scale_max']){
        throw new UnexpectedValueException('Hourly averages must be non-negative and fit the chart scale for '.$facilityId.'.');
      }
    }
    $profile['days']=[];
    $profile['sample_counts']=[];
    foreach($dailyMultipliers as $day=>$factors){
      $averageFactor=array_sum($factors)/count($factors);
           $max=$profile['scale_max'];
      $profile['days'][$day]=array_map(function($value,$hour) use($averageFactor,$day,$facilityId,$max){
        $noise=0.65+(abs(crc32($facilityId.$day.$hour))%71)/100; 
        return min($max,round($value*$averageFactor*$noise,1));
      },$profile['hourly_average'],array_keys($profile['hourly_average']));
      $profile['sample_counts'][$day]=count($factors);
    }
    $profile['period']=$period;
    $usage[$facilityId]=$profile;
  }
  return $usage;
}

//* info: [tekst, kleurklasse, subtekst]
function status($id){
  global $S,$poolOpen,$sunriseTime,$poolScheduleChanged; $f=FACILITIES[$id]; $o=count(facility_occupants($id)); $c=capacity($id);
  if(!empty($S['def'][$id]))        return ['Defect','bad','Het personeel is op de hoogte gesteld'];
  if(isset($f['u']) && !$c)         return ['Defect','bad','Alles defect – het personeel is op de hoogte gesteld'];
  if(!empty($f['sun']) && !$poolOpen) return ['Gesloten','off',$poolScheduleChanged ? 'Buiten aangepaste zwemtijden – zwembad leeg' : (time() < $sunriseTime ? 'Zon nog niet op – zwembad leeg' : 'Zon onder – zwembad leeg')];
  if(is_closed($id))                return ['Gesloten','off',''];
  if($c && $o>=$c)                  return ['Vol','warn',"$o van $c bezet"];
  if($c)                            return ['Beschikbaar','ok',"$o van $c bezet"];
  return ['Open','ok',"$o aanwezig".(!empty($f['sun']) ? ' (geen limiet)' : '')];
}
function wash_minutes_left($k){
  global $S;
  $w = $S['wash'][$k] ?? null;
  if(!$w) return null;
  return max(0, (int)ceil(($w['since'] + WASH_MIN_MINUTES*60 - time())/60));
}

function wash_status($k){
  global $S; $u = unit($k);
  if(!$u || $u[0] != 'm') return ['Onbekend','off',''];
  if(empty($S['u']['m'][$u[1]])) return ['Defect','bad','Het personeel is op de hoogte gesteld'];
  $left = wash_minutes_left($k);
  if($left === null) return ['Beschikbaar','ok',''];
  if($left > 0) return ['Bezet','warn',"Nog minimaal $left min bezet"];
  return ['Bezet','warn','De wasbeurt kan klaar zijn'];
} 

//* info: views includen 
function units($g,$mode){ global $S; include __DIR__.'/views/units.php'; }
function unit_card($title,$g,$mode,$usageData=null,$usageName=''){ global $S; include __DIR__.'/views/unit_card.php'; }

//* info: acties
//* info:  $who: 'admin' (Bert) | 'staff' (personeel) | 'scanner' | 'guest'. Geeft null bij succes, anders [melding, httpcode]
//* info:  $ACTOR (global, gezet in index.php): 'pas 1001' voor een ingelogde gast, anders leeg
function act($a,$b,$who){
  global $S,$poolOpen,$ACTOR,$GUEST_PASS_ID;
  $ACTOR = $ACTOR ?? '';
  $admin = $who=='admin'; $staff = $admin || $who=='staff'; $scanner = $admin || $who=='scanner'; $no = ['Geen toegang',401];

  if($a=='pressure_dismiss'){
    if(!$staff) return $no;
    $f=$b['f']??'';
    if(!in_array($f,['douche','wc'],true)) return ['Ongeldig',400];
    if(!pressure_spike($f)) return ['Er is geen actieve druktepiek om te negeren',409];
    $S['usage_alerts'][$f]=1;
    return null;
  }

  if($a=='facility_checkin' || $a=='facility_checkout'){
    if($who!='guest') return $no;
    $f=$b['f']??'';
    if(!isset(FACILITIES[$f])) return ['Ongeldig',400];
    $pass=pass_get((string)($GUEST_PASS_ID ?? ''));
    if(!$pass || empty($pass['active'])) return $no;
    $uid=strtoupper((string)$pass['uid']);
    $occupants=facility_occupants($f);
    if($a=='facility_checkin'){
      if(in_array($uid,$occupants,true)) return ['U bent al ingecheckt bij deze faciliteit',409];
      if($err=facility_checkin_error($f)) return $err;
      $S['web_in'][$f][$uid]=time();
      $S['vis'][$f]=($S['vis'][$f]??0)+1;
      if(in_array($f,['douche','wc'],true) && !pressure_spike($f)) unset($S['usage_alerts'][$f]);
      return null;
    }
    if(!in_array($uid,$occupants,true)) return ['U bent niet ingecheckt bij deze faciliteit',409];
    unset($S['web_in'][$f][$uid]);
    $S['in'][$f]=array_values(array_diff($S['in'][$f]??[],[$uid]));
    if(in_array($f,['douche','wc'],true) && !pressure_spike($f)) unset($S['usage_alerts'][$f]);
    return null;
  }

  if($a=='occupancy_clear'){
    if(!$admin) return $no;
    $f=$b['f']??''; $uid=strtoupper((string)($b['uid']??''));
    if(!isset(FACILITIES[$f]) || !preg_match('/^[A-F0-9]{8,20}$/',$uid)) return ['Ongeldig',400];
    if(!in_array($uid,facility_occupants($f),true)) return ['Bezetting niet gevonden',404];
    $S['in'][$f]=array_values(array_diff($S['in'][$f]??[],[$uid]));
    unset($S['web_in'][$f][$uid]);
    $S['occupancy_log'][]=['f'=>$f,'uid'=>$uid,'label'=>occupant_label($uid),'at'=>date('Y-m-d H:i:s'),'by'=>$ACTOR?:'beheer'];
    $S['occupancy_log']=array_slice($S['occupancy_log'],-100);
    if(in_array($f,['douche','wc'],true) && !pressure_spike($f)) unset($S['usage_alerts'][$f]);
    return null;
  }

  if($a=='pool_schedule' || $a=='pool_schedule_clear'){
    if(!$admin) return $no;
    $date = $b['date'] ?? '';
    if(!valid_pool_date($date) || $date<date('Y-m-d')) return ['Kies vandaag of een toekomstige datum',400];
    if($a=='pool_schedule_clear'){
      unset($S['pool_schedule'][$date]);
      return null;
    }
    $open = $b['open'] ?? ''; $close = $b['close'] ?? '';
    if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$open) ||
       !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$close) ||
       $open >= $close) return ['Vul geldige tijden in; de openingstijd moet voor de sluitingstijd liggen',400];
    $S['pool_schedule'][$date] = ['open'=>$open,'close'=>$close];
    return null;
  }

  if ($a == 'scan') {
      if (!$scanner) return $no;

      $f = $b['f'] ?? '';
      $card = strtoupper(preg_replace(
          '/[^A-Fa-f0-9]/',
          '',
          (string)($b['card'] ?? '')
      ));

      if (!isset(FACILITIES[$f]) ||
          !preg_match('/^[A-F0-9]{8,20}$/', $card)) {
          return ['Ongeldige scan', 400];
      }

      // Pasjes komen uit data/passes.json (zie auth_store.php).
      // Onbekende of uitgeschakelde pasjes komen er niet in.
      $in = $S['in'][$f] ?? [];

      // Wie al binnen is mag altijd uitchecken, ook als de pas inmiddels is uitgeschakeld.
      if (pass_by_uid($card) === null && !in_array($card, $in, true) && !isset($S['web_in'][$f][$card])) {
          return ['Onbekende kaart', 403];
      }

      // Voorkom direct dubbel scannen.
      $now = microtime(true);
      $last = $S['lastscan'][$f][$card] ?? 0;

      if ($now - $last < 3) {
          $S['scanresult'] = [
              'action' => 'ignored',
              'occupancy' => count(facility_occupants($f))
          ];
          return null;
      }

      // Is de gast al binnen?
      if (in_array($card, facility_occupants($f), true)) {
          $in = array_values(array_diff($in, [$card]));
          unset($S['web_in'][$f][$card]);
          $action = 'out';
      } else {
          if($err=facility_checkin_error($f)) return $err;

          $in[] = $card;
          $action = 'in';

          $S['vis'][$f] = ($S['vis'][$f] ?? 0) + 1;
      }

      $S['in'][$f] = $in;
      if(in_array($f,['douche','wc'],true) && !pressure_spike($f)) unset($S['usage_alerts'][$f]);
      $S['lastscan'][$f][$card] = $now;

      $S['scanresult'] = [
          'action' => $action,
          'occupancy' => count(facility_occupants($f))
      ];

      return null;
  }


  if($a=='report' || $a=='defect'){
    $k=$b['key']??''; if(!valid_key($k)) return ['Ongeldig',400];
    $reportType=$a=='report' ? ($b['kind']??'defect') : 'defect';
    if(!in_array($reportType,['defect','maintenance'],true)) return ['Ongeldig',400];
    if($a=='report'){ // gasten: maximaal 5 meldingen per uur per IP
      $ip=md5($_SERVER['REMOTE_ADDR']??'');
      $S['rl'][$ip]=array_values(array_filter($S['rl'][$ip]??[],fn($t)=>$t>time()-3600));
      if(count($S['rl'][$ip])>=5) return ['Te veel meldingen, probeer het later opnieuw',429];
      $S['rl'][$ip][]=time(); $on=true;
    } else { if(!$staff) return $no; $on=!empty($b['on']); }

    if($reportType=='defect'){
      if($u=unit($k)){
        $S['u'][$u[0]][$u[1]]=$on?0:1;
        $facilityId=$u[0]=='d' ? 'douche' : ($u[0]=='w' ? 'wc' : '');
        if($facilityId && !pressure_spike($facilityId)) unset($S['usage_alerts'][$facilityId]);
      } else $S['def'][$k]=$on;
    }
    if($on){
      $dup=false;
      foreach($S['meld'] as $m){
        if($m['k']==$k && ($m['type']??'defect')==$reportType && !$m['done']) $dup=true;
      }
      if(!$dup){
        $by=$a=='report'?'gast':'beheer';
        $S['meld_id']=($S['meld_id']??0)+1;
        $S['meld'][]=['id'=>$S['meld_id'],'k'=>$k,'w'=>label($k),'t'=>date('H:i'),'by'=>$by,'type'=>$reportType,'done'=>0];
        $subject=($reportType=='maintenance'?'Onderhoudsverzoek: ':'Defect: ').label($k);
        $message=$reportType=='maintenance'
          ? 'Onderhoud aangevraagd voor '.label($k)." door $by om ".date('H:i')." (".date('d-m-Y').")."
          : label($k)." is defect gemeld door $by om ".date('H:i')." (".date('d-m-Y').").\nGasten zien nu dat het niet werkt.";
        @mail(BERT_MAIL,$subject,$message,"From: ".FROM_MAIL);
      }
    } elseif($reportType=='defect'){
      foreach($S['meld'] as &$m)
        if($m['k']==$k && ($m['type']??'defect')=='defect') $m['done']=1;
    }
    unset($m);
    $S['meld']=array_slice($S['meld'],-50); return null;
  }

  if(!$staff) return $no;
  $f=$b['f']??'';
  switch($a){
    case 'open':    if(!$admin) return $no; if(!isset(FACILITIES[$f])) return ['Ongeldig',400]; $S['open'][$f]=!empty($b['on']); break;
    case 'cleaned': if(!isset(FACILITIES[$f])) return ['Ongeldig',400]; $S['vis'][$f]=0; $S['clean'][$f]=date('H:i'); break;
    case 'maintenance_done':
      $id=filter_var($b['id']??null,FILTER_VALIDATE_INT);
      if($id===false || $id<1) return ['Ongeldig onderhoudsverzoek',400];
      $found=false;
      foreach($S['meld'] as &$m){
        if(($m['id']??null)===$id && ($m['type']??'defect')=='maintenance' && empty($m['done'])){
          $m['done']=1;
          $found=true;
          break;
        }
      }
      unset($m);
      if(!$found) return ['Onderhoudsverzoek niet gevonden',404];
      break;
    case 'hok':
      $w=trim($b['w']??''); $m=trim($b['m']??''); if($w===''||$m==='') return ['Vul wie en welk middel in',400];
      $S['hok'][]=['w'=>substr($w,0,40),'m'=>substr($m,0,40),'a'=>($b['a']??'')=='uit'?'uit':'terug','t'=>date('H:i')];
      $S['hok']=array_slice($S['hok'],-100); break;
    default: return ['Ongeldig',400];
  }
  return null;
}