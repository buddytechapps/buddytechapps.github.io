<?php
declare(strict_types=1);

function managedPages(): array {
    return [
        '/about.html'=>'About us',
        '/contact.html'=>'Support and contact',
        '/pdf-master/index.html'=>'PDF Master',
        '/cv-maker/index.html'=>'CV Maker',
        '/touchx/index.html'=>'TouchX',
        '/unravel/index.html'=>'Unravel',
        '/doodlejoy/index.html'=>'DoodleJoy',
        '/fruit-fusion/index.html'=>'Fruit Fusion',
        '/brick-rush/index.html'=>'Brick Rush',
        '/driveready-uk/index.html'=>'DriveReady UK',
        '/services/index.html'=>'Services',
        '/services/portfolio.html'=>'Portfolio',
        '/services/website-development.html'=>'Website development',
        '/services/android-development.html'=>'Android development',
        '/services/maintenance.html'=>'Maintenance',
        '/services/custom-software.html'=>'Custom software',
        '/services/quote.html'=>'Get a quote',
    ];
}

function managedPagePath(string $path): ?string {
    if (isset(managedPages()[$path])) return $path;
    if (str_ends_with($path,'/') && isset(managedPages()[$path.'index.html'])) return $path.'index.html';
    return null;
}
function pageSource(string $path): string {
    if (!isset(managedPages()[$path])) throw new InvalidArgumentException('Unknown page.');
    $html=file_get_contents(SITE_ROOT.$path);
    if ($html===false) throw new RuntimeException('Page source missing.');
    return $html;
}
function pagePlain(string $html): string { return trim(html_entity_decode($html,ENT_QUOTES|ENT_HTML5,'UTF-8')); }
function pageFields(string $html,string $path): array {
    $fields=[];
    if (preg_match('~<title>([^<]*)</title>~i',$html,$m)) $fields['seo_title']=pagePlain($m[1]);
    if (preg_match('~<meta name="description" content="([^"]*)">~i',$html,$m)) $fields['description']=pagePlain($m[1]);
    // Keep the quote form and its security/status text untouched.
    if ($path==='/services/quote.html') return $fields;
    if (preg_match('~<main\b[^>]*>(.*?)</main>~s',$html,$main)) {
        preg_match_all('~<(h[123]|p)\b[^>]*>([^<]+)</\1>~is',$main[1],$matches,PREG_SET_ORDER);
        foreach ($matches as $i=>$m) {
            $value=pagePlain($m[2]);
            if ($value!=='') $fields['text_'.$i]=$value;
        }
    }
    return $fields;
}
function pageTable(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS bt_page_overrides (
        path VARCHAR(180) NOT NULL PRIMARY KEY,
        source_hash CHAR(64) NOT NULL,
        content_json MEDIUMTEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
function pageOverrides(PDO $pdo,string $path,string $html): array {
    try {
        $s=$pdo->prepare('SELECT source_hash,content_json FROM bt_page_overrides WHERE path=?'); $s->execute([$path]); $a=$s->fetch();
        if (!$a || !hash_equals($a['source_hash'],hash('sha256',$html))) return [];
        $v=json_decode($a['content_json'],true,32,JSON_THROW_ON_ERROR);
        return is_array($v)?array_filter($v,'is_string'):[];
    } catch (PDOException $e) {
        if ($e->getCode()==='42S02') return []; // Before the additive migration.
        throw $e;
    }
}
function renderPageFields(string $html,string $path,array $values): string {
    $fields=pageFields($html,$path);
    $v=array_intersect_key($values,$fields);
    if (isset($v['seo_title'])) $html=preg_replace_callback('~<title>[^<]*</title>~i',fn()=>'<title>'.esc($v['seo_title']).'</title>',$html,1);
    if (isset($v['description'])) $html=preg_replace_callback('~<meta name="description" content="[^"]*">~i',fn()=>'<meta name="description" content="'.esc($v['description']).'">',$html,1);
    if ($path!=='/services/quote.html') {
        $html=preg_replace_callback('~(<main\b[^>]*>)(.*?)(</main>)~s', function($m) use($v) {
            $i=0;
            $inner=preg_replace_callback('~(<(h[123]|p)\b[^>]*>)([^<]+)(</\2>)~is',function($n) use(&$i,$v) {
                $key='text_'.$i++;
                return isset($v[$key])?$n[1].esc($v[$key]).$n[4]:$n[0];
            },$m[2]);
            return $m[1].$inner.$m[3];
        },$html,1);
    }
    return $html;
}
function saveManagedPage(PDO $pdo,string $path,string $hash,array $posted,bool $reset=false): void {
    $html=pageSource($path);
    if (!hash_equals(hash('sha256',$html),$hash)) throw new InvalidArgumentException('The original page changed. Reload the editor before saving.');
    $fields=pageFields($html,$path); $values=[];
    if (!$reset) foreach ($fields as $key=>$original) {
        $val=$posted[$key]??null; $max=$key==='seo_title'?255:($key==='description'?320:4000);
        if (!is_string($val) || trim($val)==='' || mb_strlen($val)>$max) throw new InvalidArgumentException('Complete all fields within their length limits.');
        if ($val!==$original) $values[$key]=$val;
    }
    pageTable($pdo);
    $s=$pdo->prepare('INSERT INTO bt_page_overrides(path,source_hash,content_json) VALUES (?,?,?) ON DUPLICATE KEY UPDATE source_hash=VALUES(source_hash),content_json=VALUES(content_json)');
    $s->execute([$path,$hash,json_encode($values,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
function pageAdmin(PDO $pdo): never {
    $path=$_GET['page']??'';
    $nav='<p><a href="/cms/admin.php">Articles</a> · <a href="/cms/admin.php?pages=1">App and service pages</a></p>';
    if (!is_string($path) || $path==='') {
        $body=$nav.'<h1>App and service pages</h1><p class="muted">Edit SEO and plain text without changing the design, links, or forms.</p><div class="panel table-wrap"><table><thead><tr><th>Page</th><th>URL</th><th>Action</th></tr></thead><tbody>';
        foreach (managedPages() as $url=>$name) $body.='<tr><td>'.esc($name).'</td><td>'.esc($url).'</td><td><a href="?pages=1&amp;page='.rawurlencode($url).'">Edit</a> · <a href="'.esc($url).'">View</a></td></tr>';
        adminPage($body.'</tbody></table></div>');
    }
    $html=pageSource($path); $fields=pageFields($html,$path); $values=pageOverrides($pdo,$path,$html);
    $body=$nav.'<h1>Edit '.esc(managedPages()[$path]).'</h1>'.(isset($_GET['saved'])?'<p class="notice" role="status">Page saved.</p>':'').'<p><a href="'.esc($path).'">View page</a></p><form method="post" class="panel editor">'.token().'<input type="hidden" name="action" value="save_page"><input type="hidden" name="path" value="'.esc($path).'"><input type="hidden" name="source_hash" value="'.hash('sha256',$html).'">';
    foreach ($fields as $key=>$original) {
        $label=$key==='seo_title'?'Browser / SEO title':($key==='description'?'Meta description':'Content: '.mb_strimwidth($original,0,70,'…'));
        $max=$key==='seo_title'?255:($key==='description'?320:4000);
        $body.='<label>'.esc($label).'<textarea name="fields['.esc($key).']" rows="'.($key==='seo_title'?2:3).'" maxlength="'.$max.'" required>'.esc($values[$key]??$original).'</textarea></label>';
    }
    adminPage($body.'<p class="muted">Changes become visible immediately. Source HTML is preserved.</p><button>Save page</button> <button class="quiet" name="reset" value="1" formnovalidate>Restore original text</button></form>');
}
