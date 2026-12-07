"""Phone check for a web page or a local HTML file.

usage: python mobile_audit.py <url-or-file> <out-prefix> [--width 390] [--height 844] [--scale 2] [--no-full] [--desktop]

Writes <out-prefix>-01.png, -02.png ... (the page in segments of about three screens, taken after scrolling so lazy images and reveal
animations fire), <out-prefix>-top.png (first screen only) and prints JSON: viewport, page height, horizontal
overflow, and every visible image wider than 40 px with rendered vs natural size, the distortion ratio
(1.0 = true proportions; only meaningful when object-fit is fill), object-fit, whether it is cropped heavily
by object-fit: cover, broken images (natural 0x0 after load), elements wider than the viewport, and text
smaller than 12 px. Emails: pass the .html file path; width 375 for phone, 600 for desktop clients.
"""
import json, sys, time, pathlib, argparse
from playwright.sync_api import sync_playwright

ap = argparse.ArgumentParser()
ap.add_argument('target'); ap.add_argument('out')
ap.add_argument('--width', type=int, default=390); ap.add_argument('--height', type=int, default=844)
ap.add_argument('--scale', type=float, default=2); ap.add_argument('--no-full', action='store_true')
ap.add_argument('--desktop', action='store_true', help='no mobile UA/touch (for 600px email checks)')
a = ap.parse_args()
url = a.target
if not url.startswith('http'):
    url = pathlib.Path(url).resolve().as_uri()

MEASURE = r"""async () => {
  const vw = document.documentElement.clientWidth;
  const imgs = [];
  // naturalWidth of an <img> chosen from a srcset is divided by the density the browser picked (464w drawn at sizes
  // 185px reads 185): the file's own pixel size is read from a fresh Image of the same address instead
  const real = {};
  for (const im of document.querySelectorAll('img')) {
    const u = im.currentSrc || im.src;
    if (!u || real[u]) continue;
    const t = new Image(); t.src = u;
    try { await t.decode(); } catch (e) {}
    real[u] = [t.naturalWidth, t.naturalHeight];
  }
  document.querySelectorAll('img').forEach(im => {
    const r = im.getBoundingClientRect();
    if (r.width < 40 || r.height < 20) return;
    const cs = getComputedStyle(im);
    if (cs.display === 'none' || cs.visibility === 'hidden') return;
    const [nw, nh] = real[im.currentSrc || im.src] || [im.naturalWidth, im.naturalHeight];
    const nr = nw && nh ? nw / nh : 0, rr = r.width / r.height;
    let crop = null;
    if (nr && cs.objectFit === 'cover') crop = +(Math.min(nr, rr) / Math.max(nr, rr)).toFixed(2); // share of the image kept on the long axis
    let letterbox = null;
    if (nr && cs.objectFit === 'contain') letterbox = +(Math.min(nr, rr) / Math.max(nr, rr)).toFixed(2); // share of the box the image fills
    imgs.push({ src: (im.currentSrc || im.src).replace(location.origin, '').slice(0, 110), alt: (im.alt || '').slice(0, 60),
      rendered: Math.round(r.width) + 'x' + Math.round(r.height), natural: nw + 'x' + nh,
      distort: (nr && cs.objectFit === 'fill') ? +(rr / nr).toFixed(2) : 1, fit: cs.objectFit, cover_kept: crop, contain_fill: letterbox,
      top: Math.round(r.top + scrollY), broken: im.complete && nw === 0, upscaled: nw ? +(r.width * devicePixelRatio / nw).toFixed(2) : null });
  });
  const wide = [];
  document.querySelectorAll('body *').forEach(el => { const r = el.getBoundingClientRect(); if (r.right > vw + 2 && r.width > 0 && getComputedStyle(el).position !== 'fixed') wide.push((el.tagName + '.' + (el.className && el.className.baseVal === undefined ? el.className : '')).slice(0, 60) + ' right=' + Math.round(r.right)); });
  const tiny = [];
  document.querySelectorAll('p,li,span,a,td,small,label,div').forEach(el => { if (!el.childNodes.length) return; const t = [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim().length > 3); if (!t) return; const fs = parseFloat(getComputedStyle(el).fontSize); if (fs < 12) tiny.push(el.tagName + ' ' + fs + 'px: ' + el.textContent.trim().slice(0, 40)); });
  return { viewport: vw, dpr: devicePixelRatio, page_height: document.documentElement.scrollHeight,
    overflow_x: document.documentElement.scrollWidth > vw + 1, images: imgs, wider_than_viewport: wide.slice(0, 15), text_under_12px: tiny.slice(0, 15) };
}"""

with sync_playwright() as p:
    b = p.chromium.launch()
    opts = dict(viewport={'width': a.width, 'height': a.height}, device_scale_factor=a.scale)
    if not a.desktop:
        opts.update(is_mobile=True, has_touch=True,
                    user_agent='Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1')
    ctx = b.new_context(**opts)
    # decline the cookie banner up front so it does not cover the page
    # (the live site, and a local preview on localhost or 127.0.0.1 at any port)
    from urllib.parse import urlsplit
    _u = urlsplit(url)
    if url.startswith('https://livingupward.com') or _u.hostname in ('localhost', '127.0.0.1'):
        ctx.add_cookies([{'name': 'upw_consent', 'value': 'declined', 'url': f'{_u.scheme}://{_u.netloc}'}])
    pg = ctx.new_page()
    pg.goto(url, wait_until='networkidle', timeout=60000)
    pg.screenshot(path=a.out + '-top.png')
    h = pg.evaluate('document.documentElement.scrollHeight')
    y = 0
    while y < h:
        pg.evaluate(f'window.scrollTo(0,{y})'); time.sleep(0.25); y += a.height // 2
        h = pg.evaluate('document.documentElement.scrollHeight')
    pg.evaluate('window.scrollTo(0,0)'); time.sleep(0.6)
    data = pg.evaluate(MEASURE)
    shots = []
    if not a.no_full:
        # Chrome cannot paint one image taller than ~16k device pixels, so the page is taken in segments of
        # about three screens: <out>-01.png, <out>-02.png ... (a fixed header or bar repeats in each; ignore it)
        # (the height is read again for each segment: a page can get shorter while it is taken, when a bar folds away)
        seg = a.height * 3
        n = 0; y0 = 0
        while y0 < pg.evaluate('document.documentElement.scrollHeight'):
            n += 1
            pg.evaluate(f'window.scrollTo(0,{y0})'); time.sleep(0.4)
            h = pg.evaluate('document.documentElement.scrollHeight')
            if y0 >= h: break
            path = f'{a.out}-{n:02d}.png'
            pg.screenshot(path=path, full_page=True, clip={'x': 0, 'y': y0, 'width': a.width, 'height': min(seg, h - y0)})
            shots.append(path); y0 += seg
    data['screenshots'] = shots
    print(json.dumps(data, indent=1))
    b.close()
