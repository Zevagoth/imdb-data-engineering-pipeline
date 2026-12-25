"""Build an offline film catalogue and a genre summary from a movie CSV."""

import argparse
import csv
import json
from html import unescape
from collections import defaultdict
from pathlib import Path
from statistics import mean

HERE = Path(__file__).resolve().parent
COLUMNS = {"Title", "Release Year", "Rating", "Director(s)", "Genre(s)"}


def read_movies(stream):
    reader = csv.DictReader(stream)
    missing = COLUMNS.difference(reader.fieldnames or [])
    if missing:
        raise ValueError("Missing columns: " + ", ".join(sorted(missing)))

    films, notes, seen = [], [], set()
    for line, row in enumerate(reader, start=2):
        title = unescape(row["Title"] or "").strip()
        if not title:
            notes.append(f"Row {line} skipped: missing title.")
            continue
        try:
            rating = float(row["Rating"] or "")
            if not 0 <= rating <= 10:
                raise ValueError
        except ValueError:
            notes.append(f"Row {line} skipped: invalid rating for {title}.")
            continue

        year = (row["Release Year"] or "").strip()
        if not (year.isascii() and year.isdigit() and len(year) == 4 and int(year) >= 1880):
            year = None
        else:
            year = int(year)

        # The source includes a stable title URL. Other exports may omit it.
        url = (row.get("URL") or "").strip().rstrip("/")
        key = url or (title.casefold(), year)
        if key in seen:
            notes.append(f"Row {line} skipped: duplicate of {title}.")
            continue
        seen.add(key)
        if year is None:
            notes.append(f"Row {line} kept: {title} has an unknown release year.")
        genres = {g.strip() for g in (row["Genre(s)"] or "").split(",") if g.strip()}
        films.append({
            "title": title, "year": year, "rating": rating,
            "director": unescape(row["Director(s)"] or "").strip() or "Unknown",
            "genres": sorted(genres) or ["Unclassified"],
        })
    if not films:
        raise ValueError("No films with both a title and a valid rating.")
    return films, notes


def genre_summary(films):
    groups = defaultdict(list)
    for film in films:
        for genre in film["genres"]:
            groups[genre].append(film)
    rows = []
    for genre, group in groups.items():
        best = min(group, key=lambda f: (-f["rating"], f["title"].casefold()))
        rows.append({
            "genre": genre,
            "count": len(group),
            "average": round(mean(f["rating"] for f in group), 2),
            "top_title": best["title"],
            "top_rating": best["rating"],
        })
    return sorted(rows, key=lambda row: (-row["count"], row["genre"]))


def spreadsheet_cell(value):
    # Keep text fields from being interpreted as spreadsheet formulas.
    if isinstance(value, str) and value.lstrip().startswith(("=", "+", "-", "@")):
        return "'" + value
    return value


def build(source, target):
    with source.open(encoding="utf-8-sig", newline="") as stream:
        films, notes = read_movies(stream)
    summary = genre_summary(films)
    template = (HERE / "template.html").read_text(encoding="utf-8")
    data = {"films": films, "summary": summary, "notes": notes}
    # Protect the JSON script block even if a title contains a closing HTML tag.
    payload = json.dumps(data, ensure_ascii=False).replace("<", r"\u003c")
    output = target / "report.html"
    export = target / "genres.csv"
    if source.resolve() in (output.resolve(), export.resolve()):
        raise ValueError("Choose an output folder that does not overwrite the input.")
    target.mkdir(parents=True, exist_ok=True)
    output.write_text(template.replace("<!--DATA-->", payload), encoding="utf-8")
    with export.open("w", encoding="utf-8-sig", newline="") as stream:
        writer = csv.writer(stream)
        writer.writerow(summary[0].keys())
        for row in summary:
            writer.writerow([spreadsheet_cell(v) for v in row.values()])
    return len(films), len(summary), len(notes)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("source", type=Path, nargs="?", default=HERE.parent / "imdb_top_250_movies.csv")
    parser.add_argument("--out", type=Path, default=HERE / "output")
    args = parser.parse_args()
    try:
        films, genres, notes = build(args.source, args.out)
    except (OSError, ValueError, csv.Error) as error:
        parser.error(str(error))
    print(f"{films} films, {genres} genres, {notes} data notes")
    print(f"Open {args.out / 'report.html'} or {args.out / 'genres.csv'}")


if __name__ == "__main__":
    main()
