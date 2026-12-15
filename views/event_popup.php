<aside class="event-popup" id="event-popup" role="region" aria-labelledby="event-popup-title" data-event-revision="<?=h(($popupEvent['id']??'').'-'.($popupEvent['updated']??''))?>">
  <button type="button" class="event-popup__close" aria-label="Evenementmelding sluiten">×</button>
  <a class="event-popup__link" href="index.php?event=<?=rawurlencode((string)$popupEvent['id'])?>">
    <span class="event-popup__eyebrow">Evenement</span>
    <strong id="event-popup-title"><?=h($popupEvent['title'])?></strong>
    <span class="event-popup__summary"><?=h($popupEvent['summary'])?></span>
    <?php if($labels=event_labels($popupEvent)): ?><span class="event-labels"><?php foreach($labels as $label): ?><span class="event-label"><?=h($label)?></span><?php endforeach ?></span><?php endif ?>
    <span class="event-popup__facts"><?=h(date('d-m-Y',strtotime($popupEvent['date'])))?><?=$popupEvent['time']!==''?' · '.h($popupEvent['time']):''?><?=$popupEvent['location']!==''?' · '.h($popupEvent['location']):''?></span>
    <span class="event-popup__action"><?=h($popupEvent['button']?:'Bekijk alle informatie')?> <span aria-hidden="true">→</span></span>
  </a>
</aside>
<script>
(function(){
  var popup=document.getElementById('event-popup');
  var close=popup.querySelector('.event-popup__close');
  var key='boerbert-event-ad-dismissed';
  var revision=popup.dataset.eventRevision;
  try{
    if(window.localStorage.getItem(key)===revision) popup.hidden=true;
  }catch(error){console.warn('De sluitstatus van de evenementmelding kon niet worden gelezen.',error);}
  close.addEventListener('click',function(){
    popup.hidden=true;
    try{window.localStorage.setItem(key,revision);}catch(error){console.warn('De sluitstatus van de evenementmelding kon niet worden bewaard.',error);}
  });
})();
</script>
