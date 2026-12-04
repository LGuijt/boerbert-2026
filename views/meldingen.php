<!--//* info: defect meldingen-->
<?php if ($open): ?>
  <div class="alert">
    <div class="alert-kop">
      <img src="assets/icons/bell.png" alt=""><span><?= count($open) ?> open melding(en)</span>
    </div>
    <?php foreach ($open as $m): ?>
      <div class="row"><span><?= h($m['w']) ?> defect sinds <?= h($m['t']) ?></span><button class="btn secondary" name="x"
          value="defect:<?= h($m['k']) ?>:off">Opgelost</button></div>
    <?php endforeach ?>
  </div>
<?php else: ?>
  <div class="alert fine"><img src="assets/icons/check.png" alt=""><span>Geen openstaande meldingen</span></div><?php endif ?>