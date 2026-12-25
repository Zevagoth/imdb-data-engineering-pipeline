<?php
declare(strict_types=1);
require_once __DIR__ . '/../Club.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
header('Cache-Control: no-store');

function escape(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$path = __DIR__ . '/../club.sqlite';
if (!is_file($path)) {
    http_response_code(503);
    exit('Run php setup.php from the campus-screenings folder first.');
}
$club = new Club(new PDO('sqlite:' . $path));
$students = $club->students();
$student = filter_input(INPUT_GET, 'student', FILTER_VALIDATE_INT) ?? 1;
if (!isset($students[$student])) {
    http_response_code(400);
    exit('Unknown demo student.');
}
$mine = ($_GET['view'] ?? '') === 'mine';
$url = '?student=' . $student . ($mine ? '&view=mine' : '');
$_SESSION['token'] ??= bin2hex(random_bytes(24));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['token'], $token)) {
        http_response_code(403);
        exit('Invalid form. Reload the schedule and try again.');
    }
    $id = filter_input(INPUT_POST, 'show', FILTER_VALIDATE_INT);
    try {
        if (!$id || !in_array($_POST['action'] ?? '', ['reserve', 'cancel'], true)) {
            throw new DomainException('Invalid booking request.');
        }
        if ($_POST['action'] === 'reserve') {
            $club->reserve($student, $id);
            $_SESSION['notice'] = 'Seat reserved for ' . $students[$student] . '.';
        } else {
            $club->cancel($student, $id);
            $_SESSION['notice'] = 'Reservation cancelled. The seat is available again.';
        }
    } catch (DomainException $error) {
        $_SESSION['notice'] = $error->getMessage();
    } catch (PDOException $error) {
        error_log($error->getMessage());
        $_SESSION['notice'] = 'Could not update the booking. Please try again.';
    }
    header('Location: ' . $url, true, 303);
    exit;
}
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$shows = $club->schedule($student);
$booked = array_filter($shows, fn($show) => $show['booked']);
$busy = array_column($booked, 'title', 'slot');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Campus Film Club · Screenings</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header><div class="wrap top">
  <strong><span class="logo" aria-hidden="true">◉</span> Campus Film Club</strong>
  <form method="get">
    <?php if ($mine): ?><input type="hidden" name="view" value="mine"><?php endif ?>
    <label for="student">Demo student</label>
    <select name="student" id="student">
    <?php foreach ($students as $id => $name): ?>
      <option value="<?= $id ?>" <?= $student === $id ? 'selected' : '' ?>><?= escape($name) ?></option>
    <?php endforeach ?>
    </select>
    <button>Switch</button>
  </form>
</div></header>
<main class="wrap">
  <p class="kicker">Campus cinema &nbsp; / &nbsp; Demo week</p>
  <h1><?= $mine ? 'My bookings' : 'This week on screen' ?></h1>
  <p class="sub">One seat per student per time slot. All screenings are free.</p>
  <nav aria-label="Schedule">
    <a <?= !$mine ? 'aria-current="page"' : '' ?> href="?student=<?= $student ?>">All screenings</a>
    <a <?= $mine ? 'aria-current="page"' : '' ?> href="?student=<?= $student ?>&amp;view=mine">My bookings (<?= count($booked) ?>)</a>
    <a href="attendance.php?student=<?= $student ?>">Seat report</a>
  </nav>
  <?php if ($notice): ?><p class="notice" role="status"><?= escape($notice) ?></p><?php endif ?>
  <?php if ($mine && !$booked): ?><p class="empty">No bookings for <?= escape($students[$student]) ?> yet. Pick a film in All screenings.</p><?php endif ?>
  <section aria-label="Film listings">
  <?php foreach ($mine ? $booked : $shows as $show):
    $reserved = (bool) $show['booked'];
    $conflict = !$reserved && isset($busy[$show['slot']]);
    $full = $show['available'] === 0;
    $disabled = !$reserved && ($full || $conflict);
  ?>
    <article>
      <div class="art film<?= $show['movie_id'] ?>" aria-hidden="true"></div>
      <div class="film">
        <span class="time"><?= escape($show['day']) ?> · <?= escape($show['starts']) ?> &nbsp; / &nbsp; <?= escape($show['room']) ?></span>
        <h2><?= escape($show['title']) ?></h2>
        <p><?= escape($show['director']) ?> · <?= $show['year'] ?></p>
      </div>
      <div class="action">
        <small>
          <?php if ($reserved): ?><b>✓ Reserved</b>
          <?php elseif ($conflict): ?>Same time as <?= escape($busy[$show['slot']]) ?>
          <?php elseif ($full): ?>No seats left
          <?php else: ?><?= $show['available'] ?> of <?= $show['capacity'] ?> seats left
          <?php endif ?>
        </small>
        <form method="post" action="<?= escape($url) ?>">
          <input type="hidden" name="token" value="<?= escape($_SESSION['token']) ?>">
          <input type="hidden" name="show" value="<?= $show['id'] ?>">
          <button name="action" value="<?= $reserved ? 'cancel' : 'reserve' ?>"
                  class="<?= $reserved ? 'cancel' : '' ?>" <?= $disabled ? 'disabled' : '' ?>>
            <?= $reserved ? 'Cancel booking' : ($conflict ? 'Time conflict' : ($full ? 'Full' : 'Reserve a seat')) ?>
          </button>
        </form>
      </div>
    </article>
  <?php endforeach ?>
  </section>
  <footer>Student project · Fictional schedule and demo profiles</footer>
</main>
</body>
</html>
