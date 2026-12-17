<?php
//* info: CONFIG 
//todo (aanpassen!)
const BERT_MAIL   = 'bert@example.com';     //* info: e-mailadres van Bert
const FROM_MAIL   = 'camping@example.com';  //* info: afzender (liefst een adres op jullie eigen domein)
const SCANNER_KEY = 'verander-mij-ook';     //* info: sleutel voor de pasjeslezers
const LAT = 52.09; const LON = 5.12;        //* info: locatie camping (voor zonsondergang)
const WEB_OCCUPANCY_TIMEOUT = 14400;         //* info: website-check-ins vervallen na vier uur

// ===============================
date_default_timezone_set('Europe/Amsterdam');
require_once __DIR__.'/auth_store.php'; //* info: voor pass_by_uid() in de scan-actie4
require_once __DIR__.'/db.php';

//* info: cap = max tegelijk (0/leeg = geen limiet) | u = groep losse units, cap = aantal werkende units
//* info: man = Bert kan open/dicht zetten | sun = dicht na zonsondergang | always = altijd open
const FACILITIES = [
  'douche'  => ['n'=>'Douches',                 'i'=>'shower',     'u'=>'d'],
  'wc'      => ['n'=>'Toiletten',               'i'=>'toilet',     'u'=>'w'],
  'inv'     => ['n'=>'Invalidetoilet',          'i'=>'wheelchair', 'cap'=>1, 'always'=>1],
  'stal'    => ['n'=>'Melkstal (max 8 tegelijk)','i'=>'cow',       'cap'=>8, 'man'=>1],
  'zwem'    => ['n'=>'Zwembad',           'i'=>'pool',       'sun'=>1],
  'kantine' => ['n'=>'Kantine (oude melkstal)', 'i'=>'beer',       'man'=>1],
];
//* info: Losse units: sleutel = letter + nummer (d0..d11, w0..w13, m0..m5)
const UNITS = ['d'=>['n'=>12,'name'=>'Douche'], 'w'=>['n'=>14,'name'=>'Toilet'], 'm'=>['n'=>6,'name'=>'Wasmachine']];




//* info: opslag: alles in MySQL (db.php). Tijden komen altijd van PHP, nooit van NOW(), dus de server-tijdzone maakt niet uit.
function q($sql,$p=[]){ $st=db()->prepare($sql); $st->execute($p); return $st; }
function now(){ return date('Y-m-d H:i:s'); }

function state_open(){
  global $S,$poolOpen,$sunrise,$sunriseTime,$sunset,$sunsetTime,$poolOpensAt,$poolOpensDay,$poolScheduleChanged;
  $S = events_load();
  // de rest blijft hetzelfde
  q("UPDATE occupancies SET checked_out_at=DATE_ADD(checked_in_at, INTERVAL ? SECOND)
     WHERE source='web' AND checked_out_at IS NULL AND checked_in_at<?",
    [WEB_OCCUPANCY_TIMEOUT,date('Y-m-d H:i:s',time()-WEB_OCCUPANCY_TIMEOUT)]);
  $today = date('Y-m-d');
  $times = pool_schedule_get($today);
  $poolScheduleChanged = $times !== null;
  $times ??= pool_solar_times($today);
  $rise = strtotime($today.' '.$times['open']);
  $sun  = strtotime($today.' '.$times['close']);
  $now  = time();
  $poolOpen = $now >= $rise && $now < $sun;
  $sunriseTime = $rise; $sunsetTime = $sun;
  $sunrise = date('H:i',$rise); $sunset = date('H:i',$sun);
  if(!$poolOpen){
    if($now < $rise){
      $poolOpensAt = $sunrise; $poolOpensDay = 'vandaag';
    } else {
      $tomorrow = date('Y-m-d',strtotime('tomorrow'));
      $poolOpensAt = (pool_schedule_get($tomorrow) ?? pool_solar_times($tomorrow))['open'];
      $poolOpensDay = 'morgen';
    }
    //* info: buiten openingstijden: zwembad leeg
    q("UPDATE occupancies SET checked_out_at=? WHERE facility_id='zwem' AND checked_out_at IS NULL",[now()]);
  }
}

function migrate_legacy_event_ad(&$state){
  if(!is_array($state['events']??null)) $state['events']=[];
  if(!$state['events'] && is_array($state['event_ad']??null) && $state['event_ad']){
    $legacyEvent=$state['event_ad'];
    $legacyEvent['id']='legacy-event';
    $state['events']['legacy-event']=$legacyEvent;
  }
  unset($state['event_ad']);
}

function events_load(){
  $file = __DIR__.'/data/events.json';
  if(!is_file($file)) $file = __DIR__.'/data/state.json'; // oude evenementen overnemen
  $state = is_file($file) ? (json_decode(file_get_contents($file),true) ?: []) : [];
  migrate_legacy_event_ad($state);
  return ['events'=>$state['events']];
}

function events_save(){
  global $S;
  file_put_contents(__DIR__.'/data/events.json', json_encode(['events'=>$S['events'] ?? []]), LOCK_EX);
}

function event_ad_is_published($event){
  return is_array($event) && !empty($event['active']) &&
    is_string($event['title']??null) && trim($event['title'])!=='' &&
    is_string($event['summary']??null) && trim($event['summary'])!=='' &&
    is_string($event['details']??null) && trim($event['details'])!=='' &&
    valid_pool_date($event['date']??'');
}
function events_all(){
  global $S;
  $events=[];
  foreach($S['events']??[] as $id=>$event){
    if(!is_array($event)) continue;
    $event['id']=(string)($event['id']??$id);
    $events[$event['id']]=$event;
  }
  uasort($events,function($a,$b){
    $dateCompare=strcmp((string)($a['date']??''),(string)($b['date']??''));
    if($dateCompare!==0) return $dateCompare;
    $timeCompare=strcmp((string)($a['time']??''),(string)($b['time']??''));
    return $timeCompare!==0 ? $timeCompare : strcmp((string)($a['title']??''),(string)($b['title']??''));
  });
  return $events;
}
function event_get($id){
  if(!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,40}$/',$id)) return null;
  $events=events_all();
  return $events[$id]??null;
}
function events_upcoming(){
  return array_filter(events_all(),fn($event)=>event_ad_is_published($event) && $event['date']>=date('Y-m-d'));
}
function event_labels($event){
  if(!is_array($event) || !is_array($event['labels']??null)) return [];
  return array_values(array_filter($event['labels'],fn($label)=>is_string($label) && trim($label)!==''));
}
function event_label_suggestions(){
  $labels=[];
  foreach(events_all() as $event){
    foreach(event_labels($event) as $label){
      $key=function_exists('mb_strtolower') ? mb_strtolower($label,'UTF-8') : strtolower($label);
      if(!isset($labels[$key])) $labels[$key]=$label;
    }
  }
  return array_values($labels);
}
function event_upsert($input){
  global $S;
  if(!is_array($input)) return [null,'Ongeldige evenementgegevens.'];
  $events=events_all();
  $rawId=$input['event_id']??'';
  if(!is_string($rawId)) return [null,'Ongeldige evenementgegevens.'];
  $id=trim($rawId);
  if($id!=='' && !isset($events[$id])) return [null,'Dit evenement bestaat niet meer. Laad de beheerpagina opnieuw.'];
  foreach(['event_title','event_date','event_time','event_location','event_summary','event_details','event_button','event_labels'] as $field){
    if(isset($input[$field]) && !is_string($input[$field])) return [null,'Ongeldige evenementgegevens.'];
  }
  $fields=[
    'title'=>trim((string)($input['event_title']??'')),
    'date'=>trim((string)($input['event_date']??'')),
    'time'=>trim((string)($input['event_time']??'')),
    'location'=>trim((string)($input['event_location']??'')),
    'summary'=>trim((string)($input['event_summary']??'')),
    'details'=>trim((string)($input['event_details']??'')),
    'button'=>trim((string)($input['event_button']??'')),
  ];
  $labels=[];
  foreach(explode(',',(string)($input['event_labels']??'')) as $label){
    $label=trim($label);
    if($label==='') continue;
    if(preg_match('/^.{1,32}$/us',$label)!==1 || preg_match('/[\x00-\x1F\x7F]/',$label)){
      return [null,'Categorieën mogen maximaal 32 tekens bevatten en geen regeleinden.'];
    }
    $key=function_exists('mb_strtolower') ? mb_strtolower($label,'UTF-8') : strtolower($label);
    if(!isset($labels[$key])) $labels[$key]=$label;
  }
  if(count($labels)>8) return [null,'Voeg maximaal 8 categorieën toe aan een evenement.'];
  $fields['labels']=array_values($labels);
  $limits=['title'=>80,'location'=>120,'summary'=>240,'details'=>5000,'button'=>40];
  if($fields['title']==='' || $fields['summary']==='' || $fields['details']===''){
    return [null,'Vul de titel, korte aankondiging en volledige informatie in.'];
  }
  foreach($limits as $field=>$limit){
    if(strlen($fields[$field])>$limit) return [null,'Een of meer tekstvelden zijn te lang.'];
  }
  if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$fields['date']) ||
     !valid_pool_date($fields['date'])){
    return [null,'Vul een geldige datum voor het evenement in.'];
  }
  if($fields['time']!=='' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$fields['time'])){
    return [null,'Vul een geldige begintijd in.'];
  }
  $fields['button']=$fields['button']!=='' ? $fields['button'] : 'Bekijk alle informatie';
  $fields['active']=!empty($input['event_active']);
  if($id==='') $id=bin2hex(random_bytes(8));
  $fields['id']=$id;
  $fields['updated']=bin2hex(random_bytes(8));
  $S['events'][$id]=$fields;
  return [$id,null];
}
function event_delete($id){
  global $S;
  if(!is_string($id) || !preg_match('/^[a-zA-Z0-9_-]{1,40}$/',$id) || !isset($S['events'][$id])){
    return 'Dit evenement is niet gevonden.';
  }
  unset($S['events'][$id]);
  return null;
}

//* info: helpers 
function h($s){ return htmlspecialchars((string)$s,ENT_QUOTES); }
function icon($name,$cls='icon'){ return '<img src="assets/icons/'.h($name).'.png" alt="" class="'.h($cls).'">'; }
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
function pool_schedule_get($date){
  return q("SELECT TIME_FORMAT(open_time,'%H:%i') AS `open`, TIME_FORMAT(close_time,'%H:%i') AS `close`
            FROM pool_schedules WHERE day=?",[$date])->fetch() ?: null;
}
function short_name($id){ return explode(' (',FACILITIES[$id]['n'])[0]; }
function unit($k){ return (preg_match('/^([dwm])(\d+)$/',$k,$x) && $x[2]<UNITS[$x[1]]['n']) ? [$x[1],(int)$x[2]] : null; }
function valid_key($k){ return unit($k) || (isset(FACILITIES[$k]) && !isset(FACILITIES[$k]['u'])); }
function label($k){ $u=unit($k); return $u ? UNITS[$u[0]]['name'].' '.($u[1]+1) : (isset(FACILITIES[$k]) ? short_name($k) : $k); }

//* info: schoonmaakhok: items die nog buiten het hok zijn (een 'terug' haalt de oudste 'uit' met hetzelfde middel weg, liefst van dezelfde persoon)
function hok_log(){
  return q("SELECT * FROM (SELECT id, person AS w, item AS m, action AS a, DATE_FORMAT(logged_at,'%H:%i') AS t
            FROM closet_log ORDER BY id DESC LIMIT 100) x ORDER BY id")->fetchAll();
}
function hok_open(){
  $open=[];
  foreach(hok_log() as $x){
    if($x['a']=='uit'){ $open[]=$x; continue; }
    foreach([true,false] as $strict) foreach($open as $i=>$o)
      if(strtolower($o['m'])==strtolower($x['m']) && (!$strict || $o['w']==$x['w'])){ unset($open[$i]); continue 3; }
  }
  return $open;
}

//* info: units, defecten, openingstijden
function unit_states($g){ return array_map('intval',q('SELECT nr,working FROM units WHERE grp=? ORDER BY nr',[$g])->fetchAll(PDO::FETCH_KEY_PAIR)); }
function working($g){ return (int)q('SELECT SUM(working) FROM units WHERE grp=?',[$g])->fetchColumn(); }
function capacity($id){ $f=FACILITIES[$id]; return isset($f['u']) ? working($f['u']) : ($f['cap'] ?? 0); }
function is_defect($id){ return (bool)q('SELECT is_defect FROM facilities WHERE id=?',[$id])->fetchColumn(); }
function is_closed($id){ return !empty(FACILITIES[$id]['man']) && !q('SELECT is_open FROM facilities WHERE id=?',[$id])->fetchColumn(); }

//* info: bezetting
function occupant_rows($id){
  return q('SELECT uid,source,checked_in_at FROM occupancies WHERE facility_id=? AND checked_out_at IS NULL ORDER BY checked_in_at',[$id])->fetchAll();
}
function facility_occupants($id){ return array_column(occupant_rows($id),'uid'); }
function occupant_label($uid){
  foreach(passes_all() as $nr=>$pass)
    if(strtoupper((string)($pass['uid'] ?? ''))===strtoupper((string)$uid))
      return 'Pas '.(string)$nr.(!empty($pass['note']) ? ' ('.(string)$pass['note'].')' : '');
  return 'Onbekende pas …'.substr((string)$uid,-4);
}
function facility_checkin_error($id){
  global $poolOpen;
  $f=FACILITIES[$id]; $cap=capacity($id);
  if(is_defect($id) || (isset($f['u']) && !$cap)) return ['Defect',409];
  if(is_closed($id)) return ['Gesloten',409];
  if($id=='zwem' && !$poolOpen) return ['Zwembad gesloten',409];
  if($cap && count(facility_occupants($id))>=$cap) return ['Faciliteit vol',409];
  return null;
}
//* info: één plek voor in- en uitchecken (web en scanner). Alleen aanroepen binnen act() (= binnen een transactie)
function check_in($f,$uid,$source){
  q('SELECT id FROM facilities WHERE id=? FOR UPDATE',[$f]); //* info: vergrendelt de faciliteit, zodat twee gasten niet tegelijk de laatste plek pakken
  if($err=facility_checkin_error($f)) return $err;
  q('INSERT INTO occupancies (facility_id,uid,source,checked_in_at) VALUES (?,?,?,?)',[$f,$uid,$source,now()]);
  pressure_refresh($f);
  return null;
}
function check_out($f,$uid){
  q('UPDATE occupancies SET checked_out_at=? WHERE facility_id=? AND uid=? AND checked_out_at IS NULL',[now(),$f,$uid]);
  pressure_refresh($f);
}

//* info: druktepiek
function pressure_spike($id){
  if(!in_array($id,['douche','wc'],true)) return false;
  $cap=capacity($id);
  return $cap>0 && count(facility_occupants($id))/$cap>=0.8;
}
function pressure_dismissed($id){ return (bool)q('SELECT 1 FROM pressure_dismissals WHERE facility_id=?',[$id])->fetchColumn(); }
//* info: zakt de bezetting onder 80%, dan mag de melding weer verschijnen
function pressure_refresh($id){
  if(in_array($id,['douche','wc'],true) && !pressure_spike($id)) q('DELETE FROM pressure_dismissals WHERE facility_id=?',[$id]);
}

//* info: schoonmaak, meldingen, log
function visits_since_clean($id){
  return (int)q('SELECT COUNT(*) FROM occupancies o JOIN facilities f ON f.id=o.facility_id
                 WHERE o.facility_id=? AND (f.last_cleaned_at IS NULL OR o.checked_in_at>f.last_cleaned_at)',[$id])->fetchColumn();
}
function last_cleaned($id){ return q('SELECT last_cleaned_at FROM facilities WHERE id=?',[$id])->fetchColumn() ?: null; }
//* info: zelfde sleutels als de oude $S['meld'] (k, w, t, by, type, done), dus meldingen.php hoeft niet te veranderen
function reports_open(){
  return q("SELECT id, item_key AS k, label AS w, DATE_FORMAT(created_at,'%H:%i') AS t, reported_by AS `by`, type, 0 AS done
            FROM reports WHERE done_at IS NULL ORDER BY id")->fetchAll();
}
function occupancy_clears($limit){
  return q('SELECT facility_id AS f, uid, label, cleared_at AS `at`, cleared_by AS `by`
            FROM occupancy_clear_log ORDER BY id DESC LIMIT '.(int)$limit)->fetchAll();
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
      $profile['days'][$day]=array_map(fn($value)=>round($value*$averageFactor,1),$profile['hourly_average']);
      $profile['sample_counts'][$day]=count($factors);
    }
    $profile['period']=$period;
    $usage[$facilityId]=$profile;
  }
  return $usage;
}

//* info: [tekst, kleurklasse, subtekst]
function status($id){
  global $poolOpen,$sunriseTime,$poolScheduleChanged; $f=FACILITIES[$id]; $o=count(facility_occupants($id)); $c=capacity($id);
  if(is_defect($id))                return ['Defect','bad','Het personeel is op de hoogte gesteld'];
  if(isset($f['u']) && !$c)         return ['Defect','bad','Alles defect – het personeel is op de hoogte gesteld'];
  if(!empty($f['sun']) && !$poolOpen) return ['Gesloten','off',$poolScheduleChanged ? 'Buiten aangepaste zwemtijden – zwembad leeg' : (time() < $sunriseTime ? 'Zon nog niet op – zwembad leeg' : 'Zon onder – zwembad leeg')];
  if(is_closed($id))                return ['Gesloten','off',''];
  if($c && $o>=$c)                  return ['Vol','warn',"$o van $c bezet"];
  if($c)                            return ['Beschikbaar','ok',"$o van $c bezet"];
  return ['Open','ok',"$o aanwezig".(!empty($f['sun']) ? ' (geen limiet)' : '')];
}

//* info: views includen
function units($g,$mode){ include __DIR__.'/views/units.php'; }
function unit_card($title,$g,$mode,$usageData=null,$usageName=''){ include __DIR__.'/views/unit_card.php'; }

//* info: acties. Alles binnen één transactie: bij een foutmelding wordt niets opgeslagen.
//* info: $who: 'admin' (Bert) | 'staff' | 'scanner' | 'guest'. Geeft null bij succes, anders [melding, httpcode]
function act($a,$b,$who){
  $pdo=db(); $pdo->beginTransaction();
  try{ $err=act_run($a,$b,$who); }
  catch(Throwable $e){ $pdo->rollBack(); throw $e; }
  $err ? $pdo->rollBack() : $pdo->commit();
  return $err;
}

function act_run($a,$b,$who){
  global $poolOpen,$ACTOR,$GUEST_PASS_ID,$scanResult;
  $ACTOR = $ACTOR ?? '';
  $admin = $who=='admin'; $staff = $admin || $who=='staff'; $scanner = $admin || $who=='scanner'; $no = ['Geen toegang',401];

  if($a=='pressure_dismiss'){
    if(!$staff) return $no;
    $f=$b['f']??'';
    if(!in_array($f,['douche','wc'],true)) return ['Ongeldig',400];
    if(!pressure_spike($f)) return ['Er is geen actieve druktepiek om te negeren',409];
    q('INSERT IGNORE INTO pressure_dismissals (facility_id,dismissed_at) VALUES (?,?)',[$f,now()]);
    return null;
  }

  if($a=='facility_checkin' || $a=='facility_checkout'){
    if($who!='guest') return $no;
    $f=$b['f']??'';
    if(!isset(FACILITIES[$f])) return ['Ongeldig',400];
    $pass=pass_get((string)($GUEST_PASS_ID ?? ''));
    if(!$pass || empty($pass['active'])) return $no;
    $uid=strtoupper((string)$pass['uid']);
    $inside=in_array($uid,facility_occupants($f),true);
    if($a=='facility_checkin'){
      if($inside) return ['U bent al ingecheckt bij deze faciliteit',409];
      return check_in($f,$uid,'web');
    }
    if(!$inside) return ['U bent niet ingecheckt bij deze faciliteit',409];
    check_out($f,$uid);
    return null;
  }

  if($a=='occupancy_clear'){
    if(!$admin) return $no;
    $f=$b['f']??''; $uid=strtoupper((string)($b['uid']??''));
    if(!isset(FACILITIES[$f]) || !preg_match('/^[A-F0-9]{8,20}$/',$uid)) return ['Ongeldig',400];
    if(!in_array($uid,facility_occupants($f),true)) return ['Bezetting niet gevonden',404];
    check_out($f,$uid);
    q('INSERT INTO occupancy_clear_log (facility_id,uid,label,cleared_by,cleared_at) VALUES (?,?,?,?,?)',
      [$f,$uid,occupant_label($uid),$ACTOR ?: 'beheer',now()]);
    return null;
  }

  if($a=='pool_schedule' || $a=='pool_schedule_clear'){
    if(!$admin) return $no;
    $date = $b['date'] ?? '';
    if(!valid_pool_date($date) || $date<date('Y-m-d')) return ['Kies vandaag of een toekomstige datum',400];
    if($a=='pool_schedule_clear'){ q('DELETE FROM pool_schedules WHERE day=?',[$date]); return null; }
    $open = $b['open'] ?? ''; $close = $b['close'] ?? '';
    if(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$open) ||
       !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$close) ||
       $open >= $close) return ['Vul geldige tijden in; de openingstijd moet voor de sluitingstijd liggen',400];
    q('INSERT INTO pool_schedules (day,open_time,close_time) VALUES (?,?,?)
       ON DUPLICATE KEY UPDATE open_time=VALUES(open_time), close_time=VALUES(close_time)',[$date,$open,$close]);
    return null;
  }

  if($a=='scan'){
    if(!$scanner) return $no;
    $f=$b['f'] ?? '';
    $card=strtoupper(preg_replace('/[^A-Fa-f0-9]/','',(string)($b['card'] ?? '')));
    if(!isset(FACILITIES[$f]) || !preg_match('/^[A-F0-9]{8,20}$/',$card)) return ['Ongeldige scan',400];
    $inside=in_array($card,facility_occupants($f),true);
    //* info: wie al binnen is mag altijd uitchecken, ook als de pas inmiddels is uitgeschakeld
    if(!$inside && pass_by_uid($card)===null) return ['Onbekende kaart',403];
    //* info: direct dubbel scannen (binnen 3 seconden) negeren
    $last=q('SELECT checked_in_at,checked_out_at FROM occupancies WHERE facility_id=? AND uid=? ORDER BY id DESC LIMIT 1',[$f,$card])->fetch();
    if($last && time()-strtotime($last['checked_out_at'] ?? $last['checked_in_at'])<3) $action='ignored';
    elseif($inside){ check_out($f,$card); $action='out'; }
    else { if($err=check_in($f,$card,'scan')) return $err; $action='in'; }
    $scanResult=['action'=>$action,'occupancy'=>count(facility_occupants($f))];
    return null;
  }

  if($a=='report' || $a=='defect'){
    $k=$b['key']??''; if(!valid_key($k)) return ['Ongeldig',400];
    $reportType=$a=='report' ? ($b['kind']??'defect') : 'defect';
    if(!in_array($reportType,['defect','maintenance'],true)) return ['Ongeldig',400];
    if($a=='report'){ //* info: gasten: maximaal 5 meldingen per uur per IP
      $ip=md5($_SERVER['REMOTE_ADDR']??'');
      q('DELETE FROM rate_limits WHERE created_at<=?',[time()-3600]);
      if(q('SELECT COUNT(*) FROM rate_limits WHERE ip_hash=?',[$ip])->fetchColumn()>=5) return ['Te veel meldingen, probeer het later opnieuw',429];
      q('INSERT INTO rate_limits (ip_hash,created_at) VALUES (?,?)',[$ip,time()]); $on=true;
    } else { if(!$staff) return $no; $on=!empty($b['on']); }

    if($reportType=='defect'){
      if($u=unit($k)){
        q('UPDATE units SET working=? WHERE grp=? AND nr=?',[$on?0:1,$u[0],$u[1]]);
        pressure_refresh($u[0]=='d' ? 'douche' : ($u[0]=='w' ? 'wc' : ''));
      } else q('UPDATE facilities SET is_defect=? WHERE id=?',[$on?1:0,$k]);
    }
    if($on){
      $dup=q('SELECT 1 FROM reports WHERE item_key=? AND type=? AND done_at IS NULL',[$k,$reportType])->fetchColumn();
      if(!$dup){
        $by=$a=='report'?'gast':'beheer';
        q('INSERT INTO reports (item_key,label,type,reported_by,created_at) VALUES (?,?,?,?,?)',[$k,label($k),$reportType,$by,now()]);
        $subject=($reportType=='maintenance'?'Onderhoudsverzoek: ':'Defect: ').label($k);
        $message=$reportType=='maintenance'
          ? 'Onderhoud aangevraagd voor '.label($k)." door $by om ".date('H:i')." (".date('d-m-Y').")."
          : label($k)." is defect gemeld door $by om ".date('H:i')." (".date('d-m-Y').").\nGasten zien nu dat het niet werkt.";
        @mail(BERT_MAIL,$subject,$message,"From: ".FROM_MAIL);
      }
    } elseif($reportType=='defect'){
      q("UPDATE reports SET done_at=? WHERE item_key=? AND type='defect' AND done_at IS NULL",[now(),$k]);
    }
    return null;
  }

  if(!$staff) return $no;
  $f=$b['f']??'';
  switch($a){
    case 'open':    if(!$admin) return $no; if(!isset(FACILITIES[$f])) return ['Ongeldig',400];
                    q('UPDATE facilities SET is_open=? WHERE id=?',[!empty($b['on'])?1:0,$f]); break;
    case 'cleaned': if(!isset(FACILITIES[$f])) return ['Ongeldig',400];
                    q('UPDATE facilities SET last_cleaned_at=? WHERE id=?',[now(),$f]); break;
    case 'maintenance_done':
      $id=filter_var($b['id']??null,FILTER_VALIDATE_INT);
      if($id===false || $id<1) return ['Ongeldig onderhoudsverzoek',400];
      $st=q("UPDATE reports SET done_at=? WHERE id=? AND type='maintenance' AND done_at IS NULL",[now(),$id]);
      if(!$st->rowCount()) return ['Onderhoudsverzoek niet gevonden',404];
      break;
    case 'hok':
      $w=trim($b['w']??''); $m=trim($b['m']??''); if($w===''||$m==='') return ['Vul wie en welk middel in',400];
      q('INSERT INTO closet_log (person,item,action,logged_at) VALUES (?,?,?,?)',
        [substr($w,0,40),substr($m,0,40),($b['a']??'')=='uit'?'uit':'terug',now()]); break;
    default: return ['Ongeldig',400];
  }
  return null;
}