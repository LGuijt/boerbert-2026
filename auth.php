<?php
//* info: INLOGGEN: sessies, rollen, wachtwoorden. Opslag zit in auth_store.php.
//* info: Rollen: 'guest' (gast met pas) < 'staff' (personeel) < 'admin' (Bert, de eigenaar)
require_once __DIR__.'/auth_store.php';

function auth_start(){
  if(session_status() === PHP_SESSION_ACTIVE) return;
  session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
  session_start();
}

//* info: wie is er ingelogd? null of ['role','id','name','must_change']
//* info: wordt bij elk verzoek opnieuw gecontroleerd, dus verwijderde accounts/pasjes zijn direct buiten
function auth_user(){
  $a = $_SESSION['auth'] ?? null; if(!$a) return null;
  if($a['role'] == 'guest'){
    $p = pass_get($a['id']);
    if(!$p || empty($p['active']) || ($a['ver'] ?? 0) !== ($p['ver'] ?? 0)){ unset($_SESSION['auth']); return null; } //* info: nieuwe pincode = oude sessie weg
    return $a;
  }
  $u = user_get($a['id']);
  if(!$u){ unset($_SESSION['auth']); return null; }
  $a['role'] = $u['role']; $a['name'] = $u['name']; $a['must_change'] = !empty($u['must_change']);
  $_SESSION['auth'] = $a;
  return $a;
}

function role_rank($r){ return ['guest'=>1,'staff'=>2,'admin'=>3][$r] ?? 0; }
function has_role($min){ $u = auth_user(); return $u && role_rank($u['role']) >= role_rank($min); }
//* info: zet bovenaan een pagina/actie die beveiligd moet zijn, bijv. require_role('staff');
function require_role($min){ if(!has_role($min)){ header('Location: index.php'); exit; } }

function auth_logout(){ unset($_SESSION['auth']); session_regenerate_id(true); }

//* info: inloggen (geven null bij succes, anders de foutmelding) 
function login_ip_key(){ return 'ip:'.md5($_SERVER['REMOTE_ADDR'] ?? ''); }
function login_blocked($ident){
  return attempts_count('id:'.$ident) >= LOGIN_MAX || attempts_count(login_ip_key()) >= LOGIN_MAX*6;
}
function login_fail($ident){ attempts_add('id:'.$ident); attempts_add(login_ip_key()); }
function login_ok($ident,$role,$id,$name,$mustChange,$ver=0){
  session_regenerate_id(true);
  $_SESSION['auth'] = ['role'=>$role,'id'=>$id,'name'=>$name,'must_change'=>$mustChange,'ver'=>$ver];
  attempts_clear('id:'.$ident);
}

function login_staff($username,$pw){
  $username = strtolower(trim((string)$username));
  if($username === '' || $pw === '') return 'Vul gebruikersnaam en wachtwoord in';
  if(login_blocked($username)) return 'Te veel pogingen. Probeer het over 15 minuten opnieuw.';
  $u = user_get($username);
  if(!$u || !password_verify((string)$pw,$u['hash'])){ login_fail($username); return 'Onjuiste gebruikersnaam of wachtwoord'; }
  login_ok($username,$u['role'],$username,$u['name'],!empty($u['must_change']));
  return null;
}

function login_guest($nr,$pin){
  $nr = preg_replace('/\D/','',(string)$nr);
  if($nr === '' || $pin === '') return 'Vul pasnummer en pincode in';
  if(!preg_match('/^\d{'.PIN_LENGTH.'}$/',(string)$pin)) return 'De pincode bestaat uit '.PIN_LENGTH.' cijfers';
  if(login_blocked('pas'.$nr)) return 'Te veel pogingen. Probeer het over 15 minuten opnieuw.';
  $p = pass_get($nr);
  if(!$p || empty($p['active']) || !password_verify((string)$pin,$p['pin_hash'])){ login_fail('pas'.$nr); return 'Onjuist pasnummer of pincode'; }
  login_ok('pas'.$nr,'guest',$nr,'Pas '.$nr,false,$p['ver'] ?? 0);
  return null;
}

//* info: wachtwoord wijzigen (na eerste login met tijdelijk wachtwoord) 
function change_password($username,$new,$new2){
  $u = user_get($username); if(!$u) return 'Account niet gevonden';
  if(strlen($new) < 8)   return 'Kies een wachtwoord van minstens 8 tekens';
  if($new !== $new2)     return 'De twee wachtwoorden zijn niet gelijk';
  if(password_verify($new,$u['hash'])) return 'Kies een ander wachtwoord dan het tijdelijke';
  $all = users_all();
  $all[$username]['hash'] = password_hash($new,PASSWORD_DEFAULT);
  $all[$username]['must_change'] = false;
  users_save($all);
  session_regenerate_id(true);
  return null;
}

//* info: accountbeheer (alleen aanroepen voor 'admin', index.php controleert dat)
function user_add($username,$name,$temp){
  $username = strtolower(trim((string)$username)); $name = trim((string)$name);
  if(!preg_match('/^[a-z0-9._-]{3,30}$/',$username)) return 'Gebruikersnaam: 3-30 tekens (letters, cijfers, . _ -)';
  if($name === '' || strlen($name) > 40)             return 'Vul een naam in (max 40 tekens)';
  if(strlen($temp) < 8)                              return 'Tijdelijk wachtwoord: minstens 8 tekens';
  $all = users_all();
  if(isset($all[$username]))                         return 'Deze gebruikersnaam bestaat al';
  $all[$username] = ['name'=>$name,'role'=>'staff','hash'=>password_hash($temp,PASSWORD_DEFAULT),'must_change'=>true];
  users_save($all);
  return null;
}
function user_reset($username,$temp){
  $username = strtolower((string)$username); $all = users_all();
  if(!isset($all[$username]) || $all[$username]['role'] != 'staff') return 'Account niet gevonden';
  if(strlen($temp) < 8) return 'Tijdelijk wachtwoord: minstens 8 tekens';
  $all[$username]['hash'] = password_hash($temp,PASSWORD_DEFAULT);
  $all[$username]['must_change'] = true;
  users_save($all);
  return null;
}
function user_delete($username){
  $username = strtolower((string)$username); $all = users_all();
  if(!isset($all[$username]) || $all[$username]['role'] != 'staff') return 'Account niet gevonden (de eigenaar kan niet verwijderd worden)';
  unset($all[$username]);
  users_save($all);
  return null;
}

//* info: pasbeheer (personeel + Bert, index.php controleert de rol) 
//* info: pincodes staan alleen gehasht opgeslagen: de nieuwe pincode wordt maar één keer getoond
function pin_generate(){ return str_pad((string)random_int(0,10**PIN_LENGTH-1),PIN_LENGTH,'0',STR_PAD_LEFT); }

//* info: geeft [pincode, fout]. Verhoogt 'ver' zodat de vorige gast meteen uitgelogd is.
function pass_new_pin($nr){
  $all = passes_all(); $nr = (string)$nr;
  if(!isset($all[$nr])) return [null,'Pas niet gevonden'];
  $pin = pin_generate();
  $all[$nr]['pin_hash'] = password_hash($pin,PASSWORD_DEFAULT);
  $all[$nr]['ver'] = ($all[$nr]['ver'] ?? 0) + 1;
  passes_save($all);
  attempts_clear('pas'.$nr); //* info: een eventuele blokkade van de vorige gast vervalt
  return [$pin,null];
}

//* info: geeft [pasnummer, pincode, fout]
function pass_add($uid,$note){
  $uid = strtoupper(preg_replace('/[^A-Fa-f0-9]/','',(string)$uid));
  if(!preg_match('/^[A-F0-9]{8,20}$/',$uid)) return [null,null,'Ongeldige uid (8-20 tekens, alleen 0-9 en A-F)'];
  $all = passes_all();
  foreach($all as $p) if(strtoupper((string)$p['uid']) === $uid) return [null,null,'Deze uid bestaat al'];
  $nr = (string)(max(array_merge([1000], array_map('intval',array_keys($all)))) + 1); //* info: volgende vrije pasnummer (vanaf 1001)
  $pin = pin_generate();
  $all[$nr] = ['uid'=>$uid,'pin_hash'=>password_hash($pin,PASSWORD_DEFAULT),'name'=>'','note'=>substr(trim((string)$note),0,60),'active'=>true,'ver'=>1];
  passes_save($all);
  return [$nr,$pin,null];
}

function pass_set_active($nr,$on){
  $all = passes_all(); $nr = (string)$nr;
  if(!isset($all[$nr])) return 'Pas niet gevonden';
  $all[$nr]['active'] = (bool)$on;
  passes_save($all);
  return null;
}

function pass_set_note($nr,$note){
  $all = passes_all(); $nr = (string)$nr;
  if(!isset($all[$nr])) return 'Pas niet gevonden';
  $all[$nr]['note'] = substr(trim((string)$note),0,60);
  passes_save($all);
  return null;
}