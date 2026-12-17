<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/auth.php';
auth_start();
$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
state_open();

function go()
{
  header('Location: gast');
  exit;
}

$portal = 'gast';
$user = auth_user();
$role = $user['role'] ?? '';
if ($user && $role != 'guest') { // personeel/Bert horen in het beheerportaal
  header('Location: beheer');
  exit;
}
$ACTOR = $user ? 'pas ' . $user['id'] : '';
$GUEST_PASS_ID = $user ? (string) $user['id'] : '';
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $x = (string) ($_POST['x'] ?? '');

  if (!$user) {
    if ($x == 'login_guest' && ($e = login_guest($_POST['pas'] ?? '', $_POST['pin'] ?? '')))
      $_SESSION['flash'] = $e;
    go();
  }

  if ($x == 'logout') {
    auth_logout();
    go();
  }

  if(in_array($x,['facility_checkin','facility_checkout','occupancy_clear','event_save','event_delete'],true)){
    $provided=(string)($_POST['csrf_token']??'');
    if(!hash_equals($_SESSION['csrf_token'],$provided)){
      $_SESSION['flash']='De sessie is verlopen. Probeer het opnieuw.';
      go($role=='guest' ? '' : 'b');
    }
  }

  if($user['must_change']){ // tijdelijk wachtwoord: eerst een eigen wachtwoord kiezen
    if($x=='changepw'){
      $e = change_password($user['id'], $_POST['new'] ?? '', $_POST['new2'] ?? '');
      $_SESSION['flash'] = $e ?: 'Wachtwoord gewijzigd. Welkom!';
    }
    go();
  }

  // if($x=='event_save'){
  //   if($role!='admin'){
  //     $_SESSION['flash']='Geen toegang';
  //     go();
  //   }
  //   [$savedId,$e]=event_upsert($_POST);
  //   if($e){
  //     $_SESSION['flash']=$e;
  //     $_SESSION['event_draft']=[];
  //     foreach(['event_id','event_title','event_date','event_time','event_location','event_summary','event_details','event_button','event_labels','event_active'] as $field){
  //       if(isset($_POST[$field])) $_SESSION['event_draft'][$field]=$_POST[$field];
  //     }
  //     $_SESSION['event_draft']['event_active']=!empty($_POST['event_active'])?'1':'0';
  //   } else {
  //     save();
  //     unset($_SESSION['event_draft']);
  //     $_SESSION['flash']='Het evenement is opgeslagen.';
  //     $_SESSION['event_draft']=[];
  //   }
  //   $editId=$savedId??trim((string)($_POST['event_id']??''));
  //   go('b'.($editId!==''?'&edit_event='.rawurlencode($editId):'').'#event-ad-manager');
  // }

  // if($x=='event_delete'){
  //   if($role!='admin'){
  //     $_SESSION['flash']='Geen toegang';
  //     go();
  //   }
  //   $deleteId=$_POST['event_id']??'';
  //   $e=event_delete(is_string($deleteId)?$deleteId:'');
  //   if($e) $_SESSION['flash']=$e;
  //   else {
  //     save();
  //     unset($_SESSION['event_draft']);
  //     $_SESSION['flash']='Het evenement is verwijderd.';
  //   }
  //   go('b#event-ad-manager');
  // }

  if (in_array($x, ['adduser', 'resetpw', 'deluser'], true)) { // accountbeheer: alleen Bert
    if ($role != 'admin') {
      $_SESSION['flash'] = 'Geen toegang';
      go();
    }
    $e = match ($x) {
      'adduser' => user_add($_POST['u'] ?? '', $_POST['name'] ?? '', $_POST['temp'] ?? ''),
      'resetpw' => user_reset($_POST['u'] ?? '', $_POST['temp'] ?? ''),
      'deluser' => user_delete($_POST['u'] ?? ''),
    };
    $_SESSION['flash'] = $e ?: ['adduser' => 'Account aangemaakt. Geef het tijdelijke wachtwoord door aan de medewerker.', 'resetpw' => 'Tijdelijk wachtwoord ingesteld.', 'deluser' => 'Account verwijderd.'][$x];
    go('a');
  }
  if (in_array($x, ['newpin', 'addpass', 'togglepass', 'passnote'], true)) { // pasbeheer: personeel en Bert
    if (!has_role('staff')) {
      $_SESSION['flash'] = 'Geen toegang';
      go();
    }
    $nr = (string) ($_POST['nr'] ?? '');
    $e = null;
    $ok = '';
    if ($x == 'newpin') {
      [$pin, $e] = pass_new_pin($nr);
      if (!$e)
        $_SESSION['newpin'] = ['nr' => $nr, 'pin' => $pin];
    } elseif ($x == 'addpass') {
      [$nr, $pin, $e] = pass_add($_POST['uid'] ?? '', $_POST['note'] ?? '');
      if (!$e)
        $_SESSION['newpin'] = ['nr' => $nr, 'pin' => $pin];
    } elseif ($x == 'togglepass') {
      $on = ($_POST['on'] ?? '') == '1';
      $e = pass_set_active($nr, $on);
      $ok = $on ? "Pas $nr is ingeschakeld." : "Pas $nr is uitgeschakeld.";
    } else {
      $e = pass_set_note($nr, $_POST['note'] ?? '');
      $ok = "Notitie van pas $nr opgeslagen.";
    }
    if ($e)
      $_SESSION['flash'] = $e;
    elseif ($ok)
      $_SESSION['flash'] = $ok;
    go('p');
  }

  [$a, $p1, $p2] = array_pad(explode(':', $x), 3, '');
  $poolDate = parse_pool_date_input($_POST['pool_date'] ?? '');
  if ($a == 'pool_schedule_load') {
    if (!$poolDate || $poolDate < date('Y-m-d')) {
      $_SESSION['flash'] = 'Vul een datum in als dd/mm/jjjj, vandaag of later';
      go('b');
    }
    go('b&pool_date=' . rawurlencode($poolDate));
  }
  
  if(isset($_POST['card'])) $_SESSION['card']=$_POST['card'];
  $hokKnop = $p2!=='' ? (array) json_decode(base64_decode($p2),true) : null; // [wie, middel] van een Teruggebracht-knop
  $b = match($a){
    'scan'    => ['f'=>$p1,'dir'=>$p2,'card'=>$_POST['card'] ?? ''],
    'defect'  => ['key'=>$p1,'on'=>$p2=='on'],
    'report'  => ['key'=>$p1,'kind'=>$p2 ?: 'defect'],
    'open'    => ['f'=>$p1,'on'=>$p2=='on'],
    'cleaned' => ['f'=>$p1],
    'facility_checkin' => ['f'=>$p1],
    'facility_checkout' => ['f'=>$p1],
    'occupancy_clear' => ['f'=>$p1,'uid'=>$p2],
    'pressure_dismiss' => ['f'=>$p1],
    'maintenance_done' => ['id'=>$p1],
    'pool_schedule' => ['date'=>$poolDate ?: '', 'open'=>$_POST['pool_open'] ?? '', 'close'=>$_POST['pool_close'] ?? ''],
    'pool_schedule_clear' => ['date'=>$poolDate ?: ''],
    // hok:uit / hok:terug lezen de invulvelden; hok:terug:<b64> komt van de knop bij een openstaand item
    'hok' => ['a' => $p1, 'w' => $hokKnop[0] ?? $_POST['hw'] ?? '', 'm' => $hokKnop[1] ?? $_POST['hm'] ?? ''],
    default => null,
  };
  if ($b !== null) {
    $err = act($a, $b, 'guest');
    if ($err)
      $_SESSION['flash'] = $err[0];
    else {
      $_SESSION['flash'] = match ($a) {
        'report' => $p2 == 'maintenance' ? 'Uw onderhoudsverzoek is naar het personeel gestuurd.' : 'Bedankt! Het personeel is gewaarschuwd.',
        'facility_checkin' => 'U bent ingecheckt. Vergeet niet uit te checken wanneer u klaar bent.',
        'facility_checkout' => 'U bent uitgecheckt. Bedankt!',
        default => '',
      };
    }
  }
  go();
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$melden = $_GET['melden'] ?? '';
if ($melden !== '' && !valid_key($melden))
  $melden = '';
$view = 'g';
$mustChange = false;
$open = reports_open();
$dag = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'][date('w')];

$page = !$user ? 'login' : ($melden !== '' ? 'melden' : 'guest');
include __DIR__ . '/views/layout.php';