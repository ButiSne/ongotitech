<?php
declare(strict_types=1);
/**
 * Ongoti Tech Solutions — contact form handler (hardened)
 * ------------------------------------------------------------------
 * Public, unauthenticated endpoint that emails the homepage contact
 * form to the inbox below and replies with JSON:
 *   { "ok": true }                         on success
 *   { "ok": false, "error": "..." }        on failure
 * (the exact shape index.html's JavaScript expects).
 *
 * Security controls applied (see SECURITY_AUDIT_REPORT.md):
 *   - Fixed sender domain (never trusts the Host header)     [CWE-644]
 *   - Per-IP rate limiting                                    [CWE-799]
 *   - Rejects (not strips) header-injection characters        [CWE-93]
 *   - Per-field length caps                                   [CWE-400]
 *   - Same-origin (Origin/Referer) check                      [CWE-352]
 *   - Error output suppressed; no version banner              [CWE-200]
 *   - Honeypot bot trap retained
 *
 * cPanel: uses PHP mail(). For deliverability, RECIPIENT should be a
 * mailbox on this domain and the domain should publish SPF/DKIM/DMARC.
 * ------------------------------------------------------------------
 */

// ----- Error hygiene: never leak PHP errors to the client -----------
error_reporting(E_ALL);
ini_set('display_errors', '0');

// ----- Configuration ------------------------------------------------
$RECIPIENT    = 'info@ongotitech.co.za';   // where enquiries are sent
$SITE_NAME    = 'Ongoti Tech Solutions';
$MAIL_DOMAIN  = 'ongotitech.co.za';        // FIXED — sender domain, not from Host header
$FROM_LOCAL   = 'no-reply';                // From: no-reply@<MAIL_DOMAIN>
$MAX_PER_HOUR = 5;                          // per-IP submissions per hour
$LIMITS = [                                 // per-field max length (chars)
    'fn' => 80, 'ln' => 80, 'em' => 254, 'ph' => 40,
    'svc' => 60, 'hear' => 120, 'msg' => 4000,
];

// ----- Response helpers ---------------------------------------------
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

function respond($code, $payload) {
    http_response_code($code);
    echo json_encode($payload);
    exit;
}

// ----- Method -------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

// ----- Same-origin check (lightweight CSRF / off-site spam block) ----
// Compares the request's Origin/Referer host to this server's own host.
// Only enforced when the browser actually sent one (some privacy setups strip it).
$selfHost = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
$srcRaw   = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($srcRaw !== '') {
    $srcHost = strtolower((string) (parse_url($srcRaw, PHP_URL_HOST) ?? ''));
    if ($srcHost !== '' && $selfHost !== '' && $srcHost !== $selfHost) {
        respond(403, ['ok' => false, 'error' => 'Request blocked.']);
    }
}

// ----- Honeypot: bots fill "website"; humans never see it -----------
if (!empty($_POST['website'])) {
    respond(200, ['ok' => true]);          // silently drop the bot
}

// ----- Rate limiting (per IP, file-based sliding window) ------------
$ip     = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$bucket = sys_get_temp_dir() . '/ongoti_rl_' . hash('sha256', $ip) . '.json';
$now    = time();
$hits   = [];
if (is_file($bucket)) {
    $raw  = @file_get_contents($bucket);
    $hits = $raw ? (json_decode($raw, true) ?: []) : [];
}
$recent = [];
foreach ($hits as $t) { if (is_int($t) && $t > $now - 3600) { $recent[] = $t; } }
if (count($recent) >= $MAX_PER_HOUR) {
    respond(429, ['ok' => false,
        'error' => 'Too many messages sent recently. Please try again later or email us directly at ' . $RECIPIENT . '.']);
}

// ----- Collect + length-check input ---------------------------------
$in = [];
foreach (array_keys($LIMITS) as $k) {
    $v = isset($_POST[$k]) ? trim((string) $_POST[$k]) : '';
    if (mb_strlen($v) > $LIMITS[$k]) {
        respond(422, ['ok' => false, 'error' => 'One of the fields is too long.']);
    }
    $in[$k] = $v;
}

// ----- Validate required fields -------------------------------------
$errors = [];
if ($in['fn'] === '') { $errors[] = 'first name'; }
if ($in['ln'] === '') { $errors[] = 'last name'; }
if ($in['em'] === '' || !filter_var($in['em'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'a valid email address';
}
if ($errors) {
    respond(422, ['ok' => false, 'error' => 'Please provide ' . implode(', ', $errors) . '.']);
}

// ----- Reject header-injection attempts (do not merely strip) -------
foreach (['fn', 'ln', 'em'] as $k) {          // these fields flow into mail headers
    if (preg_match('/[\r\n\x00]/', $in[$k])) {
        respond(422, ['ok' => false, 'error' => 'Invalid characters in your submission.']);
    }
}

// ----- Build the message (fixed sender domain) ----------------------
$name     = trim($in['fn'] . ' ' . $in['ln']);
$subject  = '=?UTF-8?B?' . base64_encode('New website enquiry — ' . $name) . '?=';
$replyNm  = function_exists('mb_encode_mimeheader')
                ? mb_encode_mimeheader($name, 'UTF-8')
                : preg_replace('/[^\x20-\x7E]/', '', $name);

$body = implode("\r\n", [
    'New enquiry from the ' . $SITE_NAME . ' website.',
    '',
    'Name:      ' . $name,
    'Email:     ' . $in['em'],
    'Phone:     ' . ($in['ph']   !== '' ? $in['ph']   : '—'),
    'Service:   ' . ($in['svc']  !== '' ? $in['svc']  : '—'),
    'Heard via: ' . ($in['hear'] !== '' ? $in['hear'] : '—'),
    '',
    'Message:',
    ($in['msg'] !== '' ? $in['msg'] : '(no message provided)'),
    '',
    '---',
    'Sent ' . gmdate('Y-m-d H:i:s') . ' UTC · IP ' . $ip,
]);

$headers = implode("\r\n", [
    'From: ' . $SITE_NAME . ' <' . $FROM_LOCAL . '@' . $MAIL_DOMAIN . '>',
    'Reply-To: ' . $replyNm . ' <' . $in['em'] . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=utf-8',
    'X-Mailer: Ongoti-Contact',              // no version banner
]);

// ----- Send ---------------------------------------------------------
$sent = @mail($RECIPIENT, $subject, $body, $headers);

if ($sent) {
    $recent[] = $now;
    @file_put_contents($bucket, json_encode($recent), LOCK_EX);
    respond(200, ['ok' => true]);
}

respond(500, ['ok' => false,
    'error' => 'Could not send your message. Please email us directly at ' . $RECIPIENT . '.']);
