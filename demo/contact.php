<?php
// Contact form handler for projectq.studio and liquidproduction.in.
// Sends each enquiry to info@projectq.studio. The subject says which site it came from.
header('Content-Type: application/json; charset=utf-8');
$TO = 'info@projectq.studio';
$FROM = 'info@projectq.studio';

function out($code, $arr) { http_response_code($code); echo json_encode($arr); exit; }
function field($k, $max = 500) { return trim(mb_substr(strip_tags((string)($_POST[$k] ?? '')), 0, $max)); }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false]);
if (field('website') !== '') out(200, ['ok' => true]); // spam trap: bots fill hidden fields

$name = field('name', 120);
$email = filter_var(field('email', 200), FILTER_VALIDATE_EMAIL);
if ($name === '' || !$email) out(400, ['ok' => false, 'error' => 'Please add your name and a valid email.']);

$site = in_array($_POST['site'] ?? '', ['projectq.studio', 'liquidproduction.in'], true) ? $_POST['site'] : 'projectq.studio';
$labels = ['name' => 'Name', 'company' => 'Company', 'email' => 'Email', 'phone' => 'Phone', 'need' => 'Looking for',
  'date' => 'Preferred date', 'duration' => 'Duration', 'budget' => 'Budget', 'message' => 'Message'];
$lines = [];
foreach ($labels as $k => $l) { $v = $k === 'email' ? $email : field($k, 5000); if ($v !== '') $lines[] = "$l: $v"; }
$body = "New enquiry from $site\n\n" . implode("\n", $lines) . "\n";
$subject = '=?UTF-8?B?' . base64_encode("Enquiry from $site: " . preg_replace('/[\r\n]+/', ' ', $name)) . '?=';
$headers = "From: Website enquiry <$FROM>\r\nReply-To: $email\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8";

$ok = @mail($TO, $subject, $body, $headers, '-f' . $FROM);
$ok ? out(200, ['ok' => true]) : out(500, ['ok' => false, 'error' => "We couldn't send that just now."]);
