<!-- //* info: admin pagina specifiek voor Bestie Bert -->
<form method="post">
<button name="x" value="noop" hidden></button>

<!--//* info: displayt defectmeldingen -->
<?php include __DIR__.'/meldingen.php' ?>

<?php include __DIR__.'/analytics.php' ?>

<!--//* info: zodat bert de poortjes kan testen zonder pas -->
<h2>Pas-scans</h2>
<div class="card"><div class="mut">Test-pas (de echte lezers sturen naar <code>api.php</code> met de scanner-sleutel)</div>
  <input name="card" placeholder="Pasnummer" value="<?=h($_SESSION['card'] ?? '')?>"></div>


<!--//* info: loop voor bijna alle facilities-->
<div class="grid" style="margin-top:12px">


<?php foreach(FACILITIES as $id=>$f): $cap=capacity($id); ?>
  <div class="card">
    <h3><?=$f['i']?> <?=h(facility_title($id))?></h3>
    <div class="mut"><?=$id=='stal' ? 'Nu aanwezig: ' : 'Nu: '?><?=count($S['in'][$id] ?? [])?><?=$cap ? " / $cap" : ''?></div>
    <button class="btn p" name="x" value="scan:<?=$id?>:in">Pas in</button>
    <button class="btn" name="x" value="scan:<?=$id?>:out">Pas uit</button>
    <?php if(!empty($f['man']) && ($id!='stal' || !isset($S['stal_schedule']) || stal_schedule_open_now())): ?><button class="btn" name="x" value="open:<?=$id?>:<?=is_closed($id)?'on':'off'?>"><?=is_closed($id)?'Openen':'Sluiten'?></button><?php endif ?>
    <?php if(isset($f['u'])): units($f['u'],'admin');
    else: ?><button class="btn d" name="x" value="defect:<?=$id?>:<?=empty($S['def'][$id])?'on':'off'?>"><?=empty($S['def'][$id])?'Defect melden':'Defect opheffen'?></button><?php endif ?>
  </div>
<?php endforeach ?>
  <?php unit_card('🧺 Wasmachines','m','admin') ?>
</div>

<details class="card stal-schedule-panel">
  <summary>Melkstal openingstijden</summary>
  <div class="mut">Stel per weekdag in wanneer de Melkstal open is. Laat beide tijden leeg als de Melkstal die dag gesloten is. Buiten deze tijden kunnen gasten niet naar binnen.</div>
  <?php
    $stalWeekdays=[1=>'Maandag',2=>'Dinsdag',3=>'Woensdag',4=>'Donderdag',5=>'Vrijdag',6=>'Zaterdag',7=>'Zondag'];
    $stalScheduleConfigured=is_array($S['stal_schedule'] ?? null);
  ?>
  <?php if(!$stalScheduleConfigured): ?><p class="mut">Er zijn nog geen openingstijden ingesteld; de bestaande handmatige open/dicht-instelling blijft actief.</p><?php endif ?>
  <div class="stal-limit">
    <label for="stal-limit">Maximaal aantal personen tegelijk</label>
    <input id="stal-limit" type="number" name="stal_limit" min="1" step="1" value="<?=capacity('stal')?>" required>
    <button class="btn p" name="x" value="stal_limit" formnovalidate>Limiet opslaan</button>
  </div>
  <div class="stal-schedule">
    <?php foreach($stalWeekdays as $day=>$weekday):
      $hours=$S['stal_schedule'][$day] ?? null;
    ?>
      <div class="stal-schedule__row">
        <strong><?=h($weekday)?></strong>
        <label>Open vanaf
          <input type="time" name="stal_open[<?=$day?>]" value="<?=h($hours['open'] ?? '')?>">
        </label>
        <label>Sluiten om
          <input type="time" name="stal_close[<?=$day?>]" value="<?=h($hours['close'] ?? '')?>">
        </label>
      </div>
    <?php endforeach ?>
  </div>
  <button class="btn p" name="x" value="stal_schedule" formnovalidate>Openingstijden opslaan</button>
</details>

<h2>Zwembad</h2>
<div class="card">
  <div class="mut">Vandaag: <?=h($sunrise)?> – <?=h($sunset)?><?=$poolScheduleChanged ? ' (aangepast)' : ' (automatisch berekend)'?> – het zwembad is nu <?=$poolOpen ? 'open' : 'gesloten en leeg'?></div>
  <div class="pool-schedule">
    <label>Datum
      <input type="text" name="pool_date" value="<?=date('d/m/Y',strtotime($poolEditDate))?>" placeholder="dd/mm/jjjj" inputmode="numeric" pattern="\d{2}/\d{2}/\d{4}" title="Gebruik dd/mm/jjjj" required>
    </label>
    <button class="btn" name="x" value="pool_schedule_load">Datum laden</button>
    <?php if($poolEditIsScheduled): ?><div class="alert fine">Voor deze datum staan aangepaste tijden ingesteld.</div>
    <?php else: ?><div class="mut">Deze datum gebruikt standaard de berekende zonsopkomst en zonsondergang.</div><?php endif ?>
    <div class="pool-schedule__times">
      <label>Open vanaf
        <input type="time" name="pool_open" value="<?=h($poolEditTimes['open'])?>" required>
      </label>
      <label>Sluiten om
        <input type="time" name="pool_close" value="<?=h($poolEditTimes['close'])?>" required>
      </label>
    </div>
    <div>
      <button class="btn p" name="x" value="pool_schedule">Tijden opslaan</button>
      <?php if($poolEditIsScheduled): ?><button class="btn" name="x" value="pool_schedule_clear">Terug naar zonsopkomst/-ondergang</button><?php endif ?>
    </div>
  </div>
</div>

<?php include __DIR__.'/schoonmaak.php' ?>
<?php include __DIR__.'/hok.php' ?>
</form>