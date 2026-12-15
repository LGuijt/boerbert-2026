<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/auth.php';
auth_start();
$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
state_open();
$user = auth_user();                       //* info: null | ['role','id','name','must_change']
$role = $user['role'] ?? '';               //* info: '' | 'guest' | 'staff' | 'admin'
$ACTOR = $role == 'guest' ? 'pas ' . $user['id'] : ''; //* info: wordt in act() gebruikt (rate limit + wie meldde het)

$GUEST_PASS_ID = $role=='guest' ? (string)$user['id'] : '';
$csrfToken = $_SESSION['csrf_token'];

function go($v = '')
{
  header('Location: index.php' . ($v ? "?v=$v" : ''));
  exit;
}

//* info: formulieren verwerken (Post/Redirect/Get) 
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $x = (string) ($_POST['x'] ?? '');

  //* info: 1. niet ingelogd: alleen inloggen is mogelijk
  if (!$user) {
    $e = null;
    if ($x == 'login_staff')
      $e = login_staff($_POST['u'] ?? '', $_POST['pw'] ?? '');
    elseif ($x == 'login_guest')
      $e = login_guest($_POST['pas'] ?? '', $_POST['pin'] ?? '');
    if ($e)
      $_SESSION['flash'] = $e;
    go();
  }

  //* info: 2. ingelogd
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

  if($x=='event_save'){
    if($role!='admin'){
      $_SESSION['flash']='Geen toegang';
      go();
    }
    [$savedId,$e]=event_upsert($_POST);
    if($e){
      $_SESSION['flash']=$e;
      $_SESSION['event_draft']=[];
      foreach(['event_id','event_title','event_date','event_time','event_location','event_summary','event_details','event_button','event_labels','event_active'] as $field){
        if(isset($_POST[$field])) $_SESSION['event_draft'][$field]=$_POST[$field];
      }
      $_SESSION['event_draft']['event_active']=!empty($_POST['event_active'])?'1':'0';
    } else {
      save();
      unset($_SESSION['event_draft']);
      $_SESSION['flash']='Het evenement is opgeslagen.';
      $_SESSION['event_draft']=[];
    }
    $editId=$savedId??trim((string)($_POST['event_id']??''));
    go('b'.($editId!==''?'&edit_event='.rawurlencode($editId):'').'#event-ad-manager');
  }

  if($x=='event_delete'){
    if($role!='admin'){
      $_SESSION['flash']='Geen toegang';
      go();
    }
    $deleteId=$_POST['event_id']??'';
    $e=event_delete(is_string($deleteId)?$deleteId:'');
    if($e) $_SESSION['flash']=$e;
    else {
      save();
      unset($_SESSION['event_draft']);
      $_SESSION['flash']='Het evenement is verwijderd.';
    }
    go('b#event-ad-manager');
  }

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
    $err = act($a, $b, $role);
    if ($err)
      $_SESSION['flash'] = $err[0];
    else {
      save();
      if($a=='report') $_SESSION['flash']=$p2=='maintenance'
        ? 'Uw onderhoudsverzoek is naar het personeel gestuurd.'
        : 'Bedankt! Het personeel is gewaarschuwd.';
      elseif($a=='maintenance_done') $_SESSION['flash']='Het onderhoudsverzoek is afgehandeld.';
      elseif($a=='pool_schedule') $_SESSION['flash']='De aangepaste zwemtijden zijn opgeslagen.';
      elseif($a=='pool_schedule_clear') $_SESSION['flash']='De aangepaste zwemtijden zijn verwijderd.';
      elseif($a=='facility_checkin') $_SESSION['flash']='U bent ingecheckt. Vergeet niet uit te checken wanneer u klaar bent.';
      elseif($a=='facility_checkout') $_SESSION['flash']='U bent uitgecheckt. Bedankt!';
      elseif($a=='occupancy_clear') $_SESSION['flash']='De bezetting is gewist.';
    }
  }
  $destination = 'b';
  if (in_array($a, ['pool_schedule', 'pool_schedule_clear'], true) && $poolDate) {
    $destination .= '&pool_date=' . rawurlencode($poolDate);
  }
  go($a == 'report' || $role == 'guest' ? '' : $destination);
}

//* info:  pagina
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$newpin = $_SESSION['newpin'] ?? null;
unset($_SESSION['newpin']); //* info: nieuwe pincode wordt maar één keer getoond
$melden = $_GET['melden'] ?? '';
if ($melden !== '' && !valid_key($melden))
  $melden = '';
$view = match ($_GET['v'] ?? '') { 'b' => 'b', 'a' => 'a', 'p' => 'p', default => 'g'};
if ($view == 'b' && !has_role('staff'))
  $view = 'g';   // gasten komen niet op de beheerpagina
if ($view == 'a' && !has_role('admin'))
  $view = 'g';   // alleen Bert beheert accounts
if ($view == 'p' && !has_role('staff'))
  $view = 'g';   // pasbeheer: personeel en Bert
$mustChange = $user && $user['must_change'];
$eventPage = array_key_exists('event',$_GET);
$requestedEventId=$_GET['event']??'';
$eventAd = event_get(is_string($requestedEventId)?$requestedEventId:'');
$eventAdPublished = event_ad_is_published($eventAd) && $eventAd['date']>=date('Y-m-d');
$upcomingEvents = array_values(events_upcoming());
$popupEvent = $upcomingEvents[0]??null;
$showEventPopup = !$eventPage && !$melden && $view=='g' && !$mustChange && $popupEvent!==null;
$poolEditDate = $_GET['pool_date'] ?? date('Y-m-d');
if (!valid_pool_date($poolEditDate) || $poolEditDate < date('Y-m-d'))
  $poolEditDate = date('Y-m-d');
$poolEditTimes = $S['pool_schedule'][$poolEditDate] ?? pool_solar_times($poolEditDate);
$poolEditIsScheduled = isset($S['pool_schedule'][$poolEditDate]);
$open = array_filter($S['meld'], fn($m) => !$m['done']);
$dag = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'][date('w')];
?>

<!doctype html>
<html lang="nl">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <?php if($role=='guest' && !$mustChange && $view=='g' && !$melden && !$eventPage && !isset($_GET['events'])): ?>
<script>
window.setInterval(function(){
  if(!document.querySelector('.facility-usage[open]')) window.location.reload();
},10000);
</script>
<?php endif ?>
<title>Boerencamping – Faciliteiten</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>


<body>
  <?php
  include_once('views/header.php');
  include_once('views/sidebar.php');
  ?>
  <main>
    <?php if ($flash): ?>
      <div class="alert"><?= h($flash) ?></div><?php endif ?>
    <?php
    if (!$eventPage && !$melden && !$mustChange && $view=='g') {
      include __DIR__ . '/views/events.php';
    }
    if ($eventPage && (!$user || !$mustChange)) {
      include __DIR__ . '/views/event.php';
    } elseif (!$user) {
      include __DIR__ . '/views/login.php';
    } elseif ($mustChange) {
      include __DIR__ . '/views/wachtwoord.php';
    } elseif ($melden !== '') {
      include __DIR__ . '/views/melden.php';
    } elseif ($view == 'a') {
      include __DIR__ . '/views/accounts.php';
    } elseif ($view == 'p') {
      include __DIR__ . '/views/passen.php';
    } else {
      include __DIR__ . '/views/' . ($view == 'b' ? ($role == 'admin' ? 'admin' : 'staff') : 'guest') . '.php';
    }
    ?>
  </main>

  <?php if($showEventPopup) include __DIR__ . '/views/event_popup.php'; ?>

  <?php //* info: bevestigingsvenster. Zet data-confirm="vraag" (en optioneel data-confirm-label="Knoptekst") op een knop om er een modal bij te krijgen ?>
  <dialog id="confirm-dialog" aria-labelledby="cd-text">
    <form method="dialog">
      <p id="cd-text"></p>
      <div class="btns">
      <button class="btn secondary" value="cancel">Annuleren</button>
      <button class="btn primary" value="ok" id="cd-ok">Doorgaan</button>
      </div>
    </form>
  </dialog>
  <style>
    #confirm-dialog {
      border: 2px solid #1E6037;
      border-radius: 12px;
      padding: 1.25rem;
      max-width: min(92vw, 26rem);
      background: #fff;
      color: #1F2A22
    }

    #confirm-dialog::backdrop {
      background: rgba(0, 0, 0, .55)
    }

    #confirm-dialog p {
      margin: 0 0 1rem;
      font-size: 1.05rem
    }
  </style>
  <script>
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-confirm]'); if (!b) return;
      if (b.dataset.confirmed) { delete b.dataset.confirmed; return; }   // tweede klik, na bevestigen: formulier laten versturen
      var dlg = document.getElementById('confirm-dialog');
      if (!dlg.showModal) { if (!confirm(b.dataset.confirm)) e.preventDefault(); return; } // oude browser: gewone confirm
      e.preventDefault();
      document.getElementById('cd-text').textContent = b.dataset.confirm;
      document.getElementById('cd-ok').textContent = b.dataset.confirmLabel || 'Doorgaan';
      dlg.returnValue = '';
      dlg.addEventListener('close', function () {
        if (dlg.returnValue === 'ok') { b.dataset.confirmed = '1'; b.click(); }
      }, { once: true });
      dlg.showModal();
    });
  </script>
</body>

</html>