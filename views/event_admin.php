<?php
$allEvents=events_all();
$eventDraft=$_SESSION['event_draft']??[];
unset($_SESSION['event_draft']);
$editInput=$_GET['edit_event']??'';
$editEventId=(string)($eventDraft['event_id']??(is_string($editInput)?$editInput:''));
$savedEvent=$editEventId!=='' ? event_get($editEventId) : null;
$savedLabels=implode(', ',event_labels($savedEvent));
$eventValue=function($field) use ($eventDraft,$savedEvent,$savedLabels){
  if(array_key_exists('event_'.$field,$eventDraft)) return $eventDraft['event_'.$field];
  if($field==='labels') return $savedLabels;
  return $savedEvent[$field]??'';
};
$labelSuggestions=event_label_suggestions();
$eventActive=array_key_exists('event_active',$eventDraft)
  ? $eventDraft['event_active']==='1'
  : !empty($savedEvent['active']);
?>
<section class="event-admin card" id="event-ad-manager">
  <h2>Evenementen beheren</h2>
  <p class="mut">Maak evenementen aan, pas ze aan of verwijder ze. Gepubliceerde toekomstige evenementen zijn zichtbaar op de startpagina in lijst- en kalenderweergave. Het eerstvolgende evenement verschijnt ook als sluitbare pop-up.</p>

  <?php if($editEventId!=='' && !$savedEvent && !$eventDraft): ?>
    <div class="alert">Dit evenement bestaat niet meer. Kies een evenement uit de lijst of maak een nieuw evenement aan.</div>
  <?php endif ?>

  <h3><?=$editEventId!==''?'Evenement bewerken':'Nieuw evenement'?></h3>
  <form method="post" class="event-admin__form">
    <input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
    <input type="hidden" name="x" value="event_save">
    <input type="hidden" name="event_id" value="<?=h($editEventId)?>">

    <label for="event-title">Titel</label>
    <input id="event-title" name="event_title" maxlength="80" value="<?=h($eventValue('title'))?>" required>

    <div class="event-admin__fields">
      <label for="event-date">Datum van het evenement
        <input id="event-date" type="date" name="event_date" value="<?=h($eventValue('date'))?>" required>
      </label>
      <label for="event-time">Begintijd (optioneel)
        <input id="event-time" type="time" name="event_time" value="<?=h($eventValue('time'))?>">
      </label>
    </div>

    <label for="event-location">Locatie (optioneel)</label>
    <input id="event-location" name="event_location" maxlength="120" value="<?=h($eventValue('location'))?>">

    <label for="event-labels">Categorieën / labels</label>
    <input id="event-labels" name="event_labels" maxlength="300" value="<?=h($eventValue('labels'))?>" list="event-label-suggestions" placeholder="Bijv. 18+, Kerst, Kids">
    <datalist id="event-label-suggestions">
      <?php foreach($labelSuggestions as $label): ?><option value="<?=h($label)?>"><?php endforeach ?>
    </datalist>
    <div class="mut">Typ een of meer labels, gescheiden door komma’s. Je kunt bestaande labels kiezen of nieuwe invoeren (maximaal 8).</div>

    <label for="event-summary">Korte aankondiging voor de pop-up</label>
    <textarea id="event-summary" name="event_summary" maxlength="240" rows="3" required><?=h($eventValue('summary'))?></textarea>

    <label for="event-details">Volledige informatie</label>
    <textarea id="event-details" name="event_details" maxlength="5000" rows="8" required><?=h($eventValue('details'))?></textarea>

    <label for="event-button">Tekst op de informatieknop (optioneel)</label>
    <input id="event-button" name="event_button" maxlength="40" value="<?=h($eventValue('button'))?>" placeholder="Bekijk alle informatie">

    <label class="event-admin__active">
      <input type="checkbox" name="event_active" value="1" <?=$eventActive?'checked':''?>>
      Gepubliceerd en zichtbaar voor bezoekers
    </label>
    <button class="btn primary" type="submit"><?=$editEventId!==''?'Wijzigingen opslaan':'Evenement aanmaken'?></button>
  </form>

  <h3 class="event-admin__list-title">Bestaande evenementen</h3>
  <?php if(!$allEvents): ?>
    <p class="mut">Er zijn nog geen evenementen aangemaakt.</p>
  <?php else: ?>
    <div class="event-admin__list">
      <?php foreach($allEvents as $event): ?>
        <article class="event-admin__item">
          <div>
            <strong><?=h($event['title']??'Ongetiteld evenement')?></strong>
            <div class="mut">
              <?=h($event['date']??'')?><?=!empty($event['time'])?' · '.h($event['time']):''?>
              · <?=!empty($event['active'])?'Gepubliceerd':'Verborgen'?>
            </div>
          </div>
          <div class="event-admin__item-actions">
            <a class="btn secondary" href="?v=b&amp;edit_event=<?=rawurlencode((string)$event['id'])?>#event-ad-manager">Bewerken</a>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
              <input type="hidden" name="x" value="event_delete">
              <input type="hidden" name="event_id" value="<?=h($event['id'])?>">
              <button class="btn error" type="submit" data-confirm="Weet u zeker dat u ‘<?=h($event['title']??'dit evenement')?>’ wilt verwijderen? Dit kan niet ongedaan worden gemaakt." data-confirm-label="Evenement verwijderen">Verwijderen</button>
            </form>
          </div>
        </article>
      <?php endforeach ?>
    </div>
  <?php endif ?>
</section>
