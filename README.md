# SmartSetter

Question-paper generator for colleges. Faculty build a **question bank** tagged by unit, cognitive level and marks. Admins define a **blueprint** per course. One click produces a complete, randomised 70-mark paper and marks the chosen questions as used, so they are not repeated in the next paper.

Plain PHP 8 + PDO. No framework, no Composer. Runs on **SQLite out of the box** and on **PostgreSQL** by changing a few lines in `.env`.

> This repo is a clean rewrite of my 2019–20 college project (PHP + MySQL). The original is kept under the git tag `legacy-v1`.

| | |
|---|---|
| ![Dashboard](docs/screenshots/02-dashboard.png) | ![Question bank](docs/screenshots/03-questions.png) |
| ![Generated paper](docs/screenshots/06-generated-paper.png) | ![Blueprint editor](docs/screenshots/10-blueprint.png) |

## Features

- **Question bank**: add, edit, delete, search and filter by unit, level, marks and used/unused. Optional figure image per question.
- **Tag system**: every question is tagged like `2R4` = unit **2**, level **R**emember / **U**nderstand / **A**pply, **4** marks.
- **Blueprints**: each course has a list of 28 tags, one per paper slot. The editor validates tags and previews the resulting layout and total marks.
- **Paper generation**: picks a random unused question per slot, shows a print-ready paper (print CSS hides the app chrome), and marks the chosen questions used. When the bank runs dry it lists exactly which tags are missing, and an admin can reset the used flags.
- **Documents**: upload and download per-course curriculum and sample-paper PDFs.
- **Users and roles**: `admin` manages courses, blueprints and users; `faculty` only sees the courses allotted to them.
- **Safe by default**: prepared statements, escaped output, CSRF tokens on every form, hashed passwords, upload type and size checks.

### Paper layout

| Question | Slots | Marks each | Attempt | Marks |
|---|---|---|---|---|
| Q1 | 7 | 2 | any 5 | 10 |
| Q2, Q3, Q4 | 5 each | 4 | any 3 | 12 each |
| Q5, Q6 | 3 each | 6 | any 2 | 12 each |
| **Total** | | | | **70** |

## Quick start (SQLite)

Requirements: PHP 8.1+ with `pdo_sqlite` and `fileinfo`.

```bash
git clone https://github.com/sanskarmk/smart_setter.git
cd smart_setter

cp .env.example .env          # default config uses SQLite
php bin/migrate.php           # create tables
php bin/seed-demo.php         # optional: synthetic demo data
php -S localhost:8000 -t public
```

Open <http://localhost:8000>. Or use `make demo && make serve`.

Demo logins (created by the seeder, **change or delete them before any real use**):

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `admin123` |
| Faculty | `faculty` | `faculty123` |

Skip the seeder and create your own first user instead:

```bash
php bin/create-user.php alice 'a-long-password' admin
php bin/create-user.php bob   'another-password' faculty COURSE1,COURSE2
```

## Using PostgreSQL

Edit `.env`:

```ini
DB_DRIVER=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=smart_setter
DB_USER=smart_setter
DB_PASSWORD=change-me
DB_SSLMODE=prefer
```

Create the empty database and a user, then run the same commands as above:

```bash
createdb smart_setter          # or CREATE DATABASE in psql
php bin/migrate.php
php bin/seed-demo.php          # optional
```

Needs the `pdo_pgsql` PHP extension. `docker compose up -d` starts a matching throw-away PostgreSQL if you just want to try it.

## Configuration

All settings live in `.env` (see [`.env.example`](.env.example)). Real environment variables override the file.

| Key | Purpose | Default |
|---|---|---|
| `DB_DRIVER` | `sqlite` or `pgsql` | `sqlite` |
| `SQLITE_PATH` | SQLite file | `storage/smart_setter.sqlite` |
| `DB_HOST` `DB_PORT` `DB_NAME` `DB_USER` `DB_PASSWORD` `DB_SSLMODE` | PostgreSQL connection | |
| `UPLOAD_DIR` | where uploaded images and PDFs are stored | `storage/uploads` |
| `INSTITUTE_NAME` `INSTITUTE_SUBTITLE` `EXAM_TITLE` | header printed on the question paper | placeholder text |
| `APP_BASE_PATH` | set if served from a sub-folder, e.g. `/smart_setter/public` | empty |
| `APP_TIMEZONE`, `APP_ENV` | timezone, and `local` shows error details | |

## Project layout

```
bin/                CLI: migrate, seed-demo, create-user
database/schema/    sqlite.sql, pgsql.sql
database/demo/      demo PDFs used by the seeder
docs/screenshots/   images used in this README
public/             web root (point the server here)
  admin/            courses, blueprints, users (admin only)
  assets/           css, js
src/                application code (Auth, Database, Questions, PaperGenerator, ...)
templates/          shared HTML layout
storage/            SQLite file and uploads (git-ignored)
tests/run.php       dependency-free test runner
```

## Tests

```bash
php tests/run.php                                        # SQLite, throw-away DB
DB_DRIVER=pgsql DB_HOST=... DB_NAME=... DB_USER=... php tests/run.php   # PostgreSQL, empty DB
```

40 checks cover tag parsing, blueprints, paper generation (70 marks, no duplicates, used flags, exhaustion error), question and user validation, and cascades. GitHub Actions runs them on SQLite (PHP 8.1–8.3) and PostgreSQL 16. The UI was also verified end to end in a real browser on both databases.

## Security notes

- Serve only the `public/` folder. `src/`, `storage/` and `.env` must not be web-accessible.
- Put it behind HTTPS if it leaves your machine.
- Passwords are stored with `password_hash`; forms are CSRF-protected; all SQL is parameterised.
- There is no rate limiting on login. Add it at the proxy if you expose the app.

## Limitations

- Paper layout (7/5/5/5/3/3 slots) is fixed in `PaperGenerator::LAYOUT`; changing it means editing that constant.
- Papers are shown and printed from the browser; there is no PDF export.
- Questions are plain text plus one optional image.

## License

[MIT](LICENSE)
