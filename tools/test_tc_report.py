"""Kiểm tra bảng test case theo FR: ghép group FR trong lớp test với kết quả JUnit."""
import csv
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

PROGRESS = """
| Mã | Mô tả | Trạng thái | Test |
| --- | --- | --- | --- |
| FR-06 | Đặt hàng | Xong | `PlaceOrderTest` |
| FR-17 (thống kê) | Thống kê | Xong | `ReportTest` |
| FR-21 | PDF | Xong | `InvoicePdfTest` |
"""

ORDER_TEST = """<?php
namespace Tests\\Feature\\Order;
use PHPUnit\\Framework\\Attributes\\Group;
#[Group('FR-06')]
#[Group('FR-17')]
class PlaceOrderTest extends TestCase
{
    public function test_places_cod_order(): void {}
    public function test_rejects_stale_total(): void {}
    private function helper(): void {}
}
"""

OTHER_TEST = """<?php
namespace Tests\\Feature;
class HealthTest extends TestCase
{
    public function test_health(): void {}
}
"""

JUNIT = """<?xml version="1.0"?>
<testsuites><testsuite name="all">
<testcase name="test_places_cod_order" class="Tests\\Feature\\Order\\PlaceOrderTest" time="0.120"/>
<testcase name="test_rejects_stale_total" class="Tests\\Feature\\Order\\PlaceOrderTest" time="0.050"><failure>x</failure></testcase>
<testcase name="test_health" class="Tests\\Feature\\HealthTest" time="0.010"><skipped/></testcase>
</testsuite></testsuites>
"""


def _run(tmp_path):
    (tmp_path / 'tests/Feature/Order').mkdir(parents=True)
    (tmp_path / 'tests/Feature/Order/PlaceOrderTest.php').write_text(ORDER_TEST, encoding='utf-8')
    (tmp_path / 'tests/Feature/HealthTest.php').write_text(OTHER_TEST, encoding='utf-8')
    (tmp_path / 'junit.xml').write_text(JUNIT, encoding='utf-8')
    (tmp_path / 'PROGRESS.md').write_text(PROGRESS, encoding='utf-8')
    out = tmp_path / 'tc.csv'
    subprocess.run([sys.executable, '-I', str(ROOT / 'tools/tc_report.py'), '--tests', str(tmp_path / 'tests'),
                    '--junit', str(tmp_path / 'junit.xml'), '--fr', str(tmp_path / 'PROGRESS.md'), '--out', str(out)], check=True)
    with out.open(encoding='utf-8-sig') as f:
        return list(csv.DictReader(f))


def test_groups_map_methods_to_fr(tmp_path):
    rows = [r for r in _run(tmp_path) if r['fr'] == 'FR-06']
    assert [r['ma_tc'] for r in rows] == ['TC-FR06-01', 'TC-FR06-02']
    assert [r['phuong_thuc'] for r in rows] == ['test_places_cod_order', 'test_rejects_stale_total']
    assert rows[0]['lop'] == 'Feature/Order/PlaceOrderTest'
    assert rows[0]['thoi_gian_ms'] == '120'
    # Một lớp mang hai FR thì xuất hiện ở cả hai.
    assert [r['ma_tc'] for r in _run_cached(tmp_path) if r['fr'] == 'FR-17'] == ['TC-FR17-01', 'TC-FR17-02']


def _run_cached(tmp_path):
    with (tmp_path / 'tc.csv').open(encoding='utf-8-sig') as f:
        return list(csv.DictReader(f))


def test_fr_without_tests_is_listed(tmp_path):
    rows = [r for r in _run(tmp_path) if r['fr'] == 'FR-21']
    assert len(rows) == 1
    assert rows[0]['ma_tc'] == ''
    assert rows[0]['ket_qua'] == 'chưa có test'


def test_result_from_junit(tmp_path):
    rows = {r['phuong_thuc']: r for r in _run(tmp_path)}
    assert rows['test_places_cod_order']['ket_qua'] == 'đạt'
    assert rows['test_rejects_stale_total']['ket_qua'] == 'lỗi'
    # Lớp không gắn FR được xếp vào nhóm phi chức năng, mã TC-NFR-xx.
    assert rows['test_health']['fr'] == 'NFR'
    assert rows['test_health']['ma_tc'] == 'TC-NFR-01'
    assert rows['test_health']['ket_qua'] == 'bỏ qua'


def test_committed_summary_matches_csv():
    """Dòng 'Tổng' và bảng theo FR trong tong-hop-kiem-thu.md phải khớp test-cases.csv."""
    import re
    rows = list(csv.DictReader((ROOT / 'bao-cao/so-lieu/test-cases.csv').open(encoding='utf-8-sig')))
    md = (ROOT / 'bao-cao/so-lieu/tong-hop-kiem-thu.md').read_text(encoding='utf-8')
    passed = sum(1 for r in rows if r['ket_qua'] == 'đạt')
    m = re.search(r'^Tổng: (\d+) TC, (\d+) đạt', md, re.M)
    assert m, 'thiếu dòng Tổng'
    assert (int(m.group(1)), int(m.group(2))) == (len(rows), passed)
    table = sum(int(a) for a in re.findall(r'^\| (?:FR-\d+|NFR) \| (\d+) \|', md, re.M))
    assert table == len(rows)
