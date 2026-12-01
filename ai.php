<?php
// AI story generator: asks the model for JSON, checks it, and converts it to
// the same structure as story.php. No learner data is ever sent.

require_once __DIR__ . '/images.php';

const AI_QUESTION_PLAN = [
    ['literal', 'Right There'],
    ['literal', 'Think and Search'],
    ['inferential', 'Author and Me'],
    ['inferential', 'Author and Me'],
    ['critical', 'On My Own'],
];

function ai_config(): array
{
    $file = __DIR__ . '/config.local.php';
    $local = is_file($file) ? require $file : [];
    return (is_array($local) ? $local : []) + [
        'key'   => '',
        'url'   => 'https://api.groq.com/openai/v1/chat/completions',
        'model' => 'openai/gpt-oss-120b',
        'stt_url'   => 'https://api.groq.com/openai/v1/audio/transcriptions',
        'stt_model' => 'whisper-large-v3',
        'pixabay_key' => '', // story pictures (images.php)
        'pixabay_url' => 'https://pixabay.com/api/',
        // Shared story pool (db.php). Off until it is finished and tested.
        'db'          => false,
        'db_path'     => dirname(__DIR__) . '/learn-o-pet-data/app.sqlite', // outside the site folder
        'db_approval' => true, // students only get stories a teacher approved
    ];
}

function ai_enabled(): bool
{
    return ai_config()['key'] !== '' && function_exists('curl_init');
}

// The story for this visitor: the AI one if there is one, otherwise story.php.
function current_story(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    return $_SESSION['story'] ?? require __DIR__ . '/story.php';
}

function ai_prompt(): string
{
    $topics = ['a pet', 'a rainy day', 'a garden', 'a lost toy', 'a school day', 'a family meal',
        'a trip to the market', 'a new friend', 'a bird', 'a birthday', 'the beach', 'helping a neighbor'];
    $topic = $topics[array_rand($topics)];
    return <<<PROMPT
Write an original reading lesson for an 8-year-old Grade 3 student in the Philippines who is learning to read English. Topic: $topic.
Story: exactly 8 short sentences, at most 11 simple words each, no digits or hyphens, common easy-to-say names, with a clear beginning, problem and kind ending.
It must be safe for young children: no violence, fear, brands, religion, politics or romance.

Reply with only a JSON object in this shape:
{"title": "...", "sentences": ["8 strings"], "image_search": [["specific", "broader", "word"], ["specific", "broader", "word"], ["specific", "broader", "word"]], "questions": [5 objects]}

image_search: 3 lists, for drawings of the beginning (sentences 1-3), middle (4-6) and end (7-8) of the story.
Each list has 3 short English searches for one common thing, animal or place in that part, from 2 words down to 1.
The 3 lists must be about different things. Use clear words: "food market" or "fruit stall", never just "market"; "park bench", never just "park".
No names, people, colors or anything that answers a question. Example list: ["kite flying", "toy kite", "kite"]

Questions 1 to 4 are multiple choice:
{"text": "...", "options": [{"text": "...", "correct": true}, {"text": "...", "correct": false}, {"text": "...", "correct": false}, {"text": "...", "correct": false}], "hints": ["hint 1", "more helpful hint 2"], "explain": "why the correct answer is right"}
Each has exactly 4 different options and exactly 1 correct one. Wrong options must be clearly wrong for this story.
Never mention option letters or positions. Hints must not give away the answer.
Question 1: literal, the answer is in one sentence.
Question 2: literal, the answer needs two sentences together.
Questions 3 and 4: inferential, the answer is implied by clues in the story.
Question 5: critical, an opinion question about a choice in the story, with no right answer: {"text": "..."}
PROMPT;
}

function ai_text($value, int $max): string
{
    $s = is_string($value) ? trim($value) : '';
    if ($s === '' || mb_strlen($s) > $max) {
        throw new RuntimeException('Missing or overlong text');
    }
    return $s;
}

function ai_list($value, int $count, string $name): array
{
    if (!is_array($value) || !array_is_list($value) || count($value) !== $count) {
        throw new RuntimeException("Expected $count $name");
    }
    return $value;
}

// Turns the model's JSON into the story.php structure, or throws if anything is off.
function parse_story(string $json): array
{
    $d = json_decode($json, true);
    if (!is_array($d)) throw new RuntimeException('Not valid JSON');

    // Optional: a story without usable searches just has no picture
    $searches = [];
    foreach (array_slice(is_array($d['image_search'] ?? null) ? $d['image_search'] : [], 0, 3) as $list) {
        $scene = [];
        foreach (array_slice(is_array($list) ? $list : [], 0, 3) as $q) {
            if (is_string($q) && preg_match('/^[a-z][a-z ]{1,39}$/i', trim($q))) $scene[] = strtolower(trim($q));
        }
        $searches[] = $scene;
    }

    $sentences = [];
    foreach (ai_list($d['sentences'] ?? null, 8, 'sentences') as $s) {
        $sentences[] = ai_text($s, 120);
    }

    $questions = [];
    foreach (ai_list($d['questions'] ?? null, 5, 'questions') as $i => $q) {
        if (!is_array($q)) throw new RuntimeException('Bad question');
        [$type, $qar] = AI_QUESTION_PLAN[$i];
        $base = ['type' => $type, 'qar' => $qar, 'text' => ai_text($q['text'] ?? null, 200)];

        if ($type === 'critical') {
            $questions[] = $base + [
                'format'      => 'open',
                'placeholder' => 'Type your answer here…',
                'thanks'      => 'Thank you for sharing your thinking. There is no one right answer here.',
            ];
            continue;
        }

        $texts = [];
        $right = [];
        foreach (ai_list($q['options'] ?? null, 4, 'options') as $o) {
            if (!is_array($o) || !is_bool($o['correct'] ?? null)) throw new RuntimeException('Bad option');
            $t = ai_text($o['text'] ?? null, 100);
            $texts[] = $t;
            if ($o['correct']) $right[] = $t;
        }
        if (count($right) !== 1) throw new RuntimeException('Expected one correct option');
        if (count(array_unique(array_map('mb_strtolower', $texts))) !== 4) {
            throw new RuntimeException('Repeated options');
        }
        shuffle($texts);

        $hints = [];
        foreach (ai_list($q['hints'] ?? null, 2, 'hints') as $h) $hints[] = ai_text($h, 200);

        $questions[] = $base + [
            'options' => $texts,
            'answer'  => array_search($right[0], $texts, true),
            'hints'   => $hints,
            'explain' => ai_text($q['explain'] ?? null, 250),
        ];
    }

    return [
        'stage'     => 4,
        'title'     => ai_text($d['title'] ?? null, 60),
        'image'     => null,
        'image_search' => $searches,
        'sentences' => $sentences,
        'questions' => $questions,
        'source'    => 'ai',
    ];
}

function ai_request(): string
{
    $c = ai_config();
    $ch = curl_init($c['url']);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . $c['key']],
        CURLOPT_POSTFIELDS     => json_encode([
            'model'                 => $c['model'],
            'messages'              => [['role' => 'user', 'content' => ai_prompt()]],
            'response_format'       => ['type' => 'json_object'],
            'max_completion_tokens' => 2800,
        ]),
    ]);
    if (defined('CURLSSLOPT_NATIVE_CA')) {
        curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA); // use Windows' certificates
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($body === false) throw new RuntimeException('Connection failed: ' . curl_error($ch));
    if ($code !== 200) throw new RuntimeException("AI service returned HTTP $code", $code);
    $content = json_decode($body, true)['choices'][0]['message']['content'] ?? null;
    if (!is_string($content)) throw new RuntimeException('Empty AI response');
    return $content;
}

// Tries twice, then gives up (null) so the caller can use story.php.
function generate_story(): ?array
{
    for ($try = 1; $try <= 2; $try++) {
        try {
            return with_image(parse_story(ai_request()));
        } catch (RuntimeException $e) {
            error_log("AI story attempt $try: " . $e->getMessage());
            if (in_array($e->getCode(), [401, 403, 429], true)) break; // retrying will not help
        }
    }
    return null;
}
