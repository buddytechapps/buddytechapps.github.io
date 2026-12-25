<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') { http_response_code(403); exit('HTTPS required.'); }
ini_set('session.use_strict_mode','1');
session_name('buddytech_admin');
session_set_cookie_params(['lifetime'=>0,'path'=>'/cms/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);
session_start();
if (!empty($_SESSION['admin']) && (time()-(int)($_SESSION['last']??0)>1800)) {
    $_SESSION=[]; session_regenerate_id(true);
}
if (!empty($_SESSION['admin'])) $_SESSION['last']=time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function token(): string { return '<input type="hidden" name="csrf" value="'.esc($_SESSION['csrf']).'">'; }
function formVal(string $name): string { $v=$_POST[$name]??''; return is_string($v)?trim($v):''; }
function redirectAdmin(string $query=''): never { header('Location: /cms/admin.php'.$query, true,303); exit; }
function boxInput(string $label,string $name,string $value,int $max,bool $required=false,string $type='text'): string {
    return '<label>'.esc($label).'<input type="'.esc($type).'" name="'.esc($name).'" value="'.esc($value).'" maxlength="'.$max.'"'.($required?' required':'').'></label>';
}
function adminPage(string $body): never {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>BuddyTech CMS</title><link rel="icon" href="/assets/favicon.svg"><link rel="stylesheet" href="/cms/admin.css"></head><body><header><div class="wrap"><a class="brand" href="/cms/admin.php"><span>BT</span> BuddyTech CMS</a>'.(!empty($_SESSION['admin'])?'<form method="post">'.token().'<input type="hidden" name="action" value="logout"><button class="quiet">Sign out</button></form>':'').'</div></header><main class="wrap">'.$body.'</main></body></html>'; exit;
}
function validateFields(array $a): void {
    if (!in_array($a['section'],['blog','guides'],true)||!validSlug($a['slug'])) throw new InvalidArgumentException('Use a valid, unique article slug and section.');
    foreach (['title'=>255,'seo_title'=>255,'description'=>320,'category'=>80,'tags'=>255,'cover'=>255,'cover_alt'=>255,'body'=>150000] as $key=>$max)
        if (mb_strlen($a[$key])>$max) throw new InvalidArgumentException('One or more fields exceed the length limit.');
    if ($a['title']===''||$a['seo_title']===''||$a['description']===''||$a['body']==='') throw new InvalidArgumentException('Title, SEO title, description and article body are required.');
    if (!safeCover($a['cover']) || ($a['cover']!=='' && !is_file(SITE_ROOT.$a['cover']))) throw new InvalidArgumentException('Use an existing local image path, or upload a cover.');
    if ($a['cover']!=='' && $a['cover_alt']==='') throw new InvalidArgumentException('Add alt text for the cover image.');
}
function uploadCover(): ?string {
    if (!isset($_FILES['image'])||$_FILES['image']['error']===UPLOAD_ERR_NO_FILE) return null;
    $file=$_FILES['image'];
    if ($file['error']!==UPLOAD_ERR_OK || $file['size']>5*1024*1024 || !is_uploaded_file($file['tmp_name'])) throw new InvalidArgumentException('Choose a valid image up to 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    $size=@getimagesize($file['tmp_name']);
    if (!$ext||!$size||$size[0]>5000||$size[1]>5000) throw new InvalidArgumentException('Only JPEG, PNG or WebP images up to 5000 pixels per side are allowed.');
    // Image directory is pre-created by deployment with script execution disabled.
    $dir=SITE_ROOT.'/cms-media';
    if (!is_dir($dir)||!is_file($dir.'/.htaccess')) throw new InvalidArgumentException('Media directory is not configured.');
    $name=bin2hex(random_bytes(16)).'.'.$ext;
    if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Unable to save image');
    return '/cms-media/'.$name;
}
$error=''; $saved='';
try {
    $pdo=db(); $c=config();
    if (empty($c['admin_password_hash']) || !is_string($c['admin_password_hash']) || strlen($c['admin_password_hash'])<50) throw new RuntimeException('Admin credentials missing');
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!hash_equals($_SESSION['csrf'],formVal('csrf'))) { http_response_code(403); exit('Invalid form token. Reload the page.'); }
        $action=formVal('action');
        if ($action==='login') {
            $key=hash('sha256',($_SERVER['REMOTE_ADDR']??'unknown').'|'.$c['admin_password_hash']);
            $pdo->exec("DELETE FROM bt_login_attempts WHERE window_start<UTC_TIMESTAMP()-INTERVAL 1 DAY");
            $s=$pdo->prepare("INSERT INTO bt_login_attempts (fingerprint,window_start,attempts) VALUES (?,UTC_TIMESTAMP(),1) ON DUPLICATE KEY UPDATE attempts=IF(window_start<UTC_TIMESTAMP()-INTERVAL 15 MINUTE,1,attempts+1),window_start=IF(window_start<UTC_TIMESTAMP()-INTERVAL 15 MINUTE,UTC_TIMESTAMP(),window_start)");
            $s->execute([$key]); $s=$pdo->prepare('SELECT attempts FROM bt_login_attempts WHERE fingerprint=?'); $s->execute([$key]);
            if ((int)$s->fetchColumn()>10) $error='Too many attempts. Try again in 15 minutes.';
            elseif (strlen(formVal('password'))<=1024 && password_verify(formVal('password'),$c['admin_password_hash'])) {
                $s=$pdo->prepare('DELETE FROM bt_login_attempts WHERE fingerprint=?'); $s->execute([$key]);
                session_regenerate_id(true); $_SESSION=['admin'=>true,'last'=>time(),'csrf'=>bin2hex(random_bytes(32))]; redirectAdmin();
            } else $error='Incorrect password.';
        } elseif (empty($_SESSION['admin'])) { http_response_code(403); exit('Sign in first.'); }
        elseif ($action==='logout') {
            $_SESSION=[]; session_destroy(); setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/cms/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']); redirectAdmin();
          } elseif ($action==='save_enquiry') {
            $id=(int)formVal('id');
            enquirySaveNotes($pdo,$id,formVal('status'),formVal('notes'));
            redirectAdmin('?enquiries=1&request='.$id.'&saved=1');
        } elseif ($action==='save_page') {
            $path=formVal('path'); $values=$_POST['fields']??[];
            if (!is_array($values)) throw new InvalidArgumentException('Invalid page fields.');
            saveManagedPage($pdo,$path,formVal('source_hash'),$values,formVal('reset')==='1');
            redirectAdmin('?pages=1&page='.rawurlencode($path).'&saved=1');
        } elseif ($action==='save') {
            $id=(int)formVal('id'); $current=null;
            if ($id) {
                $s=$pdo->prepare('SELECT * FROM bt_articles WHERE id=?'); $s->execute([$id]); $current=$s->fetch();
                if (!$current||$current['legacy_html']!==null) throw new InvalidArgumentException('Imported articles are preserved; this editor edits new CMS articles only.');
            }
            $a=[]; foreach(['section','slug','title','seo_title','description','category','tags','cover','cover_alt','body'] as $field) $a[$field]=formVal($field);
            if ($current) { $a['section']=$current['section']; $a['slug']=$current['slug']; }
            if (!in_array($a['section'],['blog','guides'],true)||!validSlug($a['slug'])) throw new InvalidArgumentException('Invalid article URL.');
            if (is_file(SITE_ROOT.'/'.$a['section'].'/'.$a['slug'].'.html')) throw new InvalidArgumentException('This URL belongs to an existing static page.');
            $a['status']=formVal('status');
            if (!in_array($a['status'],['draft','published','archived'],true)) throw new InvalidArgumentException('Invalid status.');
            $a['publish_at']=null; $when=formVal('publish_at');
            if ($when!=='') {
                $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$when,new DateTimeZone('Europe/London'));
                if (!$date||$date->format('Y-m-d\TH:i')!==$when) throw new InvalidArgumentException('Invalid publication date.');
                $a['publish_at']=$date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            } elseif ($a['status']==='published') $a['publish_at']=gmdate('Y-m-d H:i:s');
            $cover=uploadCover(); if ($cover!==null) $a['cover']=$cover;
            validateFields($a);
            if ($current) {
                $s=$pdo->prepare('UPDATE bt_articles SET title=?,seo_title=?,description=?,category=?,tags=?,cover=?,cover_alt=?,body=?,status=?,publish_at=? WHERE id=? AND legacy_html IS NULL');
                $s->execute([$a['title'],$a['seo_title'],$a['description'],$a['category'],$a['tags'],$a['cover'],$a['cover_alt'],$a['body'],$a['status'],$a['publish_at'],$id]);
            } else {
                $s=$pdo->prepare('INSERT INTO bt_articles(section,slug,title,seo_title,description,category,tags,cover,cover_alt,body,status,publish_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
                $s->execute(array_values($a)); $id=(int)$pdo->lastInsertId();
            }
            redirectAdmin('?edit='.$id.'&saved=1');
        } else { http_response_code(400); exit('Invalid action.'); }
    }
    $notice=$error!==''?'<p class="notice error" role="alert">'.esc($error).'</p>':'';
    if (empty($_SESSION['admin'])) adminPage('<section class="login"><h1>Sign in</h1>'.$notice.'<form method="post">'.token().'<input type="hidden" name="action" value="login"><label>Admin password<input type="password" name="password" autocomplete="current-password" required></label><button>Sign in</button></form></section>');
    if (isset($_GET['enquiries'])) enquiryAdmin($pdo);
    if (isset($_GET['pages'])) pageAdmin($pdo);
    $edit=isset($_GET['edit'])?(int)$_GET['edit']:null;
    if ($edit!==null) {
        $a=array_fill_keys(['section','slug','title','seo_title','description','category','tags','cover','cover_alt','body','status','publish_at'],''); $a['section']='blog'; $a['status']='draft';
        if ($edit) { $s=$pdo->prepare('SELECT * FROM bt_articles WHERE id=?'); $s->execute([$edit]); $a=$s->fetch(); if (!$a||$a['legacy_html']!==null) { http_response_code(404); exit('Editable article not found'); } }
        $d=$a['publish_at']? (new DateTimeImmutable($a['publish_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/London'))->format('Y-m-d\TH:i'):'';
        $opts=''; foreach(['draft'=>'Draft','published'=>'Publish / schedule','archived'=>'Archived'] as $v=>$label) $opts.='<option value="'.$v.'"'.($a['status']===$v?' selected':'').'>'.$label.'</option>';
        $body='<a href="/cms/admin.php">← All articles</a><h1>'.($edit?'Edit article':'New article').'</h1>'.(isset($_GET['saved'])?'<p class="notice" role="status">Article saved.</p>':'').'<form method="post" enctype="multipart/form-data" class="editor">'.token().'<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="'.$edit.'"><div class="columns"><section class="panel"><h2>Content</h2>'.boxInput('Title','title',$a['title'],255,true).'<label>Article body <small>Plain text, ## headings, ### subheadings, - lists, [label](https://url)</small><textarea name="body" rows="20" required>'.esc($a['body']).'</textarea></label></section><aside class="panel"><h2>Publishing</h2><label>Section<select name="section"'.($edit?' disabled':'').'><option value="blog"'.($a['section']==='blog'?' selected':'').'>Gaming news</option><option value="guides"'.($a['section']==='guides'?' selected':'').'>Guides</option></select></label>'.boxInput('URL slug','slug',$a['slug'],160,!$edit).'<small>URL and section are fixed after creation.</small><label>Status<select name="status">'.$opts.'</select></label><label>Publish at (UK time; blank = now)<input type="datetime-local" name="publish_at" value="'.esc($d).'"></label>'.boxInput('Category','category',$a['category'],80).boxInput('Tags','tags',$a['tags'],255).'<h2>SEO and cover</h2>'.boxInput('SEO title','seo_title',$a['seo_title'],255,true).'<label>Meta description<textarea name="description" rows="3" maxlength="320" required>'.esc($a['description']).'</textarea></label>'.boxInput('Existing cover image path','cover',$a['cover'],255).'<label>Upload JPEG, PNG or WebP<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>'.boxInput('Cover alt text','cover_alt',$a['cover_alt'],255).'<button>Save article</button></aside></div></form>';
        adminPage($body);
    }
    $rows=$pdo->query('SELECT * FROM bt_articles ORDER BY updated_at DESC,id DESC LIMIT 500')->fetchAll();
    $counts=['draft'=>0,'published'=>0,'archived'=>0]; foreach($rows as $a) $counts[$a['status']]++;
    $body='<p><a href="/cms/admin.php?pages=1">Manage app and service pages →</a> · <a href="/cms/admin.php?enquiries=1">Enquiries →</a></p><div class="toolbar"><div><h1>Articles</h1><p class="muted">'.count($rows).' articles · '.$counts['draft'].' drafts · '.$counts['published'].' published or scheduled</p></div><a class="button" href="?edit=0">New article</a></div><div class="panel table-wrap"><table><thead><tr><th>Title</th><th>Section</th><th>Status</th><th>Publish (UTC)</th><th>Action</th></tr></thead><tbody>';
    foreach ($rows as $a) {
        $state=$a['status']==='published'&&$a['publish_at']>gmdate('Y-m-d H:i:s')?'scheduled':$a['status'];
        $body.='<tr><td><strong>'.esc($a['title']).'</strong><small>'.esc($a['slug']).'</small></td><td>'.esc(sectionName($a['section'])).'</td><td><span class="status">'.esc($state).'</span></td><td>'.esc((string)$a['publish_at']).'</td><td>'.($a['legacy_html']!==null?'<a href="'.esc(articlePath($a)).'">View original</a>': '<a href="?edit='.$a['id'].'">Edit</a>').'</td></tr>';
    }
    adminPage($body.'</tbody></table></div><p class="muted">Imported articles retain their exact original design and URLs. New articles are database-managed.</p>');
} catch (InvalidArgumentException $e) {
    http_response_code(400); adminPage('<section class="panel"><h1>Article not saved</h1><p class="notice error">'.esc($e->getMessage()).'</p><p>Use your browser Back button to return to your form.</p><a href="/cms/admin.php">All articles</a></section>');
} catch (Throwable $e) {
    error_log('BuddyTech CMS: admin operation failed');
    http_response_code(503); adminPage('<section class="panel"><h1>CMS unavailable</h1><p>Check deployment configuration and database setup. No credentials are shown here.</p></section>');
}
