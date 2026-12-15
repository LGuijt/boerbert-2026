<!--//* info: pasbeheer voor personeel en Bert. index.php controleert de rol. Pincodes zijn gehasht en dus niet terug te lezen.-->

<?php if ($newpin): ?>
  <div class="card">
    <div class="card-kop">
      <h3><img src="assets/icons/pin.png" alt=""><span>Nieuwe pincode voor pas <?= h($newpin['nr']) ?></span></h3>
    </div>
    <p><strong style="font-size:2rem;letter-spacing:.3rem"><?= h($newpin['pin']) ?></strong></p>
    <div class="mut">Noteer of geef deze pincode nu door aan de gast. Hij wordt maar één keer getoond en is hierna niet
      meer op te zoeken. Is hij kwijt? Maak dan een nieuwe aan.</div>
  </div>
<?php endif ?>

<div class="card">
  <div class="card-kop">
    <h3>
      <img src="assets/icons/card.png" alt="">
      <span>Passen</span>
    </h3>
  </div>
  <input type="search" id="pas-search" placeholder="Zoek op pasnummer, notitie of uid" autocomplete="off">
  <div class="mut" id="pas-empty" style="display:none">Geen passen gevonden.</div>
  <?php $passes = passes_all();
  ksort($passes, SORT_NUMERIC); ?>
  <?php if (!$passes): ?>
    <div class="mut">Er zijn nog geen passen.</div><?php endif ?>
  <?php foreach ($passes as $nr => $p):
    $actief = !empty($p['active']); ?>
    <div class="text pas-row" data-search="<?= h(strtolower($nr . ' ' . $p['uid'] . ' ' . ($p['note'] ?? ''))) ?>">
      <p>
        <span><strong>Pas <?= h($nr) ?></strong> – uid …<?= h(substr((string) $p['uid'], -4)) ?> </span>
        <?= $actief ? '<span class="pas-status"><img src="assets/icons/check.png" alt=""><span>Actief</span></span>' : '⛔ Uitgeschakeld' ?>
      </p>
      <form method="post" class="notitie-form">
        <input type="hidden" name="nr" value="<?= h($nr) ?>">
        <label for="n_<?= h($nr) ?>">Notitie</label>
        <input id="n_<?= h($nr) ?>" name="note" maxlength="60" value="<?= h($p['note'] ?? '') ?>">
        <button class="btn primary" name="x" value="passnote">Notitie opslaan</button>
      </form>
      <form method="post" class="pas-btn-container">
        <input type="hidden" name="nr" value="<?= h($nr) ?>">
        <button class="btn primary" name="x" value="newpin" formnovalidate
          data-confirm="Nieuwe pincode voor pas <?= h($nr) ?> aanmaken? De huidige gast wordt direct uitgelogd."
          data-confirm-label="Nieuwe pincode">Nieuwe pincode</button>
        <input type="hidden" name="on" value="<?= $actief ? '0' : '1' ?>">
        <button class="btn secondary <?= $actief ? 'd' : '' ?>" name="x"
          value="togglepass"><?= $actief ? 'Uitschakelen' : 'Inschakelen' ?></button>
      </form>
    </div>
  <?php endforeach ?>
</div>

<div class="card">
  <div class="card-kop">
    <h3><img src="assets/icons/add.png" alt=""><span>Pas toevoegen</span></h3>
  </div>
  <div class="mut">Het pasnummer en de pincode worden automatisch aangemaakt.</div>
  <form method="post">
    <input type="hidden" name="x" value="addpass">
    <p><label for="uid">RFID-uid van het pasje</label><br><input id="uid" name="uid" autocomplete="off" required></p>
    <p><label for="nnote">Notitie (bijv. standplaats, optioneel)</label><br><input id="nnote" name="note" maxlength="60"
        autocomplete="off"></p>
    <button class="btn primary">Pas toevoegen</button>
  </form>

  <script>
    const search = document.getElementById('pas-search');
    const rows = document.querySelectorAll('.pas-row');
    const empty = document.getElementById('pas-empty');
    search.addEventListener('input', () => {
      const term = search.value.trim().toLowerCase();
      let shown = 0;
      rows.forEach(row => {
        const match = row.dataset.search.includes(term);
        row.style.display = match ? '' : 'none';
        if (match) shown++;
      });
      empty.style.display = shown || !rows.length ? 'none' : '';
    });
  </script>
</div>