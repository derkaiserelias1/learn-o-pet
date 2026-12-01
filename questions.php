<?php
require __DIR__ . '/ai.php';
$story = current_story();
$e = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

$questions = [];
foreach ($story['questions'] as $i => $q) {
    $questions[] = [
        'id'          => $i + 1,
        'type'        => $q['type'],
        'format'      => $q['format'] ?? 'choice',
        'qar'         => $q['qar'],
        'text'        => $q['text'],
        'options'     => $q['options'] ?? [],
        'answer'      => $q['answer'] ?? null, // prototype: checked in the browser. Move to the server before real use.
        'hints'       => $q['hints'] ?? [],
        'explain'     => $q['explain'] ?? '',
        'placeholder' => $q['placeholder'] ?? '',
        'thanks'      => $q['thanks'] ?? '',
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Questions · <?= $e($story['title']) ?> · Learn-o-Pet</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
  <div id="root"></div>
  <noscript>Please turn on JavaScript to use Learn-o-Pet.</noscript>

  <script>
    // Data from PHP to React
    window.QUIZ = <?= json_encode([
        'title'     => $story['title'],
        'passage'   => implode(' ', $story['sentences']),
        'aiEnabled' => ai_enabled(),
        'questions' => $questions,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <script type="module" src="dist/app.js?v=<?= filemtime(__DIR__ . '/dist/app.js') ?>"></script>
</body>
</html>
