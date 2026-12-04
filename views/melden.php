<!--//* info: card voor het melden van defecten-->

<div class="card">
  <h3><img src="assets/icons/warning2.png" alt=""> Melden dat <?=h(label($melden))?> niet werkt?</h3>
  <div class="mut">Het personeel krijgt hier direct bericht van.</div>
  <form method="post"><button class="btn action" name="x" value="report:<?=h($melden)?>">Ja, melden</button> <button class="btn secondary" href="index.php">Annuleren</button></form>
</div>