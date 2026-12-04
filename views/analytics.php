<?php
$analyticsPath = __DIR__ . '/../data/analytics-sample.json';
$analyticsJson = file_get_contents($analyticsPath);
if ($analyticsJson === false)
  throw new RuntimeException('Analytics sample data could not be read: ' . $analyticsPath);

$analyticsData = json_decode($analyticsJson, true, 512, JSON_THROW_ON_ERROR);
$hourlyTraffic = $analyticsData['hourly_traffic'] ?? null;
$weeklyTraffic = $analyticsData['weekly_traffic'] ?? null;
$monthlyTraffic = $analyticsData['monthly_traffic'] ?? null;
if (
  !is_array($hourlyTraffic) || count($hourlyTraffic) !== 24 ||
  !is_array($weeklyTraffic) || count($weeklyTraffic) !== 7 ||
  !is_array($monthlyTraffic) || count($monthlyTraffic) !== 12
) {
  throw new UnexpectedValueException('Analytics sample data must contain 24 hourly, 7 weekly, and 12 monthly values.');
}
foreach ([$hourlyTraffic, $weeklyTraffic, $monthlyTraffic] as $series) {
  foreach ($series as $value) {
    if (!is_int($value) || $value < 0 || $value > 100) {
      throw new UnexpectedValueException('Analytics sample values must be integers between 0 and 100.');
    }
  }
}
$hourlyTraffic = array_values($hourlyTraffic);
$busiestHour = array_search(max($hourlyTraffic), $hourlyTraffic, true);
$busiestDay = array_search(max($weeklyTraffic), $weeklyTraffic, true);
$busiestMonth = array_search(max($monthlyTraffic), $monthlyTraffic, true);
?>
<section class="analytics" aria-labelledby="analytics-title">
    <h2 id="analytics-title" class="analytics-title"><span class="analytics-title__icon"
        aria-hidden="true"></span>Drukte-statistieken</h2>
    <p class="analytics-notice">Voorbeeldweergave: deze grafieken gebruiken fictieve gegevens. Er wordt nog geen
      historische drukte opgeslagen.</p>
  <div class="analytics-grid">
    <article class="card analytics-card analytics-card--wide">
      <h3>Gemiddelde drukte per uur</h3>
      <p class="mut">Voorbeeld van een gemiddelde dag · drukte-index van 0 tot 100</p>
      <div class="analytics-hourly" role="img"
        aria-label="Fictieve gemiddelde drukte per uur. Drukste uur: <?= sprintf('%02d:00', $busiestHour) ?>, met een index van <?= $hourlyTraffic[$busiestHour] ?>.">
        <?php foreach ($hourlyTraffic as $hour => $value): ?>
          <div class="analytics-hourly__column" title="<?= sprintf('%02d:00 – index %d', $hour, $value) ?>">
            <span style="height:<?= $value ?>%"></span>
          </div>
        <?php endforeach ?>
      </div>
      <div class="analytics-hourly__axis" aria-hidden="true">
        <?php for ($hour = 0; $hour < 24; $hour += 3): ?><span><?= sprintf('%02d:00', $hour) ?></span><?php endfor ?>
      </div>
    </article>

    <article class="card analytics-card">
      <h3>Gemiddelde drukte per weekdag</h3>
      <p class="mut">Gemiddelde index per dag · maandag tot zondag</p>
      <div class="analytics-bars">
        <?php foreach ($weeklyTraffic as $day => $value): ?>
          <div class="analytics-bars__row">
            <span><?= h($day) ?></span>
            <div class="analytics-bars__track" role="progressbar" aria-label="<?= h($day) ?>: index <?= $value ?> van 100"
              aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $value ?>">
              <span style="width:<?= $value ?>%"></span>
            </div>
            <strong><?= $value ?></strong>
          </div>
        <?php endforeach ?>
      </div>
      <p class="analytics-highlight">Drukste dag: <strong><?= h($busiestDay) ?></strong></p>
    </article>

    <article class="card analytics-card">
      <h3>Drukste maanden van het jaar</h3>
      <p class="mut">Gemiddelde index per maand · januari tot december</p>
      <div class="analytics-bars">
        <?php foreach ($monthlyTraffic as $month => $value): ?>
          <div class="analytics-bars__row">
            <span><?= h($month) ?></span>
            <div class="analytics-bars__track" role="progressbar" aria-label="<?= h($month) ?>: index <?= $value ?> van 100"
              aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $value ?>">
              <span style="width:<?= $value ?>%"></span>
            </div>
            <strong><?= $value ?></strong>
          </div>
        <?php endforeach ?>
      </div>
      <p class="analytics-highlight">Drukste maand: <strong><?= h($busiestMonth) ?></strong></p>
    </article>
  </div>
</section>