import io, os, subprocess, time, tempfile, zipfile
from pathlib import Path
from playwright.sync_api import sync_playwright
from reportlab.pdfgen import canvas
from PIL import Image
from pypdf import PdfReader, PdfWriter
BASE=Path(__file__).resolve().parents[1]
SITE=BASE/'site' if (BASE/'site'/'pdf-tools').is_dir() else BASE
def fixture(path, labels):
    c=canvas.Canvas(str(path))
    for label in labels: c.drawString(60,700,label);c.showPage()
    c.save()
def labels(data):
    return [p.extract_text().strip() for p in PdfReader(io.BytesIO(data)).pages]
with tempfile.TemporaryDirectory() as td:
    p=Path(td);a=p/'a.pdf';b=p/'b.pdf';fixture(a,['A1','A2','A3','A4','A5']);fixture(b,['B1','B2'])
    jpg1=p/'photo.jpg'; jpg2=p/'second.jpg'
    Image.effect_noise((1100,800),90).convert('RGB').save(jpg1,quality=100,subsampling=0)
    Image.new('RGB',(500,900),'blue').save(jpg2,quality=95)
    png=p/'transparent.png';webp=p/'photo.webp';bmp=p/'photo.bmp';unsupported=p/'bad.png'
    Image.new('RGBA',(350,250),(255,0,0,80)).save(png)
    Image.new('RGB',(420,310),'green').save(webp)
    Image.new('RGB',(260,180),'yellow').save(bmp)
    unsupported.write_bytes(b'not an image')
    direct=p/'direct.pdf';Image.open(jpg1).save(direct,'PDF',quality=100,subsampling=0)
    photo=p/'photo.pdf'
    c=canvas.Canvas(str(photo),pageCompression=0);c.drawString(60,740,'Photo text');c.drawImage(str(jpg1),60,100,width=480,height=350);c.showPage();c.save()
    bad=p/'broken.pdf';bad.write_bytes(b'not actually a PDF')
    encrypted=p/'encrypted.pdf';w=PdfWriter(clone_from=a);w.encrypt('secret');w.write(encrypted)
    srv=subprocess.Popen(['python','-m','http.server','18765','--bind','127.0.0.1','--directory',str(SITE)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    try:
        time.sleep(.3)
        with sync_playwright() as pw:
            browser=pw.chromium.launch(executable_path=os.environ.get('CHROMIUM_EXECUTABLE'),args=['--no-sandbox'])
            page=browser.new_page(accept_downloads=True,viewport={'width':1280,'height':900})
            errors=[];network=[]
            page.on('pageerror',lambda error: errors.append(str(error)))
            page.on('request',lambda req: network.append(req.url))
            origin='http://127.0.0.1:18765/pdf-tools/'
            def open_tool(name):
                page.goto(origin+name);page.locator('#pdf-input').wait_for(state='attached')
            def upload(*paths):
                page.locator('#pdf-input').set_input_files([str(x) for x in paths])
                page.locator('#pdf-form[aria-busy=false]').wait_for()
            def download():
                page.locator('#run').click();page.locator('#output').wait_for(state='visible')
                with page.expect_download() as d:page.locator('#download').click()
                return d.value.path().read_bytes()
            open_tool('merge-pdf.html');upload(a,b)
            page.get_by_role('button',name='Move b.pdf up').click()
            assert labels(download())==['B1','B2','A1','A2','A3','A4','A5'];print('PASS merge order')
            page.locator('#clear').click();assert page.locator('#output').is_hidden();assert page.locator('#run').is_disabled();print('PASS reset')
            open_tool('split-pdf.html');upload(a);page.locator('#pages').fill('2')
            z=zipfile.ZipFile(io.BytesIO(download()));assert [labels(z.read(n)) for n in z.namelist()]==[['A1','A2'],['A3','A4'],['A5']];print('PASS split ZIP')
            open_tool('extract-pdf-pages.html');upload(a);page.locator('#pages').fill('4,1-2')
            assert labels(download())==['A4','A1','A2'];print('PASS extraction order')
            page.locator('#pages').fill('1,1');page.locator('#run').click();page.get_by_role('alert').wait_for();assert 'only once' in page.locator('#status').inner_text();print('PASS duplicate range rejection')
            open_tool('delete-pdf-pages.html');upload(a);page.locator('#pages').fill('2,4')
            assert labels(download())==['A1','A3','A5'];print('PASS deletion')
            page.locator('#pages').fill('1-5');page.locator('#run').click();page.get_by_role('alert').wait_for();assert 'At least one' in page.locator('#status').inner_text();print('PASS delete-all rejection')
            open_tool('extract-pdf-pages.html');upload(bad);assert page.locator('#run').is_disabled();assert 'could not be read' in page.locator('#status').inner_text();print('PASS invalid PDF')
            upload(encrypted);assert page.locator('#run').is_disabled();assert 'encrypted' in page.locator('#status').inner_text();print('PASS encrypted PDF rejection')
            open_tool('compress-pdf.html');upload(photo)
            compressed=download();assert len(compressed)<photo.stat().st_size;assert labels(compressed)==['Photo text'];print('PASS compression reduces actual size and preserves text')
            page.locator('#quality').select_option('compact');compact=download();assert len(compact)<=photo.stat().st_size;print('PASS compact mode never increases size')
            open_tool('compress-pdf.html');upload(direct)
            reduced=download();assert len(reduced)<direct.stat().st_size
            assert 'JPEG image(s) optimised' in page.locator('#output-details').inner_text();print('PASS compatible JPEG stream optimisation')
            open_tool('jpg-to-pdf.html');upload(jpg1,jpg2)
            page.get_by_role('button',name='Move second.jpg up').click()
            page.locator('#quality').select_option('fit')
            converted=PdfReader(io.BytesIO(download()));assert len(converted.pages)==2
            assert int(converted.pages[0].mediabox.width)==500 and int(converted.pages[0].mediabox.height)==900
            assert int(converted.pages[1].mediabox.width)==1100;print('PASS JPG conversion, order and dimensions')
            page.locator('#quality').select_option('letter')
            converted=PdfReader(io.BytesIO(download()));assert int(converted.pages[0].mediabox.width)==612;print('PASS US Letter conversion')
            open_tool('jpg-to-pdf.html');upload(jpg2,png,webp,bmp)
            page.get_by_role('button',name='Move transparent.png up').click()
            page.locator('#quality').select_option('fit')
            converted=PdfReader(io.BytesIO(download()))
            assert [(int(x.mediabox.width),int(x.mediabox.height)) for x in converted.pages]==[(350,250),(500,900),(420,310),(260,180)]
            # PNG transparency survives into an image soft mask.
            images=converted.pages[0]['/Resources']['/XObject']
            assert any('/SMask' in x.get_object() for x in images.values())
            print('PASS mixed JPG/PNG/WebP/BMP ordering, page sizes and PNG transparency')
            page.locator('#clear').click();upload(unsupported)
            assert page.locator('#run').is_disabled() and 'Unsupported image format' in page.locator('#status').inner_text()
            print('PASS unsupported image rejection')
            page.set_viewport_size({'width':390,'height':844});open_tool('merge-pdf.html');upload(a,b)
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
            print('PASS mobile no horizontal overflow')
            page.goto(origin+'index.html');assert page.get_by_role('link',name='Merge PDF',exact=False).first.is_visible()
            page.screenshot(path=str(BASE/'tests'/'mobile-v2.png'),full_page=True)
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
            page.set_viewport_size({'width':1280,'height':900});page.screenshot(path=str(BASE/'tests'/'desktop-v2.png'),full_page=True)
            assert not [u for u in network if not (u.startswith('http://127.0.0.1:18765/') or u.startswith('blob:'))],network
            assert not errors,errors
            print('PASS navigation, no third-party requests, no JS errors')
            browser.close()
    finally:srv.terminate();srv.wait()
