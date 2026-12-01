<?php
$story = require __DIR__ . '/story.php';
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
$total = count($questions);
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
  <main class="app" id="app">

    <header class="qhead">
      <span class="brand">Learn-o-Pet</span>
      <h1 class="stage-title" id="qCount" aria-live="polite">Question 1 of <?= $total ?></h1>
      <span class="tag" id="qTag"></span>
      <div class="progress" role="progressbar" aria-label="Question progress"
           aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="1" id="progress">
        <div class="progress__fill" id="progressFill" style="width: <?= round(100 / $total, 1) ?>%"></div>
      </div>
    </header>

    <section class="quiz" id="quiz">
      <h2 class="question" id="qText"></h2>

      <div class="options" id="options"></div>

      <p class="hintbox" id="hintBox" role="status" hidden></p>

      <div class="actions">
        <button class="btn btn--wide" id="rereadBtn" type="button">Read the story again</button>
        <button class="btn btn--primary btn--wide" id="mainBtn" type="button" disabled>Check answer</button>
      </div>
    </section>

    <section class="card done" id="results" hidden>
      <h2>Questions finished</h2>
      <p id="resultText"></p>
      <a class="btn btn--primary" href="index.php">Read the story again</a>
    </section>
  </main>

  <p class="build" id="build">page v5</p>

  <dialog class="dialog dialog--story" id="storyDialog">
    <h2><?= $e($story['title']) ?></h2>
    <p class="passage"><?= $e(implode(' ', $story['sentences'])) ?></p>
    <div class="dialog__actions">
      <button class="btn btn--primary" id="closeStory" type="button">Back to the question</button>
    </div>
  </dialog>

  <script>
    window.QUIZ = <?= json_encode([
        'questions' => $questions,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <script src="questions.js?v=<?= filemtime(__DIR__ . '/questions.js') ?>"></script>
</body>
</html>
