import csv
import io
import tempfile
import unittest
from pathlib import Path

from report import build, genre_summary, read_movies, spreadsheet_cell

HEADER = "Title,Release Year,Rating,Director(s),Genre(s),URL\n"


class TestMovies(unittest.TestCase):
    def read(self, *lines):
        return read_movies(io.StringIO(HEADER + "\n".join(lines)))

    def test_duplicate_url(self):
        films, notes = self.read("A,1998,8,Ana,Comedy,x/", "B,1998,9,Ana,Comedy,x")
        self.assertEqual(len(films), 1)
        self.assertIn("duplicate", notes[0])

    def test_remakes(self):
        films, _ = self.read("A,1957,8,Ana,Crime,", "A,2001,7,Ali,Comedy,")
        self.assertEqual(len(films), 2)

    def test_year_is_optional(self):
        films, notes = self.read("A,,8,Ana,Drama,x")
        self.assertIsNone(films[0]["year"])
        self.assertIn("kept", notes[0])

    def test_bad_rows(self):
        films, notes = self.read(",1970,9,Sam,Crime,a", "B,2000,11,Sam,Crime,b",
                                 "C,1992,NaN,Sam,Drama,c", "D,2000,0,,,d")
        self.assertEqual(len(notes), 3)
        self.assertEqual(films[0]["genres"], ["Unclassified"])
        self.assertEqual(films[0]["rating"], 0)

    def test_genres_and_mean(self):
        films, _ = self.read('A,1990,8,Sam,"Crime, Crime, Drama",a', 'B,1999,9,Ali,Drama,b')
        drama, crime = genre_summary(films)
        self.assertEqual((drama["count"], drama["average"], drama["top_title"]), (2, 8.5, "B"))
        self.assertEqual(crime["count"], 1)

    def test_tie_breaker(self):
        films, _ = self.read("B,2000,8,Ana,Crime,x", "A,1998,8,Joe,Crime,y")
        self.assertEqual(genre_summary(films)[0]["top_title"], "A")

    def test_html_entities(self):
        films, _ = self.read("Sam&apos;s Film,1999,8,Sam &amp; Dana,Comedy,a")
        self.assertEqual(films[0]["title"], "Sam's Film")
        self.assertEqual(films[0]["director"], "Sam & Dana")

    def test_missing_columns(self):
        with self.assertRaisesRegex(ValueError, "Missing columns"):
            read_movies(io.StringIO("Title,Rating\nA,8\n"))

    def test_no_usable_input(self):
        with self.assertRaisesRegex(ValueError, "No films"):
            self.read("A,2000,invalid,Ana,Drama,y")

    def test_export(self):
        with tempfile.TemporaryDirectory() as tmp:
            folder = Path(tmp)
            source = folder / "input.csv"
            source.write_text(HEADER + 'سلام</script>,2000,8,Ana,Drama,a', encoding="utf-8-sig")
            self.assertEqual(build(source, folder), (1, 1, 0))
            page = (folder / "report.html").read_text(encoding="utf-8")
            self.assertNotIn("سلام</script>", page)
            self.assertIn(r"سلام\u003c/script>", page)
            with (folder / "genres.csv").open(encoding="utf-8-sig") as stream:
                self.assertEqual(next(csv.DictReader(stream))["top_title"], "سلام</script>")

    def test_csv_text(self):
        self.assertEqual(spreadsheet_cell("=test"), "'=test")
        self.assertEqual(spreadsheet_cell(7.8), 7.8)

    def test_protect_input(self):
        with tempfile.TemporaryDirectory() as tmp:
            folder = Path(tmp)
            source = folder / "genres.csv"
            source.write_text(HEADER + "A,2000,8,Ana,Drama,a", encoding="utf-8")
            with self.assertRaisesRegex(ValueError, "overwrite"):
                build(source, folder)


if __name__ == "__main__":
    unittest.main()
