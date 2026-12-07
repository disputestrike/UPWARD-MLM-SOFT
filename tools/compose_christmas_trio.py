"""Compose the Christmas Trio slide for the home hero: the three real bottles (CellifeIQ, GlucoseMax, CardioFlow, new
design only) on a pale oak table against a warm linen wall, dressed for Christmas with out-of-focus tree lights, pine
and a few ornaments. Every label is the real product photo; only the set is drawn. The copy, the price and the offer
are HTML on the page, never in the picture, so they always match what the bag charges.
Usage: python tools/cut_bottles.py m/assets/products <cutdir>; CUT_DIR=<cutdir> python tools/compose_christmas_trio.py m/assets/products/xmas-trio.jpg
(writes xmas-trio.webp, 2400 x 1350, and xmas-trio-phone.webp, the same shapes as the hero group picture).
Options (environment), as in compose_hero_group.py:
  SCALE=1.3      draw the whole set larger (every size, position, radius and blur multiplied); a bottle is never drawn
                 taller than its cutout (the script stops instead).
  PHONE_W=1340   width of the phone picture (default 1072; its height keeps the shape of its crop, about 16:9).
  PHONE_ONLY=1   write only xmas-trio-phone.webp (the desktop picture stays as it is).
  RENDER_OUT=<file.png>  also save the whole render, lossless, for tools/build_image_ladders.py to crop from.
tools/build_image_ladders.py hero runs this with SCALE=1.3 PHONE_ONLY=1."""
import numpy as np, os, sys
from PIL import Image, ImageFilter, ImageDraw
from scipy import ndimage as ndi

HERE = os.path.dirname(os.path.abspath(__file__))
S = float(os.environ.get('SCALE', '1') or 1)          # the whole set is drawn S times larger
PHONE_ONLY = os.environ.get('PHONE_ONLY', '') == '1'
PHONE_W = int(os.environ.get('PHONE_W', '1072') or 1072)
W, H = int(round(2400 * S)), int(round(1350 * S))
TABLE_Y = int(round(900 * S))
rng = np.random.default_rng(25)


def lerp(a, b, t): return a + (b - a) * t


yy, xx = np.mgrid[0:H, 0:W].astype(float)

# ---- wall: warm linen, a touch warmer than the everyday hero, glowing behind the bottles
top = np.array([243, 233, 216.]); low = np.array([228, 210, 182.])
wall = lerp(top, low, (np.clip(yy / TABLE_Y, 0, 1) ** 1.3)[..., None])
glow = np.exp(-(((xx - 1680 * S) / (900 * S)) ** 2 + ((yy - 520 * S) / (620 * S)) ** 2))[..., None]
wall = wall + glow * np.array([14, 9, 2.])

# ---- tree lights: out-of-focus warm discs in the upper right, the way a lit tree behind the camera's focus reads
bokeh = np.zeros((H, W, 3))
for i in range(95):
    cx = rng.uniform(1050 * S, 2420 * S); cy = rng.uniform(-20 * S, 760 * S)
    if cx < 1350 * S and cy > 420 * S: continue
    r = rng.uniform(14 * S, 52 * S) * (0.7 + 0.6 * (cx - 1050 * S) / (1370 * S))
    hue = rng.choice([0, 0, 0, 1, 2])
    colr = [np.array([255, 214, 140.]), np.array([255, 238, 200.]), np.array([214, 92, 70.])][hue]
    a = rng.uniform(0.18, 0.5) * (0.5 if hue == 2 else 1.0)
    d = np.sqrt((xx - cx) ** 2 + (yy - cy) ** 2)
    disc = np.clip((r - d) / (3.0 * S), 0, 1) * (0.82 + 0.18 * np.clip(d / r, 0, 1))
    bokeh = np.maximum(bokeh, disc[..., None] * colr * a)
bokeh = ndi.gaussian_filter(bokeh, (2.2 * S, 2.2 * S, 0))
wall = wall + bokeh * 0.55 * (1 - np.clip(wall / 255.0, 0, 1)) * 2.2 + bokeh * 0.12

# ---- table: pale oak with grain, like the everyday hero
th = H - TABLE_Y
ty = np.linspace(0, 1, th)[:, None]
tx = np.arange(W)[None, :].astype(float)
col = lerp(np.array([196, 164, 122.]), np.array([222, 194, 152.]), (ty ** 0.8)[..., None])
col = np.broadcast_to(col, (th, W, 3)).copy()
grain = np.zeros((th, W))
for k in range(60):
    yk = rng.uniform(0, th); amp = rng.uniform(1.5 * S, 6 * S); freq = rng.uniform(0.0008 / S, 0.003 / S); ph = rng.uniform(0, 6.28)
    wid = rng.uniform(1.2 * S, 4.5 * S) * (0.5 + yk / th); strength = rng.uniform(0.25, 1.0)
    yline = yk + amp * np.sin(tx * freq + ph) + 3 * S * np.sin(tx * freq * 3.1 + ph * 2)
    grain += strength * np.exp(-((np.arange(th)[:, None] - yline) / wid) ** 2)
noise = ndi.gaussian_filter(rng.normal(0, 1, (th, W)), (0.6 * S, 18 * S))
col = col - grain[..., None] * np.array([15, 17, 19.]) + noise[..., None] * 3.0
pool = np.exp(-(((tx - 1650 * S) / (820 * S)) ** 2 + ((np.arange(th)[:, None] - 110 * S) / (240 * S)) ** 2))
col = col + pool[..., None] * np.array([12, 9, 4.])
edge = np.exp(-(np.arange(th)[:, None] / (10.0 * S))) * 0.10 + np.exp(-(np.arange(th)[:, None] / (60.0 * S))) * 0.05
col = col * (1 - edge[..., None])
FAR = int(round(110 * S)); col[:FAR] = ndi.gaussian_filter(col[:FAR].copy(), (1.4 * S, 1.4 * S, 0))

img = np.zeros((H, W, 3)); img[:TABLE_Y] = wall[:TABLE_Y]; img[TABLE_Y:] = col
img[:TABLE_Y] = ndi.gaussian_filter(img[:TABLE_Y], (1.0 * S, 1.0 * S, 0))
canvas = Image.fromarray(np.clip(img, 0, 255).astype('uint8')).convert('RGBA')


def darken(canvas, mask, strength, tint=(0.55, 0.58, 0.62)):
    arr = np.asarray(canvas).astype(float)
    arr[..., :3] *= (1 - (np.asarray(mask).astype(float) / 255.0 * strength)[..., None] * np.array(tint))
    return Image.fromarray(np.clip(arr, 0, 255).astype('uint8'), 'RGBA')


def pine(length, angle_deg, curve, blur, shade=1.0, seed=0, branches=5):
    """A pine bough on its own transparent layer: a curved stem with side branches, every branch thick with short dark
    green needles in two tones, a lighter tip on the newest growth."""
    r = np.random.default_rng(seed)
    size = int(length * 2.3)   # room on every side, so the bough can point any way once rotated
    layer = Image.new('RGBA', (size, size), (0, 0, 0, 0)); d = ImageDraw.Draw(layer)
    ox, oy = size * 0.5, size * 0.5

    def stem(x0, y0, ln, ang, bend, width):
        pts = []
        for i in range(40):
            t = i / 39
            a = ang + bend * t
            if pts: x, y = pts[-1]
            else: x, y = x0, y0
            pts.append((x + np.cos(a) * ln / 39, y + np.sin(a) * ln / 39) if pts else (x0, y0))
        d.line(pts, fill=(88, 62, 38, 255), width=width)
        return pts

    def needles(pts, ln, count, scale):
        for k in range(count):
            t = r.uniform(0.0, 1.0); i = min(len(pts) - 1, int(t * (len(pts) - 1)))
            x0, y0 = pts[i]
            if i < len(pts) - 1: dx, dy = pts[i + 1][0] - x0, pts[i + 1][1] - y0
            else: dx, dy = x0 - pts[i - 1][0], y0 - pts[i - 1][1]
            base = np.arctan2(dy, dx)
            nl = ln * r.uniform(0.11, 0.17) * scale * (1.1 - 0.35 * t)
            for side in (-1, 1):
                a = base + side * np.radians(r.uniform(38, 70))
                x1 = x0 + nl * np.cos(a); y1 = y0 + nl * np.sin(a)
                g = r.uniform(0.72, 1.12) * shade
                tip = t > 0.82 and r.random() < 0.55
                colr = (int(64 * g), int(112 * g), int(70 * g), 255) if tip else ((int(28 * g), int(70 * g), int(48 * g), 255) if r.random() > 0.25 else (int(44 * g), int(90 * g), int(58 * g), 255))
                d.line([(x0, y0), (x1, y1)], fill=colr, width=max(2, int(ln / 190)))

    main = stem(ox, oy, length, 0.0, curve, max(4, int(length / 70)))
    needles(main, length, int(length / S * 2.2), 1.0)
    for b in range(branches):
        t = 0.12 + 0.75 * b / max(1, branches - 1)
        i = int(t * (len(main) - 1)); x0, y0 = main[i]
        side = -1 if b % 2 else 1
        bl = length * r.uniform(0.32, 0.48) * (1.05 - 0.4 * t)
        sub = stem(x0, y0, bl, side * np.radians(r.uniform(32, 52)) + curve * t, -side * 0.25, max(2, int(length / 120)))
        needles(sub, length, int(bl / S * 2.4), 0.85)
    layer = layer.rotate(angle_deg, resample=Image.BICUBIC, center=(ox, oy))
    if blur: layer = layer.filter(ImageFilter.GaussianBlur(blur))
    return layer, (int(ox), int(oy))


def ornament(radius, base, shine=(255, 248, 225), seed=0):
    """A glass bauble: a shaded sphere with a soft window highlight and a small gold cap."""
    s = int(radius * 2.6)
    yy2, xx2 = np.mgrid[0:s, 0:s].astype(float)
    cx, cy = s / 2, s / 2 + radius * 0.12
    d = np.sqrt((xx2 - cx) ** 2 + (yy2 - cy) ** 2) / radius
    inside = np.clip((1 - d) * radius / 1.5, 0, 1)
    # light from the upper left
    lx, ly = (xx2 - cx) / radius, (yy2 - cy) / radius
    nz = np.sqrt(np.clip(1 - lx ** 2 - ly ** 2, 0, 1))
    lam = np.clip(-0.55 * lx - 0.6 * ly + 0.58 * nz, 0, 1)
    base = np.array(base, float)
    rgb = base * (0.38 + 0.75 * lam[..., None])
    spec = np.exp(-(((lx + 0.38) / 0.16) ** 2 + ((ly + 0.42) / 0.11) ** 2))
    rim = np.clip(d - 0.82, 0, 1) * 2.0
    rgb = rgb + spec[..., None] * np.array(shine) * 0.9 + rim[..., None] * base * 0.25
    alpha = inside * 255
    arr = np.dstack([np.clip(rgb, 0, 255), alpha]).astype('uint8')
    im = Image.fromarray(arr, 'RGBA')
    dr = ImageDraw.Draw(im)
    cw, ch = radius * 0.34, radius * 0.22
    top = cy - radius - ch * 0.55
    dr.rounded_rectangle([cx - cw / 2, top, cx + cw / 2, top + ch], radius=int(round(3 * S)), fill=(196, 158, 82, 255))
    dr.line([(cx - cw / 2, top + ch * 0.35), (cx + cw / 2, top + ch * 0.35)], fill=(236, 206, 136, 255), width=int(round(2 * S)))
    dr.ellipse([cx - radius * 0.09, top - radius * 0.16, cx + radius * 0.09, top + radius * 0.02], outline=(176, 140, 70, 255), width=int(round(3 * S)))
    return im, (int(cx), int(cy + radius))


def bottle(slug, hgt):
    b = Image.open(os.path.join(os.environ.get('CUT_DIR', os.path.join(HERE, 'cut')), slug + '.png'))
    if hgt > b.height: sys.exit('%s would be drawn %d px tall from a %d px cutout (enlarged); use a smaller SCALE' % (slug, hgt, b.height))
    bw = int(b.width * hgt / b.height)
    b = b.resize((bw, hgt), Image.LANCZOS)
    arr = np.asarray(b).astype(float); arr[..., 1] *= 0.985; arr[..., 2] *= 0.95
    return Image.fromarray(np.clip(arr, 0, 255).astype('uint8'), 'RGBA'), bw


def ground(canvas, x0, x1, by, strength=120):
    sh = Image.new('L', (W, H), 0); ds = ImageDraw.Draw(sh)
    ds.ellipse([x0, by - 18 * S, x1, by + 12 * S], fill=strength)
    return darken(canvas, sh.filter(ImageFilter.GaussianBlur(14 * S)), 0.9)


# ---- a pine bough reaching in from the top right corner, a little out of focus, with two baubles hanging from it
for (x, y, ln, ang, cv, bl, sd) in [(2440, 40, 700, 196, 0.3, 4.0, 1), (2440, 210, 520, 186, -0.3, 4.5, 2)]:
    x, y, ln, bl = int(round(x * S)), int(round(y * S)), ln * S, bl * S
    layer, (ox, oy) = pine(ln, ang, cv, bl, shade=0.95, seed=sd, branches=6)
    canvas.alpha_composite(layer, (x - ox, y - oy))
for (r, colr, cx, cy, ln, sd) in [(54, (176, 36, 40), 2030, 300, 110, 31), (42, (196, 152, 74), 2225, 270, 60, 32)]:
    r, cx, cy, ln = r * S, cx * S, cy * S, ln * S
    dl = ImageDraw.Draw(canvas); dl.line([(cx, cy - r - ln), (cx, cy - r - 8 * S)], fill=(170, 132, 66, 255), width=int(round(3 * S)))
    orn, (ax, ay) = ornament(r, colr, seed=sd)
    orn = orn.filter(ImageFilter.GaussianBlur(1.2 * S))
    canvas.alpha_composite(orn, (int(cx - ax), int(cy + r - ay)))

# ---- the three bottles, CellifeIQ in front and centre (the flagship), its two partners a step back
group = [('glucosemax', 1420, 1080, 470), ('cardioflow', 1930, 1080, 470), ('cellifeiq', 1675, 1130, 520)]
group = [(slug, cx * S, by * S, int(round(hgt * S))) for slug, cx, by, hgt in group]
for slug, cx, by, hgt in group:
    b, bw = bottle(slug, hgt)
    x0 = int(cx - bw / 2); y0 = int(by - hgt)
    sh = Image.new('L', (W, H), 0); ds = ImageDraw.Draw(sh)
    ds.ellipse([x0 + bw * 0.10, by - 26 * S, x0 + bw * 1.45, by + 14 * S], fill=120)
    sh = sh.filter(ImageFilter.GaussianBlur(22 * S))
    cs = Image.new('L', (W, H), 0); dc = ImageDraw.Draw(cs)
    dc.ellipse([x0 + bw * 0.04, by - 10 * S, x0 + bw * 0.96, by + 9 * S], fill=210)
    cs = cs.filter(ImageFilter.GaussianBlur(6 * S))
    shadow = Image.fromarray(np.maximum(np.asarray(sh).astype(float) * 0.55, np.asarray(cs).astype(float) * 0.62).astype('uint8'))
    canvas = darken(canvas, shadow, 1.0)
    refl = b.transpose(Image.FLIP_TOP_BOTTOM).crop((0, 0, bw, int(hgt * 0.12)))
    ra = np.asarray(refl).astype(float); fade = np.linspace(0.10, 0, ra.shape[0])[:, None]
    ra[..., 3] *= fade; refl = Image.fromarray(np.clip(ra, 0, 255).astype('uint8'), 'RGBA')
    canvas.alpha_composite(refl, (x0, int(by) + 1))
    canvas.alpha_composite(b, (x0, y0))

# ---- on the table: a pine sprig and baubles at each side of the trio, in focus, never over a label
for (x, y, ln, ang, cv, sd) in [(1010, 1190, 430, -12, 0.35, 11), (2330, 1200, 400, 192, -0.3, 12)]:
    x, y, ln = int(round(x * S)), int(round(y * S)), ln * S
    layer, (ox, oy) = pine(ln, ang, cv, 0.6 * S, shade=1.0, seed=sd, branches=4)
    canvas.alpha_composite(layer, (x - ox, y - oy))
for (r, colr, cx, by, sd) in [(70, (176, 36, 40), 1185, 1215, 21), (52, (196, 152, 74), 1290, 1250, 22),
                              (62, (196, 152, 74), 2175, 1222, 23), (46, (150, 28, 34), 2275, 1262, 24)]:
    r, cx, by = r * S, int(round(cx * S)), int(round(by * S))
    canvas = ground(canvas, cx - r * 0.95, cx + r * 1.25, by, 150)
    orn, (ax, ay) = ornament(r, colr, seed=sd)
    canvas.alpha_composite(orn, (cx - ax, by - ay))

out = canvas.convert('RGB')
arr = np.asarray(out).astype(float)
vig = 1 - 0.06 * (((xx - W * 0.6) / W) ** 2 + ((yy - H * 0.45) / H) ** 2) * 4
arr *= vig[..., None]
arr += rng.normal(0, 2.0, arr.shape)
out = Image.fromarray(np.clip(arr, 0, 255).astype('uint8'))
dest = sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'xmas-trio.jpg')
if os.environ.get('RENDER_OUT'): out.save(os.environ['RENDER_OUT'], 'PNG')
if not PHONE_ONLY:
    out.save(dest.replace('.jpg', '.webp'), 'WEBP', quality=84, method=6)
    print('saved', dest.replace('.jpg', '.webp'), os.path.getsize(dest.replace('.jpg', '.webp')))
# the phone and tablet picture: the trio and its dressing, cropped from the same render down to the table's front edge,
# the same shape as the hero group's phone picture (about 16:9), so the slide tabs sit on the table under the bottles
box = tuple(int(round(v * S)) for v in (975, 566, 2376, 1350))
if PHONE_W > box[2] - box[0]: sys.exit('the phone picture would be enlarged: PHONE_W %d is wider than the %d px crop' % (PHONE_W, box[2] - box[0]))
phone = out.crop(box).resize((PHONE_W, int(round(PHONE_W * (box[3] - box[1]) / (box[2] - box[0])))), Image.LANCZOS)
phone.save(dest.replace('.jpg', '-phone.webp'), 'WEBP', quality=84, method=6)
print('saved', dest.replace('.jpg', '-phone.webp'), os.path.getsize(dest.replace('.jpg', '-phone.webp')))
