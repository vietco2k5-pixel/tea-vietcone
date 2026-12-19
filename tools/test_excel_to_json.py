"""Kiểm tra chuyển đổi Excel → JSON: đủ SKU, đã đổi thương hiệu, gộp biến thể hợp lý."""
import json
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
XLSX = Path('/mnt/project-files/DO_AN_TOT_NGHIEP/kho_du_lieu_che_tan_cuong.xlsx')
OLD_BRANDS = ['Hảo Đạt', 'Tiến Yên', 'Trà Đại Gia', 'Đại Gia', 'Hải Trà', 'Chè Tân Cương Thái Nguyên']


def _run(tmp_path):
    subprocess.run([sys.executable, '-I', str(ROOT / 'tools/excel_to_json.py'), str(XLSX), str(tmp_path)], check=True)
    return {name: json.loads((tmp_path / f'{name}.json').read_text(encoding='utf-8'))
            for name in ['catalog', 'customers', 'ai_tests', 'orders']}


def _strip_reference(obj):
    if isinstance(obj, dict):
        return {k: _strip_reference(v) for k, v in obj.items() if k != '_reference_source'}
    if isinstance(obj, list):
        return [_strip_reference(v) for v in obj]
    return obj


def test_no_old_brand_names_in_output(tmp_path):
    data = _run(tmp_path)
    text = json.dumps(_strip_reference(data), ensure_ascii=False)
    for brand in OLD_BRANDS:
        assert brand not in text, brand


def test_all_40_skus_present_once(tmp_path):
    catalog = _run(tmp_path)['catalog']
    skus = [v['sku'] for p in catalog['products'] for v in p['variants']]
    assert sorted(skus) == [f'TC{i:03d}' for i in range(1, 41)]


def test_products_grouped_into_reasonable_count(tmp_path):
    catalog = _run(tmp_path)['catalog']
    assert 25 <= len(catalog['products']) <= 40
    names = [p['name'] for p in catalog['products']]
    assert len(names) == len(set(names)), 'tên sản phẩm phải duy nhất'
    assert not any(n[-1].isdigit() for n in names), 'tên không kết thúc bằng số thứ tự'


def test_enum_values_are_normalised(tmp_path):
    catalog = _run(tmp_path)['catalog']
    for p in catalog['products']:
        assert p['tea_type'] in {'moc_cau', 'non_tom', 'dinh', 'dac_san', 'tuyen_chon'}
        assert p['taste'] in {'diu', 'diu_nhe', 'dam_vua', 'dam', 'chua_xac_dinh'}
        assert set(p['purposes']) <= {'uong_hang_ngay', 'qua_bieu'}
        for v in p['variants']:
            assert v['packaging'] in {'goi', 'hop'}
            assert isinstance(v['price'], int) and v['price'] > 0


def test_customers_orders_and_ai_tests_counts(tmp_path):
    data = _run(tmp_path)
    assert len(data['customers']) == 80
    assert len(data['orders']) == 100
    assert all(item['sku'].startswith('TC') for o in data['orders'] for item in o['items'])
    assert len(data['ai_tests']) == 40
