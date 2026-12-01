<?php
// Story pictures from Pixabay: drawings only, never photos. Off until
// config.local.php has a 'pixabay_key'. Only the search words are sent.
// Pictures are downloaded once and served from img/stories/.

const IMAGE_DIR = __DIR__ . '/img/stories';
const IMAGE_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const IMAGE_MAX_BYTES = 3 * 1024 * 1024;

function image_get(string $url): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER   => true,
        CURLOPT_CONNECTTIMEOUT   => 4,
        CURLOPT_TIMEOUT          => 8,
        CURLOPT_USERAGENT        => 'Mozilla/5.0 (compatible; StoryPictures/1.0)',
        CURLOPT_NOPROGRESS       => false,
        CURLOPT_XFERINFOFUNCTION => fn($c, $total, $now) => $now > IMAGE_MAX_BYTES ? 1 : 0,
    ]);
    if (defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($code === 200 && is_string($body)) return $body;
    error_log("Pixabay request failed: HTTP $code"); // never log the URL, it contains the key
    return null;
}

// Search results, kept for 24 hours as Pixabay asks.
function pixabay_search(string $query, string $type): array
{
    $c = ai_config();
    $cache = IMAGE_DIR . '/cache-' . md5("$type|$query") . '.json';
    if (is_file($cache) && filemtime($cache) > time() - 86400) {
        return json_decode(file_get_contents($cache), true) ?: [];
    }
    $body = image_get($c['pixabay_url'] . '?' . http_build_query([
        'key'         => $c['pixabay_key'],
        'q'           => $query,
        'image_type'  => $type,
        'orientation' => 'horizontal',
        'safesearch'  => 'true',
        'min_width'   => 600,
        'per_page'    => 30,
    ]));
    $hits = json_decode($body ?? '', true)['hits'] ?? null;
    if (!is_array($hits)) return [];
    file_put_contents($cache, json_encode($hits), LOCK_EX);
    return $hits;
}

function image_allowed($hit, string $query): bool
{
    if (!is_array($hit) || !is_int($hit['id'] ?? null) || !is_string($hit['webformatURL'] ?? null)) return false;
    // Drawings only: Pixabay's types are photo, illustration, vector/svg, ...
    if (!preg_match('/^(illustration|vector)/', (string)($hit['type'] ?? ''))) return false;
    if (!empty($hit['isAiGenerated']) || !empty($hit['isLowQuality'])) return false;
    if (($hit['isGRated'] ?? true) === false) return false;

    $tags = mb_strtolower((string)($hit['tags'] ?? ''));
    if (preg_match('/\b(ai[ -]generated|generative ai|photo|photography|sexy|gun|blood|horror|skull|beer|wine|cigarette|alcohol|halloween|night|silhouette|stock exchange|stocks?|finance|financial|economy|bear market|couple|romantic|valentine|love|wedding|bikini|logo|word cloud|typography|roller coaster|amusement|icons?|set|collection|pattern)\b/', $tags)) {
        return false;
    }
    // Every search word must really be in the picture's tags
    foreach (preg_split('/\s+/', mb_strtolower($query)) as $word) {
        if (mb_strlen($word) > 2 && !preg_match('/\b' . preg_quote($word, '/') . '/u', $tags)) return false;
    }
    return true;
}

// Downloads one picture and returns its path for the page, or null.
function image_save(array $hit): ?string
{
    $host = (string)parse_url($hit['webformatURL'], PHP_URL_HOST);
    $apiHost = (string)parse_url(ai_config()['pixabay_url'], PHP_URL_HOST);
    if ($host !== $apiHost && !preg_match('/(^|\.)pixabay\.com$/', $host)) return null;

    foreach (IMAGE_MIMES as $ext) {
        if (is_file(IMAGE_DIR . "/pixabay-{$hit['id']}.$ext")) return "img/stories/pixabay-{$hit['id']}.$ext";
    }
    $data = image_get($hit['webformatURL']);
    $info = $data === null ? false : @getimagesizefromstring($data);
    $ext = $info ? (IMAGE_MIMES[$info['mime']] ?? null) : null;
    if ($ext === null) return null;
    $name = "pixabay-{$hit['id']}.$ext";
    return file_put_contents(IMAGE_DIR . "/$name", $data, LOCK_EX) ? "img/stories/$name" : null;
}

// Higher is better: bright cartoon style, and a shape close to the 4:3.4 box.
function image_score(array $hit): float
{
    $score = 0.0;
    $tags = mb_strtolower((string)($hit['tags'] ?? ''));
    if (str_starts_with((string)$hit['type'], 'vector')) $score += 1;
    foreach (['cartoon', 'cute', 'child', 'kid', 'drawing', 'fun'] as $word) {
        if (preg_match("/\b$word/", $tags)) $score += 0.5;
    }
    $w = (int)($hit['imageWidth'] ?? 0);
    $h = (int)($hit['imageHeight'] ?? 0);
    if ($w > 0 && $h > 0) $score -= 3 * abs($w / $h - 4 / 3.4);
    return $score;
}

// One picture for a list of searches, skipping ids already used in this story.
function find_picture(array $searches, array $used): ?array
{
    foreach ($searches as $query) {
        $found = [];
        foreach (['vector', 'illustration'] as $type) {
            foreach (pixabay_search($query, $type) as $hit) {
                if (image_allowed($hit, $query) && !in_array($hit['id'], $used, true)) $found[$hit['id']] = $hit;
            }
            if (count($found) >= 10) break;
        }
        usort($found, fn($a, $b) => image_score($b) <=> image_score($a));
        $found = array_slice($found, 0, 4);
        shuffle($found);
        foreach (array_slice($found, 0, 2) as $hit) {
            $path = image_save($hit);
            if ($path === null) continue;
            return [
                'id'     => $hit['id'],
                'src'    => $path,
                'alt'    => "Drawing: $query",
                'credit' => 'Picture by ' . mb_substr((string)($hit['user'] ?? 'an artist'), 0, 60) . ' on Pixabay',
                'page'   => (string)($hit['pageURL'] ?? ''), // kept for reference
            ];
        }
    }
    return null;
}

// Adds up to three pictures (beginning, middle, end). image_search holds one
// list of searches per scene. Any problem just leaves that scene null.
function with_image(array $story): array
{
    if (ai_config()['pixabay_key'] === '' || !function_exists('curl_init') || !empty($story['pictures'])) return $story;
    if (!is_dir(IMAGE_DIR) && !@mkdir(IMAGE_DIR, 0755, true)) return $story;

    $pictures = [];
    $used = [];
    $deadline = time() + 30; // do not keep a child waiting on a slow connection
    foreach (array_slice($story['image_search'] ?? [], 0, 3) as $searches) {
        $picture = time() < $deadline ? find_picture($searches, $used) : null;
        if ($picture) $used[] = $picture['id'];
        $pictures[] = $picture;
    }
    return ['pictures' => $pictures] + $story;
}
