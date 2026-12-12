-- SmartSetter schema (SQLite). Safe to run repeatedly.

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL CHECK (role IN ('admin', 'faculty')),
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS courses (
    code       TEXT PRIMARY KEY,
    name       TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Which courses a faculty member may add questions to (admins can access all)
CREATE TABLE IF NOT EXISTS user_courses (
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    course_code TEXT    NOT NULL REFERENCES courses (code) ON DELETE CASCADE,
    PRIMARY KEY (user_id, course_code)
);

-- Ordered list of question "slots" that make up a paper for a course.
-- A slot = unit (1-6) + cognitive level (R/U/A) + marks (2/4/6), e.g. 2R2.
CREATE TABLE IF NOT EXISTS blueprint_slots (
    course_code TEXT    NOT NULL REFERENCES courses (code) ON DELETE CASCADE,
    position    INTEGER NOT NULL,
    unit        INTEGER NOT NULL CHECK (unit BETWEEN 1 AND 6),
    level       TEXT    NOT NULL CHECK (level IN ('R', 'U', 'A')),
    marks       INTEGER NOT NULL CHECK (marks IN (2, 4, 6)),
    PRIMARY KEY (course_code, position)
);

CREATE TABLE IF NOT EXISTS questions (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    course_code TEXT    NOT NULL REFERENCES courses (code) ON DELETE CASCADE,
    unit        INTEGER NOT NULL CHECK (unit BETWEEN 1 AND 6),
    level       TEXT    NOT NULL CHECK (level IN ('R', 'U', 'A')),
    marks       INTEGER NOT NULL CHECK (marks IN (2, 4, 6)),
    semester    INTEGER,
    body        TEXT    NOT NULL,
    image_path  TEXT,
    author_id   INTEGER REFERENCES users (id) ON DELETE SET NULL,
    is_used     INTEGER NOT NULL DEFAULT 0,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_questions_pick
    ON questions (course_code, unit, level, marks, is_used);

CREATE TABLE IF NOT EXISTS documents (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    course_code   TEXT    NOT NULL REFERENCES courses (code) ON DELETE CASCADE,
    kind          TEXT    NOT NULL CHECK (kind IN ('curriculum', 'sample_paper')),
    title         TEXT    NOT NULL,
    stored_name   TEXT    NOT NULL,
    original_name TEXT    NOT NULL,
    mime          TEXT    NOT NULL,
    size_bytes    INTEGER NOT NULL,
    uploaded_by   INTEGER REFERENCES users (id) ON DELETE SET NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
