<?php
declare(strict_types=1);
// Applies only to successful public HTML responses from the existing CMS router.
// Does not change DB rows, filters, publication dates, sitemap, or user inputs.
if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
$bt4Path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($bt4Path) || !preg_match('~^/(?:index\.html|(?:blog|guides)/(?:[a-z0-9-]+\.html)?)?$~D', $bt4Path)) return;
ob_start(static function(string $body) use ($bt4Path): string {
    if (http_response_code() !== 200 || stripos($body, '</head>') === false) return $body;
    $base = 'https://buddytechapps.com';
    $path = $bt4Path === '/index.html' ? '/' : $bt4Path;
    if (in_array($path, ['/blog/','/guides/'], true)) $path .= 'index.html';
    $enc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $decode = static fn(string $s): string => trim(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    // Only exact root homepage links. Relative index.html in blog/guides means the section.
    $body = preg_replace_callback('~<a\b[^>]*>~i', static function(array $m) use ($path, $enc): string {
        return preg_replace_callback('~(\bhref\s*=\s*["\'])([^"\']*)(["\'])~i', static function(array $h) use ($path, $enc): string {
            $v = html_entity_decode($h[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $pattern = $path === '/' ? '~^(?:https://buddytechapps\.com/|/|\.\./)?index\.html(?=[?#]|$)~i' : '~^(?:https://buddytechapps\.com/|/|\.\./)index\.html(?=[?#]|$)~i';
            if (!preg_match($pattern,$v)) return $h[0];
            $new = preg_replace($pattern,'/',$v,1);
            return $h[1].$enc($new).$h[3];
        },$m[0]) ?? $m[0];
    }, $body) ?? $body;
    $add = '';
    if (!preg_match('~<link\b[^>]*\brel\s*=\s*["\']canonical["\']~i',$body)) {
        $add .= '<link rel="canonical" href="'.$enc($base.$path).'">';
    }
    // Legacy news articles remain findable, but do not re-enter the current technology feed.
    if ($path === '/blog/index.html' && empty($_GET['q']) && empty($_GET['category']) && (!isset($_GET['page']) || $_GET['page']==='1') && !str_contains($body,'id="bt4-gaming-archive"')) {
        $archive = [
          'steam-winter-sale-2026-best-deals'=>'Steam Winter Sale 2026: five PC game deals',
          'red-dead-redemption-3-rumours'=>'Red Dead Redemption 3: development rumours',
          'gta-6-new-chapters-january-2027'=>'GTA 6: January 2027 story chapters fact-check'
        ];
        $links='';
        foreach($archive as $slug=>$label) {
            $url='/blog/'.$slug.'.html';
            if (!is_file(__DIR__.'/../'.$url) || str_contains($body,$url) || preg_match('~href=["\']'.preg_quote($slug.'.html','~').'["\']~',$body)) continue;
            $links.='<li><a href="'.$enc($url).'">'.$enc($label).'</a></li>';
        }
        if ($links!=='') $body=preg_replace('~</main>~i','<section id="bt4-gaming-archive" class="paper"><h2>Gaming news archive</h2><ul>'.$links.'</ul></section></main>',$body,1) ?? $body;
    }
    // Current CMS articles may be generated from the DB; never infer dates, reviews, or ratings.
    if (!preg_match('~<script\b[^>]*\btype\s*=\s*["\']application/ld\+json["\']~i',$body)
        && preg_match('~<h1\b[^>]*>(.*?)</h1>~is',$body,$h)
        && preg_match('~<meta\s+name=["\']description["\']\s+content=["\']([^"\']*)["\']~i',$body,$d)) {
        $org=['@type'=>'Organization','@id'=>$base.'/#organization','name'=>'BuddyTech Apps','url'=>$base.'/'];
        $graph=[];
        if ($path==='/') $graph=[$org,['@type'=>'WebSite','@id'=>$base.'/#website','name'=>'BuddyTech Apps','url'=>$base.'/','publisher'=>['@id'=>$org['@id']]]];
        elseif (preg_match('~^/(blog|guides)/(?!index\.html)[a-z0-9-]+\.html$~D',$path)) {
            $a=['@type'=>'Article','headline'=>$decode($h[1]),'description'=>$decode($d[1]),'mainEntityOfPage'=>$base.$path,'publisher'=>$org];
            if (preg_match('~(?:<time\b[^>]*datetime|<meta\s+property=["\']article:published_time["\']\s+content)=["\'](\d{4}-\d{2}-\d{2})["\']~i',$body,$date)) $a['datePublished']=$date[1];
            $graph=[$a];
        }
        if ($graph) {
            $json=json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE);
            if ($json!==false) $add.='<script type="application/ld+json">'.$json.'</script>';
        }
    }
    if ($add!=='') $body=preg_replace_callback('~</head>~i',static fn($m)=>$add.$m[0],$body,1) ?? $body;
    return $body;
});
