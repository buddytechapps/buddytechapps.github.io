import http.server, threading, os, socketserver, io, zipfile, json, base64
from pathlib import Path
from playwright.sync_api import sync_playwright
from PIL import Image
ROOT=Path(__file__).resolve().parents[1]
class Quiet(http.server.SimpleHTTPRequestHandler):
 def log_message(self,*args):pass
 def __init__(self,*a,**kw):super().__init__(*a,directory=str(ROOT),**kw)
server=socketserver.TCPServer(("127.0.0.1",0),Quiet)
threading.Thread(target=server.serve_forever,daemon=True).start()
url=f"http://127.0.0.1:{server.server_address[1]}/tools/"
slugs=json.loads((ROOT/"tests/phase2-slugs.json").read_text())
image_path=ROOT/"tests/test-raster.png"
if not image_path.exists():
 im=Image.new("RGB",(120,80),"#224488")
 for x in range(40,80):
  for y in range(20,60):im.putpixel((x,y),(240,60,40) if (x+y)%2 else (255,220,20))
 im.save(image_path)
raster=image_path.read_bytes()
assert len(slugs)==20
with sync_playwright() as p:
 browser=p.chromium.launch(executable_path="/usr/bin/chromium",headless=True,args=["--no-sandbox"])
 page=browser.new_page(accept_downloads=True)
 errors=[]
 page.on("pageerror",lambda e:errors.append(str(e)))
 checks={
 'xml-formatter':'<book id="1">','xml-to-json-converter':'"document"',
 'aspect-ratio-calculator':'Width: 1280 px','hex-to-rgb':'#336699','uuid-generator':'-4',
 'json-to-typescript':'export type ApiResponse','file-size-converter':'1 MiB','keyword-counter':'Phrase occurrences: 2',
 'paragraph-counter':'Paragraphs: 2','character-frequency-counter':'"l": 4','japanese-character-counter':'Kanji (Han): 3',
 'text-similarity-checker':'Cosine similarity:','shuffle-letters-generator':'','fake-words-generator':'',
 'win-loss-tie-percentage-calculator':'Win percentage: 60.00%',
 }
 images={'image-metadata-remover','image-pixelator','bulk-image-resizer','image-to-base64','twitch-emote-resizer'}
 for slug in slugs:
  page.goto(url+slug+".html")
  if slug in images:
   page.locator("#image-file").set_input_files(str(image_path))
   if slug=="image-pixelator":
    page.locator("#selection-canvas").wait_for(state="visible")
    for k,value in {'x':40,'y':20,'width':40,'height':40,'block':10}.items():page.locator("#"+k).fill(str(value))
  page.locator("#run").click()
  page.wait_for_function("!document.getElementById('download').disabled",timeout=10000)
  out=page.locator('#output').input_value()
  assert out.strip(),slug
  assert checks.get(slug,"") in out,(slug,out)
  if slug in images:
   with page.expect_download() as event:page.locator("#download").click()
   download=event.value
   data=Path(download.path()).read_bytes()
   if slug=="image-to-base64":
    assert base64.b64decode(data.split(b",",1)[1])==raster
    page.locator("#mode").select_option("decode")
    page.locator("#source").fill(data.decode())
    page.locator("#run").click()
    page.wait_for_function("!document.getElementById('download').disabled")
    with page.expect_download() as e:page.locator("#download").click()
    assert Path(e.value.path()).read_bytes()==raster
   elif slug in {'bulk-image-resizer','twitch-emote-resizer'}:
    z=zipfile.ZipFile(io.BytesIO(data));assert z.testzip() is None
    sizes=[Image.open(io.BytesIO(z.read(n))).size for n in z.namelist()]
    assert sizes==([(800,533)] if slug=='bulk-image-resizer' else [(112,112),(56,56),(28,28)]),sizes
   else:
    im=Image.open(io.BytesIO(data));assert im.size==(120,80)
    if slug=='image-pixelator':
     src=Image.open(image_path).convert('RGBA');im=im.convert('RGBA')
     assert im.getpixel((0,0))==src.getpixel((0,0))
     assert im.getpixel((45,25))!=src.getpixel((45,25))
  print("PASS",slug,flush=True)
 # XML negative and round trip
 page.goto(url+"xml-formatter.html")
 page.locator("#source").fill('<!DOCTYPE a [<!ENTITY x SYSTEM "file:///etc/passwd">]><a>&x;</a>')
 page.locator("#run").click()
 assert "DOCTYPE" in page.locator("#result").inner_text()
 page.locator("#source").fill('<a>Hello <b>there</b> world</a>')
 page.locator("#run").click()
 assert page.locator("#output").input_value()=='<a>Hello <b>there</b> world</a>'
 page.goto(url+"xml-to-json-converter.html")
 source='<root xmlns:p="urn:test"><p:item k="x">Hello &amp; bye</p:item><!--ok--></root>'
 page.locator("#source").fill(source);page.locator("#run").click()
 data=page.locator("#output").input_value()
 page.locator("#mode").select_option("json-xml");page.locator("#source").fill(data);page.locator("#run").click()
 assert page.locator("#output").input_value()==source
 page.goto(url+"win-loss-tie-percentage-calculator.html")
 for i in ['wins','losses','ties']:page.locator("#"+i).fill('0')
 page.locator("#run").click();assert "at least one" in page.locator("#result").inner_text()
 assert not errors,errors
 print("20 browser forms, image downloads, XML round trip, invalid input passed.")
 browser.close()
server.shutdown()
