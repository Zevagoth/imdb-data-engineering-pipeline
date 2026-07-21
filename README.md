# IMDB Data Engineering & ETL Pipeline

An end-to-end Data Engineering pipeline for scraping, processing, cleaning, and querying large-scale movie dataset (IMDB Top 250 & cast records).

---

## 📌 Project Overview

This project demonstrates a complete **ETL (Extract, Transform, Load)** pipeline built in Python and SQL to handle large relational datasets (8M+ records). The pipeline extracts movie data, cleans and validates schema integrity, merges relational entities, and executes analytical SQL queries to answer key business questions.

---

## 🛠️ Pipeline Architecture & Key Features

1. **Data Extraction & Web Scraping**: Scrapes IMDB Top 250 movies along with complete cast, crew, ratings, and production metadata.
2. **Data Cleaning & Transformation**:
   - Handles missing values, string sanitization, and data type conversions using **Pandas**.
   - Normalizes relational structures across movies, actors, directors, and genres.
3. **Data Storage & Querying**:
   - Joins multi-source data tables into relational schemas.
   - Executes analytical SQL queries for:
     - Genre-based rating distribution (Average, Min, Max)
     - Action movie ranking and performance filtering
     - Top-rated movies per genre breakdown

---

## 📁 Repository Structure

```
.
├── Assignment1.ipynb                 # Main Jupyter Notebook containing the full ETL pipeline
├── IMDB_Assignment_Report.docx       # Comprehensive project report & analytical documentation
├── full_cast_and_crew.csv            # Raw dataset: Cast & crew details
├── imdb_top_250_movies.csv           # Raw dataset: Top 250 movies
├── imdb_top_250_movies_metadata.csv  # Processed metadata
├── merged_movies_and_cast.csv        # Final consolidated relational dataset
└── query*.csv                        # Output analytical query result sets
```

---

## 🚀 How to Run

1. Clone the repository:
   ```bash
   git clone git@github.com:Zevagoth/imdb-data-engineering-pipeline.git
   cd imdb-data-engineering-pipeline
   ```
2. Open Jupyter Notebook:
   ```bash
   jupyter notebook Assignment1.ipynb
   ```
3. Run all cells to execute the extraction, transformation, and query benchmarking pipeline.

---

## 👤 Author

**Hisham Jawarneh**  
- Bachelor of Science in Data Science & Artificial Intelligence, Hashemite University  
- GitHub: [@Zevagoth](https://github.com/Zevagoth)  
- LinkedIn: [Hisham Jawarneh](https://www.linkedin.com/in/hisham-jawarneh-983670364/)
