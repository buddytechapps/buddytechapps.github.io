<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

function enquiryReply(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') enquiryReply(405, ['ok'=>false]);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$origins = ['https://buddytechapps.com','https://www.buddytechapps.com'];
if (!in_array($origin, $origins, true) || empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') {
    enquiryReply(403, ['ok'=>false,'message'=>'Origin not allowed.']);
}
if (!preg_match('~^application/json(?:\s*;|$)~i', $_SERVER['CONTENT_TYPE'] ?? '')) enquiryReply(415, ['ok'=>false]);
$raw = file_get_contents('php://input', false, null, 0, 16001);
if ($raw === false || strlen($raw)>16000) enquiryReply(413, ['ok'=>false]);

try {
    $d = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($d) || !empty($d['website'])) throw new InvalidArgumentException();
    $data = enquiryData($d);
    $token = enquiryText($d, 'token', 2048);
    if ($token === '') throw new InvalidArgumentException();
} catch (InvalidArgumentException|JsonException $e) {
    enquiryReply(400, ['ok'=>false,'message'=>'Check the required fields and complete the security check.']);
}

try {
    // Credentials and Composer dependencies are deliberately outside public_html.
    $private = dirname(__DIR__, 2).'/buddytech-mail';
    $configPath = $private.'/config.json';
    $autoload = $private.'/vendor/autoload.php';
    if (!is_readable($configPath) || !is_readable($autoload)) throw new RuntimeException();
    $mailConfig = json_decode(file_get_contents($configPath), true, 16, JSON_THROW_ON_ERROR);
    if (!is_string($mailConfig['smtp_password'] ?? null) || $mailConfig['smtp_password']==='' ||
        !is_string($mailConfig['turnstile_secret'] ?? null) || $mailConfig['turnstile_secret']==='') throw new RuntimeException();
    require $autoload;
    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) throw new RuntimeException();
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query(['secret'=>$mailConfig['turnstile_secret'],'response'=>$token]),
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>8,
        CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded'], CURLOPT_FOLLOWLOCATION=>false
    ]);
    $proofRaw = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($proofRaw) || $httpCode!==200) throw new RuntimeException();
    $proof = json_decode($proofRaw, true, 16, JSON_THROW_ON_ERROR);
    $action = $data['kind']==='quote'?'quote':'support';
    if (($proof['success'] ?? false)!==true || ($proof['hostname'] ?? '')!==parse_url($origin,PHP_URL_HOST) || ($proof['action'] ?? '')!==$action) {
        enquiryReply(400, ['ok'=>false,'message'=>'Security check expired or failed. Please try again.']);
    }
} catch (Throwable $e) {
    error_log('BuddyTech enquiry configuration or security verification unavailable');
    enquiryReply(503, ['ok'=>false,'message'=>'Enquiry service temporarily unavailable. Please try again or use the published email address.']);
}

try {
    $p = db();
    $created = enquiryStore($p, $data);
} catch (InvalidArgumentException $e) {
    enquiryReply(400, ['ok'=>false,'message'=>'Invalid enquiry. Please refresh and try again.']);
} catch (Throwable $e) {
    error_log('BuddyTech enquiry storage unavailable');
    enquiryReply(503, ['ok'=>false,'message'=>"We couldn't save your enquiry. Please try again."]);
}

if (!$created) enquiryReply(200, ['ok'=>true]);
$kind = enquiryKinds()[$data['kind']];
$lines = [$kind,'','Name: '.$data['name'],'Email: '.$data['email']];
if ($data['kind']==='quote') {
    array_push($lines, 'Business: '.($data['business'] ?: 'Not provided'),
        'Service: '.enquiryServices()[$data['service']], 'Budget: '.$data['budget'],
        'Timeline: '.($data['timeline'] ?: 'Not specified'));
} else {
    $lines[] = 'App: '.enquiryApps()[$data['app']];
}
array_push($lines, '', 'Message:', $data['details']);
$delivery = 'failed';
try {
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.hostinger.com';
    $mail->Port = 465;
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    $mail->SMTPAuth = true;
    $mail->Username = 'contact@buddytechapps.com';
    $mail->Password = $mailConfig['smtp_password'];
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom('contact@buddytechapps.com', 'BuddyTech Apps');
    $mail->addAddress('contact@buddytechapps.com');
    $mail->addReplyTo($data['email']);
    $mail->Subject = 'BuddyTech: '.$kind;
    $mail->Body = implode("\n", $lines);
    $mail->send();
    $delivery = 'sent';
} catch (Throwable $e) {
    error_log('BuddyTech Hostinger SMTP notification failed');
}
try { enquiryDelivery($p, $data['request_id'], $delivery); }
catch (Throwable $e) { error_log('BuddyTech enquiry notification state unavailable'); }
// A saved enquiry is durable in the CRM, even if email delivery fails.
enquiryReply(200, ['ok'=>true]);
