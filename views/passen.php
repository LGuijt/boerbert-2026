<!--//* info: pasbeheer voor personeel en Bert. index.php controleert de rol. Pincodes zijn gehasht en dus niet terug te lezen.-->

<?php if($newpin): ?>
<div class="card">
  <h3>🔢 Nieuwe pincode voor pas <?=h($newpin['nr'])?></h3>
  <p><strong style="font-size:2rem;letter-spacing:.3rem"><?=h($newpin['pin'])?></strong></p>
  <div class="mut">Noteer of geef deze pincode nu door aan de gast. Hij wordt maar één keer getoond en is hierna niet meer op te zoeken. Is hij kwijt? Maak dan een nieuwe aan.</div>
</div>
<?php endif ?>

<div class="card">
  <h3>🎫 Passen</h3>
  <?php $passes = passes_all(); ksort($passes, SORT_NUMERIC); ?>
  <?php if(!$passes): ?><div class="mut">Er zijn nog geen passen.</div><?php endif ?>
  <?php foreach($passes as $nr => $p): $actief = !empty($p['active']); ?>
    <div class="card">
      <strong>Pas <?=h($nr)?></strong> – uid …<?=h(substr((string)$p['uid'],-4))?> –
      <?=$actief ? '✅ Actief' : '⛔ Uitgeschakeld'?>
      <form method="post">
        <input type="hidden" name="nr" value="<?=h($nr)?>">
        <label for="n_<?=h($nr)?>">Notitie</label>
        <input id="n_<?=h($nr)?>" name="note" maxlength="60" value="<?=h($p['note'] ?? '')?>">
        <button class="btn" name="x" value="passnote">Notitie opslaan</button>
      </form>
      <form method="post">
        <input type="hidden" name="nr" value="<?=h($nr)?>">
        <button class="btn p" name="x" value="newpin" formnovalidate data-confirm="Nieuwe pincode voor pas <?=h($nr)?> aanmaken? De huidige gast wordt direct uitgelogd." data-confirm-label="Nieuwe pincode">Nieuwe pincode</button>
        <input type="hidden" name="on" value="<?=$actief ? '0' : '1'?>">
        <button class="btn <?=$actief ? 'd' : ''?>" name="x" value="togglepass"><?=$actief ? 'Uitschakelen' : 'Inschakelen'?></button>
      </form>
    </div>
  <?php endforeach ?>
</div>

<div class="card">
  <h3>➕ Pas toevoegen</h3>
  <div class="mut">Het pasnummer en de pincode worden automatisch aangemaakt.</div>
  <form method="post">
    <input type="hidden" name="x" value="addpass">
    <p><label for="uid">RFID-uid van het pasje</label><br><input id="uid" name="uid" autocomplete="off" required></p>
    <p><label for="nnote">Notitie (bijv. standplaats, optioneel)</label><br><input id="nnote" name="note" maxlength="60" autocomplete="off"></p>
    <button class="btn p">Pas toevoegen</button>
  </form>
</div>