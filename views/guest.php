<!--//* info: pagina voor de gasten -->

<?php $weeklyUsage=weekly_usage_last_30_days(); ?>

<div class="grid">
<?php foreach(FACILITIES as $id=>$f):
  [$tekst,$kleur,$sub] = status($id); $o=count($S['in'][$id] ?? []); $cap=capacity($id);
  $stalScheduleConfigured=is_array($S['stal_schedule'] ?? null);
  $stalHours=$id=='stal' && $stalScheduleConfigured ? ($S['stal_schedule'][(int)date('N')] ?? null) : null;
  $stalHasHours=is_array($stalHours) && isset($stalHours['open'],$stalHours['close']); ?>
  <div class="card">
    <h3><?=$f['i']?> <?=h(facility_title($id))?></h3>
    <span class="pill <?=$kleur?>"><?=$tekst?></span>
    <?php if($id=='stal'):
      if(!$stalScheduleConfigured): ?>
        <div class="mut" style="margin-top:10px">Openingstijden zijn nog niet ingesteld.</div>
      <?php elseif($stalHasHours):
        $openingClockStart=strtotime(date('Y-m-d').' '.$stalHours['open']);
        $openingClockEnd=strtotime(date('Y-m-d').' '.$stalHours['close']);
      ?>
        <div class="pool-times">Openingstijden vandaag <strong><?=h($stalHours['open'])?> – <?=h($stalHours['close'])?></strong></div>
        <?php include __DIR__.'/opening_clock.php'; ?>
      <?php else: ?>
        <div class="pool-closed"><strong>De Melkstal is vandaag gesloten.</strong></div>
      <?php endif ?>
    <?php elseif($id=='zwem'):
      if($poolScheduleChanged): ?><div class="pool-schedule-notice"><strong>Let op: de zwemtijden zijn aangepast.</strong><span>Vandaag is het zwembad open van <?=h($sunrise)?> tot <?=h($sunset)?>.</span></div><?php endif ?>
      <?php if(!$poolOpen): ?>
        <div class="pool-closed">
          <strong>Helaas, het zwembad is momenteel gesloten.</strong>
          <p>Het zwembad opent weer <?=$poolOpensDay?> om <strong><?=h($poolOpensAt)?></strong>.</p>
          <p>Bedankt voor uw begrip.</p>
        </div>
      <?php elseif($poolOpen):
      $openingClockStart=$sunriseTime;
      $openingClockEnd=$sunsetTime;
      ?>
      <div class="pool-times">Zwemtijden vandaag <strong><?=h($sunrise)?> – <?=h($sunset)?></strong></div>
      <?php include __DIR__.'/opening_clock.php'; ?>
      <?php endif ?>
    <?php endif ?>
    <?php if($cap && (in_array($kleur,['ok','warn']) || $id=='stal')): ?><div class="bar"><i style="width:<?=min(100,$o/$cap*100)?>%"></i></div><?php endif ?>
    <div class="mut"><?=$id=='stal' ? h("$o van $cap aanwezig".($sub!=='' ? ' · '.$sub : '')) : h($sub)?>
      <?php if(isset($f['u']) && working($f['u'])<count($S['u'][$f['u']])): ?> · <?=working($f['u'])?> van <?=count($S['u'][$f['u']])?> werken<?php endif ?>
      <?=!empty($f['always']) ? ' · altijd open' : ''?></div>
    <?php if(isset($f['u'])): units($f['u'],'guest');
    else: ?><a class="btn d" href="?melden=<?=$id?>">Probleem melden</a><?php endif ?>
    <?php $chartFacilityName=short_name($id); $chartData=$weeklyUsage[$id]; include __DIR__.'/usage_chart.php'; ?>
  </div>
<?php endforeach ?>

  <?php unit_card('🧺 Wasruimte','m','guest',$weeklyUsage['wasruimte'],'Wasruimte') ?>
</div>