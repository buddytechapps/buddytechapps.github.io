"""Standard-library unit tests; no network or third-party libraries."""
import importlib.util, json, re, unittest
from pathlib import Path
spec=importlib.util.spec_from_file_location('seo',Path(__file__).resolve().parents[1]/'scripts/phase4-seo.py')
seo=importlib.util.module_from_spec(spec);spec.loader.exec_module(seo)
class TestSEO(unittest.TestCase):
 def test_home(self):
  s='<html><head><title>Home</title><meta name="description" content="Company"></head><body><h1>BuddyTech Apps</h1><a href="index.html#apps">Apps</a><a href="tools/index.html">Tools</a></body></html>'
  out=seo.patch_html(s,'/',{})
  self.assertIn('href="/#apps"',out); self.assertIn('href="tools/index.html"',out)
  self.assertEqual(seo.Page(out).canon,[seo.BASE+'/'])
  self.assertEqual(seo.patch_html(out,'/',{}),out)
  j=json.loads(re.search(r'<script type="application/ld\+json">(.*?)</script>',out).group(1))
  self.assertEqual([n['@type'] for n in j['@graph']],['Organization','WebSite'])
 def test_related_and_href(self):
  s='<html><head><meta name="description" content="Image picker"><script src="tool.js" defer></script></head><body><h1>Image picker</h1><a href="../index.html">Home</a><a href="index.html">All tools</a><nav class="pdf-breadcrumb"></nav><div class="related-links"><a href="other.html">Other</a></div></body></html>'
  p='/tools/image-colour-picker.html'; names={'/tools/colour-palette-generator.html':'Palette','/tools/crop-image-to-shape.html':'Crop'}
  out=seo.patch_html(s,p,names)
  self.assertIn('href="/"',out);self.assertIn('href="index.html"',out);self.assertIn('href="crop-image-to-shape.html"',out);self.assertIn('<script src="tool.js" defer>',out);self.assertEqual(seo.patch_html(out,p,names),out)
 def test_redirect(self):
  old='Options -Indexes\nRewriteEngine On\nRewriteRule ^(?:index\\.html)?$ cms/public.php [L]\n'
  new=seo.htaccess(old);self.assertIn('%{THE_REQUEST}',new);self.assertEqual(seo.htaccess(new),new);self.assertTrue(new.endswith(old.splitlines()[-1]+'\n'))
 def test_hook_preserves(self):
  old='<?php\ndeclare(strict_types=1);\nrequire __DIR__ . "/bootstrap.php";'
  new=seo.hook(old);self.assertIn("require_once __DIR__ . '/phase4-seo.php';",new);self.assertTrue(new.endswith(old.splitlines()[-1]));self.assertEqual(seo.hook(new),new)
if __name__=='__main__':unittest.main()
