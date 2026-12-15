<?php
$calendarMode=($_GET['events']??'')==='calendar';
$monthInput=$_GET['month']??date('Y-m');
$requestedMonth=is_string($monthInput)?$monthInput:'';
$calendarMonth=preg_match('/^\d{4}-\d{2}$/',$requestedMonth)
  ? DateTimeImmutable::createFromFormat('!Y-m',$requestedMonth)
  : false;
if(!$calendarMonth || $calendarMonth->format('Y-m')!==$requestedMonth){
  $calendarMonth=new DateTimeImmutable('first day of this month');
}
$calendarMonth=$calendarMonth->modify('first day of this month');
$monthNames=['januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'];
$monthLabel=$monthNames[(int)$calendarMonth->format('n')-1].' '.$calendarMonth->format('Y');
$firstWeekday=(int)$calendarMonth->format('N')-1;
$daysInMonth=(int)$calendarMonth->format('t');
$calendarCellCount=(int)(ceil(($firstWeekday+$daysInMonth)/7)*7);
$eventsByDate=[];
foreach($upcomingEvents as $event){
  if(substr($event['date'],0,7)===$calendarMonth->format('Y-m')){
    $eventsByDate[$event['date']][]=$event;
  }
}
$thisMonth=new DateTimeImmutable('first day of this month');
$previousMonth=$calendarMonth->modify('-1 month');
$nextMonth=$calendarMonth->modify('+1 month');
?>
<section class="events-board" aria-labelledby="events-title">
  <div class="events-board__heading">
    <div>
      <p class="event-details__eyebrow">Op de camping</p>
      <h2 id="events-title">Aankomende evenementen</h2>
    </div>
    <div class="events-view-toggle" role="group" aria-label="Weergave van evenementen">
      <a class="<?=!$calendarMode?'on':''?>" href="?events=list" <?=$calendarMode?'':'aria-current="page"'?>>Lijst</a>
      <a class="<?=$calendarMode?'on':''?>" href="?events=calendar&amp;month=<?=h($calendarMonth->format('Y-m'))?>" <?=$calendarMode?'aria-current="page"':''?>>Kalender</a>
    </div>
  </div>

  <?php if(!$upcomingEvents): ?>
    <p class="mut">Er zijn momenteel geen aankomende evenementen.</p>
  <?php elseif(!$calendarMode): ?>
    <div class="events-list">
      <?php foreach($upcomingEvents as $event): ?>
        <article class="events-list__item">
          <div class="events-list__date">
            <strong><?=h(date('d',strtotime($event['date'])))?></strong>
            <span><?=h($monthNames[(int)date('n',strtotime($event['date']))-1])?></span>
          </div>
          <div class="events-list__content">
            <h3><?=h($event['title'])?></h3>
            <div class="mut"><?=h(date('d-m-Y',strtotime($event['date'])))?><?=$event['time']!==''?' · '.h($event['time']):''?><?=$event['location']!==''?' · '.h($event['location']):''?></div>
            <?php if($labels=event_labels($event)): ?><div class="event-labels"><?php foreach($labels as $label): ?><span class="event-label"><?=h($label)?></span><?php endforeach ?></div><?php endif ?>
            <p><?=h($event['summary'])?></p>
            <a class="btn secondary" href="index.php?event=<?=rawurlencode((string)$event['id'])?>"><?=h($event['button']?:'Bekijk alle informatie')?></a>
          </div>
        </article>
      <?php endforeach ?>
    </div>
  <?php else: ?>
    <div class="events-calendar__heading">
      <?php if($previousMonth >= $thisMonth): ?>
        <a class="btn secondary" href="?events=calendar&amp;month=<?=h($previousMonth->format('Y-m'))?>" aria-label="Vorige maand">←</a>
      <?php else: ?>
        <span></span>
      <?php endif ?>
      <h3><?=h(ucfirst($monthLabel))?></h3>
      <a class="btn secondary" href="?events=calendar&amp;month=<?=h($nextMonth->format('Y-m'))?>" aria-label="Volgende maand">→</a>
    </div>
    <div class="events-calendar-scroll">
    <div class="events-calendar" aria-label="Evenementenkalender voor <?=h($monthLabel)?>">
      <?php foreach(['Ma','Di','Wo','Do','Vr','Za','Zo'] as $weekday): ?>
        <div class="events-calendar__weekday"><?=h($weekday)?></div>
      <?php endforeach ?>
      <?php for($cell=0;$cell<$calendarCellCount;$cell++):
        $day=$cell-$firstWeekday+1;
        if($day<1 || $day>$daysInMonth): ?>
          <div class="events-calendar__day events-calendar__day--empty"></div>
        <?php else:
          $date=$calendarMonth->format('Y-m-').str_pad((string)$day,2,'0',STR_PAD_LEFT);
          $dayEvents=$eventsByDate[$date]??[]; ?>
          <div class="events-calendar__day" aria-label="<?=h($date)?>">
            <span class="events-calendar__number"><?=$day?></span>
            <?php foreach($dayEvents as $event): ?>
              <a class="events-calendar__event" href="index.php?event=<?=rawurlencode((string)$event['id'])?>">
                <?=h($event['title'])?>
                <?php if($labels=event_labels($event)): ?><small><?=h(implode(', ',$labels))?></small><?php endif ?>
              </a>
            <?php endforeach ?>
          </div>
        <?php endif ?>
      <?php endfor ?>
    </div>
    </div>
  <?php endif ?>
</section>
