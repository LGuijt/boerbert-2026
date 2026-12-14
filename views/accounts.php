<!--//* info: accountbeheer, alleen zichtbaar voor Bert (admin). index.php controleert de rol.-->

<div class="card">
  <div class="card-kop">
    <h3>
      <img src="assets/icons/people.png" alt="">
      <span>Personeel</span>
    </h3>
    <button type="button" class="btn secondary" onclick="document.getElementById('add_user').showModal()">
      <img class="responsive-hide" src="assets/icons/add.png" alt=""> <span>Medewerker toevoegen</span>
    </button>
  </div>

  <?php foreach (users_all() as $un => $u): ?>
    <div class="text">
      <div>
        <?= !empty($u['must_change']) ? '<div class="actie-badge"> <img src="assets\icons\warning.png"> <span>Eigen wachtwoord moet nog gekozen worden!<span></div>' : '' ?>
      </div>
      <p><span><strong><?= h($u['name']) ?></strong> (<?= h($un) ?>)</span>
        <span><?= $u['role'] == 'admin' ? 'Eigenaar' : 'Personeel' ?></span>
      </p>
      <?php if ($u['role'] == 'staff'): ?>
        <div class="acties">
          <button type="button" class="btn primary" onclick="document.getElementById('reset_<?= h($un) ?>').showModal()">
            Wachtwoord resetten
          </button>

          <form method="post">
            <input type="hidden" name="u" value="<?= h($un) ?>">
            <button class="btn primary responsive-tall" name="x" value="deluser" data-confirm="Account van <?= h($u['name']) ?> verwijderen?"
              data-confirm-label="Verwijderen">Verwijderen</button>
          </form>
        </div>

        <dialog id="reset_<?= h($un) ?>" class="modal">
          <form method="post">
            <h3>Wachtwoord resetten</h3>
            <p class="mut">Nieuw tijdelijk wachtwoord voor <?= h($u['name']) ?></p>
            <input type="hidden" name="u" value="<?= h($un) ?>">
            <label for="t_<?= h($un) ?>">Nieuw tijdelijk wachtwoord</label>
            <input id="t_<?= h($un) ?>" name="temp" type="text" minlength="8" autocomplete="off" required>
            <div class="modal-acties">
              <button class="btn secondary" type="submit" formmethod="dialog" formnovalidate>Annuleren</button>
              <button class="btn primary" name="x" value="resetpw">Resetten</button>
            </div>
          </form>
        </dialog>
      <?php endif ?>
    </div>
  <?php endforeach ?>
</div>

<dialog id="add_user" class="modal">
  <form method="post">
    <h3>Medewerker toevoegen</h3>
    <p class="muted">De medewerker moet bij de eerste keer inloggen een eigen wachtwoord kiezen.</p>
    <input type="hidden" name="x" value="adduser">

    <label for="nu">Gebruikersnaam</label>
    <input id="nu" name="u" autocomplete="off" required autofocus>

    <label for="nn">Naam</label>
    <input id="nn" name="name" autocomplete="off" required>

    <label for="nt">Tijdelijk wachtwoord (min. 8 tekens)</label>
    <input id="nt" name="temp" type="text" minlength="8" autocomplete="off" required>

    <div class="modal-acties">
      <button class="btn secondary" type="submit" formmethod="dialog" formnovalidate>Annuleren</button>
      <button class="btn primary" type="submit">Account aanmaken</button>
    </div>
  </form>
</dialog>