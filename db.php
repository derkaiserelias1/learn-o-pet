<?php
// Shared story pool (SQLite). OFF by default: nothing here opens or creates a
// database unless config.local.php has 'db' => true, the pdo_sqlite extension
// is loaded, and a student is signed in ($_SESSION['student_id']).
require_once __DIR__ . '/ai.php';

function db_enabled(): bool
{
    return ai_config()['db'] === true && extension_loaded('pdo_sqlite');
}

// Requires an active session.
function pool_active(): bool
{
    return db_enabled() && !empty($_SESSION['student_id']);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!db_enabled()) throw new RuntimeException('The database is switched off');

    $path = ai_config()['db_path'];
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0700, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    return $pdo;
}

function db_run(string $sql, array $args = []): PDOStatement
{
    $q = db()->prepare($sql);
    $q->execute($args);
    return $q;
}

/* ---------- Students ---------- */
function student_add(string $class, string $code, string $pin): int
{
    db_run('INSERT INTO students (class_code, student_code, pin_hash) VALUES (?, ?, ?)',
        [$class, $code, password_hash($pin, PASSWORD_DEFAULT)]);
    return (int)db()->lastInsertId();
}

// For the future login page, which must also limit repeated wrong PINs.
function student_login(string $class, string $code, string $pin): bool
{
    $row = db_run('SELECT id, pin_hash FROM students WHERE class_code = ? AND student_code = ?',
        [$class, $code])->fetch();
    if (!$row || !password_verify($pin, $row['pin_hash'])) return false;
    session_regenerate_id(true);
    unset($_SESSION['story'], $_SESSION['last_result']);
    $_SESSION['student_id'] = (int)$row['id'];
    return true;
}

/* ---------- Stories ---------- */
function story_save(array $story, string $status = 'pending'): int
{
    db_run('INSERT INTO stories (title, body, status) VALUES (?, ?, ?)', [
        $story['title'],
        json_encode($story, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        $status,
    ]);
    return (int)db()->lastInsertId();
}

function story_set_status(int $id, string $status): bool
{
    return db_run('UPDATE stories SET status = ? WHERE id = ?', [$status, $id])->rowCount() > 0;
}

function story_decode(array|false $row): ?array
{
    $story = $row ? json_decode($row['body'], true) : null;
    return is_array($story) ? ['pool_id' => (int)$row['id']] + $story : null;
}

// An unfinished story first, otherwise a random approved one not read before.
function pool_find(int $student): ?array
{
    $row = db_run("SELECT s.id, s.body FROM stories s
        JOIN reads r ON r.story_id = s.id AND r.student_id = ?
        WHERE s.status = 'approved' AND r.finished_at IS NULL
        ORDER BY r.started_at LIMIT 1", [$student])->fetch();

    $row = $row ?: db_run("SELECT s.id, s.body FROM stories s
        WHERE s.status = 'approved'
          AND NOT EXISTS (SELECT 1 FROM reads r WHERE r.story_id = s.id AND r.student_id = ?)
        ORDER BY RANDOM() LIMIT 1", [$student])->fetch();

    return story_decode($row);
}

// The next story for a student, or null to use the built-in one.
function pool_story(int $student): ?array
{
    try {
        $story = pool_find($student);
        // With approval on, students only ever get stories a teacher approved
        if (!$story && !ai_config()['db_approval'] && ai_enabled()) {
            $lock = fopen(ai_config()['db_path'] . '.lock', 'c');
            if ($lock === false) throw new RuntimeException('Cannot open the lock file');
            flock($lock, LOCK_EX); // one AI call at a time, even if a whole class opens at once
            try {
                $story = pool_find($student);
                if (!$story && ($made = generate_story())) {
                    $story = ['pool_id' => story_save($made, 'approved')] + $made;
                }
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
        if ($story) {
            db_run('INSERT OR IGNORE INTO reads (student_id, story_id) VALUES (?, ?)',
                [$student, $story['pool_id']]);
        }
        return $story;
    } catch (PDOException | RuntimeException | JsonException $e) {
        error_log('Story pool: ' . $e->getMessage());
        return null;
    }
}

function pool_finish(int $student, int $story, array $record): void
{
    try {
        db()->beginTransaction();
        db_run('UPDATE reads SET finished_at = CURRENT_TIMESTAMP
            WHERE student_id = ? AND story_id = ? AND finished_at IS NULL', [$student, $story]);
        db_run('INSERT INTO results (student_id, story_id, body) VALUES (?, ?, ?)',
            [$student, $story, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        db()->commit();
    } catch (PDOException | RuntimeException | JsonException $e) {
        if (db_enabled() && db()->inTransaction()) db()->rollBack();
        error_log('Story pool: ' . $e->getMessage());
    }
}
