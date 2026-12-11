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

  [$a, $p1, $p2] = array_pad(explode(':', $x), 3, '');
  if (in_array($a, ['facility_checkin', 'facility_checkout'], true)
    && !hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
    $_SESSION['flash'] = 'De sessie is verlopen. Probeer het opnieuw.';
    go();
  }

  $b = match ($a) { // alleen gastacties
    'report' => ['key' => $p1, 'kind' => $p2 ?: 'defect'],
    'facility_checkin', 'facility_checkout' => ['f' => $p1],
    default => null,
  };
  if ($b !== null) {
    $err = act($a, $b, 'guest');
    if ($err)
      $_SESSION['flash'] = $err[0];
    else {
      save();
      $_SESSION['flash'] = match ($a) {
        'report' => $p2 == 'maintenance' ? 'Uw onderhoudsverzoek is naar het personeel gestuurd.' : 'Bedankt! Het personeel is gewaarschuwd.',
        'facility_checkin' => 'U bent ingecheckt. Vergeet niet uit te checken wanneer u klaar bent.',
        'facility_checkout' => 'U bent uitgecheckt. Bedankt!',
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
$open = array_filter($S['meld'], fn($m) => !$m['done']);
$dag = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'][date('w')];

$page = !$user ? 'login' : ($melden !== '' ? 'melden' : 'guest');
include __DIR__ . '/views/layout.php';