<?php if(!$eventAdPublished): ?>
  <section class="event-details card">
    <h2>Evenement niet beschikbaar</h2>
    <p>Deze informatie is niet meer beschikbaar.</p>
    <a class="btn secondary" href="index.php">Terug naar de startpagina</a>
  </section>
<?php else: ?>
  <article class="event-details card">
    <p class="event-details__eyebrow">Evenement</p>
    <h2><?=h($eventAd['title'])?></h2>
    <div class="event-details__facts">
      <span><?=h(date('d-m-Y',strtotime($eventAd['date'])))?><?=$eventAd['time']!==''?' · '.h($eventAd['time']):''?></span>
      <?php if($eventAd['location']!==''): ?><span><?=h($eventAd['location'])?></span><?php endif ?>
    </div>
    <?php if($labels=event_labels($eventAd)): ?><div class="event-labels"><?php foreach($labels as $label): ?><span class="event-label"><?=h($label)?></span><?php endforeach ?></div><?php endif ?>
    <p class="event-details__summary"><?=h($eventAd['summary'])?></p>
    <div class="event-details__copy"><?=nl2br(h($eventAd['details']))?></div>
    <a class="btn secondary" href="index.php">Terug naar de startpagina</a>
  </article>
<?php endif ?>
