# Campus Screenings

A PHP and SQLite booking app for a university film club. Pick a demo student, reserve a place at a screening, or cancel a booking to release a seat. The programme uses five film titles from the [movie dataset](../imdb_top_250_movies.csv) and a fictional week of screenings.

![Weekly film schedule with remaining seats and booking controls](preview.jpg)

## Run locally

Use PHP 8.1 or newer with PDO SQLite enabled. No Composer packages or database server are required. From the root of the **film-projects** branch, run the following commands.

```sh
cd campus-screenings
php setup.php
php -S 127.0.0.1:8000 -t public
```

Open [the schedule](http://127.0.0.1:8000/) in your browser. On Windows, check that `php -m` lists `pdo_sqlite`. Run `php --ini` to find the active configuration file if the extension is missing.

## Try a booking

1. Start as Dana. Reserve **Interstellar** on Sunday at 16:00.
2. Check the other Sunday show. **Whiplash** is now unavailable because both films use the same time slot. The Thursday screening is still available.
3. Cancel **Interstellar** under **My bookings**. Its seat is returned and the Sunday conflict disappears.
4. Reserve the last Thursday seat, then switch to Zaid. That screening is full.
5. Check the [seat report](http://127.0.0.1:8000/attendance.php) or its [JSON output](http://127.0.0.1:8000/attendance.php?format=json). Both use the same query.

## How it works

- [schema.sql](schema.sql) creates students, movies, slots, screenings and bookings. A film can have several screenings. A booking links a student to one screening. The two IDs form the primary key.
- [Club.php](Club.php) checks availability and conflicts inside a SQLite write transaction. A second writer must wait for the first reservation before checking the remaining seats.
- A left join keeps empty screenings in the report. Counting the joined student ID gives zero for an empty screening.
- [public/index.php](public/index.php) processes forms and redirects after successful POST requests. The database stays outside the public folder.

Run `php test.php` to test the booking rules in memory. To restore the initial demo, stop the server, move `club.sqlite` to a backup location and run `php setup.php` again.

## Limits

The student switcher is a demo control. Anyone using this local app can act as any of the four fictional profiles. It has no login or connection to a university. Time conflicts use fixed slots, so a real schedule with different film durations would need start and end times.

This is an AI-assisted practice project.
