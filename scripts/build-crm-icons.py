#!/usr/bin/env python3
"""Builds public/css/crm-icons.css: the admin's Lucide icons as <i class="ci ci-phone"></i> for the Calling CRM.

Shapes come from public/img/admin-icons.svg (the sprite every admin page uses); the few the sprite does not have are
listed in EXTRA. Add a name to USE, then run:  python3 scripts/build-crm-icons.py
"""
import re
from pathlib import Path
from urllib.parse import quote

root = Path(__file__).resolve().parent.parent
USE = """phone phone-call plus bell clock check message-square triangle-alert pencil users circle-check circle-dot circle-x
upload ellipsis inbox user-check refresh-cw search map-pin filter download info chevron-left chevron-right chevron-down
chart-line chart-column building-2 user file-text sparkles trash-2 send sunrise smartphone layers indian-rupee house
hourglass headset layout-grid folder file-spreadsheet cloud-upload contrast armchair menu external-link arrow-right log-out
sun moon copy calendar-clock target activity globe receipt crown""".split()
EXTRA = {  # Lucide (ISC licence, lucide.dev)
    'trophy': '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
    'flag': '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/>',
    'sliders': '<path d="M21 4h-7M10 4H3M21 12h-9M8 12H3M21 20h-5M12 20H3M14 2v4M8 10v4M16 18v4"/>',
    'history': '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
    'clipboard-check': '<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
    'pin': '<path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/>',
}
sprite = dict(re.findall(r'<symbol id="i-([\w-]+)"[^>]*>(.*?)</symbol>', (root / 'public/img/admin-icons.svg').read_text(), re.S))
uri = lambda svg: 'url("data:image/svg+xml,' + quote(svg, safe=" =:/'()") + '")'
out = ["/* Lucide icons for the Calling CRM. Built by scripts/build-crm-icons.py: change that file, not this one. */",
       '.ci{display:inline-flex;align-items:center;justify-content:center;flex:none;font-style:normal;line-height:1}',
       '.ci::before{content:"";display:block;width:1.2em;height:1.2em;background:currentColor;-webkit-mask:var(--ci) center/contain no-repeat;mask:var(--ci) center/contain no-repeat}']
for name in USE + list(EXTRA):
    body = (EXTRA.get(name) or sprite[name]).replace('"', "'")
    out.append('.ci-%s{--ci:%s}' % (name, uri("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='#000' stroke-width='1.9' stroke-linecap='round' stroke-linejoin='round'>" + body + '</svg>')))
wa = (root / 'public/vendor/fontawesome-free/svgs/brands/whatsapp.svg').read_text()
wa = re.sub(r'<!--.*?-->', '', wa, flags=re.S).strip().replace('"', "'")
out.append('.ci-whatsapp{--ci:%s}' % uri(wa))
(root / 'public/css/crm-icons.css').write_text('\n'.join(out) + '\n')
print(len(out) - 3, 'icons')
