"""Tạo ảnh minh họa thống nhất cho sản phẩm và danh mục (không dùng ảnh của bên thứ ba).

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
SERIF = str(FONTS / 'Petrona-Bold.ttf')
SANS = str(FONTS / 'BeVietnamPro-SemiBold.ttf')
SANS_REG = str(FONTS / 'BeVietnamPro-Regular.ttf')
CREAM = (253, 253, 233)
INK = (27, 32, 28)
GOLD = (255, 207, 31)
# Mỗi loại chè một màu bao bì và một màu nền đậm để nhận ra ngay trong danh sách.
COLORS = {
    'moc_cau': (10, 90, 54), 'non_tom': (47, 138, 71), 'dinh': (31, 36, 86),
    'dac_san': (17, 100, 92), 'tuyen_chon': (200, 52, 26),
}
BACKDROP = {
    'moc_cau': (255, 207, 31), 'non_tom': (247, 178, 190), 'dinh': (214, 66, 36),
    'dac_san': (240, 142, 60), 'tuyen_chon': (43, 52, 118),
}
TYPE_LABEL = {'moc_cau': 'Móc câu', 'non_tom': 'Nõn tôm', 'dinh': 'Chè đinh', 'dac_san': 'Đặc sản', 'tuyen_chon': 'Tuyển chọn'}
S = 1200


def font(path, size):
    return ImageFont.truetype(path, size)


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


def shade(c, k):
    """k < 0 làm tối, k > 0 làm sáng."""
    return tuple(max(0, min(255, int(v + k))) for v in c)


def dry_tea(d, box, n, seed, scale=1.0):
    """Cánh chè khô: các sợi cong ngắn nhiều sắc xanh đen, rải trong khung box."""
    rnd = random.Random(seed)
    tones = [(22, 48, 32), (32, 66, 42), (44, 84, 50), (62, 104, 60), (18, 36, 28), (92, 128, 74)]
    x0, y0, x1, y1 = box
    for _ in range(n):
        x, y = rnd.uniform(x0, x1), rnd.uniform(y0, y1)
        r = rnd.uniform(20, 44) * scale
        a = rnd.uniform(0, 360)
        d.arc((x - r, y - r * 0.8, x + r, y + r * 0.8), a, a + rnd.uniform(70, 150), fill=rnd.choice(tones), width=int(rnd.uniform(8, 14) * scale))


def tea_bed(size, n, seed, scale=1.0):
    """Nền phủ kín cánh chè khô."""
    w, h = size
    img = Image.new('RGB', size, (24, 48, 32))
    dry_tea(ImageDraw.Draw(img), (-40, -40, w + 40, h + 40), n, seed, scale)
    return img


def draw_package(img, tea_type, weight, box, cx, cy, k=1.0, angle=0):
    """Vẽ gói (hoặc hộp) chè lên img, tâm (cx, cy), tỷ lệ k, xoay angle độ."""
    color = COLORS[tea_type]
    W, H = 640, 880
    # Vẽ gấp đôi rồi thu nhỏ để nét chữ và mép bao mịn khi xoay.
    layer = Image.new('RGBA', (W * 2, H * 2), (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    q = lambda *v: tuple(int(i * 2) for i in v)

    def text(y, t, path, size, fill):
        f = font(path, size * 2)
        d.text((W - d.textlength(t, font=f) / 2, y * 2), t, font=f, fill=fill)

    if box:
        d.rounded_rectangle(q(10, 40, 630, 840), 28, fill=color)
        d.rectangle(q(10, 130, 630, 148), fill=GOLD)
        d.rectangle(q(10, 732, 630, 750), fill=GOLD)
    else:
        d.rounded_rectangle(q(40, 50, 600, 850), 80, fill=color)
        cap = COLORS['tuyen_chon'] if tea_type == 'moc_cau' else GOLD  # nền móc câu đã vàng nên nắp đổi sang đỏ son
        d.rounded_rectangle(q(56, 10, 584, 104), 28, fill=cap)
        d.line(q(76, 72, 564, 72), fill=shade(cap, -50), width=8)
    d.rounded_rectangle(q(96, 190, 544, 690), 36, fill=CREAM)
    leaf(d, W - 10, 620, 210, -140, (59, 154, 95))
    leaf(d, W + 10, 620, 210, -40, (10, 90, 54))
    leaf(d, W, 610, 220, -90, (120, 180, 70))
    text(338, 'Thái Nguyên', SERIF, 64, color)
    text(430, 'Chè búp', SANS, 34, INK)
    d.rounded_rectangle(q(136, 496, 504, 568), 20, fill=color)
    text(506, TYPE_LABEL[tea_type], SANS, 40, GOLD)
    if weight:
        text(590, weight, SERIF, 62, INK)
    text(776, 'Thái Nguyên, Việt Nam', SANS_REG, 26, CREAM)
    layer = layer.resize((int(W * k), int(H * k)), Image.LANCZOS).rotate(angle, Image.BICUBIC, expand=True)
    x, y = int(cx - layer.width / 2), int(cy - layer.height / 2)
    # Bóng đổ mờ, làm ở 1/4 kích thước cho nhanh.
    sm = layer.getchannel('A').resize((layer.width // 4, layer.height // 4))
    pad = 20
    sh = Image.new('L', (sm.width + pad * 2, sm.height + pad * 2), 0)
    sh.paste(sm, (pad, pad))
    sh = sh.filter(ImageFilter.GaussianBlur(6)).resize((sh.width * 4, sh.height * 4)).point(lambda p: int(p * 0.38))
    img.paste((0, 0, 0), (x - pad * 4 + 22, y - pad * 4 + 26), sh)
    img.paste(layer, (x, y), layer)


def package(product, variant, out):
    t = product['tea_type']
    bg = BACKDROP[t]
    img = Image.new('RGB', (S, S), bg)
    d = ImageDraw.Draw(img)
    # Bóng nắng tròn phía sau, chè khô vun thành đống ở chân ảnh.
    d.ellipse((150, 90, 1050, 990), fill=shade(bg, 16 if sum(bg) < 420 else -14))
    dry_tea(d, (-40, 1010, S + 40, S + 40), 620, variant['sku'])
    dry_tea(d, (60, 930, S - 60, 1020), 46, variant['sku'] + 'b')
    draw_package(img, t, f"{variant['weight_g']} g", variant['packaging'] == 'hop', S / 2, 575, 1.08)
    dry_tea(ImageDraw.Draw(img), (180, 1040, S - 180, 1100), 90, variant['sku'] + 'c')
    img.resize((900, 900), Image.LANCZOS).save(out, 'JPEG', quality=80, optimize=True, progressive=True)


_BED = None


def cup(product, variant, out):
    """Chén chè nhìn từ trên xuống, đặt trên nền chè khô."""
    global _BED
    if _BED is None:
        _BED = tea_bed((S, S), 5200, 'bed')
    t = product['tea_type']
    rnd = random.Random(variant['sku'])
    img = _BED.rotate(90 * rnd.randint(0, 3))
    k = 2
    L = 900
    top = Image.new('RGBA', (L * k, L * k), (0, 0, 0, 0))
    d = ImageDraw.Draw(top)
    c = L * k / 2

    def ring(r, fill):
        d.ellipse((c - r * k, c - r * k, c + r * k, c + r * k), fill=fill)

    tea = (214, 190, 58) if t in ('non_tom', 'dinh', 'dac_san') else (196, 160, 44)
    ring(430, BACKDROP[t])
    ring(405, shade(BACKDROP[t], 18))
    ring(280, (236, 238, 220))
    ring(268, (253, 253, 246))
    ring(236, shade(tea, -26))
    ring(226, tea)
    ring(150, shade(tea, 14))
    for i in range(3):
        a = rnd.uniform(0, 6.28)
        leaf(d, c + math.cos(a) * 90 * k, c + math.sin(a) * 90 * k, 90 * k, rnd.uniform(0, 360), (92, 140, 60))
    top = top.resize((L, L), Image.LANCZOS)
    x = y = (S - L) // 2
    sh = Image.new('L', (S // 4, S // 4), 0)
    ImageDraw.Draw(sh).ellipse(((x + 40) // 4, (y + 50) // 4, (x + L - 10) // 4, (y + L) // 4), fill=130)
    img.paste((0, 0, 0), (0, 0), sh.filter(ImageFilter.GaussianBlur(7)).resize((S, S)))
    img.paste(top, (x, y), top)
    img.resize((900, 900), Image.LANCZOS).save(out, 'JPEG', quality=72, optimize=True, progressive=True)


def category_tile(tea_type, label, out):
    """Ảnh vuông cho danh mục: gói chè nằm nghiêng trên nền chè khô hoặc nền màu."""
    if tea_type in ('moc_cau', 'dinh'):
        img = tea_bed((S, S), 5200, tea_type)
    else:
        img = Image.new('RGB', (S, S), BACKDROP[tea_type])
        d = ImageDraw.Draw(img)
        d.polygon([(0, S), (0, 760), (S, 420), (S, S)], fill=shade(BACKDROP[tea_type], -26))
        dry_tea(d, (-40, 900, S + 40, S + 40), 1100, tea_type)
    draw_package(img, tea_type, '', tea_type in ('dinh', 'tuyen_chon'), S / 2, 590, 0.98, {'moc_cau': 12, 'dinh': -10, 'non_tom': -7, 'dac_san': 8, 'tuyen_chon': 6}[tea_type])
    img.resize((900, 900), Image.LANCZOS).save(out, 'JPEG', quality=78, optimize=True, progressive=True)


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
    print(f'Đã tạo {n} ảnh sản phẩm, {len(catalog["categories"])} ảnh danh mục')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
