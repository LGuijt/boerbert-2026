<!--//* templates voor de facilities cards-->
<?php // vars: $title, $g, $mode<?php /* templates voor de facilities cards */ ?>
<?php 
$w=working($g); $n=count($S['u'][$g]); ?>
<div class="card">
  <h3><?=$title?></h3>
  <?php if($mode=='admin'): ?>
    <div class="mut">Tik = defect/werkend</div>
  <?php else: ?>
    <span class="pill <?=$w==$n?'available':($w?'action':'error')?>"><?=$w?> van <?=$n?> werken</span>
  <?php endif ?>
  <?php units($g,$mode) ?>
  <?php if($mode!='admin'): ?><div class="mut" style="margin-top:6px">✕ = defect. Tik op een nummer om onderhoud aan te vragen of een defect te melden.</div><?php endif ?>
  <?php if($mode=='guest' && $usageData!==null):
    $chartFacilityName=$usageName;
    $chartData=$usageData;
    include __DIR__.'/usage_chart.php';
  endif ?>
</div>