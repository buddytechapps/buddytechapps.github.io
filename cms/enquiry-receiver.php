<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
function replyCrm(int $status,array $body): never { http_response_code($status); echo json_encode($body); exit; }
if ($_SERVER['REQUEST_METHOD']!=='POST') replyCrm(405,['ok'=>false]);
if (empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off') replyCrm(403,['ok'=>false]);
if (stripos($_SERVER['CONTENT_TYPE']??'','application/json')!==0) replyCrm(415,['ok'=>false]);
$raw=file_get_contents('php://input',false,null,0,16001);
if ($raw===false||strlen($raw)>16000) replyCrm(413,['ok'=>false]);
try {
    $secretFile=dirname(__DIR__,2).'/buddytech-crm-secret.php';
    if (!is_file($secretFile)) replyCrm(503,['ok'=>false]);
    $secret=require $secretFile;
    $ts=$_SERVER['HTTP_X_BT_TIMESTAMP']??''; $sig=$_SERVER['HTTP_X_BT_SIGNATURE']??'';
    if (!is_string($secret)||!enquirySigned($secret,$ts,$sig,$raw,time())) replyCrm(403,['ok'=>false]);
    $d=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    if (!is_array($d)) replyCrm(400,['ok'=>false]);
    $p=db();
    if (($d['action']??'')==='store') {
        $created=enquiryStore($p,$d); replyCrm(200,['ok'=>true,'created'=>$created]);
    }
    if (($d['action']??'')==='delivery') {
        enquiryDelivery($p,enquiryText($d,'request_id',32),enquiryText($d,'delivery',16)); replyCrm(200,['ok'=>true]);
    }
    replyCrm(400,['ok'=>false]);
} catch (InvalidArgumentException|JsonException $e) { replyCrm(400,['ok'=>false]); }
catch (Throwable $e) { error_log('BuddyTech CRM receiver unavailable'); replyCrm(503,['ok'=>false]); }
