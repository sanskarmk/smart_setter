# SmartSetter

**Automated question-paper generation for colleges.** Faculty build a question bank per course, and SmartSetter assembles a formatted question paper from it and exports it as a PDF.

> A student project built with PHP and MySQL (Dec 2019 – Apr 2020). It won the **Best Paper Award** for technical paper presentation.

---

## What it does

- **Question bank per course:** add questions (text, optional image) to a course-specific table, each tagged with a level code and a semester.
- **Paper generation:** pick a course and generate a question paper from the bank, rendered to PDF in the browser or on the server.
- **Curriculum & sample papers:** upload, store and view course curriculum and sample question papers as PDFs, kept in the database as BLOBs.
- **Role-based screens:** a login page, an admin panel for managing users and courses, and a faculty area for managing questions.
- **Account basics:** registration, change password, logout.

## Tech stack

| Layer | Tools |
|---|---|
| Backend | PHP |
| Database | MySQL / MariaDB (InnoDB) |
| Frontend | HTML, CSS, JavaScript, Bootstrap, w3.css |
| PDF output | [dompdf](https://github.com/dompdf/dompdf) (server-side), pdfmake + html2canvas (client-side) |
| Login UI | Login_v6 template |

## Project layout

| Folder / file | Purpose |
|---|---|
| `Login_v6/` | Login page and login handler |
| `AdminPanel/` | Admin screens: add users, add courses, upload sample PDFs, generate question papers |
| `AddQUESTION/` | Add questions to a course's question bank |
| `adminmenu/`, `PRO/` | Faculty screens: change, update and delete questions; view curriculum and sample papers; change password |
| `generate_question_paper_module/` | Paper generation and PDF export |
| `pdf/` | Upload and view PDFs stored in the database |
| `menu/`, `logout/` | Navigation and session handling |
| `smart_setter.sql` | Database schema and seed data |
| `Project_database.docx` | Database design notes |

## Database

The schema in `smart_setter.sql` has:

- **One table per course** (for example `cm404e`, `cm502e`, `it303e`, `it501e`) holding `QUESTIONS`, an optional `IMAGE`, the author's `NAME` and `USERNAME`, `SEM`, a level code in `BIT`, and a `Flag`.
- **`coursetable`:** course code, course name and the level codes used.
- **`files_curriculum` and `files_samplepaper`:** the uploaded PDFs, stored as `longblob` with their MIME type and course.
- **`log_table`:** user logins with a designation (role) and the course allotted to each user.

## Getting started

You need PHP (7.x or later) and MySQL or MariaDB. XAMPP, MAMP or any LAMP stack works.

1. **Clone the repo** into your web server's document root (for example `htdocs/`).
   ```bash
   git clone https://github.com/sanskarmk/smart_setter.git
   ```
2. **Create the database** and import the schema.
   ```bash
   mysql -u root -p -e "CREATE DATABASE smart_setter"
   mysql -u root -p smart_setter < smart_setter.sql
   ```
3. **Set your database credentials** in the `DBPHP/DB.php` files. There are several copies, one per module (`AdminPanel/`, `PRO/`, `adminmenu/` and so on), so update each one.
4. **Open the app** in your browser at `http://localhost/smart_setter/Login_v6/Login_v6/index.html`.

## Known limitations

This is a learning project from my diploma years and has not been hardened for production. Before putting it on a public server, review:

- authentication and session handling, and how passwords are stored
- SQL queries (use prepared statements)
- database credentials, which should come from environment variables and not from files in the repo
- file-upload validation
- duplicated modules (several folders contain copies of the same pages)

## Roadmap ideas

- Consolidate the duplicated modules into one codebase
- Replace raw SQL with prepared statements and add password hashing
- Add a single question table with a course column, in place of one table per course
- Add a configurable paper blueprint (marks, sections, level mix)

## Author

**Sanskar Khandelwal** · [LinkedIn](https://linkedin.com/in/sanskarmk) · [Portfolio](https://sanskarmk.github.io)
