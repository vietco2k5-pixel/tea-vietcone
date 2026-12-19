"""Tạo ảnh minh họa thống nhất cho sản phẩm, danh mục và trang chủ (không dùng ảnh của bên thứ ba).

Cách dùng: python3 tools/make_product_images.py database/data/catalog.json public/images
Ảnh sản phẩm: products/<SKU>-01.jpg (bao bì), products/<SKU>-02.jpg (chén trà). Người dùng có thể chép đè ảnh chụp thật cùng tên.
"""
import json
import math
import random
import sys
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageFont

FONTS = Path(__file__).resolve().parent / 'fonts'
SERIF = str(FONTS / 'Lora.ttf')
SANS = str(FONTS / 'BeVietnamPro-SemiBold.ttf')
SANS_REG = str(FONTS / 'BeVietnamPro-Regular.ttf')
CREAM = (250, 247, 240)
CREAM2 = (242, 237, 225)
INK = (28, 28, 26)
BRONZE = (176, 141, 87)
COLORS = {
    'moc_cau': (31, 61, 43), 'non_tom': (79, 127, 82), 'dinh': (98, 52, 38),
    'dac_san': (46, 90, 62), 'tuyen_chon': (40, 36, 32),
}
TYPE_LABEL = {'moc_cau': 'MÓC CÂU', 'non_tom': 'NÕN TÔM', 'dinh': 'CHÈ ĐINH', 'dac_san': 'ĐẶC SẢN', 'tuyen_chon': 'TUYỂN CHỌN'}
S = 1200


def font(path, size):
    f = ImageFont.truetype(path, size)
    if path == SERIF:
        try:
            f.set_variation_by_axes([600])
        except Exception:
            pass
    return f


def center_text(d, y, text, fnt, fill):
    w = d.textlength(text, font=fnt)
    d.text(((S - w) / 2, y), text, font=fnt, fill=fill)


def leaf(d, cx, cy, length, angle, fill):
    pts = []
    for t in range(0, 101):
        u = t / 100
        x = u * length
        y = math.sin(u * math.pi) * length * 0.28
        pts.append((x, y))
    pts += [(x, -y) for x, y in reversed(pts)]
    a = math.radians(angle)
    rot = [(cx + x * math.cos(a) - y * math.sin(a), cy + x * math.sin(a) + y * math.cos(a)) for x, y in pts]
    d.polygon(rot, fill=fill)


def background(seed):
    random.seed(seed)
    img = Image.new('RGB', (S, S), CREAM)
    d = ImageDraw.Draw(img)
    d.ellipse((S * 0.08, S * 0.12, S * 0.92, S * 0.96), fill=CREAM2)
    for _ in range(6):
        leaf(d, random.randint(60, S - 200), random.randint(60, S - 200), random.randint(90, 160), random.randint(0, 360), (226, 232, 214))
    return img.filter(ImageFilter.GaussianBlur(1.2))


def package(product, variant, out):
    color = COLORS[product['tea_type']]
    img = background(variant['sku'])
    d = ImageDraw.Draw(img)
    box = variant['packaging'] == 'hop'
    x0, x1 = (300, 900) if box else (330, 870)
    y0, y1 = (250, 1010) if box else (230, 1030)
    # bóng đổ
    shadow = Image.new('L', (S, S), 0)
    ImageDraw.Draw(shadow).rounded_rectangle((x0 + 25, y0 + 35, x1 + 25, y1 + 30), 30, fill=110)
    img.paste((0, 0, 0), mask=shadow.filter(ImageFilter.GaussianBlur(28)).point(lambda p: p * 0.5))
    d = ImageDraw.Draw(img)
    if box:
        d.rounded_rectangle((x0, y0, x1, y1), 18, fill=color)
        d.rectangle((x0, y0 + 90, x1, y0 + 104), fill=BRONZE)
        d.rectangle((x0, y1 - 104, x1, y1 - 90), fill=BRONZE)
    else:
        d.rounded_rectangle((x0, y0 + 40, x1, y1), 44, fill=color)
        d.rounded_rectangle((x0 + 20, y0, x1 - 20, y0 + 80), 16, fill=tuple(max(0, c - 18) for c in color))
        d.line((x0 + 40, y0 + 40, x1 - 40, y0 + 40), fill=BRONZE, width=4)
    # nhãn
    lx0, ly0, lx1, ly1 = x0 + 60, y0 + 175, x1 - 60, y1 - 125
    d.rounded_rectangle((lx0, ly0, lx1, ly1), 16, fill=CREAM)
    d.rounded_rectangle((lx0 + 12, ly0 + 12, lx1 - 12, ly1 - 12), 12, outline=BRONZE, width=3)
    leaf(d, S / 2 - 70, ly0 + 105, 95, -20, (79, 127, 82))
    leaf(d, S / 2 - 10, ly0 + 85, 85, -60, (46, 90, 62))
    center_text(d, ly0 + 150, 'Chè Việt', font(SERIF, 64), color)
    center_text(d, ly0 + 225, 'TÂN CƯƠNG', font(SANS, 30), BRONZE)
    d.line((S / 2 - 90, ly0 + 280, S / 2 + 90, ly0 + 280), fill=BRONZE, width=2)
    center_text(d, ly0 + 305, TYPE_LABEL[product['tea_type']], font(SANS, 44), INK)
    center_text(d, ly0 + 375, f"{variant['weight_g']} g", font(SERIF, 52), color)
    center_text(d, y1 - 78, 'THÁI NGUYÊN · VIỆT NAM', font(SANS_REG, 24), CREAM)
    img.save(out, 'JPEG', quality=82, optimize=True, progressive=True)


def cup(product, variant, out):
    color = COLORS[product['tea_type']]
    img = background(variant['sku'] + 'cup')
    d = ImageDraw.Draw(img)
    # đĩa và chén
    d.ellipse((260, 700, 940, 940), fill=(232, 226, 212))
    d.ellipse((300, 720, 900, 910), fill=(246, 243, 236))
    d.pieslice((380, 430, 820, 870), 0, 180, fill=(250, 250, 248))
    d.ellipse((380, 600, 820, 700), fill=(250, 250, 248))
    tea = (190, 170, 70) if product['tea_type'] in ('non_tom', 'dinh', 'dac_san') else (170, 140, 55)
    d.ellipse((400, 612, 800, 690), fill=tea)
    d.ellipse((470, 630, 640, 668), fill=tuple(min(255, c + 30) for c in tea))
    # hơi nóng
    for i, x in enumerate((540, 600, 660)):
        pts = [(x + 18 * math.sin((y + i * 40) / 38), y) for y in range(330, 580, 6)]
        d.line(pts, fill=(205, 205, 200), width=7, joint='curve')
    # lá chè khô rải
    random.seed(variant['sku'])
    for _ in range(26):
        leaf(d, random.randint(120, 1080), random.randint(940, 1130), random.randint(26, 46), random.randint(0, 360), color)
    center_text(d, 120, product['name'], font(SERIF, 54), color)
    center_text(d, 195, f"{variant['weight_g']} g · Chè Việt Tân Cương", font(SANS_REG, 30), INK)
    img.save(out, 'JPEG', quality=82, optimize=True, progressive=True)


def hills(out, w=1920, h=1080, text=None):
    img = Image.new('RGB', (w, h))
    d = ImageDraw.Draw(img)
    for y in range(h):
        t = y / h
        d.line((0, y, w, y), fill=(int(246 - 40 * t), int(240 - 20 * t), int(220 - 50 * t)))
    d.ellipse((w * 0.68, h * 0.08, w * 0.68 + 170, h * 0.08 + 170), fill=(247, 226, 170))
    layers = [((141, 170, 120), 0.48), ((104, 145, 95), 0.58), ((72, 117, 74), 0.68), ((46, 90, 62), 0.78), ((31, 61, 43), 0.9)]
    random.seed(7)
    for i, (col, base) in enumerate(layers):
        pts = [(0, h)]
        ph = random.random() * 6
        for x in range(0, w + 20, 20):
            y = h * base + math.sin(x / (240 + i * 50) + ph) * (40 + i * 10) + math.sin(x / 90 + ph * 2) * 8
            pts.append((x, y))
        pts.append((w, h))
        d.polygon(pts, fill=col)
        # luống chè
        for x in range(0, w, 34):
            y = h * base + math.sin(x / (240 + i * 50) + ph) * (40 + i * 10) + 26
            d.arc((x, y, x + 30, y + 16), 180, 360, fill=tuple(min(255, c + 22) for c in col), width=3)
    img = img.filter(ImageFilter.GaussianBlur(0.6))
    if text:
        d = ImageDraw.Draw(img)
        f = font(SERIF, 120)
        tw = d.textlength(text, font=f)
        d.text(((w - tw) / 2, h * 0.38), text, font=f, fill=CREAM)
    img.save(out, 'JPEG', quality=80, optimize=True, progressive=True)


def category_tile(tea_type, label, out):
    img = Image.new('RGB', (800, 600), COLORS[tea_type])
    d = ImageDraw.Draw(img)
    random.seed(tea_type)
    for _ in range(40):
        leaf(d, random.randint(-40, 820), random.randint(-40, 640), random.randint(40, 110), random.randint(0, 360),
             tuple(min(255, c + random.randint(10, 40)) for c in COLORS[tea_type]))
    img = img.filter(ImageFilter.GaussianBlur(2.5))
    img.save(out, 'JPEG', quality=80, optimize=True)


def main(catalog_path, out_dir):
    out = Path(out_dir)
    (out / 'products').mkdir(parents=True, exist_ok=True)
    (out / 'categories').mkdir(parents=True, exist_ok=True)
    catalog = json.loads(Path(catalog_path).read_text(encoding='utf-8'))
    n = 0
    for p in catalog['products']:
        for v in p['variants']:
            package(p, v, out / 'products' / f"{v['sku']}-01.jpg")
            cup(p, v, out / 'products' / f"{v['sku']}-02.jpg")
            n += 2
    for c in catalog['categories']:
        category_tile(c['tea_type'], c['name'], out / 'categories' / f"{c['tea_type']}.jpg")
    hills(out / 'hero.jpg')
    hills(out / 'about.jpg', 1600, 900)
    print(f'Đã tạo {n} ảnh sản phẩm, {len(catalog["categories"])} ảnh danh mục, 2 ảnh trang chủ')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
