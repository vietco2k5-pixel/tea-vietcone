"""Cắt phần đầu (màn hình đầu tiên) của ảnh chụp toàn trang để chèn vào báo cáo.

Chạy: python3 -I bao-cao/build/cat_anh.py  → bao-cao/hinh/man-hinh/cat/*.png
Ảnh máy tính giữ tối đa 1350 px chiều cao (gần một màn hình 1440×900 cộng phần cuộn đầu),
ảnh điện thoại giữ tối đa 2400 px. Ảnh thấp hơn giới hạn được chép nguyên.
"""
from pathlib import Path

from PIL import Image

SRC = Path(__file__).resolve().parent.parent / 'hinh' / 'man-hinh'
OUT = SRC / 'cat'
LIMIT = {'desktop': 1350, 'mobile': 2400}


def main():
    OUT.mkdir(exist_ok=True)
    for p in sorted(SRC.glob('*.png')):
        kind = 'mobile' if p.stem.endswith('-mobile') else 'desktop'
        with Image.open(p) as im:
            h = min(im.height, LIMIT[kind])
            im.crop((0, 0, im.width, h)).save(OUT / p.name, optimize=True)
    print(len(list(OUT.glob('*.png'))), 'ảnh →', OUT)


if __name__ == '__main__':
    main()
