"""Sinh bảng test case theo FR cho chương 4.

Ghép ba nguồn:
- nhóm FR gắn trên lớp test bằng #[Group('FR-xx')] (thư mục --tests),
- kết quả chạy thật trong file JUnit XML của PHPUnit (--junit),
- danh sách FR của dự án trong bảng tiến độ docs/PROGRESS.md (--fr).

Mỗi phương thức test của một lớp có N nhóm FR xuất hiện N lần. Lớp không gắn FR vào nhóm NFR.
FR có trong bảng tiến độ mà không có test nào vẫn có một dòng "chưa có test".
"""
import argparse
import csv
import re
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

FIELDS = ['ma_tc', 'fr', 'lop', 'phuong_thuc', 'ket_qua', 'thoi_gian_ms']
GROUP_RE = re.compile(r"#\[(?:\\?PHPUnit\\Framework\\Attributes\\)?Group\('(FR-\d{2})'\)\]")
CLASS_RE = re.compile(r'^\s*(?:final\s+)?class\s+(\w+)', re.M)
NS_RE = re.compile(r'^namespace\s+([\w\\]+);', re.M)
METHOD_RE = re.compile(r'public\s+function\s+(test\w*)\s*\(')
FR_ROW_RE = re.compile(r'^\|\s*(FR-\d{2})\b', re.M)


def read_frs(progress: Path) -> list[str]:
    seen: list[str] = []
    for fr in FR_ROW_RE.findall(progress.read_text(encoding='utf-8')):
        if fr not in seen:
            seen.append(fr)
    return sorted(seen)


def read_tests(root: Path) -> list[dict]:
    """Mỗi lớp test: tên đầy đủ, đường dẫn tương đối (không đuôi), các FR và các phương thức theo thứ tự trong file."""
    classes = []
    for path in sorted(root.rglob('*Test.php')):
        src = path.read_text(encoding='utf-8')
        cls = CLASS_RE.search(src)
        if not cls:
            continue
        ns = NS_RE.search(src)
        head = src[:cls.start()]
        classes.append({
            'fqcn': (ns.group(1) + '\\' if ns else '') + cls.group(1),
            'rel': path.relative_to(root).with_suffix('').as_posix(),
            'frs': sorted(set(GROUP_RE.findall(head))),
            'methods': METHOD_RE.findall(src),
        })
    return classes


def read_junit(path: Path) -> dict[tuple[str, str], tuple[str, int]]:
    results: dict[tuple[str, str], tuple[str, int]] = {}
    for tc in ET.parse(path).iter('testcase'):
        cls = tc.get('class') or tc.get('classname') or ''
        name = (tc.get('name') or '').split(' with data set')[0]
        if tc.find('failure') is not None or tc.find('error') is not None:
            status = 'lỗi'
        elif tc.find('skipped') is not None:
            status = 'bỏ qua'
        else:
            status = 'đạt'
        ms = round(float(tc.get('time') or 0) * 1000)
        prev = results.get((cls, name))
        # Test có nhiều bộ dữ liệu: lỗi ở một bộ là lỗi cả test; thời gian cộng dồn.
        if prev:
            status = 'lỗi' if 'lỗi' in (prev[0], status) else prev[0]
            ms += prev[1]
        results[(cls, name)] = (status, ms)
    return results


def build_rows(frs: list[str], classes: list[dict], junit: dict) -> list[dict]:
    buckets: dict[str, list[dict]] = {fr: [] for fr in frs}
    buckets['NFR'] = []
    for c in classes:
        for fr in (c['frs'] or ['NFR']):
            for m in c['methods']:
                status, ms = junit.get((c['fqcn'], m), ('chưa chạy', 0))
                buckets.setdefault(fr, []).append({'fr': fr, 'lop': c['rel'], 'phuong_thuc': m, 'ket_qua': status, 'thoi_gian_ms': str(ms)})
    rows = []
    for fr in sorted(k for k in buckets if k != 'NFR') + ['NFR']:
        items = buckets[fr]
        if not items:
            if fr != 'NFR':
                rows.append({'ma_tc': '', 'fr': fr, 'lop': '', 'phuong_thuc': '', 'ket_qua': 'chưa có test', 'thoi_gian_ms': ''})
            continue
        prefix = 'TC-NFR' if fr == 'NFR' else 'TC-FR' + fr[3:]
        for i, r in enumerate(items, 1):
            rows.append({'ma_tc': f'{prefix}-{i:02d}', **r})
    return rows


def main(argv: list[str]) -> int:
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument('--tests', type=Path, required=True)
    ap.add_argument('--junit', type=Path, required=True)
    ap.add_argument('--fr', type=Path, required=True)
    ap.add_argument('--out', type=Path, required=True)
    a = ap.parse_args(argv)
    rows = build_rows(read_frs(a.fr), read_tests(a.tests), read_junit(a.junit))
    a.out.parent.mkdir(parents=True, exist_ok=True)
    with a.out.open('w', encoding='utf-8-sig', newline='') as f:
        w = csv.DictWriter(f, fieldnames=FIELDS)
        w.writeheader()
        w.writerows(rows)
    missing = [r['fr'] for r in rows if r['ket_qua'] == 'chưa có test']
    failed = sum(r['ket_qua'] == 'lỗi' for r in rows)
    print(f'{len(rows)} dòng, {failed} lỗi, FR chưa có test: {", ".join(missing) or "không"}')
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
