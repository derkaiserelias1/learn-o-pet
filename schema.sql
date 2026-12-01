-- Applied automatically by db.php, only when the database is switched on.
CREATE TABLE IF NOT EXISTS students (
    id           INTEGER PRIMARY KEY,
    class_code   TEXT NOT NULL,
    student_code TEXT NOT NULL, -- a code or nickname, not a full name
    pin_hash     TEXT NOT NULL,
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (class_code, student_code)
);

CREATE TABLE IF NOT EXISTS stories (
    id         INTEGER PRIMARY KEY,
    title      TEXT NOT NULL,
    body       TEXT NOT NULL, -- JSON in the story.php structure
    status     TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS stories_status ON stories (status);

CREATE TABLE IF NOT EXISTS reads (
    student_id  INTEGER NOT NULL REFERENCES students (id) ON DELETE CASCADE,
    story_id    INTEGER NOT NULL REFERENCES stories (id) ON DELETE CASCADE,
    started_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    finished_at TEXT,
    PRIMARY KEY (student_id, story_id)
);

CREATE TABLE IF NOT EXISTS results (
    id         INTEGER PRIMARY KEY,
    student_id INTEGER NOT NULL REFERENCES students (id) ON DELETE CASCADE,
    story_id   INTEGER NOT NULL REFERENCES stories (id) ON DELETE CASCADE,
    body       TEXT NOT NULL, -- JSON: quiz answers, tries, words not recognized
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
