#!/usr/bin/env python3
"""Targeted, idempotent SEO patcher for the existing Hostinger document root."""
import argparse, html, json, os, re, shutil, subprocess, tempfile
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urljoin, urlsplit

BASE = 'https://buddytechapps.com'
APPS = {'pdf-master','cv-maker','touchx','unravel','doodlejoy','fruit-fusion','brick-rush','driveready-uk'}
# Reciprocal, intent-relevant links to tools with low incoming link counts.
LINKS = {
 'colour-shade-generator': ['colour-palette-generator'],
 'image-colour-picker': ['colour-palette-generator','crop-image-to-shape'],
 'bulk-image-resizer': ['crop-image-to-shape','file-size-converter'],
 'image-pixelator': ['crop-image-to-shape'],
 'band-name-generator': ['fake-words-generator'],
 'random-pin-generator': ['fake-words-generator','uuid-generator'],
 'diceware-passphrase-generator': ['uuid-generator'],
 'aspect-ratio-calculator': ['file-size-converter','win-loss-tie-percentage-calculator'],
 'decimal-timesheet-calculator': ['win-loss-tie-percentage-calculator'],
 'case-converter': ['find-and-replace-text'],
 'remove-line-breaks': ['find-and-replace-text'],
 'itf-14-barcode-generator': ['isbn-barcode-generator'],
 'datamatrix-barcode-generator': ['isbn-barcode-generator'],
 'character-frequency-counter': ['japanese-character-counter','text-similarity-checker'],
 'paragraph-counter': ['japanese-character-counter'],
 'text-difference-checker': ['text-similarity-checker','js-regex-tester'],
 'find-and-replace-text': ['js-regex-tester'],
 'keyword-counter': ['js-regex-tester','text-similarity-checker'],
 'text-reverser': ['shuffle-letters-generator'],
 'alphabetical-order-sorter': ['shuffle-letters-generator'],
 'xml-to-json-converter': ['xml-formatter'],
 'yaml-to-json': ['xml-formatter'],
}
ARCHIVE = ['steam-winter-sale-2026-best-deals','red-dead-redemption-3-rumours','gta-6-new-chapters-january-2027']
ARCHIVE_TITLES = ['Steam Winter Sale 2026: five PC game deals','Red Dead Redemption 3: development rumours','GTA 6: January 2027 story chapters fact-check']
HOME_REDIRECT = '# BuddyTech Phase 4: redirect explicit root index requests only.\nRewriteCond %{THE_REQUEST} \\s/+index\\.html(?:[?\\s]) [NC]\nRewriteRule ^index\\.html$ / [R=301,L,NE]\n'
class Page(HTMLParser):
 def __init__(self, source):
  super().__init__(convert_charrefs=True)
  self.canon=[]; self.desc=''; self.h1=''; self.in_h1=False; self.links=[]; self.schemas=0; self.date=''; self.times=[]
  self.feed(source)
 def handle_starttag(self, tag, attrs):
  a=dict(attrs)
  if tag=='link' and 'canonical' in (a.get('rel') or '').lower().split(): self.canon.append(a.get('href'))
  if tag=='meta':
   if a.get('name','').lower()=='description': self.desc=a.get('content','')
   if a.get('property')=='article:published_time':self.date=a.get('content','')
  if tag=='h1': self.in_h1=True
  if tag=='a' and a.get('href'): self.links.append(a['href'])
  if tag=='script' and a.get('type')=='application/ld+json': self.schemas+=1
  if tag=='time' and a.get('datetime'):self.times.append(a['datetime'])
 def handle_endtag(self, tag):
  if tag=='h1':self.in_h1=False
 def handle_data(self,data):
  if self.in_h1:self.h1+=data
def head_add(s, value):
 if len(re.findall(r'</head\s*>',s,re.I))!=1: raise ValueError('Expected exactly one head')
 return re.sub(r'</head\s*>',lambda m:value+'\n'+m.group(),s,count=1,flags=re.I)
def norm_links(s,path):
 def anchor(m):
  tag=m.group()
  def href(n):
   val=html.unescape(n.group(2)); dest=urlsplit(urljoin(BASE+path,val))
   if dest.netloc=='buddytechapps.com' and dest.path=='/index.html':
    result='/' + ('?'+dest.query if dest.query else '') + ('#'+dest.fragment if dest.fragment else '')
    return n.group(1)+html.escape(result,quote=True)+n.group(3)
   return n.group()
  return re.sub(r'(\bhref\s*=\s*["\'])([^"\']*)(["\'])',href,tag,flags=re.I)
 return re.sub(r'<a\b[^>]*>',anchor,s,flags=re.I)
def schema(s,path,p):
 if p.schemas or not p.h1.strip() or not p.desc: return s
 name=' '.join(p.h1.split()); url=BASE+path; parts=path.strip('/').split('/')
 org={'@type':'Organization','@id':BASE+'/#organization','name':'BuddyTech Apps','url':BASE+'/'}
 graph=[]
 if path=='/':
  graph=[org,{'@type':'WebSite','@id':BASE+'/#website','name':'BuddyTech Apps','url':BASE+'/', 'publisher':{'@id':org['@id']}}]
 elif parts[0] in ('tools','pdf-tools') and len(parts)==2:
  section='Online tools' if parts[0]=='tools' else 'PDF Tools'
  if parts[1]=='index.html':
   graph=[{'@type':'CollectionPage','name':name,'url':url,'description':p.desc}]
  else:
   graph=[{'@type':'WebApplication','name':name,'url':url,'description':p.desc,'applicationCategory':'UtilitiesApplication','operatingSystem':'Any','browserRequirements':'Requires JavaScript','offers':{'@type':'Offer','price':'0','priceCurrency':'GBP'},'publisher':org}]
   # Use the visible breadcrumb parent rather than invent a category URL.
   if re.search(r'class=["\'][^"\']*pdf-breadcrumb',s): graph.append({'@type':'BreadcrumbList','itemListElement':[{'@type':'ListItem','position':1,'name':section,'item':BASE+'/'+parts[0]+'/index.html'},{'@type':'ListItem','position':2,'name':name,'item':url}]})
 elif len(parts)==2 and parts[0] in APPS and parts[1]=='index.html':
  graph=[{'@type':'SoftwareApplication','name':name,'url':url,'description':p.desc,'operatingSystem':'Android','publisher':org}]
 elif len(parts)==2 and parts[0] in ('blog','guides') and parts[1]!='index.html':
  article={'@type':'Article','headline':name,'description':p.desc,'mainEntityOfPage':url,'publisher':org}
  date=p.date or (p.times[0] if p.times else '')
  if re.fullmatch(r'\d{4}-\d{2}-\d{2}(?:T[^<]+)?',date):article['datePublished']=date
  graph=[article]
 if not graph:return s
 js=json.dumps({'@context':'https://schema.org','@graph':graph},ensure_ascii=False,separators=(',',':')).replace('<','\\u003c').replace('>','\\u003e').replace('&','\\u0026')
 return head_add(s,'<script type="application/ld+json">'+js+'</script>')
def patch_html(s,path,names):
 s=norm_links(s,path);p=Page(s)
 if not p.canon:s=head_add(s,'<link rel="canonical" href="'+BASE+path+'">')
 elif len(p.canon)!=1 or p.canon[0]!=BASE+path:
  # Do not override intentional existing canonicals.
  return s
 if path.startswith('/tools/') and path.endswith('.html'):
  slug=Path(path).stem; add=[]
  for target in LINKS.get(slug,[]):
   dest='/tools/'+target+'.html'
   if dest not in names:raise ValueError('Missing related tool: '+dest)
   if not any(urlsplit(urljoin(BASE+path,l)).path==dest for l in p.links):
    add.append('<a href="'+target+'.html">'+html.escape(names[dest])+'</a>')
  if add:
   pattern=r'(<div class="related-links">)(.*?)(</div>)'
   s,n=re.subn(pattern,lambda m:m.group(1)+m.group(2)+''.join(add)+m.group(3),s,count=1,flags=re.S)
   if n!=1:raise ValueError('Related links container missing: '+path)
 return schema(s,path,Page(s))
def htaccess(s):
 if 'BuddyTech Phase 4: redirect explicit root index requests only.' in s:return s
 if not re.search(r'^\s*RewriteEngine\s+On\s*$',s,re.M|re.I): raise ValueError('Expected RewriteEngine On in existing .htaccess')
 return re.sub(r'(^\s*RewriteEngine\s+On[ \t]*\r?\n)',lambda m:m.group()+HOME_REDIRECT,s,count=1,flags=re.M|re.I)
def hook(s):
 marker="require_once __DIR__ . '/phase4-seo.php';"
 if marker in s:return s
 # Run immediately after strict-types declaration; preserve the live code.
 p=r'(declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;)'
 s,n=re.subn(p,lambda m:m.group()+'\n'+marker,s,count=1)
 if n!=1:raise ValueError('Expected strict_types in CMS public.php')
 return s
def main():
 ap=argparse.ArgumentParser();ap.add_argument('root');ap.add_argument('--dry-run',action='store_true');ap.add_argument('--helper',required=True);args=ap.parse_args()
 root=Path(args.root).resolve(); helper=Path(args.helper).read_bytes()
 required=['index.html','about.html','contact.html','.htaccess','cms/public.php','tools/index.html','pdf-tools/index.html','sitemap.xml']+[a+'/index.html' for a in APPS]
 for r in required:
  if not (root/r).is_file():raise SystemExit('Missing prerequisite '+r)
 # Only known public HTML sections; never traverse private /cms or server configuration.
 files=[p for p in root.glob('*.html') if p.is_file()]
 for sub in sorted(APPS|{'tools','pdf-tools','blog','guides','services'}):
  files += [p for p in (root/sub).rglob('*.html') if p.is_file() and not p.is_symlink()]
 names={}
 for f in files:
  path='/'+f.relative_to(root).as_posix();path='/' if path=='/index.html' else path
  if path.startswith('/tools/'):names[path]=' '.join(Page(f.read_text(encoding='utf8')).h1.split())
 if len(names)<60:raise SystemExit('Expected all 59 tools and directory')
 for a in ARCHIVE:
  if not (root/'blog'/ (a+'.html')).is_file():raise SystemExit('Expected archived article: '+a)
 changes={}
 for f in files:
  if f.is_symlink():continue
  r=f.relative_to(root).as_posix();path='/' if r=='index.html' else '/'+r
  old=f.read_text(encoding='utf8')
  new=patch_html(old,path,names)
  if new!=old: changes[r]=new.encode('utf8')
 for r,func in [('.htaccess',htaccess),('cms/public.php',hook)]:
  old=(root/r).read_text();new=func(old)
  if new!=old:changes[r]=new.encode()
 h='cms/phase4-seo.php'
 if not (root/h).exists() or (root/h).read_bytes()!=helper:changes[h]=helper
 print('Phase 4 planned:',len(changes),'files; sitemap and tool JS/CSS untouched.')
 if args.dry_run:
  print('\n'.join(sorted(changes)));return
 # Stage outside document root, lint changed PHP files before copying, back up originals.
 stage=Path(tempfile.mkdtemp(prefix='.buddytech-phase4-stage.',dir=root.parent))
 backup=Path(tempfile.mkdtemp(prefix='buddytech-phase4-backup.',dir=root.parent))
 written=[]
 try:
  for r,b in changes.items():
   f=stage/r;f.parent.mkdir(parents=True,exist_ok=True);f.write_bytes(b)
   if f.suffix=='.php':subprocess.run(['php','-l',str(f)],check=True)
   src=root/r
   if src.exists():
    dest=backup/r;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(src,dest)
  (backup/'manifest.json').write_text(json.dumps({'changed':list(changes),'new':[r for r in changes if not (root/r).exists()]},indent=2))
  for r in sorted(changes,key=lambda r:(r=='.htaccess',r=='cms/public.php',r)):
   target=root/r; tmp=target.with_name(target.name+'.phase4-tmp')
   shutil.copyfile(stage/r,tmp);os.chmod(tmp,(target.stat().st_mode & 0o777) if target.exists() else 0o644)
   os.replace(tmp,target);written.append(r)
 except BaseException:
  for r in reversed(written):
   if (backup/r).exists():shutil.copy2(backup/r,root/r)
   elif (root/r).exists():(root/r).unlink()
  raise
 finally:shutil.rmtree(stage)
 print('Phase 4 applied:',len(written),'files. Backup directory:',backup)
if __name__=='__main__':main()
