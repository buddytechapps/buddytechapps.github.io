import io, os, subprocess, time, tempfile, zipfile
from pathlib import Path
from playwright.sync_api import sync_playwright
from reportlab.pdfgen import canvas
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
            page.set_viewport_size({'width':390,'height':844});open_tool('merge-pdf.html');upload(a,b)
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
            print('PASS mobile no horizontal overflow')
            page.goto(origin+'index.html');assert page.get_by_role('link',name='Merge PDF files',exact=False).first.is_visible()
            assert not [u for u in network if not (u.startswith('http://127.0.0.1:18765/') or u.startswith('blob:'))],network
            assert not errors,errors
            print('PASS navigation, no third-party requests, no JS errors')
            browser.close()
    finally:srv.terminate();srv.wait()
