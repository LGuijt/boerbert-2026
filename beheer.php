<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/auth.php';
auth_start();
$_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
state_open();

function go($v = '')
{
  header('Location: beheer' . ($v ? "?v=$v" : ''));
  exit;
}

$portal = 'beheer';
$user = auth_user();
$role = $user['role'] ?? '';
if ($role == 'guest') {
  header('Location: gast');
  exit;
}
$ACTOR = '';
$GUEST_PASS_ID = '';
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $x = (string) ($_POST['x'] ?? '');

  if (!$user) {
    if ($x == 'login_staff' && ($e = login_staff($_POST['u'] ?? '', $_POST['pw'] ?? '')))
      $_SESSION['flash'] = $e;
    go();
  }

  if ($x == 'logout') {
    auth_logout();
    go();
  }

  if ($user['must_change']) { // tijdelijk wachtwoord: eerst een eigen wachtwoord kiezen
    if ($x == 'changepw')
      $_SESSION['flash'] = change_password($user['id'], $_POST['new'] ?? '', $_POST['new2'] ?? '') ?: 'Wachtwoord gewijzigd. Welkom!';
    go();
  }

  if (in_array($x, ['event_save', 'event_delete'], true)) {
    if ($role != 'admin') {
      $_SESSION['flash'] = 'Geen toegang';
      go();
    }
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
      $_SESSION['flash'] = 'De sessie is verlopen. Probeer het opnieuw.';
      go('b');
    }

    if ($x == 'event_delete') {
      $id = $_POST['event_id'] ?? '';
      $e = event_delete(is_string($id) ? $id : '');
      if (!$e) {
        events_save();
        unset($_SESSION['event_draft']);
      }
      $_SESSION['flash'] = $e ?: 'Het evenement is verwijderd.';
      go('b#event-ad-manager');
    }

    [$savedId, $e] = event_upsert($_POST);
    if ($e) {
      $fields = ['event_id', 'event_title', 'event_date', 'event_time', 'event_location', 'event_summary', 'event_details', 'event_button', 'event_labels'];
      $_SESSION['event_draft'] = array_intersect_key($_POST, array_flip($fields));
      $_SESSION['event_draft']['event_active'] = !empty($_POST['event_active']) ? '1' : '0';
    } else {
      events_save();
      unset($_SESSION['event_draft']);
    }
    $_SESSION['flash'] = $e ?: 'Het evenement is opgeslagen.';
    $editId = (string) ($savedId ?? $_POST['event_id'] ?? '');
    go('b' . ($editId !== '' ? '&edit_event=' . rawurlencode($editId) : '') . '#event-ad-manager');
  }

  if ($x == 'occupancy_clear' || str_starts_with($x, 'occupancy_clear:')) {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
      $_SESSION['flash'] = 'De sessie is verlopen. Probeer het opnieuw.';
      go('b');
    }
  }

  if (in_array($x, ['adduser', 'resetpw', 'deluser'], true)) { // alleen Bert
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

  if (in_array($x, ['newpin', 'addpass', 'togglepass', 'passnote'], true)) { // personeel en Bert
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
    if ($e || $ok)
      $_SESSION['flash'] = $e ?: $ok;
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

  if (isset($_POST['card']))
    $_SESSION['card'] = $_POST['card'];
  $hokKnop = $p2 !== '' ? (array) json_decode(base64_decode($p2), true) : null;
  $b = match ($a) {
    'scan' => ['f' => $p1, 'dir' => $p2, 'card' => $_POST['card'] ?? ''],
    'defect' => ['key' => $p1, 'on' => $p2 == 'on'],
    'report' => ['key' => $p1, 'kind' => $p2 ?: 'defect'],
    'open' => ['f' => $p1, 'on' => $p2 == 'on'],
    'cleaned', 'pressure_dismiss' => ['f' => $p1],
    'occupancy_clear' => ['f' => $p1, 'uid' => $p2],
    'maintenance_done' => ['id' => $p1],
    'pool_schedule' => ['date' => $poolDate ?: '', 'open' => $_POST['pool_open'] ?? '', 'close' => $_POST['pool_close'] ?? ''],
    'pool_schedule_clear' => ['date' => $poolDate ?: ''],
    'hok' => ['a' => $p1, 'w' => $hokKnop[0] ?? $_POST['hw'] ?? '', 'm' => $hokKnop[1] ?? $_POST['hm'] ?? ''],
    default => null,
  };
  if ($b !== null) {
    $err = act($a, $b, $role);
    if ($err)
      $_SESSION['flash'] = $err[0];
    else {
      $msg = match ($a) {
        'report' => $p2 == 'maintenance' ? 'Het onderhoudsverzoek is gemeld.' : 'De melding is opgeslagen.',
        'maintenance_done' => 'Het onderhoudsverzoek is afgehandeld.',
        'pool_schedule' => 'De aangepaste zwemtijden zijn opgeslagen.',
        'pool_schedule_clear' => 'De aangepaste zwemtijden zijn verwijderd.',
        'occupancy_clear' => 'De bezetting is gewist.',
        default => '',
      };
      if ($msg)
        $_SESSION['flash'] = $msg;
    }
  }
  if ($a == 'report')
    go('g');
  go(in_array($a, ['pool_schedule', 'pool_schedule_clear'], true) && $poolDate ? 'b&pool_date=' . rawurlencode($poolDate) : 'b');
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$newpin = $_SESSION['newpin'] ?? null;
unset($_SESSION['newpin']); // nieuwe pincode wordt maar één keer getoond
$melden = $_GET['melden'] ?? '';
if ($melden !== '' && !valid_key($melden))
  $melden = '';
$view = match ($_GET['v'] ?? '') { 'g' => 'g', 'a' => 'a', 'p' => 'p', default => 'b'};
if ($view == 'a' && !has_role('admin'))
  $view = 'b';
$mustChange = $user && $user['must_change'];
$poolEditDate = $_GET['pool_date'] ?? date('Y-m-d');
if (!valid_pool_date($poolEditDate) || $poolEditDate < date('Y-m-d'))
  $poolEditDate = date('Y-m-d');
$poolEditScheduled = pool_schedule_get($poolEditDate);
$poolEditIsScheduled = $poolEditScheduled !== null;
$poolEditTimes = $poolEditScheduled ?? pool_solar_times($poolEditDate);
$open = reports_open();
$dag = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'][date('w')];

$page = match (true) {
  !$user => 'login',
  $mustChange => 'wachtwoord',
  $melden !== '' => 'melden',
  $view == 'a' => 'accounts',
  $view == 'p' => 'passen',
  $view == 'b' => $role == 'admin' ? 'admin' : 'staff',
  default => 'guest',
};
include __DIR__ . '/views/layout.php';