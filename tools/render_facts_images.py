"""Render the back of each bottle as a product photo: the Supplement Facts panel, set in the print conventions
(Helvetica/Arial, hairlines, thick bars), on the product's own colour, with the other ingredients, the directions and
the manufactured-for line. Output: m/assets/products/<slug>-facts.jpg at 1200 x 1200, the third gallery picture.

    php tools/export_facts_json.php > facts.json && python tools/render_facts_images.py facts.json m/assets/products
"""
import json, os, sys, textwrap
from PIL import Image, ImageDraw, ImageFont

FONT_DIR = os.environ.get('FONT_DIR', 'C:/Windows/Fonts')
def font(bold=False, size=20):
    return ImageFont.truetype(os.path.join(FONT_DIR, 'arialbd.ttf' if bold else 'arial.ttf'), size)

def hex_rgb(h):
    h = h.lstrip('#'); return tuple(int(h[i:i+2], 16) for i in (0, 2, 4))

def mix(a, b, t):
    return tuple(int(a[i] * (1 - t) + b[i] * t) for i in range(3))

def wrap(draw, text, f, width):
    words = text.split(); lines = []; cur = ''
    for w in words:
        test = (cur + ' ' + w).strip()
        if draw.textlength(test, font=f) <= width: cur = test
        else: lines.append(cur); cur = w
    if cur: lines.append(cur)
    return lines

def render(sku, f, slug, color, out_dir):
    W = H = 1200
    base = hex_rgb(color)
    bg = Image.new('RGB', (W, H), mix(base, (255, 255, 255), 0.88))
    d = ImageDraw.Draw(bg)
    # a soft band of the product colour on the left, like the label's own colour field
    d.rectangle([0, 0, 70, H], fill=base)
    d.rectangle([70, 0, 80, H], fill=mix(base, (255, 255, 255), 0.5))
    # product name and line, small, top right
    d.text((120, 46), 'UPWARD', font=font(True, 22), fill=mix(base, (0, 0, 0), 0.3))
    d.text((120, 74), f['name'], font=font(True, 44), fill=(28, 26, 22))
    d.text((120, 128), f['line'].upper(), font=font(False, 20), fill=mix(base, (0, 0, 0), 0.2))
    # the panel
    px, py, pw = 120, 176, 700
    pad = 18
    panel_top = py
    y = py + pad
    # panel background drawn after measuring; measure first with a dry run
    rows = [r for r in f['rows']]
    f_h = font(True, 54); f_sub = font(False, 22); f_head = font(True, 22); f_row = font(False, 22); f_small = font(False, 18); f_parts = font(False, 18)
    lines_h = 0
    # measure
    def layout(dry):
        nonlocal y
        y = panel_top + pad
        if not dry: d.text((px + pad, y), 'Supplement Facts', font=f_h, fill=(0, 0, 0))
        y += 66
        if not dry: d.text((px + pad, y), 'Serving Size ' + f['serving'], font=f_sub, fill=(0, 0, 0))
        y += 28
        if not dry: d.text((px + pad, y), 'Servings Per Container ' + str(f['servings']), font=f_sub, fill=(0, 0, 0))
        y += 36
        if not dry: d.rectangle([px + pad, y, px + pw - pad, y + 10], fill=(0, 0, 0))
        y += 16
        if not dry:
            d.text((px + pad, y), 'Amount Per Serving', font=f_head, fill=(0, 0, 0))
            t = '%Daily Value'; d.text((px + pw - pad - d.textlength(t, font=f_head), y), t, font=f_head, fill=(0, 0, 0))
        y += 30
        for r in rows:
            if r.get('hr'):
                if not dry: d.rectangle([px + pad, y + 2, px + pw - pad, y + 8], fill=(0, 0, 0))
                y += 14; continue
            if not dry: d.line([px + pad, y, px + pw - pad, y], fill=(0, 0, 0), width=1)
            y += 6
            dv = r.get('dv', '') or '†'
            name_lines = wrap(d, r['n'], f_row, pw - 2 * pad - 230)
            if not dry:
                for i, ln in enumerate(name_lines): d.text((px + pad, y + i * 26), ln, font=f_row, fill=(0, 0, 0))
                a = r['a']; d.text((px + pw - pad - 90 - d.textlength(a, font=f_row), y), a, font=f_row, fill=(0, 0, 0))
                d.text((px + pw - pad - d.textlength(dv, font=f_row), y), dv, font=f_row, fill=(0, 0, 0))
            y += 26 * len(name_lines)
            if r.get('note'):
                for ln in wrap(d, r['note'], f_small, pw - 2 * pad - 60):
                    if not dry: d.text((px + pad + 22, y), ln, font=f_small, fill=(0, 0, 0))
                    y += 22
            if r.get('parts'):
                for ln in wrap(d, 'Consisting of: ' + r['parts'], f_parts, pw - 2 * pad - 30):
                    if not dry: d.text((px + pad + 22, y), ln, font=f_parts, fill=(0, 0, 0))
                    y += 21
            y += 4
        if not dry: d.rectangle([px + pad, y, px + pw - pad, y + 10], fill=(0, 0, 0))
        y += 16
        if not dry: d.text((px + pad, y), '† Daily Value not established.', font=f_small, fill=(0, 0, 0))
        y += 28
        for ln in wrap(d, 'Other ingredients: ' + f['other'], f_small, pw - 2 * pad):
            if not dry: d.text((px + pad, y), ln, font=f_small, fill=(0, 0, 0))
            y += 22
        if f.get('allergen'):
            for ln in wrap(d, 'Allergen warning: ' + f['allergen'], f_small, pw - 2 * pad):
                if not dry: d.text((px + pad, y), ln, font=f_small, fill=(0, 0, 0))
                y += 22
        y += pad
    layout(dry=True)
    panel_h = y - panel_top
    # a short panel sits in the middle of the picture; a long one (Thrive) is scaled to fit
    scale = min(1.0, (H - panel_top - 40) / panel_h)
    if scale == 1.0 and panel_h < H - panel_top - 200:
        panel_top = max(176, int((H - panel_h) / 2) - 20)
    if scale < 1.0:
        big = Image.new('RGB', (W, int(H / scale) + 400), mix(base, (255, 255, 255), 0.88))
        d2 = ImageDraw.Draw(big)
        d2.rectangle([0, 0, 70, big.height], fill=base); d2.rectangle([70, 0, 80, big.height], fill=mix(base, (255, 255, 255), 0.5))
        d2.text((120, 46), 'UPWARD', font=font(True, 22), fill=mix(base, (0, 0, 0), 0.3))
        d2.text((120, 74), f['name'], font=font(True, 44), fill=(28, 26, 22))
        d2.text((120, 128), f['line'].upper(), font=font(False, 20), fill=mix(base, (0, 0, 0), 0.2))
        d = d2; bg = big
        layout(dry=True)
        panel_h = y - panel_top
    d.rectangle([px, panel_top, px + pw, panel_top + panel_h], fill=(255, 255, 255), outline=(0, 0, 0), width=2)
    layout(dry=False)
    # the right column: directions and the manufactured-for line. The company name only: the website shows no street
    # address (owner, 2026-12-04, like Seed, IM8 and UMZU); the printed bottle keeps its own.
    rx = px + pw + 40; rw = (bg.width if scale < 1.0 else W) - rx - 60
    ry = panel_top
    for head, body in (('SUGGESTED USE', f['use']), ('KEEP OUT OF REACH OF CHILDREN', 'Do not use if the safety seal is damaged or missing. Store in a cool, dry place.'), ('MANUFACTURED FOR', f['for'].split(',')[0].strip())):
        d.text((rx, ry), head, font=font(True, 17), fill=mix(base, (0, 0, 0), 0.3)); ry += 26
        for ln in wrap(d, body, font(False, 18), rw):
            d.text((rx, ry), ln, font=font(False, 18), fill=(40, 36, 30)); ry += 24
        ry += 18
    for ln in wrap(d, '†These statements have not been evaluated by the Food and Drug Administration. This product is not intended to diagnose, treat, cure or prevent any disease.', font(False, 15), rw):
        d.text((rx, ry), ln, font=font(False, 15), fill=(90, 84, 74)); ry += 20
    if scale < 1.0:
        bg = bg.crop((0, 0, bg.width, int(H / scale))).resize((W, H), Image.LANCZOS)
    out = os.path.join(out_dir, slug + '-facts.jpg')
    bg.save(out, quality=90, optimize=True)
    return out

def main():
    data = json.load(open(sys.argv[1], encoding='utf-8')); out_dir = sys.argv[2]
    for sku, f in data['facts'].items():
        s = data['slugs'].get(sku)
        if not s: print('no slug for', sku); continue
        print(render(sku, f, s['slug'], s['color'], out_dir))

if __name__ == '__main__': main()
