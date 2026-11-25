<?php
function mail_clean(string $s): string { return trim(preg_replace('/[\r\n]+/', ' ', $s)); }
function send_mail(string $to, string $subject, string $body, string $replyTo = ''): bool {
  global $CFG;
  $to = mail_clean($to); $subject = mail_clean($subject); $replyTo = mail_clean($replyTo);
  if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
  $from = $CFG['mail_from']; $fromName = mail_clean($CFG['mail_from_name']);
  $mode = $CFG['mail_mode'] ?? 'mail';
  if ($mode === 'log') {
    return (bool)file_put_contents(__DIR__ . '/../storage/mail.log', "---- " . date('c') . "\nTo: $to\nSubject: $subject\nReply-To: $replyTo\n\n$body\n\n", FILE_APPEND);
  }
  $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
  $headers = ["From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>", 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
  if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = "Reply-To: $replyTo";
  if ($mode === 'smtp') return smtp_send($CFG, $to, $encSubject, $headers, $body);
  return @mail($to, $encSubject, $body, implode("\r\n", $headers), '-f' . $from);
}
function smtp_send(array $c, string $to, string $subject, array $headers, string $body): bool {
  $secure = $c['smtp_secure'] ?? 'tls';
  $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : '') . $c['smtp_host'] . ':' . (int)$c['smtp_port'], $en, $es, 15);
  if (!$fp) return false;
  stream_set_timeout($fp, 15);
  $read = function () use ($fp) { $d = ''; while (($l = fgets($fp, 515)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $d; };
  $cmd = function (?string $x, array $ok) use ($fp, $read) { if ($x !== null) fwrite($fp, $x . "\r\n"); return in_array(substr($read(), 0, 3), $ok, true); };
  $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
  $okAll = $cmd(null, ['220']) && $cmd("EHLO $host", ['250']);
  if ($okAll && $secure === 'tls') {
    $okAll = $cmd('STARTTLS', ['220']) && @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) && $cmd("EHLO $host", ['250']);
  }
  if ($okAll && $c['smtp_user'] !== '') {
    $okAll = $cmd('AUTH LOGIN', ['334']) && $cmd(base64_encode($c['smtp_user']), ['334']) && $cmd(base64_encode($c['smtp_pass']), ['235']);
  }
  $from = $c['mail_from'];
  if ($c['smtp_user'] !== '' && filter_var($c['smtp_user'], FILTER_VALIDATE_EMAIL)) $from = $c['smtp_user'];
  $okAll = $okAll && $cmd("MAIL FROM:<$from>", ['250']) && $cmd("RCPT TO:<$to>", ['250', '251']) && $cmd('DATA', ['354']);
  if ($okAll) {
    $headers[0] = preg_replace('/<[^>]+>$/', "<$from>", $headers[0]);
    $msg = 'To: ' . $to . "\r\nSubject: " . $subject . "\r\nDate: " . date('r') . "\r\n" . implode("\r\n", $headers) . "\r\n\r\n";
    $msg .= preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $body));
    $msg = str_replace("\n", "\r\n", $msg);
    $okAll = $cmd($msg . "\r\n.", ['250']);
  }
  @fwrite($fp, "QUIT\r\n"); fclose($fp);
  return $okAll;
}
