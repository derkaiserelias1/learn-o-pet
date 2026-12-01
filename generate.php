<?php
// Called by the reading page: makes one AI story for this visitor's session.
require __DIR__ . '/ai.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ai_enabled()) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

session_start();
if (isset($_SESSION['story'])) {
    echo json_encode(['ok' => true]);
    exit;
}
session_write_close(); // do not block other pages while the AI works

set_time_limit(90);
$story = generate_story();

session_start();
// On failure keep the built-in story, so the page never loops or stays empty
$_SESSION['story'] = $story ?? require __DIR__ . '/story.php';
echo json_encode(['ok' => $story !== null]);
