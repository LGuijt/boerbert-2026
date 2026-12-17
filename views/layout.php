<?php
$eventPage = $page != 'wachtwoord' && array_key_exists('event', $_GET);
$requestedEventId = $_GET['event'] ?? '';
$eventAd = event_get(is_string($requestedEventId) ? $requestedEventId : '');
$eventAdPublished = event_ad_is_published($eventAd) && $eventAd['date'] >= date('Y-m-d');
$upcomingEvents = array_values(events_upcoming());
$popupEvent = $upcomingEvents[0] ?? null;
$showEvents = !$eventPage && !$melden && !$mustChange && $view == 'g';
$showEventPopup = $showEvents && $popupEvent !== null;
if ($eventPage)
  $page = 'event';
?>
<!doctype html>
<html lang="nl">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Boerencamping – <?= $portal == 'beheer' ? 'Beheer' : 'Faciliteiten' ?></title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/../style.css') ?>">
  <?php if ($page == 'guest' && !isset($_GET['events'])): ?>
    <script>
      window.setInterval(function () {
        if (!document.querySelector('.facility-usage[open], nav.open')) window.location.reload();
      }, 10000);
    </script>
  <?php endif ?>
</head>

<body>
  <?php
  include __DIR__ . '/header.php';
  include __DIR__ . '/sidebar.php';
  ?>
  <main>
    <?php if ($flash): ?>
      <div class="alert"><?= h($flash) ?></div>
    <?php endif ?>
    <?php
    if ($showEvents)
      include __DIR__ . '/events.php';
    include __DIR__ . '/' . $page . '.php';
    ?>
  </main>

  <?php if ($showEventPopup)
    include __DIR__ . '/event_popup.php'; ?>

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
      if (b.dataset.confirmed) { delete b.dataset.confirmed; return; }
      var dlg = document.getElementById('confirm-dialog');
      if (!dlg.showModal) { if (!confirm(b.dataset.confirm)) e.preventDefault(); return; }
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