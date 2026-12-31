from pathlib import Path
from lxml import html
import json, xml.etree.ElementTree as ET
root=Path(__file__).resolve().parents[1]
slugs=json.loads((root/'tests/phase1-slugs.json').read_text())
meta={}
for s in slugs:
 p=root/'tools'/f'{s}.html'
 doc=html.fromstring(p.read_bytes())
 ids=doc.xpath('//*[@id]/@id')
 assert len(ids)==len(set(ids)),s
 assert len(doc.xpath('//h1'))==1 and doc.xpath('//link[@rel="canonical"]/@href')==[f'https://buddytechapps.com/tools/{s}.html'],s
 for label in doc.xpath('//label[@for]'):assert label.get('for') in ids,(s,label)
 for script in doc.xpath('//script[@src]'):assert (p.parent/script.get('src').split('?')[0]).exists(),(s,script)
 for r in doc.xpath('//div[@class="related-links"]/a'):assert (p.parent/r.get('href')).exists(),(s,r)
 inputs={}
 for el in doc.xpath('//*[@id="phase1-form"]//*[@id]'):
  if el.tag=='select':
   opt=el.xpath('option[@selected]') or el.xpath('option')
   v=opt[0].get('value')
  elif el.tag=='textarea':v=el.text or ''
  else:v=el.get('value','')
  inputs[el.get('id')]={'value':v,'checked':'checked' in el.attrib,'disabled':'disabled' in el.attrib,'tag':el.tag}
 meta[s]=inputs
index=html.fromstring((root/'tools/index.html').read_bytes())
hrefs=index.xpath('//a[@class="tool-card"]/@href')
assert len(hrefs)==len(set(hrefs))==26
assert all(s+'.html' in hrefs for s in slugs)
tree=ET.parse(root/'sitemap.xml')
urls=[x.text for x in tree.findall('.//{http://www.sitemaps.org/schemas/sitemap/0.9}loc')]
assert len(urls)==len(set(urls))
assert all('https://buddytechapps.com/tools/'+s+'.html' in urls for s in slugs)
(root/'tests'/'phase1-ui-inputs.json').write_text(json.dumps(meta,indent=2))
print('PASS all 20 HTML pages: unique IDs and canonical, labels, script and related links. Directory 26 cards and sitemap '+str(len(urls))+' unique URLs.')
