<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/bootstrap.php';
$pdo=db();
foreach (explode(';',file_get_contents(__DIR__.'/schema.sql')) as $sql) {
    if (trim($sql)!=='') $pdo->exec($sql);
}
// Import is idempotent; preserves existing DB records and original full article HTML.
$insert=$pdo->prepare("INSERT INTO bt_articles (section,slug,title,seo_title,description,category,tags,cover,cover_alt,body,legacy_html,status,publish_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'published',?) ON DUPLICATE KEY UPDATE id=id");
$total=0;
foreach (['blog','guides'] as $section) {
    foreach (glob(SITE_ROOT.'/'.$section.'/*.html') as $file) {
        $slug=basename($file,'.html'); if (!validSlug($slug)) continue;
        $html=file_get_contents($file); $dom=new DOMDocument();
        $old=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($old);
        $xp=new DOMXPath($dom);
        $get=fn($path)=>trim((string)$xp->evaluate('string('.$path.')'));
        $title=$get('//h1'); $seo=$get('//title'); $desc=$get('//meta[@name="description"]/@content');
        if ($title==='' || $desc==='') throw new RuntimeException('Missing article metadata: '.$slug);
        $cover=$get('//meta[@property="og:image"]/@content'); $cover=str_replace(CANONICAL,'',$cover);
        if (!safeCover($cover)) $cover='';
        $alt=$get('//article//img/@alt');
        $date=$get('//time/@datetime'); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) $date=$section==='blog'?'2026-12-24':'2026-12-23';
        $category=$section==='blog'?(str_contains($slug,'steam')?'Deals':'Fact-check'):'Android';
        $body=$get('//article');
        $insert->execute([$section,$slug,$title,$seo,$desc,$category,'',$cover,$alt,$body,$html,$date.' 00:00:00']);
        $total++;
    }
}
echo "Schema ready; processed $total existing articles.\n";
