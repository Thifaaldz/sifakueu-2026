import os, subprocess, sys, importlib
sys.path.insert(0, os.path.dirname(__file__))
WF = os.environ.get("WIREFRAME") == "1"
OUT = os.path.join(os.path.dirname(__file__), "..", "out_wireframe" if WF else "out")
HTML = os.path.join(os.path.dirname(__file__), "..", "html_wireframe" if WF else "html")

from PIL import Image

def crop(path, w, auto):
    """Potong ruang kosong di bawah konten (area main, kanan sidebar)."""
    if not auto:
        return
    im = Image.open(path).convert("RGB")
    W, H = im.size
    sc = W / w
    x0 = int(260 * sc)
    px = im.load()
    bg = px[W - 5, H - 5]
    last = 0
    for y in range(H - 1, 0, -3):
        if any(px[x, y] != bg for x in range(x0, W - 10, 4)):
            last = y
            break
    for y in range(H - 1, last, -3):  # sidebar (latar putih)
        if any(px[x, y] != (255, 255, 255) for x in range(int(10 * sc), int(240 * sc), 3)):
            last = y
            break
    newh = min(H, last + int(28 * sc))
    if newh < H - 10:
        im.crop((0, 0, W, newh)).save(path)

screens = {}
for m in sys.argv[1:] or ["screens1", "screens2", "screens3"]:
    mod = importlib.import_module(m)
    for k, v in vars(mod).items():
        if k.startswith("SCREENS_"):
            screens.update(v)

for name, fn in screens.items():
    res = fn()
    html, h = res[0], res[1]
    w = res[2] if len(res) > 2 else 1440
    hp = os.path.join(HTML, name + ".html")
    op = os.path.join(OUT, name + ".png")
    os.makedirs(os.path.dirname(hp), exist_ok=True)
    os.makedirs(os.path.dirname(op), exist_ok=True)
    open(hp, "w").write(html)
    subprocess.run(["google-chrome", "--headless=new", "--disable-gpu", "--hide-scrollbars", "--force-device-scale-factor=1.5",
                    f"--window-size={w},{h}", "--virtual-time-budget=3000", f"--screenshot={os.path.abspath(op)}",
                    "file://" + os.path.abspath(hp)], capture_output=True)
    crop(op, w, res[3] if len(res) > 3 else True)
    print("ok", name)
