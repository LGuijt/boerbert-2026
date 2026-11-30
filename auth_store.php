<?php
//* info: OPSLAG voor accounts, pasjes en inlogpogingen.
//* info: Nu JSON-bestanden in data/. Gaan jullie naar MySQL? Vervang dan ALLEEN de functies in dit bestand
//* info: (zelfde namen, zelfde teruggegeven arrays), de rest van de code hoeft niet te veranderen.

//todo (aanpassen!)
const OWNER_START_PW = 'Wijzig-mij-1';   //* info: tijdelijk wachtwoord van Bert, moet bij eerste login veranderd worden
const PIN_LENGTH     = 6;                //* info: aantal cijfers van de pincode van een pas
const LOGIN_MAX      = 5;                //* info: aantal foute pogingen ...
const LOGIN_WINDOW   = 900;              //* info: ... binnen zoveel seconden (15 min) voordat er geblokkeerd wordt

const USERS_FILE    = __DIR__.'/data/users.json';
const PASSES_FILE   = __DIR__.'/data/passes.json';
const ATTEMPTS_FILE = __DIR__.'/data/login_attempts.json';

//* info: basis: JSON lezen/schrijven met bestandsvergrendeling 
//* info: json_load geeft null als het bestand niet bestaat, anders altijd een array
function json_load($file){
  if(!is_file($file)) return null;
  $fh = fopen($file,'r'); if(!$fh) return null;
  flock($fh,LOCK_SH); $raw = stream_get_contents($fh); flock($fh,LOCK_UN); fclose($fh);
  $d = json_decode((string)$raw,true);
  return is_array($d) ? $d : [];
}
function json_store($file,$data){
  $dir = dirname($file);
  if(!is_dir($dir)){ mkdir($dir,0750,true); file_put_contents("$dir/.htaccess","Require all denied\n"); }
  file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE), LOCK_EX);
}

//* info: accounts (personeel + eigenaar) 
//* info: [gebruikersnaam => ['name'=>, 'role'=>'staff'|'admin', 'hash'=>, 'must_change'=>bool]]
function users_all(){
  $u = json_load(USERS_FILE);
  if($u === null){ //* info: eerste keer: alleen de eigenaar aanmaken
    $u = ['bert'=>['name'=>'Bert','role'=>'admin','hash'=>password_hash(OWNER_START_PW,PASSWORD_DEFAULT),'must_change'=>true]];
    json_store(USERS_FILE,$u);
  }
  return $u;
}
function users_save($u){ json_store(USERS_FILE,$u); }
function user_get($username){ $u = users_all(); return $u[strtolower((string)$username)] ?? null; }

//* info: pasjes (gasten) 
//* info: [pasnummer => ['uid'=>RFID-uid, 'pin_hash'=>, 'name'=>'', 'active'=>bool]]
function passes_all(){
  $p = json_load(PASSES_FILE);
  if($p === null){ //todo: testpasjes, later vervangen door echte pasjes/gastenregistratie
    $p = [
      '1001' => ['uid'=>'A20E9451','pin_hash'=>password_hash('123456',PASSWORD_DEFAULT),'name'=>'','active'=>true],
      '1002' => ['uid'=>'92237F51','pin_hash'=>password_hash('567890',PASSWORD_DEFAULT),'name'=>'','active'=>true],
    ];
    json_store(PASSES_FILE,$p);
  }
  return $p;
}
function passes_save($p){ json_store(PASSES_FILE,$p); }
function pass_get($nr){ $p = passes_all(); return $p[(string)$nr] ?? null; }
//* info: de scanner kent alleen de uid: geeft het pasnummer terug (of null als onbekend/uitgeschakeld)
function pass_by_uid($uid){
  foreach(passes_all() as $nr=>$p)
    if(!empty($p['active']) && hash_equals((string)$p['uid'],(string)$uid)) return (string)$nr;
  return null;
}

//* info: inlogpogingen (tegen gokken van wachtwoorden/pincodes)
function attempts_count($key){
  $a = json_load(ATTEMPTS_FILE) ?? []; $n = 0;
  foreach($a[$key] ?? [] as $t) if($t > time()-LOGIN_WINDOW) $n++;
  return $n;
}
function attempts_add($key){
  $a = json_load(ATTEMPTS_FILE) ?? []; $now = time();
  foreach($a as $k=>$list){
    $a[$k] = array_values(array_filter($list, fn($t)=>$t > $now-LOGIN_WINDOW));
    if(!$a[$k]) unset($a[$k]);
  }
  $a[$key][] = $now;
  json_store(ATTEMPTS_FILE,$a);
}
function attempts_clear($key){
  $a = json_load(ATTEMPTS_FILE) ?? [];
  if(isset($a[$key])){ unset($a[$key]); json_store(ATTEMPTS_FILE,$a); }
}