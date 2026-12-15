<!-- //* info: admin pagina specifiek voor Bestie Bert -->
<?php include __DIR__.'/event_admin.php' ?>

<form method="post">
  <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
  <button name="x" value="noop" hidden></button>

  <!--//* info: displayt defectmeldingen -->
  <?php include __DIR__ . '/meldingen.php' ?>


  <!--//* info: zodat bert de poortjes kan testen zonder pas -->

  <div class="card">
    <h3>Pas-scans</h3>
    <div class="mut">Test-pas (de echte lezers sturen naar <code>api.php</code> met de scanner-sleutel)</div>
    <input name="card" placeholder="Pasnummer" value="<?= h($_SESSION['card'] ?? '') ?>">
  </div>


  <!--//* info: loop voor bijna alle facilities-->
  <div class="grid" style="margin-top:12px">


    <?php foreach (FACILITIES as $id => $f):
      $cap = capacity($id); ?>
      <div class="card">
        <h3><?= icon($f['i']) ?>   <?= h($f['n']) ?></h3>
        <div class="mut">Nu: <?= count(facility_occupants($id)) ?><?= $cap ? " / $cap" : '' ?></div>
        <div class="pas-container">
          <button class="btn primary" name="x" value="scan:<?= $id ?>:in">Pas in</button>
          <button class="btn secondary" name="x" value="scan:<?= $id ?>:out">Pas uit</button>
        </div>
        <div class="extra-buttons">
          <?php if (!empty($f['man'])): ?><button class="btn action" name="x"
              value="open:<?= $id ?>:<?= is_closed($id) ? 'on' : 'off' ?>"><?= is_closed($id) ? 'Openen' : 'Sluiten' ?></button><?php endif ?>
          <?php if (isset($f['u'])):
            units($f['u'], 'admin');
          else: ?><button class="btn error" name="x"
              value="defect:<?= $id ?>:<?= !is_defect($id) ? 'on' : 'off' ?>"><?= !is_defect($id) ? 'Defect melden' : 'Defect opheffen' ?></button><?php endif ?>
        </div>
        <h4 class="occupancy-admin__title">Bezetting</h4>
        <?php $currentOccupants = occupant_rows($id); ?>
        <?php if (!$currentOccupants): ?>
          <div class="mut">Niemand ingecheckt.</div>
        <?php else:
          foreach ($currentOccupants as $o):
            $uid = $o['uid'];
            $since = strtotime($o['checked_in_at']);
            $source = $o['source'] == 'web' ? 'website' : 'RFID'; ?>
            <div class="row occupancy-admin__row">
              <span><?= h(occupant_label($uid)) ?> ·
                <?= $source ?>
                <?= $since ? ' sinds ' . h(date($since < strtotime('today') ? 'd-m H:i' : 'H:i', $since)) : '' ?></span>
              <button class="btn error" name="x" value="occupancy_clear:<?= $id ?>:<?= h($uid) ?>"
                data-confirm="Bezetting van <?= h(occupant_label($uid)) ?> wissen? Controleer eerst dat de faciliteit leeg is."
                data-confirm-label="Bezetting wissen">Wissen</button>
            </div>
          <?php endforeach; endif ?>
      </div>
    <?php endforeach ?>
    <?php unit_card('<img src="assets/icons/laundry.png" alt=""> Wasmachines', 'm', 'admin') ?>
  </div>

  <div class="card-grid">
    <?php $recentOccupancyClears = occupancy_clears(10);
    if ($recentOccupancyClears): ?>
      <details class="facility-usage">
        <summary>Recent gewiste bezettingen</summary>
        <div class="facility-usage__content">
          <?php foreach ($recentOccupancyClears as $clear): ?>
            <div class="row"><span><?= h($clear['label'] ?? ('Pas …' . substr((string) ($clear['uid'] ?? ''), -4))) ?> ·
                <?= h(short_name($clear['f'] ?? '')) ?></span>
              <span class="mut"><?= h($clear['at'] ?? '') ?> · <?= h($clear['by'] ?? 'beheer') ?></span>
            </div>
          <?php endforeach ?>
        </div>
      </details>
    <?php endif ?>

    <div class="card">
      <div class="card-kop">
        <h3>Zwembad</h3>
      </div>
      <div class="mut">Vandaag: <?= h($sunrise) ?> –
        <?= h($sunset) ?><?= $poolScheduleChanged ? ' (aangepast)' : ' (automatisch berekend)' ?> – het zwembad is nu
        <?= $poolOpen ? 'open' : 'gesloten en leeg' ?>
      </div>
      <div class="pool-schedule">
        <label>Datum
          <input type="text" name="pool_date" value="<?= date('d/m/Y', strtotime($poolEditDate)) ?>"
            placeholder="dd/mm/jjjj" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}" title="Gebruik dd/mm/jjjj"
            required>
        </label>
        <button class="btn primary" name="x" value="pool_schedule_load">Datum laden</button>
        <?php if ($poolEditIsScheduled): ?>
          <div class="alert fine">Voor deze datum staan aangepaste tijden ingesteld.</div>
        <?php else: ?>
          <div class="mut">Deze datum gebruikt standaard de berekende zonsopkomst en zonsondergang.</div><?php endif ?>
        <div class="pool-schedule__times">
          <label>Open vanaf
            <input type="time" name="pool_open" value="<?= h($poolEditTimes['open']) ?>" required>
          </label>
          <label>Sluiten om
            <input type="time" name="pool_close" value="<?= h($poolEditTimes['close']) ?>" required>
          </label>
        </div>
        <div>
          <button class="btn primary" name="x" value="pool_schedule">Tijden opslaan</button>
          <?php if ($poolEditIsScheduled): ?><button class="btn secondary" style="padding: 10px 6px;" name="x"
              value="pool_schedule_clear">Terug naar zonsopkomst/-ondergang</button><?php endif ?>
        </div>
      </div>
    </div>

    <?php include __DIR__ . '/schoonmaak.php' ?>
    <?php include __DIR__ . '/hok.php' ?>
  </div>
  <?php include __DIR__ . '/analytics.php' ?>

</form>