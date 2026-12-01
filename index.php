<?php
// Learn-o-Pet · Stage 4 reading screen

require __DIR__ . '/db.php';
session_start();
$_SESSION['reader'] = true; // lets this visitor use transcribe.php

if (isset($_GET['new']) || isset($_GET['builtin'])) {
    unset($_SESSION['story']);
    if (isset($_GET['builtin'])) $_SESSION['story'] = with_image(require __DIR__ . '/story.php');
    header('Location: index.php');
    exit;
}

$story = current_story();
$making = (ai_enabled() || pool_active()) && !isset($_SESSION['story']); // React then calls generate.php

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
  <title><?= $making ? 'Making your story · ' : '' ?>Stage <?= (int)$story['stage'] ?> · <?= $e($story['title']) ?> · Learn-o-Pet</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
  <div id="root"></div>
  <noscript>Please turn on JavaScript to use Learn-o-Pet.</noscript>

  <script>
    // Data from PHP to React
    window.MAKING = <?= json_encode($making) ?>;
    window.STORY = <?= json_encode([
        'stage'     => $story['stage'],
        'title'     => $story['title'],
        'image'     => $story['image'],
        'pictures'  => $story['pictures'] ?? [],
        'sentences' => $story['sentences'],
        'nextUrl'   => 'questions.php',
        'speech'    => ai_enabled(),
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  </script>
  <script type="module" src="dist/app.js?v=<?= filemtime(__DIR__ . '/dist/app.js') ?>"></script>
</body>
</html>
