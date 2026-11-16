# Mengubah screenshot sistem (PNG) menjadi JPEG 1600px untuk PPT/PDF penjabaran alur.
# Jalankan: python3 scripts/alur/prepare-images.py
import os, json
from PIL import Image
root = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
src = os.path.join(root, 'docs/mockup/screenshots_sistem')
dst = os.path.join(root, 'docs/penjabaran-alur/.img')
dims = {}
for d, _, files in os.walk(src):
    for f in files:
        if not f.endswith('.png'):
            continue
        rel = os.path.relpath(os.path.join(d, f), src)
        out = os.path.join(dst, rel[:-4] + '.jpg')
        os.makedirs(os.path.dirname(out), exist_ok=True)
        im = Image.open(os.path.join(d, f)).convert('RGB')
        if im.width > 1600:
            im = im.resize((1600, round(im.height * 1600 / im.width)), Image.LANCZOS)
        im.save(out, 'JPEG', quality=85, optimize=True)
        dims[rel] = [im.width, im.height]
json.dump(dims, open(os.path.join(dst, 'dims.json'), 'w'))
print(len(dims), 'gambar')
