<?php
declare(strict_types=1);
const SITE_ROOT = __DIR__ . '/..';
const CANONICAL = 'https://buddytechapps.com';
require __DIR__.'/layout.php';
require __DIR__.'/pages.php';
require __DIR__.'/enquiries.php';
function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function config(): array {
    // Must reside outside public_html. No default credentials and no web installer.
    $path = dirname(__DIR__, 2) . '/buddytech-cms-config.php';
    if (!is_file($path)) throw new RuntimeException('CMS configuration missing');
    $c = require $path;
    if (!is_array($c)) throw new RuntimeException('Invalid CMS configuration');
    return $c;
}
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $c = config();
    $pdo = new PDO('mysql:host=' . ($c['host'] ?? 'localhost') . ';dbname=' . $c['database'] . ';charset=utf8mb4', $c['username'], $c['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
function validSlug(string $slug): bool {
    return strlen($slug) <= 160 && $slug !== 'index' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) === 1;
}
function sectionName(string $s): string { return $s === 'blog' ? 'Gaming news' : 'Guides'; }
function articlePath(array $a): string { return '/' . $a['section'] . '/' . $a['slug'] . '.html'; }
function safeCover(string $s): bool {
    return $s === '' || preg_match('~^/(?:assets/(?:news|catalog|demos)/|cms-media/)[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpg|jpeg|png|webp)$~D', $s) === 1;
}
function inlineText(string $line): string {
    // Only simple Markdown links; escape all HTML, reject protocol-relative URLs.
    $result = ''; $pos = 0;
    preg_match_all('~\[([^\]\r\n]+)\]\(([^)\s]+)\)~', $line, $matches, PREG_OFFSET_CAPTURE);
    foreach ($matches[0] as $i => [$whole,$offset]) {
        $result .= esc(substr($line,$pos,$offset-$pos));
        $url = $matches[2][$i][0]; $label = $matches[1][$i][0];
        $safe = preg_match('~^https://[a-zA-Z0-9.-]+(?::443)?(?:[/?#][^\s<>"\x00-\x1f]*)?$~D',$url) ||
            preg_match('~^/(?!/)[a-zA-Z0-9_./?=&%#-]+$~D',$url);
        $result .= $safe ? '<a href="'.esc($url).'">'.esc($label).'</a>' : esc($whole);
        $pos = $offset + strlen($whole);
    }
    return $result . esc(substr($line,$pos));
}
function bodyHtml(string $body): string {
    $out = ''; $list = false;
    foreach (preg_split('/\R/u', $body) as $line) {
        $line = trim($line);
        if (str_starts_with($line, '- ')) {
            if (!$list) { $out .= '<ul>'; $list = true; }
            $out .= '<li>'.inlineText(substr($line,2)).'</li>'; continue;
        }
        if ($list) { $out .= '</ul>'; $list = false; }
        if ($line === '') continue;
        if (str_starts_with($line, '### ')) $out .= '<h3>'.inlineText(substr($line,4)).'</h3>';
        elseif (str_starts_with($line, '## ')) $out .= '<h2>'.inlineText(substr($line,3)).'</h2>';
        else $out .= '<p>'.inlineText($line).'</p>';
    }
    return $out . ($list ? '</ul>' : '');
}
function published(string $section, string $query = '', string $category = '', int $limit = 100, int $offset = 0): array {
    $sql = "SELECT id,section,slug,title,seo_title,description,category,tags,cover,cover_alt,publish_at FROM bt_articles WHERE section=? AND status='published' AND publish_at<=UTC_TIMESTAMP()";
    $args = [$section];
    if ($query !== '') { $sql .= ' AND (title LIKE ? OR description LIKE ? OR tags LIKE ? OR body LIKE ?)'; $q='%'.$query.'%'; array_push($args,$q,$q,$q,$q); }
    if ($category !== '') { $sql .= ' AND category=?'; $args[] = $category; }
    $sql .= ' ORDER BY publish_at DESC,id DESC LIMIT '.max(1,min(101,$limit)).' OFFSET '.max(0,$offset);
    $s = db()->prepare($sql); $s->execute($args); return $s->fetchAll();
}
function cards(array $rows, string $heading = 'h2'): string {
    $out = '';
    foreach ($rows as $a) {
        $url = esc(articlePath($a)); $cover = (string)$a['cover'];
        $out .= '<article class="tile">';
        if ($cover !== '' && safeCover($cover)) $out .= '<a href="'.$url.'"><img class="cms-cover" loading="lazy" src="'.esc($cover).'" alt="'.esc($a['cover_alt']).'"></a>';
        $out .= '<p class="kicker">'.esc(substr((string)$a['publish_at'],0,10)).($a['category'] !== ''?' · '.esc($a['category']):'').'</p><'.$heading.'><a href="'.$url.'">'.esc($a['title']).'</a></'.$heading.'><p>'.esc($a['description']).'</p><a class="detail-link" href="'.$url.'">Read article →</a></article>';
    }
    return $out;
}
function publicTemplate(string $section, string $content, ?array $article=null): string {
    $html = file_get_contents(SITE_ROOT.'/'.$section.'/index.html');
    if ($html === false) throw new RuntimeException('Missing template');
    $html = sharedLayout($html);
    $html = preg_replace_callback('~<main\b[^>]*>.*?</main>~s', fn()=>'<main id="main" class="wrap page-content">'.$content.'</main>', $html, 1);
    $html = str_replace('</head>', '<link rel="stylesheet" href="/cms/public.css"></head>', $html);
    if ($article !== null) {
        $title = esc($article['seo_title']); $description = esc($article['description']);
        $url = esc(CANONICAL.articlePath($article));
        $html = preg_replace_callback('~<title>.*?</title>~s', fn()=>'<title>'.$title.'</title>', $html,1);
        $html = preg_replace_callback('~<meta name="description" content="[^"]*">~', fn()=>'<meta name="description" content="'.$description.'">', $html,1);
        $html = preg_replace_callback('~<link rel="canonical" href="[^"]*">~',fn()=>'<link rel="canonical" href="'.$url.'">',$html,1);
        $meta = '<meta property="og:type" content="article"><meta property="og:title" content="'.$title.'"><meta property="og:description" content="'.$description.'"><meta property="og:url" content="'.$url.'">';
        if ($article['cover'] !== '' && safeCover($article['cover'])) $meta .= '<meta property="og:image" content="'.esc(CANONICAL.$article['cover']).'"><meta name="twitter:card" content="summary_large_image">';
        $html = str_replace('</head>', $meta.'</head>', $html);
    }
    return $html;
}
