from pathlib import Path
from playwright.sync_api import sync_playwright
from urllib.parse import urlparse
from tempfile import TemporaryDirectory
import os, subprocess, json, io, zipfile, xml.etree.ElementTree as ET, threading, http.server, functools, socket
from PIL import Image
ROOT=Path(__file__).resolve().parents[1]
SLUGS=json.loads((ROOT/'tests/phase1-slugs.json').read_text())
class Quiet(http.server.SimpleHTTPRequestHandler):
 def log_message(self,*args): pass
server=http.server.ThreadingHTTPServer(('127.0.0.1',0),functools.partial(Quiet,directory=str(ROOT)))
threading.Thread(target=server.serve_forever,daemon=True).start()
base=f'http://127.0.0.1:{server.server_port}/tools/'
expected={'text-reverser':'!hceTydduB ,olleH','case-converter':'HELLO FROM BUDDYTECH! THIS IS A TEST.','remove-duplicate-lines':'Apple\nBanana\nCherry','remove-line-breaks':'First line Second line Third line','alphabetical-order-sorter':'Apple\nbanana\nitem 2\nitem 10\npear','find-and-replace-text':'Hi world!\nHi BuddyTech!','px-to-rem-converter':'1.5 rem','random-pin-generator':None,'csv-to-qif-converter':'!Type:Bank','vcf-to-csv-converter':'Name,First Name,Last Name,Email,Phone,Organization','base32-encoder':'NBSWY3DP','mime-encoder':'=?UTF-8?B?','ascii-encoder':'65 66 67','colour-shade-generator':'#4F46E5','css-text-gradient-generator':'linear-gradient','text-difference-checker':'- Old content\n+ New content','android-app-icon-generator':'Android resource ZIP is ready','cron-expression-generator':'0 9 * * MON-FRI','diceware-passphrase-generator':None,'csv-to-json':'"score": "42"'}
with TemporaryDirectory() as tmp, sync_playwright() as p:
 browser=p.chromium.launch(executable_path=os.getenv("CHROMIUM_EXECUTABLE"),headless=True,args=['--no-sandbox'])
 context=browser.new_context(viewport={'width':1366,'height':900},accept_downloads=True)
 page=context.new_page()
 errors=[]
 page.on('pageerror',lambda e:errors.append(str(e)))
 for slug in SLUGS:
  page.goto(base+slug+'.html')
  if slug=='android-app-icon-generator':
   path=Path(tmp)/'icon.png';im=Image.new('RGBA',(256,256),(10,110,180,255));im.save(path)
   page.locator('#image-file').set_input_files(str(path))
  page.locator('#run').click()
  page.wait_for_function("document.querySelector('#output').value.length>0 || document.querySelector('#result').classList.contains('error')")
  assert not page.locator('#result').evaluate("x=>x.classList.contains('error')"), (slug,page.locator('#result').inner_text())
  output=page.locator('#output').input_value()
  if expected[slug]: assert expected[slug] in output,(slug,output)
  if slug=='random-pin-generator':assert len(output.splitlines())==5 and all(len(x)==6 and x.isdigit() for x in output.splitlines())
  if slug=='diceware-passphrase-generator':assert len(output.split())==8 and '82 bits' in page.locator('#result').inner_text()
  assert page.locator('#download').is_enabled(),slug
  with page.expect_download() as info:page.locator('#download').click()
  download=info.value; d=Path(tmp)/(slug+'-'+download.suggested_filename);download.save_as(str(d));assert d.stat().st_size>0
  if slug=='android-app-icon-generator':
   with zipfile.ZipFile(d) as z:
    assert z.testzip() is None
    assert len(z.namelist())==14,z.namelist()
    for n in z.namelist():
     if n.endswith('.xml'):ET.fromstring(z.read(n))
    for name,size in [('res/mipmap-mdpi/ic_launcher.png',48),('res/mipmap-xxxhdpi/ic_launcher_foreground.png',432),('play-store-icon-512.png',512)]:
     im=Image.open(io.BytesIO(z.read(name)));assert im.size==(size,size),(name,im.size)
  # Reset state and mobile width test
  page.get_by_role('button',name='Reset',exact=True).click()
  assert page.locator('#output').input_value()=='' and page.locator('#download').is_disabled()
  page.set_viewport_size({'width':390,'height':844})
  assert page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1'),(slug,page.evaluate('document.documentElement.scrollWidth'))
  page.set_viewport_size({'width':1366,'height':900})
  print('PASS UI',slug,flush=True)
 # Regex isolation and replacement groups
 page.goto(base+'find-and-replace-text.html')
 page.locator('#source').fill('abc 123')
 page.locator('#find').fill('(\\d+)')
 page.locator('#replacement').fill('[$1]')
 page.locator('#regex').check()
 page.locator('#run').click()
 page.wait_for_function("document.querySelector('#output').value==='abc [123]'")
 page.locator('#source').fill('a'*25000+'!')
 page.locator('#find').fill('(a+)+$')
 page.locator('#run').click()
 page.wait_for_function("document.querySelector('#result').classList.contains('error')",timeout=5000)
 assert 'timed out' in page.locator('#result').inner_text()
 # CSV reverse mode must preserve a custom input rather than replace it.
 page.goto(base+'csv-to-json.html')
 page.locator('#source').fill('[{"x":3}]')
 page.locator('#mode').select_option('json-csv')
 assert page.locator('#source').input_value()=='[{"x":3}]'
 page.locator('#run').click()
 assert page.locator('#output').input_value()=='x\n3' or page.locator('#output').input_value()=='x\r\n3'
 # Copy control via permission on localhost
 context.grant_permissions(['clipboard-read','clipboard-write'])
 page.locator('#copy').click()
 page.wait_for_function("document.querySelector('#result').textContent.includes('Copied')")
 page.goto(base+'index.html')
 hrefs=page.locator('.tool-card').evaluate_all('els=>els.map(e=>e.getAttribute("href"))')
 assert len(hrefs)==26 and all(s+'.html' in hrefs for s in SLUGS)
 page.screenshot(path='/tmp/buddy-phase1-index.png',full_page=True)
 page.set_viewport_size({'width':390,'height':844});assert page.evaluate('document.documentElement.scrollWidth <= window.innerWidth + 1')
 page.goto(base+'csv-to-qif-converter.html');page.screenshot(path='/tmp/buddy-phase1-mobile.png',full_page=True)
 assert not errors,errors
 browser.close()
 server.shutdown()
 print('PASS 20 page smoke tests; downloads, ZIP format, clipboard, regex timeout, responsive widths and index inventory.',flush=True)
