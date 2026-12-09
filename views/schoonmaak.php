<!--//* info: card voor de schoonmaak-->

<?php
$weeklyUsage=weekly_usage_last_30_days();
$pressureAlerts=[];
foreach(['douche'=>'Douches','wc'=>'Toiletten'] as $id=>$title){
  $capacity=capacity($id);
  $occupied=count(facility_occupants($id));
  if($capacity>0 && $occupied/$capacity>=0.8 && empty($S['usage_alerts'][$id])){
    $pressureAlerts[$id]=['title'=>$title,'capacity'=>$capacity,'occupied'=>$occupied];
  }
}
?>
<?php if($pressureAlerts): ?>
<section class="pressure-alert" role="status" aria-labelledby="pressure-alert-title">
  <h2 id="pressure-alert-title">Druktepiek: schoonmaak gevraagd</h2>
  <p>Deze melding verschijnt vanaf 80% bezetting. Ze verschijnt opnieuw als de bezetting eerst onder 80% zakt.</p>
  <?php foreach($pressureAlerts as $id=>$alert): ?>
    <div class="pressure-alert__item">
      <p><strong><?=h($alert['title'])?>:</strong> <?=$alert['occupied']?> van <?=$alert['capacity']?> werkende plekken bezet (<?=round($alert['occupied']/$alert['capacity']*100)?>%).</p>
      <button class="btn" name="x" value="pressure_dismiss:<?=$id?>">Melding negeren voor <?=h($alert['title'])?></button>
    </div>
  <?php endforeach ?>
</section>
<?php endif ?>
<?php $mx = max(1, ...array_map(fn($id)=>$S['vis'][$id] ?? 0, array_keys(FACILITIES))); ?>
<div class="card">
  <div class="card-kop">
    <h2>Drukte voor schoonmakers</h2>
  </div>
<?php foreach(FACILITIES as $id=>$f): if($id=='stal') continue; $v=$S['vis'][$id] ?? 0; ?>
  <div class="row"><span style="min-width:130px"><?=$f['i']?> <?=h(short_name($id))?></span>
    <span style="flex:1"><div class="bar"><i style="width:<?=$v/$mx*100?>%"></i></div></span>
    <span class="mut"><?=$v?>×</span><button class="btn primary" name="x" value="cleaned:<?=$id?>">Schoongemaakt</button></div>
  <?php if(!empty($S['clean'][$id])): ?><div class="mut">laatst schoongemaakt <?=h($S['clean'][$id])?></div><?php endif ?>
  <?php $chartFacilityName=short_name($id); $chartData=$weeklyUsage[$id]; include __DIR__.'/usage_chart.php'; ?>
<?php endforeach ?>
  <div class="mut" style="margin-top:6px">Bezoeken sinds laatste schoonmaak</div>
</div>
