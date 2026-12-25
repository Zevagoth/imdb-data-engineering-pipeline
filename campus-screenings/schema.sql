PRAGMA foreign_keys = ON;

CREATE TABLE students (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE movies (
    id INTEGER PRIMARY KEY,
    title TEXT NOT NULL,
    year INTEGER NOT NULL,
    director TEXT NOT NULL,
    UNIQUE (title, year)
);

-- A slot represents one campus time block. Films in different rooms can overlap.
CREATE TABLE slots (
    id INTEGER PRIMARY KEY,
    day TEXT NOT NULL,
    starts TEXT NOT NULL,
    UNIQUE (day, starts)
);

CREATE TABLE screenings (
    id INTEGER PRIMARY KEY,
    movie_id INTEGER NOT NULL REFERENCES movies(id),
    slot INTEGER NOT NULL REFERENCES slots(id),
    room TEXT NOT NULL,
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    UNIQUE (slot, room)
);

CREATE TABLE bookings (
    student_id INTEGER NOT NULL REFERENCES students(id),
    screening_id INTEGER NOT NULL REFERENCES screenings(id),
    PRIMARY KEY (student_id, screening_id)
);
CREATE INDEX bookings_by_screening ON bookings(screening_id);

INSERT INTO students VALUES (1,'Dana'), (2,'Omar'), (3,'Salma'), (4,'Zaid');

INSERT INTO movies VALUES
    (1,'Interstellar',2014,'Christopher Nolan'),
    (2,'Whiplash',2014,'Damien Chazelle'),
    (3,'City Lights',1931,'Charles Chaplin'),
    (4,'The Grand Budapest Hotel',2014,'Wes Anderson'),
    (5,'12 Angry Men',1957,'Sidney Lumet');

INSERT INTO slots VALUES
    (1,'Sunday','16:00'), (2,'Monday','15:00'), (3,'Tuesday','17:00'),
    (4,'Wednesday','15:00'), (5,'Thursday','16:00');

INSERT INTO screenings VALUES
    (1,1,1,'Hall A',4), (2,2,1,'Studio B',3), (3,3,2,'Hall A',5),
    (4,4,3,'Studio B',2), (5,5,4,'Hall A',4), (6,2,5,'Studio B',3);

INSERT INTO bookings VALUES (2,1),(3,1),(4,2),(1,3),(2,4),(3,4),(4,5),(2,6),(3,6);
