<!--//* regelt de foutmelden logica. tikt toggle tussen defect melden en oplossen in admin, alleen defect melding voor gasten-->
<!--//todo: uitleg tikken in ieder geval voor gasten, misschien beter voor ook voor personeel-->
<div class="units">
<?php foreach(unit_states($g) as $i=>$werkt): $k=$g.$i; $n=$i+1; $c=$werkt?'available':'error'; ?>
  <?php if($mode=='admin'): ?>
    <button class="btn mini <?=$c?>" name="x" value="defect:<?=$k?>:<?=$werkt?'on':'off'?>"><?=$n?></button>
  <?php else: ?>
    <a class="btn mini <?=$c?>" href="?melden=<?=h($k)?>" aria-label="<?=h(UNITS[$g]['name'].' '.$n.($werkt?', werkt':', defect'))?>"><?=$n?> <?=$werkt?'✓':'✕'?></a>
  <?php endif ?>
<?php endforeach ?>
</div>
