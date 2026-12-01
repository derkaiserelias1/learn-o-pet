<?php
// Placeholder for recording results. Keeps the last result in the session and
// appends one line per attempt to data/results.jsonl. Swap for a database later.
session_start();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data) || !isset($data['results']) || !is_array($data['results'])) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

$clean = [];
foreach ($data['results'] as $r) {
    $clean[] = [
        'id'        => (int)($r['id'] ?? 0),
        'type'      => substr((string)($r['type'] ?? ''), 0, 20),
        'attempts'  => (int)($r['attempts'] ?? 0),
        'hintsUsed' => (int)($r['hintsUsed'] ?? 0),
        'firstTry'  => (bool)($r['firstTry'] ?? false),
        'revealed'  => (bool)($r['revealed'] ?? false),
        'rereads'   => (int)($r['rereads'] ?? 0),
        'open'      => (bool)($r['open'] ?? false),
        'answer'    => mb_substr(trim((string)($r['answer'] ?? '')), 0, 500),
    ];
}

$story = $_SESSION['story'] ?? require __DIR__ . '/story.php';
$record = [
    'time'    => date('c'),
    'stage'   => $story['stage'],
    'title'   => $story['title'],
    'source'  => $story['source'] ?? 'built-in',
    'results' => $clean,
];
$_SESSION['last_result'] = $record;

$dir = __DIR__ . '/data';
if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
    @file_put_contents($dir . '/.htaccess', "Require all denied\n"); // Apache: keep the log private
}
if (is_dir($dir) && is_writable($dir)) {
    file_put_contents($dir . '/results.jsonl', json_encode($record) . "\n", FILE_APPEND | LOCK_EX);
}

echo json_encode(['ok' => true]);
