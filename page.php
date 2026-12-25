<?php
declare(strict_types=1);
require __DIR__.'/cms/bootstrap.php';
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
$path=is_string($path)?managedPagePath($path):null;
if ($path===null) { http_response_code(404); exit('Page not found'); }
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
try {
    $html=pageSource($path);
    try { $html=renderPageFields($html,$path,pageOverrides(db(),$path,$html)); }
    catch (Throwable $e) { error_log('BuddyTech page database unavailable'); }
    try { $html=sharedLayout($html); }
    catch (Throwable $e) { error_log('BuddyTech shared layout unavailable'); }
    echo $html;
} catch (Throwable $e) {
    http_response_code(503); exit('Page temporarily unavailable');
}
