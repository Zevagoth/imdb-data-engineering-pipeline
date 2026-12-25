<?php
declare(strict_types=1);

final class Club
{
    public function __construct(private PDO $db)
    {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 3000');
    }

    public function students(): array
    {
        return $this->db->query('SELECT id, name FROM students ORDER BY id')
                        ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function schedule(int $student): array
    {
        $sql = <<<'SQL'
            SELECT s.*, t.day, t.starts, m.title, m.year, m.director,
                   s.capacity - COUNT(b.student_id) AS available,
                   COUNT(CASE WHEN b.student_id = :student THEN 1 END) AS booked
            FROM screenings s
            JOIN slots t ON s.slot = t.id
            JOIN movies m ON s.movie_id = m.id
            LEFT JOIN bookings b ON s.id = b.screening_id
            GROUP BY s.id
            ORDER BY s.slot, s.id
        SQL;
        $query = $this->db->prepare($sql);
        $query->execute(['student' => $student]);
        return $query->fetchAll();
    }

    public function attendance(): array
    {
        // Count only matches so screenings with no bookings show a zero.
        return $this->db->query(
            'SELECT s.id, m.title, t.day, t.starts, s.room, s.capacity,
                    COUNT(b.student_id) AS reserved
             FROM screenings s
             JOIN movies m ON m.id = s.movie_id
             JOIN slots t ON t.id = s.slot
             LEFT JOIN bookings b ON b.screening_id = s.id
             GROUP BY s.id
             ORDER BY s.slot, s.id'
        )->fetchAll();
    }

    public function reserve(int $student, int $screening): void
    {
        // Lock before reading availability so two requests cannot take the last seat.
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $shows = array_column($this->schedule($student), null, 'id');
            if (!isset($shows[$screening], $this->students()[$student])) {
                throw new DomainException('Choose a listed screening and student.');
            }
            $show = $shows[$screening];
            if ($show['booked']) {
                throw new DomainException('You already have a seat for this screening.');
            }
            if ($show['available'] <= 0) {
                throw new DomainException('This screening is full.');
            }
            foreach ($shows as $other) {
                if ($other['booked'] && $other['slot'] === $show['slot']) {
                    throw new DomainException('You already booked ' . $other['title'] . ' at this time.');
                }
            }
            $this->db->prepare('INSERT INTO bookings (student_id, screening_id) VALUES (?, ?)')
                     ->execute([$student, $screening]);
            $this->db->exec('COMMIT');
        } catch (Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    public function cancel(int $student, int $screening): void
    {
        $query = $this->db->prepare('DELETE FROM bookings WHERE student_id = ? AND screening_id = ?');
        $query->execute([$student, $screening]);
        if (!$query->rowCount()) {
            throw new DomainException('No matching reservation was found.');
        }
    }
}
