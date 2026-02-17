# Tennis League (PHP + JSON)

Simple 4-week tennis singles league tracker.

## Run

```bash
cd tennis-league
php -S 0.0.0.0:8080
```

Open `http://localhost:8080`.

## Features

- 24-player roster split into 6 groups (from your provided sheet)
- Enter match scores (saved to `data/league.json`)
- Post substitute requests
- Auto week fixtures:
  - Week 1: `1 vs 4`, `2 vs 3`
  - Week 2: based on week 1 standings (`1 vs 2`, `3 vs 4`)
  - Week 3: based on week 1-2 standings (`1 vs 3`, `2 vs 4`)
  - Week 4: based on week 1-3 standings (`1 vs 2`, `3 vs 4`)

## Data

All mutable data is stored in JSON:

- `data/league.json`
