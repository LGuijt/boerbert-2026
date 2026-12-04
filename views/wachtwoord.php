<!--//* info: verplicht nieuw wachtwoord kiezen na inloggen met een tijdelijk wachtwoord-->

<div class="card">
  <div class="card-kop">
    <h3>
      <img src="assets/icons/key.png" alt="">
      <span>
        Kies een nieuw wachtwoord
      </span>
    </h3>
  </div>
  <div class="mut">Je gebruikt nu een tijdelijk wachtwoord. Kies een eigen wachtwoord van minstens 8 tekens om verder te
    gaan.</div>
  <form method="post">
    <input type="hidden" name="x" value="changepw">
    <p><label for="new">Nieuw wachtwoord</label><br>
      <input id="new" type="password" name="new" minlength="8" autocomplete="new-password" required autofocus>
    </p>
    <p><label for="new2">Herhaal nieuw wachtwoord</label><br>
      <input id="new2" type="password" name="new2" minlength="8" autocomplete="new-password" required>
    </p>
    <button class="btn primary">Opslaan</button>
  </form>
  <form method="post"><button class="btn secondary" name="x" value="logout">Uitloggen</button></form>
</div>