"""Cut the real bottle photos (pure white studio background) into RGBA cutouts.
Background = everything connected to the border that is within a small distance of white; the edge gets a soft ramp."""
import numpy as np, sys, os
from PIL import Image
from scipy import ndimage as ndi

SRC = sys.argv[1]
OUT = sys.argv[2]
os.makedirs(OUT, exist_ok=True)
for slug in ['cellifeiq', 'pressbalance', 'glucosemax', 'cardioflow', 'primemax', 'urobalance', 'maxdetox', 'onfire', 'thrive']:
    im = Image.open(os.path.join(SRC, slug + '.jpg')).convert('RGB')
    a = np.asarray(im).astype(float)
    d = np.sqrt(((255 - a) ** 2).sum(2))
    near = d < 14
    lab, n = ndi.label(near)
    border = set(np.unique(np.concatenate([lab[0], lab[-1], lab[:, 0], lab[:, -1]]))) - {0}
    bg = np.isin(lab, list(border))
    fg = ~bg
    fg = ndi.binary_fill_holes(fg)
    # keep the largest component (the bottle)
    lab2, n2 = ndi.label(fg)
    if n2 > 1:
        sizes = ndi.sum(fg, lab2, range(1, n2 + 1))
        fg = lab2 == (int(np.argmax(sizes)) + 1)
    # soft edge: distance-based ramp over ~1.5px, plus de-whitening of the edge pixels
    inside = ndi.distance_transform_edt(fg)
    alpha = np.clip(inside / 1.6, 0, 1)
    edge = (alpha > 0) & (alpha < 1)
    # un-premultiply the white fringe on edge pixels
    rgb = a.copy()
    al = alpha[..., None]
    with np.errstate(divide='ignore', invalid='ignore'):
        un = (a - 255 * (1 - al)) / np.where(al > 0.05, al, 1)
    rgb[edge] = np.clip(un[edge], 0, 255)
    ys, xs = np.where(alpha > 0)
    y0, y1, x0, x1 = ys.min(), ys.max() + 1, xs.min(), xs.max() + 1
    out = np.dstack([rgb, alpha * 255]).astype('uint8')[y0:y1, x0:x1]
    Image.fromarray(out, 'RGBA').save(os.path.join(OUT, slug + '.png'))
    print(slug, out.shape)
