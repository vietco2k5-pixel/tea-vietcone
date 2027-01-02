"""Cắt ảnh danh mục và ảnh banner từ ảnh sản phẩm thật trong public/images/products.

Cách dùng: python3 tools/make_site_images.py
Muốn đổi ảnh: sửa tên ảnh nguồn và khung cắt (trái, trên, phải, dưới theo tỉ lệ 0 đến 1) rồi chạy lại.
"""
from pathlib import Path

from PIL import Image

IMAGES = Path(__file__).resolve().parent.parent / 'public' / 'images'

# file ra: (ảnh nguồn, khung cắt, cạnh dài tối đa)
OUTPUTS = {
    # Mỗi danh mục một sản phẩm của chính danh mục đó.
    'categories/dac_san.jpg': ('TC043-03', (0.05, 0, 0.8, 1), 900),
    'categories/moc_cau.jpg': ('TC031-01', (0.25, 0, 1, 1), 900),
    'categories/non_tom.jpg': ('TC033-02', (0.3, 0, 0.9176, 1), 900),
    'categories/dinh.jpg': ('TC047-01', (0, 0, 1, 1), 900),
    'categories/tuyen_chon.jpg': ('TC048-01', (0, 0, 1, 1), 900),
    # Trang chủ
    'banners/tro-ly.webp': ('TC038-01', (0, 0, 1, 1), 1200),
    'banners/pha-che.webp': ('TC025-02', (0, 0.1, 1, 1), 1200),
    'banners/qua-duoi-200.webp': ('TC016-01', (0, 0.13, 1, 0.797), 900),
    'banners/qua-200-500.webp': ('TC048-02', (0, 0, 1, 1), 900),
    'banners/qua-tren-500.webp': ('TC046-01', (0, 0, 1, 1), 900),
    # Đăng nhập, giới thiệu
    'banners/doi-che.webp': ('TC023-02', (0, 0, 1, 1), 1200),
    'banners/hai-che.webp': ('TC007-02', (0, 0, 1, 1), 1600),
    'banners/vung-che.webp': ('TC022-02', (0, 0, 1, 1), 900),
    'banners/chon-che.webp': ('TC024-02', (0, 0.1, 1, 0.85), 900),
    'banners/chen-che.webp': ('TC031-02', (0, 0.3, 1, 1), 900),
}


def main():
    for name, (source, (left, top, right, bottom), side) in OUTPUTS.items():
        img = Image.open(IMAGES / 'products' / f'{source}.webp').convert('RGB')
        w, h = img.size
        img = img.crop((round(left * w), round(top * h), round(right * w), round(bottom * h)))
        img.thumbnail((side, side), Image.LANCZOS)
        out = IMAGES / name
        out.parent.mkdir(exist_ok=True)
        if out.suffix == '.webp':
            img.save(out, 'WEBP', quality=82, method=6)
        else:
            img.save(out, 'JPEG', quality=84, optimize=True, progressive=True)
        print(name, img.size, f'{out.stat().st_size // 1024} KB')


if __name__ == '__main__':
    main()
