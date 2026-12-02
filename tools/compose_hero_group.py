"""Compose the home hero: a soft studio set (linen wall, window light, pale oak table and shelf) with all nine real bottles:
four on the table, five on the shelf behind them.
Every label is the real product photo; only the set is drawn.
Usage: python tools/cut_bottles.py m/assets/products <cutdir>; CUT_DIR=<cutdir> python tools/compose_hero_group.py <out.jpg>
(writes <out>.webp and <out>-phone.webp; save them as m/assets/products/hero-group.webp and hero-group-phone.webp)."""
import numpy as np, os, sys
from PIL import Image, ImageFilter, ImageDraw
from scipy import ndimage as ndi

HERE = os.path.dirname(os.path.abspath(__file__))
W, H = 2400, 1350
TABLE_Y = 1010            # where the table's back edge meets the wall
rng = np.random.default_rng(7)

def lerp(a, b, t): return a + (b - a) * t

# ---- wall: warm linen, brighter at the upper left (the window side)
yy, xx = np.mgrid[0:H, 0:W].astype(float)
top = np.array([241, 233, 219.]); low = np.array([226, 212, 189.])
t = np.clip(yy / TABLE_Y, 0, 1)[..., None]
wall = lerp(top, low, t ** 1.3)
# broad light from the upper left
glow = np.exp(-(((xx - 300) / 1500) ** 2 + ((yy - 150) / 900) ** 2))[..., None]
wall = wall + glow * np.array([8, 7, 5.])
# ---- window light falling on the wall behind the bottles: a skewed bright patch with soft mullion shadows
patch = Image.new('L', (W, H), 0); d = ImageDraw.Draw(patch)
def quad(x0, y0, w, h, skew): return [(x0, y0), (x0 + w, y0), (x0 + w + skew, y0 + h), (x0 + skew, y0 + h)]
for (x0, y0, w, h) in [(1180, 120, 330, 380), (1560, 120, 330, 380), (1180, 540, 330, 400), (1560, 540, 330, 400)]:
    d.polygon(quad(x0, y0, w, h, 260), fill=255)
patch = patch.filter(ImageFilter.GaussianBlur(46))
pa = np.asarray(patch).astype(float)[..., None] / 255.0
wall = wall + pa * np.array([24, 20, 12.])
# a whisper of leaf shadow in the light (organic, very soft)
leaf = Image.new('L', (W, H), 0); dl = ImageDraw.Draw(leaf)
for i in range(26):
    cx, cy = rng.uniform(1650, 2250), rng.uniform(80, 520); r = rng.uniform(18, 46)
    dl.ellipse([cx - r * 1.8, cy - r, cx + r * 1.8, cy + r], fill=int(rng.uniform(90, 160)))
leaf = leaf.rotate(-18, center=(1950, 300)).filter(ImageFilter.GaussianBlur(26))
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
    yk = rng.uniform(0, th); amp = rng.uniform(1.5, 6); freq = rng.uniform(0.0008, 0.003); ph = rng.uniform(0, 6.28)
    wid = rng.uniform(1.2, 4.5) * (0.5 + yk / th); strength = rng.uniform(0.25, 1.0)
    yline = yk + amp * np.sin(tx * freq + ph) + 3 * np.sin(tx * freq * 3.1 + ph * 2)
    grain += strength * np.exp(-((np.arange(th)[:, None] - yline) / wid) ** 2)
noise = ndi.gaussian_filter(rng.normal(0, 1, (th, W)), (0.6, 18))
col = col - (grain[..., None] * np.array([16, 18, 20.])) + noise[..., None] * 3.0
# light pool on the table from the window (upper left -> falls center-right)
pool = np.exp(-(((tx - 1500) / 900) ** 2 + ((np.arange(th)[:, None] - 120) / 260) ** 2))
col = col + pool[..., None] * np.array([9, 8, 6.])
# the back edge: a fine shadow line where table meets wall, and a soft darkening right under it
edge = np.exp(-((np.arange(th)[:, None]) / 10.0)) * 0.10 + np.exp(-((np.arange(th)[:, None]) / 60.0)) * 0.05
col = col * (1 - edge[..., None])
# depth of field: blur the far third of the tabletop a little
far = col[:120].copy(); far = ndi.gaussian_filter(far, (1.4, 1.4, 0)); col[:120] = far

img = np.zeros((H, W, 3)); img[:TABLE_Y] = wall[:TABLE_Y]; img[TABLE_Y:] = col
# soften the wall slightly (it is out of focus)
img[:TABLE_Y] = ndi.gaussian_filter(img[:TABLE_Y], (1.2, 1.2, 0))
canvas = Image.fromarray(np.clip(img, 0, 255).astype('uint8')).convert('RGBA')

# ---- the shelf: a floating oak plank on the wall, behind and above the table row, so all nine labels can be read
SHELF_Y, SHELF_X0, SHELF_X1, SHELF_T = 668, 1085, 2338, 26      # top surface y, left, right, thickness

def darken(canvas, mask, strength, tint=(0.55, 0.58, 0.62)):
    arr = np.asarray(canvas).astype(float)
    arr[..., :3] *= (1 - (np.asarray(mask).astype(float) / 255.0 * strength)[..., None] * np.array(tint))
    return Image.fromarray(np.clip(arr, 0, 255).astype('uint8'), 'RGBA')

def bottle(slug, hgt):
    b = Image.open(os.path.join(os.environ.get('CUT_DIR', os.path.join(HERE, 'cut')), slug + '.png'))
    bw = int(b.width * hgt / b.height)
    b = b.resize((bw, hgt), Image.LANCZOS)
    # warm the studio light slightly so the glass sits in this room
    arr = np.asarray(b).astype(float); arr[..., 1] *= 0.985; arr[..., 2] *= 0.95
    return Image.fromarray(np.clip(arr, 0, 255).astype('uint8'), 'RGBA'), bw

# the plank's shadow on the wall (light from the upper left: it falls down and to the right)
sh = Image.new('L', (W, H), 0); ds = ImageDraw.Draw(sh)
ds.rectangle([SHELF_X0 + 26, SHELF_Y + SHELF_T - 6, SHELF_X1 + 46, SHELF_Y + SHELF_T + 64], fill=150)
canvas = darken(canvas, sh.filter(ImageFilter.GaussianBlur(28)), 0.42)
# the plank: pale oak front face, a lit top edge, a darker underside line, fine grain
pw = SHELF_X1 - SHELF_X0
face = lerp(np.array([214, 188, 148.]), np.array([192, 162, 120.]), np.linspace(0, 1, SHELF_T)[:, None, None] ** 0.9)
face = np.broadcast_to(face, (SHELF_T, pw, 3)).copy()
pg = ndi.gaussian_filter(rng.normal(0, 1, (SHELF_T, pw)), (0.5, 22))
face += pg[..., None] * 5.0
face[:3] = np.array([236, 216, 180.])            # lit top edge
face[-2:] *= 0.86                                # underside
plank = Image.fromarray(np.clip(face, 0, 255).astype('uint8')).convert('RGBA')
canvas.alpha_composite(plank, (SHELF_X0, SHELF_Y))

# ---- the bottles: (slug, centre x, base y, height). Five stand on the shelf, four on the table in front.
shelf = [('primemax', 1183, SHELF_Y, 332), ('urobalance', 1446, SHELF_Y, 332), ('thrive', 1710, SHELF_Y, 332),
         ('onfire', 1974, SHELF_Y, 332), ('maxdetox', 2238, SHELF_Y, 332)]
table = [('cellifeiq', 1222, 1244, 536), ('pressbalance', 1546, 1236, 524),
         ('cardioflow', 1868, 1236, 524), ('glucosemax', 2192, 1244, 536)]

for slug, cx, by, hgt in shelf:
    b, bw = bottle(slug, hgt)
    x0 = int(cx - bw / 2); y0 = int(by - hgt)
    # its shadow on the wall behind: the bottle's own outline, shifted down-right and softened
    wall_sh = Image.new('L', (W, H), 0)
    wall_sh.paste(b.getchannel('A').point(lambda v: int(v * 0.55)), (x0 + 44, y0 + 16))
    canvas = darken(canvas, wall_sh.filter(ImageFilter.GaussianBlur(24)), 0.34)
    # contact shadow on the plank
    cs = Image.new('L', (W, H), 0); dc = ImageDraw.Draw(cs)
    dc.ellipse([x0 + bw * 0.06, by - 5, x0 + bw * 1.10, by + 5], fill=200)
    canvas = darken(canvas, cs.filter(ImageFilter.GaussianBlur(4)), 0.5)
    canvas.alpha_composite(b, (x0, y0))

for slug, cx, by, hgt in sorted(table, key=lambda g: g[2]):     # far first
    b, bw = bottle(slug, hgt)
    x0 = int(cx - bw / 2); y0 = int(by - hgt)
    # cast shadow: soft, stretched back and to the right (window light from the upper left)
    sh = Image.new('L', (W, H), 0); ds = ImageDraw.Draw(sh)
    ds.ellipse([x0 + bw * 0.10, by - 26, x0 + bw * 1.45, by + 14], fill=120)
    sh = sh.filter(ImageFilter.GaussianBlur(22))
    # contact shadow: tight and darker right at the base
    cs = Image.new('L', (W, H), 0); dc = ImageDraw.Draw(cs)
    dc.ellipse([x0 + bw * 0.04, by - 10, x0 + bw * 0.96, by + 9], fill=210)
    cs = cs.filter(ImageFilter.GaussianBlur(6))
    shadow = Image.fromarray(np.maximum(np.asarray(sh).astype(float) * 0.55, np.asarray(cs).astype(float) * 0.62).astype('uint8'))
    canvas = darken(canvas, shadow, 1.0)
    # faint reflection of the base on the oak
    refl = b.transpose(Image.FLIP_TOP_BOTTOM).crop((0, 0, bw, int(hgt * 0.12)))
    ra = np.asarray(refl).astype(float); fade = np.linspace(0.10, 0, ra.shape[0])[:, None]
    ra[..., 3] *= fade; refl = Image.fromarray(np.clip(ra, 0, 255).astype('uint8'), 'RGBA')
    canvas.alpha_composite(refl, (x0, by + 1))
    canvas.alpha_composite(b, (x0, y0))

out = canvas.convert('RGB')
# gentle vignette and film grain so it reads as a photograph
arr = np.asarray(out).astype(float)
vig = 1 - 0.06 * (((xx - W * 0.55) / W) ** 2 + ((yy - H * 0.45) / H) ** 2) * 4
arr *= vig[..., None]
arr += rng.normal(0, 2.2, arr.shape)
out = Image.fromarray(np.clip(arr, 0, 255).astype('uint8'))
dest = sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'hero-group.jpg')
out.save(dest.replace('.jpg', '.webp'), 'WEBP', quality=84, method=6)
out.resize((W // 2, H // 2), Image.LANCZOS).save(os.path.join(HERE, 'preview.png'))
print('saved', dest.replace('.jpg', '.webp'), os.path.getsize(dest.replace('.jpg', '.webp')))
# the phone and tablet picture: the nine bottles alone, cropped from the same render (1072 x 776)
phone = out.crop((1046, 300, 2386, 1270)).resize((1072, 776), Image.LANCZOS)
phone.save(dest.replace('.jpg', '-phone.webp'), 'WEBP', quality=84, method=6)
print('saved', dest.replace('.jpg', '-phone.webp'), os.path.getsize(dest.replace('.jpg', '-phone.webp')))
