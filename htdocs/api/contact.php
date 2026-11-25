<?php
require __DIR__ . '/../inc/init.php';
require __DIR__ . '/../inc/mail.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out(bool $ok, string $msg, int $code = 200) { http_response_code($code); echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Invalid request.', 405);
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) $in = $_POST;
$name = trim((string)($in['name'] ?? '')); $email = trim((string)($in['email'] ?? ''));
$topic = trim((string)($in['topic'] ?? 'General')); $message = trim((string)($in['message'] ?? ''));
if (!empty($in['website'])) out(true, 'Thanks! Your message has been sent.');            // honeypot: pretend success to bots
if (!contact_token_ok((string)($in['token'] ?? ''))) out(false, 'Please refresh the page and try again.', 400);
if ($name === '' || mb_strlen($name) > 100) out(false, 'Please enter your name.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160) out(false, 'Please enter a valid email address.', 422);
if (mb_strlen($message) < 5 || mb_strlen($message) > 5000) out(false, 'Please write a message (5 to 5000 characters).', 422);
$topic = mb_substr(preg_replace('/[^\p{L}\p{N} .,\-]/u', '', $topic), 0, 60) ?: 'General';
try {
  $pdo = db(); $ip = client_ip();
  $st = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)'); $st->execute([$ip]);
  if ((int)$st->fetchColumn() >= 5) out(false, 'Too many messages from your network. Please try again later.', 429);
  $ins = $pdo->prepare('INSERT INTO messages (name, email, topic, message, ip, user_agent) VALUES (?,?,?,?,?,?)');
  $ins->execute([$name, $email, $topic, $message, $ip, mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]);
  $id = (int)$pdo->lastInsertId();
  $S = get_settings();
  $to = filter_var($S['notify_email'], FILTER_VALIDATE_EMAIL) ? $S['notify_email'] : (filter_var($S['email'], FILTER_VALIDATE_EMAIL) ? $S['email'] : $CFG['mail_from']);
  $body = "You have a new message from your portfolio website.\n\nName:  $name\nEmail: $email\nTopic: $topic\nTime:  " . date('d M Y, H:i') . "\n\nMessage:\n$message\n\n--\nReply directly to this email to answer $name.\n";
  $sent = send_mail($to, "New portfolio message: $topic – $name", $body, $email);
  if ($sent) $pdo->prepare('UPDATE messages SET emailed = 1 WHERE id = ?')->execute([$id]);
  out(true, 'Thanks, ' . explode(' ', $name)[0] . '! Your message has been sent. I’ll get back to you soon.');
} catch (Throwable $ex) {
  error_log('contact error: ' . $ex->getMessage());
  out(false, 'Sorry, something went wrong on the server. Please try again later.', 500);
}
