<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
$static = null; $section = null; $slug = null; $sitemap = false; $home = false;
if ($path === '/' || $path === '/index.html') { $static = SITE_ROOT.'/index.html'; $home = true; }
elseif ($path === '/sitemap.xml') { $static = SITE_ROOT.'/sitemap.xml'; $sitemap = true; }
elseif (preg_match('~^/(blog|guides)/(?:([a-z0-9-]+)\.html)?$~D',$path,$m)) {
    $section = $m[1]; $slug = $m[2] ?? 'index';
    $static = SITE_ROOT.'/'.$section.'/'.$slug.'.html';
} else { http_response_code(404); exit('Not found'); }
function inputQuery(string $name,int $limit): string {
    $v=$_GET[$name]??''; return is_string($v)?mb_substr(trim($v),0,$limit):'';
}
function outputPage(string $html): never { header('Content-Type: text/html; charset=UTF-8'); echo $html; exit; }
try {
    if ($home) {
        ob_start();
        try { require SITE_ROOT.'/home.php'; $html=(string)ob_get_clean(); }
        catch (Throwable $e) { ob_end_clean(); throw $e; }
        foreach (['guides'=>'Latest Android guides','blog'=>'Latest gaming news'] as $s=>$title) {
            $rows = published($s,'','',4);
            if (!$rows) continue;
            $pattern = '~(<h2>'.preg_quote($title,'~').'</h2><div class="grid two">).*?(</div><p class="section-note">)~s';
            $html = preg_replace_callback($pattern,fn($m)=>$m[1].cards($rows,'h3').$m[2],$html,1);
        }
        outputPage(str_replace('</head>','<link rel="stylesheet" href="/cms/public.css"></head>',$html));
    }
    if ($sitemap) {
        $xml = file_get_contents($static);
        $rows = db()->query("SELECT section,slug,publish_at,updated_at FROM bt_articles WHERE status='published' AND publish_at<=UTC_TIMESTAMP()")->fetchAll();
        $extra = '';
        foreach($rows as $a) {
            $url = CANONICAL.articlePath($a);
            if (str_contains($xml,'<loc>'.$url.'</loc>')) continue;
            $extra .= '<url><loc>'.esc($url).'</loc><lastmod>'.esc(substr($a['updated_at'],0,10)).'</lastmod></url>'."\n";
        }
        header('Content-Type: application/xml; charset=UTF-8'); echo str_replace('</urlset>',$extra.'</urlset>',$xml); exit;
    }
    if ($slug === 'index') {
        $q = inputQuery('q',120); $category = inputQuery('category',80);
        $page = max(1,min(1000,(int)inputQuery('page',6)));
        $rows = published($section,$q,$category,13,($page-1)*12);
        $next = count($rows)>12; $rows = array_slice($rows,0,12);
        $cats = db()->prepare("SELECT DISTINCT category FROM bt_articles WHERE section=? AND status='published' AND publish_at<=UTC_TIMESTAMP() AND category<>'' ORDER BY category");
        $cats->execute([$section]);
        $title = $section==='blog'?'Gaming news & fact-checks':'Practical guides for Android';
        $html = '<section class="paper"><h1>'.esc($title).'</h1><form class="cms-filter" method="get" action="/'.$section.'/index.html"><label>Search<input name="q" value="'.esc($q).'" placeholder="Search articles"></label><label>Category<select name="category"><option value="">All categories</option>';
        foreach ($cats->fetchAll(PDO::FETCH_COLUMN) as $cat) $html .= '<option value="'.esc($cat).'"'.($cat===$category?' selected':'').'>'.esc($cat).'</option>';
        $html .= '</select></label><button class="btn" type="submit">Search</button></form><div class="grid two">'.cards($rows).'</div>';
        if (!$rows) $html .= '<p>No matching articles. <a href="/'.$section.'/index.html">Browse all</a></p>';
        $html .= '<nav class="cms-pagination" aria-label="Article pages">';
        foreach ([$page>1?['Previous',$page-1]:null,$next?['Next',$page+1]:null] as $link) {
            if (!$link) continue;
            $html .= '<a href="?'.esc(http_build_query(['q'=>$q,'category'=>$category,'page'=>$link[1]])).'">'.esc($link[0]).'</a>';
        }
        outputPage(publicTemplate($section,$html.'</nav></section>'));
    }
    if (!validSlug($slug)) { http_response_code(404); exit('Not found'); }
    $s = db()->prepare("SELECT * FROM bt_articles WHERE section=? AND slug=? AND status='published' AND publish_at<=UTC_TIMESTAMP()");
    $s->execute([$section,$slug]); $a=$s->fetch();
    if (!$a) {
        if (is_file($static)) { header('Content-Type: text/html; charset=UTF-8'); readfile($static); exit; }
        http_response_code(404); outputPage(publicTemplate($section,'<section class="paper"><h1>Article not found</h1><a href="/'.$section.'/index.html">Browse articles</a></section>'));
    }
    // Original article HTML is imported only by the CLI from the audited repository.
    if ($a['legacy_html'] !== null) outputPage($a['legacy_html']);
    $content='<article class="paper"><p class="kicker"><a href="/'.$section.'/index.html">'.esc(sectionName($section)).'</a> · '.esc($a['category']).'</p><h1>'.esc($a['title']).'</h1><p>BuddyTech Editorial · <time datetime="'.esc(substr($a['publish_at'],0,10)).'">'.esc(substr($a['publish_at'],0,10)).'</time></p>';
    if ($a['cover']!=='' && safeCover($a['cover'])) $content.='<img class="cms-article-cover" src="'.esc($a['cover']).'" alt="'.esc($a['cover_alt']).'">';
    $content.=bodyHtml($a['body']);
    if ($a['tags']!=='') $content.='<p class="cms-tags">Tags: '.esc($a['tags']).'</p>';
    $content.='</article><section class="paper"><h2>More '.esc(sectionName($section)).'</h2><div class="grid two">'.cards(array_slice(array_values(array_filter(published($section,'','',4),fn($r)=>$r['id']!==$a['id'])),0,3)).'</div></section>';
    outputPage(publicTemplate($section,$content,$a));
} catch (Throwable $e) {
    error_log('BuddyTech CMS: public route unavailable');
    if ($static && is_file($static)) {
        header('Content-Type: '.($sitemap?'application/xml':'text/html').'; charset=UTF-8'); readfile($static); exit;
    }
    http_response_code(503); header('Retry-After: 300'); exit('Article temporarily unavailable. Please try again.');
}
