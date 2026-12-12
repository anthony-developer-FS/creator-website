<?php
/**
 * Contact form endpoint for the Creator website.
 *
 * Settings (where to send messages, the From address) are read from a config
 * file that lives on the server, outside the web root and outside this repo.
 * See config.example.php and README.md. Nothing secret is ever sent to the
 * browser.
 */

declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function respond(int $code, array $body, bool $json): void
{
    http_response_code($code);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body);
    } else {
        // Without JavaScript the browser did a normal form post: send it back to the page.
        $flag = !empty($body['ok']) ? 'sent' : 'error';
        header('Location: ../?contact=' . $flag . '#contact', true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'Method not allowed.'], true);
}

// ---- Config (server-side only) ----
$configPaths = [
    getenv('CREATOR_CONTACT_CONFIG') ?: '',
    dirname($_SERVER['DOCUMENT_ROOT'] ?? __DIR__) . '/creator-contact-config.php',
    dirname(__DIR__, 2) . '/creator-contact-config.php',
];
$config = null;
foreach ($configPaths as $path) {
    if ($path !== '' && is_file($path)) {
        $config = require $path;
        break;
    }
}
if (!is_array($config) || empty($config['to']) || empty($config['from'])) {
    error_log('creator-contact: config file missing or incomplete');
    respond(503, ['ok' => false, 'error' => 'The contact form is not set up yet. Please try again later.'], $wantsJson);
}

// ---- Spam checks ----
// Honeypot: real people never see or fill this field. Pretend success to bots.
if (trim((string)($_POST['website'] ?? '')) !== '') {
    respond(200, ['ok' => true], $wantsJson);
}
// Time trap: a form sent within 3 seconds of loading is almost always a bot.
$ts = (int)($_POST['ts'] ?? 0);
if ($ts > 0 && time() - $ts < 3) {
    respond(200, ['ok' => true], $wantsJson);
}

// Rate limit: at most 5 messages per IP address per hour.
$limit = (int)($config['rate_limit_per_hour'] ?? 5);
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$bucketDir = rtrim(sys_get_temp_dir(), '/') . '/creator-contact';
if (!is_dir($bucketDir)) {
    @mkdir($bucketDir, 0700, true);
}
$bucket = $bucketDir . '/' . hash('sha256', $ip . '|' . ($config['salt'] ?? 'creator')) . '.json';
$now = time();
$hits = [];
if (is_file($bucket)) {
    $hits = json_decode((string)file_get_contents($bucket), true) ?: [];
    $hits = array_values(array_filter($hits, fn($t) => is_int($t) && $t > $now - 3600));
}
if (count($hits) >= $limit) {
    respond(429, ['ok' => false, 'error' => 'Too many messages from your connection. Please try again later.'], $wantsJson);
}

// ---- Validation ----
function field(string $key, int $max): string
{
    $v = trim((string)($_POST[$key] ?? ''));
    return mb_substr($v, 0, $max);
}
$name    = field('name', 100);
$email   = field('email', 200);
$topic   = field('topic', 60);
$message = field('message', 5000);

$allowedTopics = ['General question', 'Problem with the app', 'Feature idea', 'Partnership or press'];
if (!in_array($topic, $allowedTopics, true)) {
    $topic = 'General question';
}
if ($name === '' || $email === '' || $message === '') {
    respond(422, ['ok' => false, 'error' => 'Please fill in your name, email and message.'], $wantsJson);
}
// Reject line breaks in anything that touches mail headers (header injection).
if (preg_match('/[\r\n]/', $name . $email)) {
    respond(422, ['ok' => false, 'error' => 'Please check your name and email.'], $wantsJson);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(422, ['ok' => false, 'error' => 'Please check your email address.'], $wantsJson);
}
if (mb_strlen($message) < 10) {
    respond(422, ['ok' => false, 'error' => 'Please write a little more so we can help.'], $wantsJson);
}

// ---- Send ----
$subject = '[Creator website] ' . $topic . ' from ' . $name;
$body = "Name: {$name}\nEmail: {$email}\nTopic: {$topic}\nSent: " . gmdate('Y-m-d H:i') . " UTC\n\n{$message}\n";
$headers = [
    'From' => $config['from'],
    'Reply-To' => $email,
    'Content-Type' => 'text/plain; charset=UTF-8',
    'X-Mailer' => 'creator-website',
];

$sent = mail(
    (string)$config['to'],
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $body,
    $headers
);

if (!$sent) {
    error_log('creator-contact: mail() failed');
    respond(500, ['ok' => false, 'error' => 'We could not send your message. Please try again later.'], $wantsJson);
}

$hits[] = $now;
@file_put_contents($bucket, json_encode($hits), LOCK_EX);

respond(200, ['ok' => true], $wantsJson);
