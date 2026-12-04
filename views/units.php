<!--//* regelt de foutmelden logica. tikt toggle tussen defect melden en oplossen in admin, alleen defect melding voor gasten-->
<!--//todo: uitleg tikken in ieder geval voor gasten, misschien beter voor ook voor personeel-->
<div class="units">
<?php foreach($S['u'][$g] as $i=>$werkt): $k=$g.$i; $n=$i+1; $c=$werkt?'available':'error'; ?>
  <?php if($mode=='admin'): ?>
    <button class="btn mini <?=$c?>" name="x" value="defect:<?=$k?>:<?=$werkt?'on':'off'?>"><?=$n?></button>
  <?php elseif($werkt): ?>
    <a class="available" href="?melden=<?=$k?>"><?=$n?> ✓</a>
  <?php else: ?>
    <b class="error"><?=$n?> ✕</b>
  <?php endif ?>
<?php endforeach ?>
</div>
