<details class="facility-usage">
  <summary class="btn">Bekijk gemiddeld gebruik per week</summary>
  <div class="facility-usage__content">
    <p class="facility-usage__note">Fictieve voorbeelddata van <?=h($chartData['period'])?>: gemiddeld aantal personen tegelijk aanwezig per uur. Balkhoogte loopt van 0 tot <?=h(number_format($chartData['scale_max'],1,',',''))?>.</p>
    <div class="facility-usage__rows" role="img" aria-label="Fictief gemiddeld gebruik van <?=h($chartFacilityName)?> per uur, berekend over de laatste 30 dagen (<?=h($chartData['period'])?>), voor maandag tot en met zondag. Balkhoogte: 0 tot <?=h(number_format($chartData['scale_max'],1,',',''))?> personen tegelijk aanwezig.">
      <?php foreach($chartData['days'] as $day=>$averages): ?>
        <div class="facility-usage__row" aria-hidden="true">
          <span class="facility-usage__day"><?=h($day)?></span>
          <span class="facility-usage__bars">
            <?php foreach($averages as $hour=>$average):
              $height = min(100,$average/$chartData['scale_max']*100);
              $tooltip = $day.' '.sprintf('%02d:00',$hour).': '.number_format($average,1,',','').' gemiddeld aanwezig';
            ?>
              <span class="facility-usage__bar" style="height:<?=$height?>%" title="<?=h($tooltip)?>"></span>
            <?php endforeach ?>
          </span>
        </div>
      <?php endforeach ?>
    </div>
    <div class="facility-usage__axis" aria-hidden="true">
      <?php for($hour=0;$hour<=24;$hour+=6): ?><span><?=sprintf('%02d',$hour)?></span><?php endfor ?>
    </div>
    <table class="visually-hidden">
      <caption>Fictief gemiddeld aantal personen tegelijk aanwezig bij <?=h($chartFacilityName)?> per uur en per weekdag, over de laatste 30 dagen (<?=h($chartData['period'])?>)</caption>
      <thead>
        <tr><th scope="col">Dag</th><?php for($hour=0;$hour<24;$hour++): ?><th scope="col"><?=sprintf('%02d:00',$hour)?></th><?php endfor ?></tr>
      </thead>
      <tbody>
        <?php foreach($chartData['days'] as $day=>$averages): ?>
          <tr><th scope="row"><?=h($day)?></th>
            <?php foreach($averages as $average): ?><td><?=h(number_format($average,1,',',''))?></td><?php endforeach ?>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
</details>
