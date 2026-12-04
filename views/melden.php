<!--//* info: keuze uit onderhoudsverzoek of defectmelding-->

<div class="card">
  <h3><img src="assets/icons/warning2.png" alt=""> Probleem melden: <?=h(label($melden))?></h3>
  <p id="report-help">Kies wat er aan de hand is.</p>
  <form method="post" aria-describedby="report-help" style="display:flex">
    <button class="btn action" name="x" value="report:<?=h($melden)?>:maintenance">Verzoek onderhoud</button>
    <button class="btn error" name="x" value="report:<?=h($melden)?>:defect">Defect melden</button>
    <button class="btn secondary" href="index.php">Annuleren</button>
  </form>
</div>