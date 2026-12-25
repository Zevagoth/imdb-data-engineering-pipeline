<?php
declare(strict_types=1);
require __DIR__ . '/Club.php';
$db = new PDO('sqlite::memory:');
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
$club = new Club($db);

function check(bool $ok, string $name): void {
    if (!$ok) {
        throw new RuntimeException($name);
    }
    echo "PASS $name\n";
}

function rejected(callable $action, string $reason): void {
    try {
        $action();
    } catch (DomainException $e) {
        check(str_contains($e->getMessage(), $reason), $reason);
        return;
    }
    throw new RuntimeException("Expected rejection: $reason");
}

function lookup(Club $club, int $id): array {
    return array_column($club->schedule(1), null, 'id')[$id];
}

check(count($club->schedule(1)) === 6, 'all six screenings');
check(lookup($club, 1)['available'] === 2, 'initial seats');
$club->reserve(1, 1);
check(lookup($club, 1)['booked'] === 1, 'booking saved');
rejected(fn() => $club->reserve(1, 1), 'already have a seat');
rejected(fn() => $club->reserve(1, 2), 'at this time');
rejected(fn() => $club->reserve(1, 4), 'full');
rejected(fn() => $club->reserve(1, 999), 'listed screening');
rejected(fn() => $club->reserve(999, 2), 'listed screening');
rejected(fn() => $club->cancel(4, 1), 'No matching reservation');
check(lookup($club, 1)['available'] === 1, 'failed requests preserve availability');
$club->cancel(1, 1);
check(lookup($club, 1)['available'] === 2, 'seat released');
$club->reserve(1, 2);
check(lookup($club, 2)['booked'] === 1, 'time slot reopened');
$club->reserve(1, 6);
rejected(fn() => $club->reserve(4, 6), 'full');
$club->cancel(1, 3);
check(lookup($club, 3)['available'] === 5, 'empty screening stays in the schedule');
$report = array_column($club->attendance(), null, 'id');
check($report[3]['reserved'] === 0, 'empty shows in the seat report');
check($report[6]['reserved'] === 3, 'last seat in the report');
check(!isset($report[6]['student_id']), 'report excludes student identifiers');
