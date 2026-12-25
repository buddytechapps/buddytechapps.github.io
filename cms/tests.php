<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/bootstrap.php';
function check(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); echo "PASS: $message\n"; }
check(validSlug('new-article-2027')&&!validSlug('../x')&&!validSlug('index'),'slug validation');
check(safeCover('/assets/news/example.jpg')&&!safeCover('/assets/news/../bad.php')&&!safeCover('//example.com/x.jpg'),'cover restrictions');
check(!str_contains(bodyHtml('<script>alert(1)</script>'),'<script>'),'HTML is escaped');
check(!str_contains(bodyHtml('[x](javascript:alert)'),'href='),'unsafe link is not clickable');
check(str_contains(bodyHtml('[source](https://example.com/page)'),'href="https://example.com/page"'),'HTTPS links rendered');
check(str_contains(bodyHtml("## Heading\n- One\n- Two"),'<h2>Heading</h2><ul><li>One</li><li>Two</li></ul>'),'headings and lists');
check(managedPagePath('/pdf-master/')==='/pdf-master/index.html' && managedPagePath('/services/')==='/services/index.html' && managedPagePath('/../cms/config.php')===null && managedPagePath('/pdf-master/privacy-policy.html')===null,'managed page routing');
foreach (managedPages() as $path=>$name) {
    $source=pageSource($path); $fields=pageFields($source,$path);
    check(isset($fields['seo_title'],$fields['description']),'editable metadata: '.$path);
    check(renderPageFields($source,$path,[])===$source,'no overrides preserve source: '.$path);
}
$sample='<title>Before</title><meta name="description" content="Old"><main><h1>Original</h1><p>Keep <a href="/contact.html">link</a></p><p>Other</p></main><footer>Footer</footer><script src="/test.js"></script>';
$updated=renderPageFields($sample,'/about.html',['text_0'=>'<script>alert(1)</script>','text_1'=>'New copy','description'=>'A "quote"','seo_title'=>'New & title']);
check(str_contains($updated,'<h1>&lt;script&gt;alert(1)&lt;/script&gt;</h1>') && str_contains($updated,'<p>New copy</p>') && str_contains($updated,'<a href="/contact.html">link</a>') && str_contains($updated,'content="A &quot;quote&quot;"'),'page overrides escape output and preserve rich content');
check(!str_contains(sharedLayout($sample),'</body>') && str_contains(sharedLayout($sample),'<script src="/test.js"></script>'),'shared footer preserves trailing scripts');
check(!isset(pageFields(pageSource('/services/quote.html'),'/services/quote.html')['text_0']),'quote form copy protected');

$secret=str_repeat('a',64); $raw='{"action":"test"}'; $ts=(string)time(); $sign=hash_hmac('sha256',$ts.'.'.$raw,$secret);
check(enquirySigned($secret,$ts,$sign,$raw,time())&&!enquirySigned($secret,$ts,$sign,$raw.' ',time())&&!enquirySigned($secret,$ts,$sign,$raw,time()+301),'CRM rejects modified or stale messages');
$d=['request_id'=>str_repeat('a',32),'kind'=>'support','name'=>'Test Person','email'=>'test@example.com','app'=>'pdf-master','details'=>'Synthetic support request'];
check(enquiryData($d)['app']==='pdf-master','valid request');
try { enquiryData(array_replace($d,['email'=>'not-email'])); throw new RuntimeException('Invalid email accepted'); } catch (InvalidArgumentException $e) { echo "PASS: invalid enquiry rejected\n"; }
if (!in_array('--database',$argv,true)) exit;
$pdo=db();
check((int)$pdo->query("SELECT COUNT(*) FROM bt_articles WHERE legacy_html IS NOT NULL")->fetchColumn()>=5,'legacy article import');
foreach ($pdo->query("SELECT section,slug,legacy_html FROM bt_articles WHERE legacy_html IS NOT NULL") as $a)
    check($a['legacy_html']===file_get_contents(SITE_ROOT.articlePath($a)),'legacy article unchanged: '.$a['slug']);
$source=pageSource('/about.html'); $hash=hash('sha256',$source);
$fields=pageFields($source,'/about.html');
$fields['seo_title']='Testing CMS page';
saveManagedPage($pdo,'/about.html',$hash,$fields);
check(pageOverrides($pdo,'/about.html',$source)['seo_title']==='Testing CMS page','page changes stored');
check(pageOverrides($pdo,'/about.html',$source.' ')===[],'stale page overrides ignored');
saveManagedPage($pdo,'/about.html',$hash,[],true);
check(pageOverrides($pdo,'/about.html',$source)===[],'reset restores original');
enquiryTable($pdo);
$pdo->beginTransaction();
try {
$d['request_id']=bin2hex(random_bytes(16)); check(enquiryStore($pdo,$d)&&!enquiryStore($pdo,$d),'request stored once');
enquiryDelivery($pdo,$d['request_id'],'sent');
$s=$pdo->prepare('SELECT id,delivery FROM bt_enquiries WHERE request_id=?');$s->execute([$d['request_id']]);$q=$s->fetch();check($q['delivery']==='sent','notification status stored');
enquirySaveNotes($pdo,(int)$q['id'],'contacted','Synthetic note');
} finally { $pdo->rollBack(); }
$pdo->beginTransaction();
try {
    $s=$pdo->prepare("INSERT INTO bt_articles (section,slug,title,seo_title,description,body,status,publish_at) VALUES ('blog',?,?,?,?,?,?,?)");
    $s->execute(['cms-test-past','Test past','Test past','Description','Body','published','2000-01-01 00:00:00']);
    $s->execute(['cms-test-future','Test future','Test future','Description','Body','published','2099-01-01 00:00:00']);
    $s->execute(['cms-test-draft','Test draft','Test draft','Description','Body','draft',null]);
    $slugs=array_column(published('blog','Test'),'slug');
    check(in_array('cms-test-past',$slugs,true)&&!in_array('cms-test-future',$slugs,true)&&!in_array('cms-test-draft',$slugs,true),'public list excludes drafts and future articles');
    $html=publicTemplate('blog','<article>Test</article>',['section'=>'blog','slug'=>'cms-test-past','seo_title'=>'Test SEO','description'=>'Test description','cover'=>'']);
    check(str_contains($html,'<title>Test SEO</title>')&&str_contains($html,CANONICAL.'/blog/cms-test-past.html'),'new article SEO and canonical URL');
} finally { $pdo->rollBack(); }
