"""Bảng truy vết cho chương 3: FR → UC → endpoint → màn hình → mã test case.

Ghép bốn nguồn đã sinh từ code:
- bao-cao/so-lieu/uc.csv        (UC và FR mà UC thực hiện)
- bao-cao/so-lieu/api.md        (sinh từ route:list bằng tools/api_table.py)
- bao-cao/hinh/man-hinh/README.md (ảnh màn hình và FR)
- bao-cao/so-lieu/test-cases.csv (sinh bằng tools/tc_report.py)

Dùng:
  python3 tools/trace_table.py            # ghi bao-cao/so-lieu/truy-vet.csv
  python3 tools/trace_table.py --check bao-cao/noi-dung/*.md
      kiểm tra mọi endpoint /api/v1 nhắc trong chương có trong route:list và mọi ảnh dẫn tới tồn tại.
"""
import argparse
import csv
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SL = ROOT / 'bao-cao' / 'so-lieu'
FIELDS = ['fr', 'uc', 'endpoint', 'man_hinh', 'ma_tc']
FR_RE = re.compile(r'FR-\d{2}')
API_ROW = re.compile(r'^\|\s*([A-Z|]+)\s*\|\s*`([^`]+)`\s*\|[^|]*\|[^|]*\|\s*([^|]*)\|', re.M)
SCREEN_ROW = re.compile(r'^\|\s*([\w-]+)\s*\|[^|]*\|\s*([^|]*)\|', re.M)
ENDPOINT_IN_TEXT = re.compile(r'`(?:(?:GET|POST|PUT|PATCH|DELETE)\s+)?(/api/v1/[^`\s]*)`')
IMAGE_IN_TEXT = re.compile(r'^!\[[^\]]*\]\(([^)]+)\)', re.M)


def _fr_key(fr: str) -> int:
    return int(fr[3:])


def read_api(api_md: Path) -> list[tuple[str, str, list[str]]]:
    return [(m, uri, FR_RE.findall(frs)) for m, uri, frs in API_ROW.findall(api_md.read_text(encoding='utf-8'))]


def build(uc_csv: Path, api_md: Path, screens_md: Path, tc_csv: Path) -> list[dict]:
    ucs: dict[str, list[str]] = {}
    with uc_csv.open(encoding='utf-8-sig') as f:
        for row in csv.DictReader(f):
            for fr in FR_RE.findall(row['fr']):
                ucs.setdefault(fr, []).append(row['uc'])
    endpoints: dict[str, list[str]] = {}
    for method, uri, frs in read_api(api_md):
        for fr in frs:
            endpoints.setdefault(fr, []).append(f'{method} {uri}')
    screens: dict[str, list[str]] = {}
    for name, frs in SCREEN_ROW.findall(screens_md.read_text(encoding='utf-8')):
        for fr in FR_RE.findall(frs):
            screens.setdefault(fr, []).append(name)
    tcs: dict[str, list[str]] = {}
    with tc_csv.open(encoding='utf-8-sig') as f:
        for row in csv.DictReader(f):
            if FR_RE.fullmatch(row['fr']) and row['ket_qua'] != 'chưa có test':
                tcs.setdefault(row['fr'], []).append(row['ma_tc'])
    frs = sorted(set(ucs) | set(endpoints) | set(screens) | set(tcs), key=_fr_key)
    rows = []
    for fr in frs:
        t = tcs.get(fr, [])
        rows.append({
            'fr': fr,
            'uc': ', '.join(ucs.get(fr, [])),
            'endpoint': '; '.join(endpoints.get(fr, [])),
            'man_hinh': ', '.join(screens.get(fr, [])),
            'ma_tc': f'{t[0]}..{t[-1]} ({len(t)})' if t else 'chưa có test',
        })
    return rows


def _pattern(uri: str) -> str:
    return re.sub(r'\{[^}]+\}', '{}', uri.rstrip('/'))


def _known(uri: str, known: set[str]) -> bool:
    """Khớp đúng một route, hoặc là tiền tố nhóm (theo ranh giới đoạn, có thể kết thúc bằng /...)."""
    p = _pattern(uri.removesuffix('/...').removesuffix('...'))
    return p in known or any(k.startswith(p + '/') for k in known)


def check(chapters: list[Path], api_md: Path) -> list[str]:
    known = {_pattern(uri) for _, uri, _ in read_api(api_md)}
    errors = []
    for ch in chapters:
        text = ch.read_text(encoding='utf-8')
        for uri in ENDPOINT_IN_TEXT.findall(text):
            if not _known(uri, known):
                errors.append(f'{ch.name}: endpoint {uri} không có trong route:list')
        for img in IMAGE_IN_TEXT.findall(text):
            if not (ch.parent / img).exists():
                errors.append(f'{ch.name}: ảnh {img} không tồn tại')
    return errors


def main(argv=None) -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument('--check', nargs='*', type=Path)
    ap.add_argument('--out', type=Path, default=SL / 'truy-vet.csv')
    a = ap.parse_args(argv)
    if a.check is not None:
        errors = check(a.check, SL / 'api.md')
        for e in errors:
            print(e)
        print(f'{len(errors)} lỗi')
        return 1 if errors else 0
    rows = build(SL / 'uc.csv', SL / 'api.md', ROOT / 'bao-cao' / 'hinh' / 'man-hinh' / 'README.md', SL / 'test-cases.csv')
    with a.out.open('w', encoding='utf-8-sig', newline='') as f:
        w = csv.DictWriter(f, FIELDS)
        w.writeheader()
        w.writerows(rows)
    print(f'{len(rows)} FR → {a.out}')
    return 0


if __name__ == '__main__':
    sys.exit(main())
