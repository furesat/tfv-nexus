#!/usr/bin/env python3
"""Offline visual regression of an authored, inert fixture only; no live-source claim."""
from io import BytesIO
from pathlib import Path
import sys, os
from urllib.parse import urlsplit
from PIL import Image,ImageChops
from playwright.sync_api import sync_playwright
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from clone_site import Capture
from test_clone import Fixture,ROOT,PNG

SOURCE={
 ROOT:('text/html',b'''<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Static fixture</title><link rel="stylesheet" href="/main.css"></head><body><main><div class="brand">MAISON 1897</div><h1>Zeit und Stille.</h1><p>Ein Haus zwischen Bergen und Sternen.</p><div class="cards"><section><h2>Zimmer</h2><p>Alpenblick</p></section><section><h2>Entdecken</h2><p>Ein neuer Horizont.</p></section></div></main></body></html>'''),
 ROOT+'main.css':('text/css',b'''*{box-sizing:border-box}body{margin:0;background:#f0ede7;color:#232822;font-family:Georgia,serif}main{max-width:1100px;margin:auto;padding:64px 32px}.brand{font:12px sans-serif;letter-spacing:3px}h1{font-size:clamp(38px,7vw,100px);line-height:1;margin:40px 0 16px}.cards{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-top:64px}section{border-top:1px solid #879084;padding:20px;background:#e6e3db}@media(max-width:600px){main{padding:32px 20px}.cards{grid-template-columns:1fr;margin-top:32px}}'''),
}
cap=Capture(ROOT,authorized=True,fetcher=Fixture(SOURCE));manifest=cap.run()
assert len(manifest['pages'])==1 and len(manifest['assets'])==1
checks=[]
with sync_playwright() as pw:
    # Only for the authored fixture; the environment does not support Chromium sandboxing.
    # All requests are intercepted and answered from fixed in-memory bytes. JS is off.
    browser=pw.chromium.launch(executable_path=os.environ.get('CHROMIUM_PATH') or ('/usr/bin/chromium' if Path('/usr/bin/chromium').is_file() else None),headless=True,chromium_sandbox=False)
    try:
        for width,height in [(1440,900),(768,1024),(390,844)]:
            images=[]
            for variant in ('source','snapshot'):
                ctx=browser.new_context(viewport={'width':width,'height':height},device_scale_factor=1,java_script_enabled=False,service_workers='block')
                ctx.route('**/*',lambda r:r.abort())
                # In-memory rendering avoids any external request. The unit test separately
                # verifies that captured CSS and asset references are rewritten correctly.
                from lxml import html,etree
                raw = SOURCE[ROOT][1] if variant=='source' else cap.files['index.html']
                doc=html.document_fromstring(raw)
                for link in doc.xpath('//link[@rel="stylesheet"]'):
                    css = SOURCE[ROOT+'main.css'][1] if variant=='source' else cap.files[link.get('href')]
                    style=etree.Element('style');style.text=css.decode();link.getparent().replace(link,style)
                page=ctx.new_page();page.set_content(html.tostring(doc,encoding='unicode',method='html',doctype='<!doctype html>'),wait_until='load')
                page.evaluate('document.fonts.ready')
                images.append(Image.open(BytesIO(page.screenshot(animations='disabled'))).convert('RGB'));ctx.close()
            diff=ImageChops.difference(*images)
            channels=diff.split();changed=ImageChops.lighter(ImageChops.lighter(channels[0],channels[1]),channels[2]);ratio=100*(width*height-changed.histogram()[0])/(width*height)
            checks.append((width,height,ratio))
            assert ratio==0, f'Fixture visual drift at {width}x{height}: {ratio:.4f}%'
    finally:browser.close()
for width,height,ratio in checks:print(f'PASS offline static fixture {width}x{height}: {ratio:.4f}% changed pixels')
print('3/3 visual checks passed. This is not a live-site parity claim.')
