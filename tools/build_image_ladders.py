"""Build the sized copies of the storefront's pictures (m/assets/d/) and their manifest.

Production PHP has no WebP in GD, so every WebP is made here, locally, and committed. The pages pick the right size
from m/assets/d/manifest.json (img_html() in m/inc/images.php): a phone gets a file near the size it shows, a 64 px
thumbnail gets a 160 or 320 px file instead of the 800-1375 px original, and old browsers without WebP get the
original JPEG. Nothing here is ever enlarged: every output is as wide as its source (or its crop of the source) or
narrower, and the build stops if a size would need more pixels than the source has.

    python -I tools/build_image_ladders.py site     the product photos, packs, facts, flyers and ingredient photos, and
                                                    the band of the line photo for the 15%-off box
    python -I tools/build_image_ladders.py hero     the home hero and Christmas Trio phone pictures, re-rendered
                                                    larger (SCALE) under the same names, and the Trio crops for its
                                                    product page (needs the compose scripts' numpy/scipy stack)
    python -I tools/build_image_ladders.py all      both
    python -I tools/build_image_ladders.py --check  exit 1 when an output is missing, stale or enlarged

Sources are only files already in the repository (m/assets/products, m/assets/ingredients). Re-running gives the same
bytes. Kinds of copy, per source:
  full   the whole picture at smaller widths
  tight  a bottle photo cropped to the bottle with about 6% margin (the 800 px photo is mostly white on the sides),
         for boxes the bottle should fill: the product page's main picture, product cards, the bag
  thumb  a square 160 and 320 px thumbnail (160 and 240 for ingredient icons) of what matters in the picture: the bottle, the bottle and box, the top of
         the Supplement Facts panel, the top of the flyer, the middle of an ingredient photo, the three Trio bottles
  square the Christmas Trio scene cropped square around the three bottles (its product page's main picture)
  band   the line photo cropped to a band round its six bottles, with wall above them (the top of the 15%-off box)
"""
import hashlib, io, json, os, subprocess, sys, tempfile

import numpy as np
from PIL import Image
from scipy import ndimage as ndi

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
ASSETS = os.path.join(ROOT, 'm', 'assets')
OUT = os.path.join(ASSETS, 'd')
MANIFEST = os.path.join(OUT, 'manifest.json')
BOTTLES = ['pressbalance', 'glucosemax', 'cardioflow', 'cellifeiq', 'urobalance', 'primemax', 'maxdetox', 'thrive', 'onfire']
TRIO_SCALE = 1.3     # CellifeIQ is drawn 520 px tall at 1x: 676 px at 1.3, under its 679 px cutout
HERO_SCALE = 1.5     # the hero's bottles are 400-430 px at 1x: 600-645 px at 1.5
PHONE_W = 1340       # the phone pictures: 430 px wide phones at 3x need 1290 px (they were 1072)
TIGHT_MARGIN = 0.06  # margin round the bottle, as a share of the bottle's height


def md5_file(path):
    with open(path, 'rb') as fh: return hashlib.md5(fh.read()).hexdigest()


def rel(path): return os.path.relpath(path, ASSETS).replace(os.sep, '/')


def version(path):
    """A number that changes when the file's bytes change: the page adds it as ?v=, which the server lets browsers keep
    for a year (.htaccess matches ?v= followed by digits only)."""
    return str(int(md5_file(path)[:8], 16))


def save(img, path, fmt, q):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    buf = io.BytesIO()
    if fmt == 'webp': img.save(buf, 'WEBP', quality=q, method=6)
    else: img.save(buf, 'JPEG', quality=q, optimize=True, progressive=True, subsampling=0)
    data = buf.getvalue()
    if not (os.path.isfile(path) and open(path, 'rb').read() == data):   # unchanged files keep their time
        with open(path, 'wb') as fh: fh.write(data)
    return {'f': rel(path), 'w': img.width, 'h': img.height, 'b': len(data), 'v': version(path)}


def sized(img, w):
    """img at width w (height in proportion). Never larger than img."""
    if w > img.width: raise SystemExit('refusing to enlarge: %d px wanted from %d px' % (w, img.width))
    if w == img.width: return img
    return img.resize((w, max(1, int(round(img.height * w / img.width)))), Image.LANCZOS)


def ladder(img, base, widths, q, jpg=False, jpg_q=84):
    """WebP copies of img at the given widths (None = img's own width), plus one JPEG at img's own size when asked."""
    out = {'w': img.width, 'h': img.height, 'webp': []}
    for w in sorted({img.width if w is None else min(w, img.width) for w in widths}):
        out['webp'].append(save(sized(img, w), '%s-%d.webp' % (base, w), 'webp', q))
    if jpg: out['jpg'] = save(img, base + '.jpg', 'jpg', jpg_q)
    return out


def ink_box(a, thresh=6):
    """The box round everything in a photo that is not the white ground (the largest blob, so dust is ignored)."""
    d = np.sqrt(((255.0 - a[..., :3]) ** 2).sum(2))
    m = ndi.binary_opening(d > thresh, iterations=1)
    lab, n = ndi.label(ndi.binary_dilation(m, iterations=4))
    if n == 0: return 0, 0, a.shape[1], a.shape[0]
    sizes = ndi.sum(m, lab, range(1, n + 1))
    m &= lab == (int(np.argmax(sizes)) + 1)
    ys, xs = np.where(m)
    return int(xs.min()), int(ys.min()), int(xs.max()) + 1, int(ys.max()) + 1


def square_on_white(img, box, side):
    """A square of the given side centred on box, padded with white where it runs past the picture."""
    cx, cy = (box[0] + box[2]) / 2.0, (box[1] + box[3]) / 2.0
    x0, y0 = int(round(cx - side / 2.0)), int(round(cy - side / 2.0))
    canvas = Image.new('RGB', (side, side), (255, 255, 255))
    canvas.paste(img.crop((max(0, x0), max(0, y0), min(img.width, x0 + side), min(img.height, y0 + side))), (max(0, -x0), max(0, -y0)))
    return canvas


def thumbs(img, base, q, widths=(160, 320)):
    return ladder(img, base + '-thumb', list(widths), q)


def build_bottles(manifest):
    # one crop size for all nine (the widest bottle plus the margin), so every bottle sits in its box the same way
    boxes = {}
    for slug in BOTTLES:
        a = np.asarray(Image.open(os.path.join(ASSETS, 'products', slug + '.jpg')).convert('RGB')).astype(float)
        boxes[slug] = ink_box(a)
    bh = max(b[3] - b[1] for b in boxes.values())
    m = int(round(bh * TIGHT_MARGIN))
    tw = max(b[2] - b[0] for b in boxes.values()) + 2 * m
    tw += tw % 2
    th = bh + 2 * m
    for slug in BOTTLES:
        src = os.path.join(ASSETS, 'products', slug + '.jpg')
        img = Image.open(src).convert('RGB')
        x0, y0, x1, y1 = boxes[slug]
        cx, cy = (x0 + x1) // 2, (y0 + y1) // 2
        left, top = cx - tw // 2, cy - th // 2
        if left < 0 or top < 0 or left + tw > img.width or top + th > img.height:
            raise SystemExit('%s: the bottle crop runs past the photo' % slug)
        tight = img.crop((left, top, left + tw, top + th))
        base = os.path.join(OUT, 'products', slug)
        v = {'full': ladder(img, base, [400, 800], 82),
             # 384: a tablet's shop card draws the bottle 172 px wide (22.4vw at 768), 344 px at 2x; between 320 and
             # 464 Chrome takes the smaller copy, so the bottle was drawn 7% larger than its file
             'tight': ladder(tight, base + '-tight', [160, 240, 320, 384, None], 82, jpg=True),
             'thumb': thumbs(square_on_white(img, boxes[slug], th), base, 82)}
        v['tight']['fill'] = round((y1 - y0) / th, 3)        # share of the crop's height that is bottle
        manifest[rel(src)] = {'w': img.width, 'h': img.height, 'md5': md5_file(src), 'v': v}
        print(slug, 'tight', tw, 'x', th, 'bottle', x1 - x0, 'x', y1 - y0)


def build_packs_facts_info(manifest):
    for slug in BOTTLES:
        for kind in ('pack', 'facts', 'info'):
            src = os.path.join(ASSETS, 'products', '%s-%s.jpg' % (slug, kind))
            if not os.path.isfile(src): continue
            img = Image.open(src).convert('RGB')
            a = np.asarray(img).astype(float)
            base = os.path.join(OUT, 'products', '%s-%s' % (slug, kind))
            if kind == 'pack':        # the bottle and its box, trimmed to them
                b = ink_box(a, 10)
                side = int(round(max(b[2] - b[0], b[3] - b[1]) * 1.06))
                thumb = square_on_white(img, b, min(side, max(img.size)))
                v = {'full': ladder(img, base, [450, 900], 82), 'thumb': thumbs(thumb, base, 82)}
            elif kind == 'facts':     # the top of the white Supplement Facts panel: its heading and first rows
                white = (a.min(2) >= 253)
                lab, n = ndi.label(white)
                sizes = ndi.sum(white, lab, range(1, n + 1))
                ys, xs = np.where(lab == (int(np.argmax(sizes)) + 1))
                px0, py0, px1 = int(xs.min()), int(ys.min()), int(xs.max()) + 1
                side = int(round((px1 - px0) * 0.74))
                x0, y0 = max(0, px0 - 18), max(0, py0 - 18)
                thumb = img.crop((x0, y0, min(img.width, x0 + side), min(img.height, y0 + side)))
                v = {'full': ladder(img, base, [600, 1200], 80), 'thumb': thumbs(thumb, base, 84)}
            else:                     # the flyer's top square: the name, the bottle and the box
                thumb = img.crop((0, 0, img.width, img.width))
                v = {'full': ladder(img, base, [550, 1100], 74), 'thumb': thumbs(thumb, base, 82)}
            manifest[rel(src)] = {'w': img.width, 'h': img.height, 'md5': md5_file(src), 'v': v}
    print('packs, facts, flyers done')


def build_ingredients(manifest):
    folder = os.path.join(ASSETS, 'ingredients')
    n = 0
    for name in sorted(os.listdir(folder)):
        if not name.endswith('.jpg'): continue
        src = os.path.join(folder, name)
        img = Image.open(src).convert('RGB')
        base = os.path.join(OUT, 'ingredients', name[:-4])
        side = min(img.size)
        x0, y0 = (img.width - side) // 2, (img.height - side) // 2
        # thumbnails are 40-120 css px round icons (240 px covers 80 px at 3x and 120 px at 2x); 400: a computer's
        # ingredient card is 338-382 px wide, past the 360 px copy, and the 720 px one is three times the bytes
        v = {'full': ladder(img, base, [360, 400, 720], 75), 'thumb': thumbs(img.crop((x0, y0, x0 + side, y0 + side)), base, 75, (160, 240))}
        manifest[rel(src)] = {'w': img.width, 'h': img.height, 'md5': md5_file(src), 'v': v}
        n += 1
    print('ingredients', n)


def build_scenes(manifest):
    """The line photo (hero-group.webp: the six bottles on the table, on the right of a wide picture) as a band round
    the bottles, 1.83:1: the top of the 15%-off box (m/inc/footer.php). Only this crop has copies; the home page prints the
    whole picture itself. The band keeps 246 px of the plain wall above the tallest caps: the box's 44 px close button
    sits in its top right corner, and with 60 px of wall it lay on UroBalance's cap and name (at 390 px the cap is now
    62 px down, the button ends at 50)."""
    src = os.path.join(ASSETS, 'products', 'hero-group.webp')
    img = Image.open(src).convert('RGB')
    band = img.crop((1020, 380, 2400, 1135))   # the bottles stand from x 1075 to 2340, y 626 to 1085
    base = os.path.join(OUT, 'products', 'hero-group-band')
    manifest[rel(src)] = {'w': img.width, 'h': img.height, 'md5': md5_file(src),
                          'v': {'band': ladder(band, base, [480, 720, 1080], 80, jpg=True, jpg_q=80)}}
    print('hero-group band', band.size)


def run(cmd, env=None):
    e = dict(os.environ); e.update(env or {})
    r = subprocess.run(cmd, env=e, cwd=ROOT)
    if r.returncode != 0: raise SystemExit('failed: %s' % ' '.join(cmd))


def build_hero(manifest):
    """The phone pictures of the home hero and the Christmas Trio slide, drawn 1.5 and 1.3 times larger by their own
    scripts and saved under the same names (m/index.php names them), and the Trio crops for its product page."""
    py = [sys.executable, '-I']
    with tempfile.TemporaryDirectory() as tmp:
        cut = os.path.join(tmp, 'cut')
        run(py + [os.path.join(ROOT, 'tools', 'cut_bottles.py'), os.path.join(ASSETS, 'products'), cut])
        run(py + [os.path.join(ROOT, 'tools', 'compose_hero_group.py'), os.path.join(ASSETS, 'products', 'hero-group.jpg')],
            {'CUT_DIR': cut, 'SCALE': str(HERO_SCALE), 'PHONE_ONLY': '1', 'PHONE_W': str(PHONE_W)})
        render = os.path.join(tmp, 'trio.png')
        run(py + [os.path.join(ROOT, 'tools', 'compose_christmas_trio.py'), os.path.join(ASSETS, 'products', 'xmas-trio.jpg')],
            {'CUT_DIR': cut, 'SCALE': str(TRIO_SCALE), 'PHONE_ONLY': '1', 'PHONE_W': str(PHONE_W), 'RENDER_OUT': render})
        scene = Image.open(render).convert('RGB')
        s = TRIO_SCALE
        # the three bottles (1x: x 1294-2052, tops 610, bases 1130) with the table and baubles round them
        cx, cy = int(round(1675 * s)), int(round(870 * s))
        side = int(round(846 * s))
        square = scene.crop((cx - side // 2, cy - side // 2, cx + side // 2, cy + side // 2))
        tside = int(round(800 * s))
        thumb = scene.crop((cx - tside // 2, cy - tside // 2 + int(round(20 * s)), cx + tside // 2, cy + tside // 2 + int(round(20 * s))))
        base = os.path.join(OUT, 'products', 'xmas-trio')
        src = os.path.join(ASSETS, 'products', 'xmas-trio.webp')
        made_from = [os.path.join(ROOT, 'tools', f) for f in ('compose_christmas_trio.py', 'cut_bottles.py')] + \
                    [os.path.join(ASSETS, 'products', b + '.jpg') for b in ('cellifeiq', 'glucosemax', 'cardioflow')]
        manifest[rel(src)] = {'w': 2400, 'h': 1350, 'md5': md5_file(src), 'render_scale': s,
                              'made_from': {rel(f) if f.startswith(ASSETS) else os.path.relpath(f, ROOT).replace(os.sep, '/'): md5_file(f) for f in made_from},
                              'v': {'square': ladder(square, base + '-square', [480, 720, None], 82, jpg=True),
                                    'thumb': thumbs(thumb, base, 82)}}
    for name in ('hero-group-phone.webp', 'xmas-trio-phone.webp'):
        im = Image.open(os.path.join(ASSETS, 'products', name))
        print(name, im.size, os.path.getsize(os.path.join(ASSETS, 'products', name)))


def load():
    if not os.path.isfile(MANIFEST): return {}
    with open(MANIFEST, encoding='utf-8') as fh: return json.load(fh).get('images', {})


def write(manifest):
    os.makedirs(OUT, exist_ok=True)
    lines = ['{"about":"Sized copies of the storefront pictures, written by tools/build_image_ladders.py; read by m/inc/images.php. Paths are under m/assets/. Do not edit by hand.",',
             '"images":{']
    keys = sorted(manifest)
    for i, k in enumerate(keys):
        lines.append(json.dumps(k) + ':' + json.dumps(manifest[k], separators=(',', ':'), sort_keys=True) + (',' if i < len(keys) - 1 else ''))
    lines.append('}}')
    data = '\n'.join(lines) + '\n'
    with open(MANIFEST, 'w', encoding='utf-8', newline='\n') as fh: fh.write(data)
    # no file in d/ that the manifest does not name
    named = {o['f'] for e in manifest.values() for var in e['v'].values() for o in var['webp'] + ([var['jpg']] if var.get('jpg') else [])}
    for dirpath, _, files in os.walk(OUT):
        for f in files:
            p = rel(os.path.join(dirpath, f))
            if p != rel(MANIFEST) and p not in named: os.remove(os.path.join(dirpath, f)); print('removed stale', p)


def check():
    manifest = load(); bad = []
    if not manifest: bad.append('no manifest')
    for k, e in manifest.items():
        src = os.path.join(ASSETS, k)
        if not os.path.isfile(src): bad.append(k + ': source missing'); continue
        if md5_file(src) != e['md5']: bad.append(k + ': source changed since the build (re-run the build)')
        for f, h in e.get('made_from', {}).items():
            p = os.path.join(ASSETS, f) if not f.startswith('tools/') else os.path.join(ROOT, f)
            if not os.path.isfile(p) or md5_file(p) != h: bad.append(k + ': ' + f + ' changed since the build (re-run hero)')
        for name, var in e['v'].items():
            limit = var['w']
            if name == 'full' and limit > e['w']: bad.append(k + ': full wider than its source')
            for o in var['webp'] + ([var['jpg']] if var.get('jpg') else []):
                p = os.path.join(ASSETS, o['f'])
                if not os.path.isfile(p): bad.append(o['f'] + ': missing'); continue
                with Image.open(p) as im: size = im.size
                if size != (o['w'], o['h']): bad.append(o['f'] + ': size %s, manifest says %dx%d' % (size, o['w'], o['h']))
                if o['w'] > limit: bad.append(o['f'] + ': enlarged (%d px from %d px)' % (o['w'], limit))
                if version(p) != o['v']: bad.append(o['f'] + ': bytes differ from the manifest')
    for b in bad: print('FAIL', b)
    print('%d sources, %d problems' % (len(manifest), len(bad)))
    return 1 if bad else 0


def main():
    what = sys.argv[1] if len(sys.argv) > 1 else 'all'
    if what == '--check': sys.exit(check())
    if what not in ('site', 'hero', 'all'): raise SystemExit(__doc__)
    manifest = load()
    if what in ('site', 'all'):
        build_bottles(manifest); build_packs_facts_info(manifest); build_ingredients(manifest); build_scenes(manifest)
    if what in ('hero', 'all'):
        build_hero(manifest)
    write(manifest)
    sys.exit(check())


if __name__ == '__main__':
    main()
