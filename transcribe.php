<?php
// Turns one recorded sentence into text. Audio is passed straight to the
// speech service from memory; this site never stores it.
require __DIR__ . '/ai.php';
header('Content-Type: application/json');

function fail(int $code, string $error): never
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $error]);
    exit;
}

const AUDIO_TYPES = ['audio/webm' => 'webm', 'audio/ogg' => 'ogg', 'audio/mp4' => 'mp4', 'audio/wav' => 'wav'];
const MAX_BYTES = 2 * 1024 * 1024;
const MAX_PER_MINUTE = 10; // per visitor; the Groq limit is shared by everyone

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !ai_enabled()) fail(400, 'unavailable');

session_start();
if (empty($_SESSION['reader'])) fail(403, 'unavailable');
$recent = array_filter($_SESSION['stt_times'] ?? [], fn($t) => $t > time() - 60);
if (count($recent) >= MAX_PER_MINUTE) fail(429, 'busy');
$recent[] = time();
$_SESSION['stt_times'] = array_values($recent);
session_write_close();

$type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if (!isset(AUDIO_TYPES[$type])) fail(415, 'format');
$audio = file_get_contents('php://input', false, null, 0, MAX_BYTES + 1);
if ($audio === false || $audio === '') fail(400, 'empty');
if (strlen($audio) > MAX_BYTES) fail(413, 'too long');

$c = ai_config();
$ch = curl_init($c['stt_url']);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $c['key']],
    // The sentence is deliberately not sent as a hint: that would make the
    // engine "hear" the right words even when they were not read.
    CURLOPT_POSTFIELDS     => [
        'file'            => new CURLStringFile($audio, 'reading.' . AUDIO_TYPES[$type], $type),
        'model'           => $c['stt_model'],
        'language'        => 'en',
        'temperature'     => '0',
        'response_format' => 'json',
    ],
]);
if (defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
$body = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
if ($code === 429) fail(429, 'busy');
$text = $body === false ? null : (json_decode($body, true)['text'] ?? null);
if ($code !== 200 || !is_string($text)) {
    error_log("Speech service returned HTTP $code " . curl_error($ch));
    fail(502, 'service');
}
echo json_encode(['ok' => true, 'text' => $text]);
