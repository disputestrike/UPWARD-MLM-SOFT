"""Compose the home hero: a soft studio set (linen wall, window light, pale oak table) with the six real bottles in
the new design standing in one row on the table.
Every label is the real product photo; only the set is drawn.
Usage: python tools/cut_bottles.py m/assets/products <cutdir>; CUT_DIR=<cutdir> python tools/compose_hero_group.py <out.jpg>
(writes <out>.webp and <out>-phone.webp; save them as m/assets/products/hero-group.webp and hero-group-phone.webp).
Options (environment):
  SCALE=1.5      draw the whole set larger: every size, position, radius and blur is multiplied, so the picture is the
                 same scene at more pixels. A bottle is never drawn taller than its cutout (the script stops instead).
  PHONE_W=1340   width of the phone picture (default 1072; its height keeps the 1340 x 750 shape of its crop).
  PHONE_ONLY=1   write only <out>-phone.webp (the desktop picture stays as it is).
tools/build_image_ladders.py hero runs this with SCALE=1.5 PHONE_ONLY=1 for the phone picture."""
import numpy as np, os, sys
from PIL import Image, ImageFilter, ImageDraw
from scipy import ndimage as ndi

HERE = os.path.dirname(os.path.abspath(__file__))
S = float(os.environ.get('SCALE', '1') or 1)          # the whole set is drawn S times larger
PHONE_ONLY = os.environ.get('PHONE_ONLY', '') == '1'
PHONE_W = int(os.environ.get('PHONE_W', '1072') or 1072)
W, H = int(round(2400 * S)), int(round(1350 * S))
TABLE_Y = int(round(870 * S))   # where the table's back edge meets the wall (raised so the row sits level with the headline)
rng = np.random.default_rng(7)

def lerp(a, b, t): return a + (b - a) * t

# ---- wall: warm linen, brighter at the upper left (the window side)
yy, xx = np.mgrid[0:H, 0:W].astype(float)
top = np.array([241, 233, 219.]); low = np.array([226, 212, 189.])
t = np.clip(yy / TABLE_Y, 0, 1)[..., None]
wall = lerp(top, low, t ** 1.3)
# broad light from the upper left
glow = np.exp(-(((xx - 300 * S) / (1500 * S)) ** 2 + ((yy - 150 * S) / (900 * S)) ** 2))[..., None]
wall = wall + glow * np.array([8, 7, 5.])
# ---- window light falling on the wall behind the bottles: a skewed bright patch with soft mullion shadows
patch = Image.new('L', (W, H), 0); d = ImageDraw.Draw(patch)
def quad(x0, y0, w, h, skew): return [(x0, y0), (x0 + w, y0), (x0 + w + skew, y0 + h), (x0 + skew, y0 + h)]
for (x0, y0, w, h) in [(1180, 120, 330, 380), (1560, 120, 330, 380), (1180, 540, 330, 400), (1560, 540, 330, 400)]:
    d.polygon(quad(x0 * S, y0 * S, w * S, h * S, 260 * S), fill=255)
patch = patch.filter(ImageFilter.GaussianBlur(46 * S))
pa = np.asarray(patch).astype(float)[..., None] / 255.0
wall = wall + pa * np.array([24, 20, 12.])
# a whisper of leaf shadow in the light (organic, very soft)
leaf = Image.new('L', (W, H), 0); dl = ImageDraw.Draw(leaf)
for i in range(26):
    cx, cy = rng.uniform(1650 * S, 2250 * S), rng.uniform(80 * S, 520 * S); r = rng.uniform(18 * S, 46 * S)
    dl.ellipse([cx - r * 1.8, cy - r, cx + r * 1.8, cy + r], fill=int(rng.uniform(90, 160)))
leaf = leaf.rotate(-18, center=(1950 * S, 300 * S)).filter(ImageFilter.GaussianBlur(26 * S))
la = np.asarray(leaf).astype(float)[..., None] / 255.0
wall = wall - la * pa * np.array([9, 9, 7.]) * 1.4

# ---- table: pale oak, grain running left to right, darker and slightly blurred toward the wall
th = H - TABLE_Y
ty = np.linspace(0, 1, th)[:, None]
tx = np.arange(W)[None, :].astype(float)
base = lerp(np.array([214, 190, 152.]), np.array([226, 205, 170.]), ty[..., None] if False else ty)[..., None] if False else None
oak_far = np.array([198, 168, 126.]); oak_near = np.array([222, 196, 156.])
col = lerp(oak_far, oak_near, ty[..., None] ** 0.8)
col = np.broadcast_to(col, (th, W, 3)).copy()
# grain: many thin horizontal streaks with gentle waviness
grain = np.zeros((th, W))
for k in range(70):
    yk = rng.uniform(0, th); amp = rng.uniform(1.5 * S, 6 * S); freq = rng.uniform(0.0008 / S, 0.003 / S); ph = rng.uniform(0, 6.28)
    wid = rng.uniform(1.2 * S, 4.5 * S) * (0.5 + yk / th); strength = rng.uniform(0.25, 1.0)
    yline = yk + amp * np.sin(tx * freq + ph) + 3 * S * np.sin(tx * freq * 3.1 + ph * 2)
    grain += strength * np.exp(-((np.arange(th)[:, None] - yline) / wid) ** 2)
noise = ndi.gaussian_filter(rng.normal(0, 1, (th, W)), (0.6 * S, 18 * S))
col = col - (grain[..., None] * np.array([16, 18, 20.])) + noise[..., None] * 3.0
# light pool on the table from the window (upper left -> falls center-right)
pool = np.exp(-(((tx - 1500 * S) / (900 * S)) ** 2 + ((np.arange(th)[:, None] - 120 * S) / (260 * S)) ** 2))
col = col + pool[..., None] * np.array([9, 8, 6.])
# the back edge: a fine shadow line where table meets wall, and a soft darkening right under it
edge = np.exp(-((np.arange(th)[:, None]) / (10.0 * S))) * 0.10 + np.exp(-((np.arange(th)[:, None]) / (60.0 * S))) * 0.05
col = col * (1 - edge[..., None])
# depth of field: blur the far third of the tabletop a little
FAR = int(round(120 * S)); far = col[:FAR].copy(); far = ndi.gaussian_filter(far, (1.4 * S, 1.4 * S, 0)); col[:FAR] = far

img = np.zeros((H, W, 3)); img[:TABLE_Y] = wall[:TABLE_Y]; img[TABLE_Y:] = col
# soften the wall slightly (it is out of focus)
img[:TABLE_Y] = ndi.gaussian_filter(img[:TABLE_Y], (1.2 * S, 1.2 * S, 0))
canvas = Image.fromarray(np.clip(img, 0, 255).astype('uint8')).convert('RGBA')

def darken(canvas, mask, strength, tint=(0.55, 0.58, 0.62)):
    arr = np.asarray(canvas).astype(float)
    arr[..., :3] *= (1 - (np.asarray(mask).astype(float) / 255.0 * strength)[..., None] * np.array(tint))
    return Image.fromarray(np.clip(arr, 0, 255).astype('uint8'), 'RGBA')

def bottle(slug, hgt):
    b = Image.open(os.path.join(os.environ.get('CUT_DIR', os.path.join(HERE, 'cut')), slug + '.png'))
    if hgt > b.height: sys.exit('%s would be drawn %d px tall from a %d px cutout (enlarged); use a smaller SCALE' % (slug, hgt, b.height))
    bw = int(b.width * hgt / b.height)
    b = b.resize((bw, hgt), Image.LANCZOS)
    # warm the studio light slightly so the glass sits in this room
    arr = np.asarray(b).astype(float); arr[..., 1] *= 0.985; arr[..., 2] *= 0.95
    return Image.fromarray(np.clip(arr, 0, 255).astype('uint8'), 'RGBA'), bw

# ---- the bottles: (slug, centre x, base y, height). The six bottles in the new design, in ONE row on the table (owner,
#      2026-12-02: one row, smaller bottles, nothing above them). Every other bottle stands a little further back, the
#      way the four-bottle picture did, so the row has depth; no label is covered by more than a sliver.
table = [('cellifeiq', 1197, 1082, 430), ('pressbalance', 1405, 1026, 400), ('cardioflow', 1612, 1082, 430),
         ('glucosemax', 1820, 1026, 400), ('primemax', 2027, 1082, 430), ('urobalance', 2235, 1026, 400)]

table = [(slug, cx * S, by * S, int(round(hgt * S))) for slug, cx, by, hgt in table]
for slug, cx, by, hgt in sorted(table, key=lambda g: g[2]):     # far first
    b, bw = bottle(slug, hgt)
    x0 = int(cx - bw / 2); y0 = int(by - hgt)
    # cast shadow: soft, stretched back and to the right (window light from the upper left)
    sh = Image.new('L', (W, H), 0); ds = ImageDraw.Draw(sh)
    ds.ellipse([x0 + bw * 0.10, by - 26 * S, x0 + bw * 1.45, by + 14 * S], fill=120)
    sh = sh.filter(ImageFilter.GaussianBlur(22 * S))
    # contact shadow: tight and darker right at the base
    cs = Image.new('L', (W, H), 0); dc = ImageDraw.Draw(cs)
    dc.ellipse([x0 + bw * 0.04, by - 10 * S, x0 + bw * 0.96, by + 9 * S], fill=210)
    cs = cs.filter(ImageFilter.GaussianBlur(6 * S))
    shadow = Image.fromarray(np.maximum(np.asarray(sh).astype(float) * 0.55, np.asarray(cs).astype(float) * 0.62).astype('uint8'))
    canvas = darken(canvas, shadow, 1.0)
    # faint reflection of the base on the oak
    refl = b.transpose(Image.FLIP_TOP_BOTTOM).crop((0, 0, bw, int(hgt * 0.12)))
    ra = np.asarray(refl).astype(float); fade = np.linspace(0.10, 0, ra.shape[0])[:, None]
    ra[..., 3] *= fade; refl = Image.fromarray(np.clip(ra, 0, 255).astype('uint8'), 'RGBA')
    canvas.alpha_composite(refl, (x0, int(by) + 1))
    canvas.alpha_composite(b, (x0, y0))

out = canvas.convert('RGB')
# gentle vignette and film grain so it reads as a photograph
arr = np.asarray(out).astype(float)
vig = 1 - 0.06 * (((xx - W * 0.55) / W) ** 2 + ((yy - H * 0.45) / H) ** 2) * 4
arr *= vig[..., None]
arr += rng.normal(0, 2.2, arr.shape)
out = Image.fromarray(np.clip(arr, 0, 255).astype('uint8'))
dest = sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'hero-group.jpg')
if not PHONE_ONLY:
    out.save(dest.replace('.jpg', '.webp'), 'WEBP', quality=84, method=6)
    out.resize((W // 2, H // 2), Image.LANCZOS).save(os.path.join(HERE, 'preview.png'))
    print('saved', dest.replace('.jpg', '.webp'), os.path.getsize(dest.replace('.jpg', '.webp')))
# the phone and tablet picture: the row of bottles, cropped from the same render with a strip of the table under it
# (1340 x 750 at 1x, about 16:9; the page shows it in a box of the same shape, m/inc/upward.css sections 28 and 36). The
# slide tabs sit on that strip of table, so they never cover a bottle (mobile build, 2026-12-07: it was a 1072 x 480 band
# and the tabs covered the labels of four bottles).
box = tuple(int(round(v * S)) for v in (1046, 552, 2386, 1302))
if PHONE_W > box[2] - box[0]: sys.exit('the phone picture would be enlarged: PHONE_W %d is wider than the %d px crop' % (PHONE_W, box[2] - box[0]))
phone = out.crop(box).resize((PHONE_W, int(round(PHONE_W * (box[3] - box[1]) / (box[2] - box[0])))), Image.LANCZOS)
phone.save(dest.replace('.jpg', '-phone.webp'), 'WEBP', quality=84, method=6)
print('saved', dest.replace('.jpg', '-phone.webp'), os.path.getsize(dest.replace('.jpg', '-phone.webp')))
