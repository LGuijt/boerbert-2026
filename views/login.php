<!--//* info: login: gasten (pasnummer + pincode) en personeel/Bert (gebruikersnaam + wachtwoord)-->

<div class="card">
  <h3>🎫 Gasten</h3>
  <div class="mut">Log in met het nummer en de pincode van je pasje.</div>
  <form method="post">
    <input type="hidden" name="x" value="login_guest">
    <p><label for="pas">Pasnummer</label><br>
      <input id="pas" name="pas" inputmode="numeric" autocomplete="off" required autofocus></p>
    <p><label for="pin">Pincode (<?=PIN_LENGTH?> cijfers)</label><br>
      <input id="pin" type="password" name="pin" inputmode="numeric" pattern="[0-9]{<?=PIN_LENGTH?>}" maxlength="<?=PIN_LENGTH?>" autocomplete="off" required></p>
    <button class="btn p">Inloggen</button>
  </form>
</div>

<div class="card">
  <h3>🔧 Personeel en beheer</h3>
  <form method="post">
    <input type="hidden" name="x" value="login_staff">
    <p><label for="u">Gebruikersnaam</label><br>
      <input id="u" name="u" autocomplete="username" required></p>
    <p><label for="pw">Wachtwoord</label><br>
      <input id="pw" type="password" name="pw" autocomplete="current-password" required></p>
    <button class="btn p">Inloggen</button>
  </form>
</div>
