<?php
// Learn-o-Pet · Stage 4 reading screen (no voice recognition yet)

$story = require __DIR__ . '/story.php';

$total = count($story['sentences']);
$e = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

// Exit placeholder: swap this for a redirect to your home / stage-select page.
if (isset($_GET['exit'])): ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Learn-o-Pet</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
  <main class="app app--center">
    <section class="card done">
      <h1>You left the lesson</h1>
      <p>Your place in Stage <?= (int)$story['stage'] ?> is not saved yet.</p>
      <a class="btn btn--primary" href="index.php">Back to the story</a>
    </section>
  </main>
</body>
</html>
<?php exit; endif; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Stage <?= (int)$story['stage'] ?> · <?= $e($story['title']) ?> · Learn-o-Pet</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
  <main class="app" id="app">

    <header class="topbar">
      <span class="brand">Learn-o-Pet</span>
      <h1 class="stage-title">Stage <?= (int)$story['stage'] ?> · <?= $e($story['title']) ?></h1>
      <button class="btn btn--small" id="exitBtn" type="button">Exit</button>
    </header>

    <div class="progress" role="progressbar" aria-label="Reading progress"
         aria-valuemin="0" aria-valuemax="<?= $total ?>" aria-valuenow="1" id="progress">
      <div class="progress__fill" id="progressFill" style="width: <?= round(100 / $total, 1) ?>%"></div>
    </div>
    <p class="count" id="count" aria-live="polite">Sentence 1 of <?= $total ?></p>

    <section class="reader" id="reader">
      <div class="picture" aria-label="Story picture">
        <?php if ($story['image']): ?>
          <img src="<?= $e($story['image']) ?>" alt="">
        <?php else: ?>
          <span>Story picture</span>
        <?php endif; ?>
      </div>

      <div class="text">
        <p class="prev" id="prev" hidden><span class="tick" aria-hidden="true">✓</span><span id="prevText"></span></p>

        <p class="current" id="current"><?= $e($story['sentences'][0]) ?></p>

        <p class="upcoming" id="upcoming" aria-hidden="true"><?= $e($story['sentences'][1] ?? '') ?></p>

        <p class="feedback" id="feedback" aria-live="polite"></p>
      </div>
    </section>

    <section class="controls" id="controls">
      <button class="btn btn--side" id="listenBtn" type="button">Listen</button>

      <div class="mic-wrap">
        <button class="mic" id="micBtn" type="button" aria-pressed="false" aria-label="Microphone">MIC</button>
        <span class="mic-hint" id="micHint">Tap, then read the sentence aloud</span>
      </div>

      <button class="btn btn--side" id="nextBtn" type="button">Next sentence</button>
    </section>

  </main>

  <dialog class="dialog" id="exitDialog">
    <h2>Leave this story?</h2>
    <p>Your place in the story will not be saved.</p>
    <div class="dialog__actions">
      <button class="btn" id="stayBtn" type="button">Keep reading</button>
      <a class="btn btn--primary" href="index.php?exit=1">Exit</a>
    </div>
  </dialog>

  <script>
    // Data from PHP to JavaScript
    window.STORY = <?= json_encode([
        'sentences' => $story['sentences'],
        'nextUrl'   => 'questions.php',
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>"></script>
</body>
</html>
