<?php
declare(strict_types=1);
require_once __DIR__ . '/../Club.php';
header('Cache-Control: no-store');
$path = __DIR__ . '/../club.sqlite';
if (!is_file($path)) {
    http_response_code(503);
    exit('Run php setup.php from the campus-screenings folder first.');
}
$club = new Club(new PDO('sqlite:' . $path));
$rows = $club->attendance();
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    exit;
}
$student = filter_input(INPUT_GET, 'student', FILTER_VALIDATE_INT);
if (!isset($club->students()[$student])) {
    $student = 1;
}
$total = array_sum(array_column($rows, 'capacity'));
$reserved = array_sum(array_column($rows, 'reserved'));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Seat report · Campus Film Club</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header><div class="wrap top">
  <strong><span class="logo" aria-hidden="true">◉</span> Campus Film Club</strong>
  <a href="./?student=<?= $student ?>">← Back to screenings</a>
</div></header>
<main class="wrap">
  <p class="kicker">Seat report &nbsp; / &nbsp; Demo week</p>
  <h1><?= $reserved ?> of <?= $total ?> seats reserved</h1>
  <p class="sub">Totals reflect reservations across all demo profiles. <a href="?format=json">View JSON</a></p>
  <?php foreach ($rows as $row): ?>
    <article class="summary">
      <div>
        <span class="time"><?= htmlspecialchars($row['day'] . ' · ' . $row['starts'] . ' / ' . $row['room']) ?></span>
        <h2><?= htmlspecialchars($row['title']) ?></h2>
      </div>
      <div>
        <label for="meter<?= $row['id'] ?>"><?= $row['reserved'] ?> of <?= $row['capacity'] ?> reserved</label>
        <progress id="meter<?= $row['id'] ?>" value="<?= $row['reserved'] ?>" max="<?= $row['capacity'] ?>"></progress>
      </div>
    </article>
  <?php endforeach ?>
</main>
</body>
</html>
