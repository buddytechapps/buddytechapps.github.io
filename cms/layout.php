<?php
declare(strict_types=1);
function sharedComponent(string $name): string {
    $file=SITE_ROOT.'/includes/'.$name.'.php';
    if (!is_file($file)) throw new RuntimeException('Shared layout missing');
    ob_start();
    try { require $file; return (string)ob_get_clean(); }
    catch (Throwable $e) { ob_end_clean(); throw $e; }
}
function sharedLayout(string $html): string {
    foreach (['header','footer'] as $name) {
        $component=sharedComponent($name);
        $pattern='~<'.$name.'\b[^>]*>.*?</'.$name.'>~s';
        $html=preg_replace_callback($pattern,fn()=>$component,$html,1);
    }
    return $html;
}
