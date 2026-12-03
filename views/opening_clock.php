<?php
$clockNow=time();
$clockOpenAngle=((((int)date('g',$openingClockStart)%12)*60)+(int)date('i',$openingClockStart))*0.5;
$clockCloseAngle=((((int)date('g',$openingClockEnd)%12)*60)+(int)date('i',$openingClockEnd))*0.5;
$clockSpanAngle=($clockCloseAngle-$clockOpenAngle+360)%360;
$clockNowAngle=((((int)date('g',$clockNow)%12)*60)+(int)date('i',$clockNow))*0.5;
$clockMinuteAngle=((int)date('i',$clockNow)+(int)date('s',$clockNow)/60)*6;
$clockSecondsAngle=((int)date('s',$clockNow)+(int)date('u',$clockNow)/1000000)*6;
$clockLabel=date('H:i',$clockNow);
$clockStyle='--sunrise-angle:'.$clockOpenAngle.'deg;--open-angle:'.$clockSpanAngle.'deg;--now-angle:'.$clockNowAngle.'deg;--minute-angle:'.$clockMinuteAngle.'deg;--seconds-angle:'.$clockSecondsAngle.'deg';
?>
<div class="pool-clock" role="img" aria-label="Analoge klok: groen is open van <?=h(date('H:i',$openingClockStart))?> tot <?=h(date('H:i',$openingClockEnd))?>, rood is gesloten. Het is nu <?=$clockLabel?>" style="<?=$clockStyle?>">
  <span class="pool-clock__ticks" aria-hidden="true">
    <?php for($tick=0;$tick<60;$tick++): ?>
      <i class="pool-clock__tick<?=$tick%5===0?' pool-clock__tick--hour':''?>" style="--tick-angle:<?=$tick*6?>deg"></i>
    <?php endfor ?>
  </span>
  <span class="pool-clock__hand pool-clock__hand--hour"></span>
  <span class="pool-clock__hand pool-clock__hand--minute"></span>
  <span class="pool-clock__hand pool-clock__hand--seconds"></span>
  <span class="pool-clock__pin"></span>
  <span class="pool-clock__label pool-clock__label--12">12</span>
  <span class="pool-clock__label pool-clock__label--1">1</span>
  <span class="pool-clock__label pool-clock__label--2">2</span>
  <span class="pool-clock__label pool-clock__label--3">3</span>
  <span class="pool-clock__label pool-clock__label--4">4</span>
  <span class="pool-clock__label pool-clock__label--5">5</span>
  <span class="pool-clock__label pool-clock__label--6">6</span>
  <span class="pool-clock__label pool-clock__label--7">7</span>
  <span class="pool-clock__label pool-clock__label--8">8</span>
  <span class="pool-clock__label pool-clock__label--9">9</span>
  <span class="pool-clock__label pool-clock__label--10">10</span>
  <span class="pool-clock__label pool-clock__label--11">11</span>
</div>
<div class="pool-clock-legend"><span class="pool-clock-legend__open">Open</span><span class="pool-clock-legend__closed">Gesloten</span></div>
