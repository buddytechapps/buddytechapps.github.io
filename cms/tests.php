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
if (!in_array('--database',$argv,true)) exit;
$pdo=db();
check((int)$pdo->query("SELECT COUNT(*) FROM bt_articles WHERE legacy_html IS NOT NULL")->fetchColumn()>=5,'legacy article import');
foreach ($pdo->query("SELECT section,slug,legacy_html FROM bt_articles WHERE legacy_html IS NOT NULL") as $a)
    check($a['legacy_html']===file_get_contents(SITE_ROOT.articlePath($a)),'legacy article unchanged: '.$a['slug']);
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
