# Film Index

A Python tool that checks a movie CSV and creates a searchable HTML report plus a genre summary for spreadsheets. The report works offline, with no server or external libraries.

![Film Index report with genre and decade charts](preview.jpg)

## Run

Use Python 3.10 or newer. From the root of the **film-projects** branch, run the commands below. On Windows, use `py` if that is how Python is installed.

```sh
cd movie-report
python report.py
python -m unittest -v
```

Open `output/report.html` in a browser. Choose a bar to filter the list, search for a director, change the sort order, or open **Data notes** to see the records that needed attention. The top charts always summarize the complete file. The count and mean above the table follow the filters.

Open `output/genres.csv` for each genre's film count, mean rating and highest-rated film. Ties use alphabetical order by title.

## Check a result

The repository's [CSV snapshot](../imdb_top_250_movies.csv) contains 250 films in 21 genres. Selecting Drama returns 185 films. One record has no release year. The film stays in the overall mean and appears under **Unknown** in the decade chart. Genre totals can exceed 250 because one movie can have multiple genres.

## Use another file

```sh
python report.py my_films.csv --out my_report
```

Use a UTF-8 CSV with the following header and one row per movie. Quote fields containing commas.

```csv
Title,Release Year,Rating,Director(s),Genre(s),URL
Demo Film,2021,7.5,Sam,"Drama, Comedy",
```

- The URL column is optional. When present, its value identifies a film. Otherwise the tool uses the title and year. It keeps the first valid entry for each key.
- Rows without a title or with a rating outside 0–10 are skipped and listed in the notes. A missing director becomes Unknown. Missing genres become Unclassified.
- A year must be a four-digit number from 1880 onward. Repeated genre labels within the same film count once.
- Run the tool in a new output folder to keep an earlier report. Regeneration replaces the HTML and CSV files in the chosen output folder.

[report.py](report.py) reads the data and calculates the genre summary. [template.html](template.html) contains the browser filters and charts. The full set of valid records is embedded in the HTML file, so use only data you intend to include when sharing it.

This is an AI-assisted practice project.
