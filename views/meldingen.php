<!--//* info: defectmeldingen en onderhoudsverzoeken-->
<?php if($open): ?>
  <div class="alert"><b>🔔 <?=count($open)?> open melding(en)</b>
    <?php foreach($open as $m): ?>
      <div class="row">
        <span>
          <?php if(($m['type']??'defect')=='maintenance'): ?>
            Onderhoud gevraagd voor <?=h($m['w'])?> sinds <?=h($m['t'])?>
          <?php else: ?>
            <?=h($m['w'])?> defect sinds <?=h($m['t'])?>
          <?php endif ?>
        </span>
        <?php if(($m['type']??'defect')=='maintenance'): ?>
          <button class="btn" name="x" value="maintenance_done:<?=h($m['id']??'')?>">Afgehandeld</button>
        <?php else: ?>
          <button class="btn" name="x" value="defect:<?=h($m['k'])?>:off">Opgelost</button>
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </div>
<?php else: ?><div class="alert fine">✅ Geen openstaande meldingen</div><?php endif ?>