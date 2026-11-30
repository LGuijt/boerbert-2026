<!--//* info: accountbeheer, alleen zichtbaar voor Bert (admin). index.php controleert de rol.-->

<div class="card">
  <h3>👥 Personeel</h3>
  <?php foreach(users_all() as $un => $u): ?>
    <div class="card">
      <strong><?=h($u['name'])?></strong> (<?=h($un)?>) – <?=$u['role']=='admin' ? 'Eigenaar' : 'Personeel'?>
      <?=!empty($u['must_change']) ? ' – ⚠️ moet nog een eigen wachtwoord kiezen' : ''?>
      <?php if($u['role']=='staff'): ?>
        <form method="post">
          <input type="hidden" name="u" value="<?=h($un)?>">
          <label for="t_<?=h($un)?>">Nieuw tijdelijk wachtwoord</label>
          <input id="t_<?=h($un)?>" name="temp" type="text" minlength="8" autocomplete="off" required>
          <button class="btn" name="x" value="resetpw">Wachtwoord resetten</button>
          <button class="btn d" name="x" value="deluser" formnovalidate data-confirm="Account van <?=h($u['name'])?> verwijderen?" data-confirm-label="Verwijderen">Verwijderen</button>
        </form>
      <?php endif ?>
    </div>
  <?php endforeach ?>
</div>

<div class="card">
  <h3>➕ Medewerker toevoegen</h3>
  <div class="mut">De medewerker moet bij de eerste keer inloggen een eigen wachtwoord kiezen.</div>
  <form method="post">
    <input type="hidden" name="x" value="adduser">
    <p><label for="nu">Gebruikersnaam</label><br><input id="nu" name="u" autocomplete="off" required></p>
    <p><label for="nn">Naam</label><br><input id="nn" name="name" autocomplete="off" required></p>
    <p><label for="nt">Tijdelijk wachtwoord (min. 8 tekens)</label><br><input id="nt" name="temp" type="text" minlength="8" autocomplete="off" required></p>
    <button class="btn p">Account aanmaken</button>
  </form>
</div>