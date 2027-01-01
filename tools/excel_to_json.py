"""Chuyển kho_du_lieu_che_tan_cuong.xlsx thành JSON cho seeder (đã đổi sang thương hiệu "Chè Thái Nguyên").

LƯU Ý: từ 01/01/2027 database/data/catalog.json được sửa trực tiếp (48 sản phẩm, mỗi mã một sản phẩm, ảnh thật).
Chạy lại công cụ này sẽ ghi đè catalog.json bằng bản 29 sản phẩm cũ, nên chỉ xuất ra thư mục khác để đối chiếu.

Cách dùng: python3 tools/excel_to_json.py <file.xlsx> <thư_mục_ra>
- Gộp các SKU cùng thương hiệu gốc + tên gốc thành một sản phẩm, mỗi SKU là một biến thể (giữ mã TC001…TC040).
- Bỏ mọi tên thương hiệu cũ khỏi tên, mô tả và câu hỏi thử nghiệm AI.
- URL nguồn giá tham khảo chỉ giữ ở khóa `_reference_source` (phục vụ trích nguồn trong báo cáo, không hiển thị).
"""
import json
import re
import sys
from collections import OrderedDict
from pathlib import Path

import openpyxl

OLD_BRANDS = ['Chè Tân Cương Thái Nguyên', 'Trà Đại Gia', 'Hảo Đạt', 'Tiến Yên', 'Hải Trà', 'Đại Gia']
CATEGORY = {
    1: ('Chè xanh đặc sản', 'dac_san', 'Chè xanh Thái Nguyên sao suốt truyền thống, hương cốm, nước xanh vàng.'),
    2: ('Chè móc câu', 'moc_cau', 'Búp chè cuộn cong như lưỡi câu, vị đậm, hậu ngọt sâu.'),
    3: ('Chè nõn tôm', 'non_tom', 'Búp non một tôm một lá, nước trong, vị dịu và thơm.'),
    4: ('Chè đinh', 'dinh', 'Chỉ hái phần nõn nhỏ như chiếc đinh, dòng chè cao cấp nhất.'),
    5: ('Trà tuyển chọn', 'tuyen_chon', 'Những dòng trà tuyển chọn đặc biệt, phù hợp làm quà.'),
}
TASTE = {'dịu': 'diu', 'dịu nhẹ': 'diu_nhe', 'đậm vừa': 'dam_vua', 'đậm': 'dam', 'cần xác minh': 'chua_xac_dinh'}
PURPOSE = {'uống hàng ngày': 'uong_hang_ngay', 'quà biếu': 'qua_bieu'}
PACKAGING = {'gói': 'goi', 'hộp': 'hop'}
TASTE_TEXT = {
    'diu': 'vị dịu, ít chát', 'diu_nhe': 'vị dịu nhẹ, thanh', 'dam_vua': 'vị đậm vừa, cân bằng',
    'dam': 'vị đậm, chát mạnh và hậu ngọt rõ', 'chua_xac_dinh': 'hương vị đặc trưng vùng Thái Nguyên',
}
BREWING = {
    'moc_cau': 'Tráng ấm chén bằng nước sôi. Dùng 5–7 g chè cho ấm 150 ml, nước 85–90 °C. Tráng chè nhanh 5 giây rồi bỏ nước đầu. Hãm 30–45 giây cho nước đầu, các nước sau tăng thêm 10–15 giây. Pha được 3–4 nước.',
    'non_tom': 'Dùng 5 g chè cho ấm 150 ml, nước 80–85 °C để giữ hương cốm và vị dịu. Tráng chè nhanh, hãm 30 giây cho nước đầu, các nước sau tăng thêm 10 giây. Pha được 3–4 nước.',
    'dinh': 'Chè đinh là búp rất non nên dùng nước 75–80 °C. Dùng 4–5 g chè cho ấm 150 ml, hãm 40–60 giây. Không dùng nước sôi già để tránh làm chín búp và mất vị ngọt.',
    'dac_san': 'Dùng 6–8 g chè cho ấm 150–200 ml, nước 85–90 °C. Tráng chè nhanh, hãm 40 giây. Có thể pha 3–4 nước, mỗi nước sau tăng thêm 15 giây.',
    'tuyen_chon': 'Dùng 5 g chè cho ấm 150 ml, nước 80–85 °C. Tráng chè nhanh, hãm 40–50 giây. Nên dùng ấm sứ hoặc ấm tử sa để giữ nhiệt ổn định.',
}
# Tên sản phẩm mới theo thương hiệu riêng, khóa là SKU đầu tiên của nhóm.
NAME_BY_SKU = {
    'TC001': 'Chè móc câu đặc biệt', 'TC002': 'Chè móc câu cao cấp', 'TC004': 'Chè nõn tôm cao cấp',
    'TC005': 'Chè nõn tôm đặc biệt', 'TC007': 'Chè xanh đặc sản', 'TC008': 'Hộp quà chè đinh',
    'TC009': 'Hộp quà chè móc câu', 'TC010': 'Chè nõn tôm thượng hạng', 'TC011': 'Chè đinh đặc sản',
    'TC012': 'Chè nõn tôm hảo hạng', 'TC013': 'Hộp quà chè nõn tôm', 'TC014': 'Chè móc câu búp nhỏ',
    'TC015': 'Hộp quà chè xanh Thái Nguyên', 'TC016': 'Chè nõn tôm Hồng Thái', 'TC017': 'Chè xanh sao suốt',
    'TC018': 'Chè nõn tôm truyền thống', 'TC020': 'Hộp quà chè đinh thượng hạng',
    'TC021': 'Trà tuyển chọn hộp sơn mài', 'TC022': 'Trà tuyển chọn hộp gỗ cao cấp', 'TC023': 'Chè xanh Thái Nguyên',
    'TC024': 'Chè đinh Thái Nguyên', 'TC025': 'Chè móc câu Thái Nguyên', 'TC027': 'Chè nõn tôm Thái Nguyên',
    'TC028': 'Trà tuyển chọn hảo hạng', 'TC029': 'Chè móc câu gia đình', 'TC032': 'Chè nõn tôm gia đình',
    'TC035': 'Chè đinh nõn', 'TC039': 'Chè nõn tôm búp đều', 'TC040': 'Chè đinh cao cấp',
}
STORAGE = 'Bảo quản nơi khô ráo, thoáng mát, tránh ánh nắng trực tiếp và mùi lạ. Sau khi mở, gấp kín miệng túi hoặc cho vào hộp kín; nên dùng hết trong 1–2 tháng để giữ hương. Có thể để ngăn mát tủ lạnh nếu dùng lâu, lấy ra để về nhiệt độ phòng trước khi mở.'


def strip_brand(text: str) -> str:
    for b in OLD_BRANDS:
        text = text.replace(b, 'Thái Nguyên' if text.strip().endswith(b) and 'Trà xanh' in text else '')
    return re.sub(r'\s+', ' ', re.sub(r'\s+–\s*$', '', text)).strip(' –')


def base_name(full: str) -> str:
    return full.split(' – ')[0].strip()


def nice_name(base: str, tea_type: str) -> str:
    name = strip_brand(base)
    if name.lower().startswith(('tôm nõn', 'móc câu', 'đinh', 'chè đặc sản')) and not name.lower().startswith(('chè', 'trà')):
        name = 'Chè ' + name[0].lower() + name[1:]
    return name[0].upper() + name[1:]


def rows(ws):
    it = ws.iter_rows(values_only=True)
    header = next(it)
    return [dict(zip(header, r)) for r in it if any(v is not None for v in r)]


def main(xlsx: str, out: str) -> None:
    wb = openpyxl.load_workbook(xlsx, read_only=True)
    out_dir = Path(out)
    out_dir.mkdir(parents=True, exist_ok=True)
    products_rows = rows(wb['products'])
    sources = {r['brand']: r['url'] for r in rows(wb['sources'])}

    groups: 'OrderedDict[tuple, list]' = OrderedDict()
    for r in products_rows:
        groups.setdefault((r['brand'], base_name(r['name'])), []).append(r)

    products, used = [], {}
    for (brand, base), items in groups.items():
        first = items[0]
        cat_name, tea_type, _ = CATEGORY[first['category_id']]
        first_sku = min(r['sku'] for r in items)
        name = NAME_BY_SKU.get(first_sku) or nice_name(base, tea_type)
        if name in used:
            used[name] += 1
            name = f'{name} tuyển chọn' if used[name] == 2 else f'{name} loại {used[name]}'
        else:
            used[name] = 1
        taste = TASTE.get((first['taste'] or '').strip(), 'chua_xac_dinh')
        purposes = sorted({PURPOSE[(r['purpose'] or '').strip()] for r in items if r['purpose']})
        weights = ', '.join(f"{r['weight_g']}g" for r in items)
        packs = sorted({r['packaging'] for r in items})
        short = f'{cat_name} vùng Thái Nguyên, {TASTE_TEXT[taste]}.'
        desc = (f'{name} thuộc dòng {cat_name.lower()} của Chè Thái Nguyên, được chọn từ các vùng chè Thái Nguyên, '
                f'Thái Nguyên. {CATEGORY[first["category_id"]][2]} Sản phẩm có {TASTE_TEXT[taste]}, '
                f'phù hợp {"làm quà biếu" if "qua_bieu" in purposes else "uống hằng ngày"}. '
                f'Quy cách: {" và ".join(packs)}, khối lượng {weights}.')
        products.append({
            'name': name,
            'category': cat_name,
            'tea_type': tea_type,
            'taste': taste,
            'astringency': first['astringency_1_5'],
            'purposes': purposes,
            'short_description': short,
            'description': desc,
            'brewing_guide': BREWING[tea_type],
            'storage_guide': STORAGE,
            'is_featured': any(r['packaging'] == 'hộp' for r in items) and first['category_id'] in (4, 5),
            'variants': [{
                'sku': r['sku'], 'weight_g': int(r['weight_g']), 'packaging': PACKAGING[r['packaging']],
                'price': int(r['price_vnd']), 'stock': int(r['stock'] or 0),
                'images': [f"{r['sku']}-01.jpg", f"{r['sku']}-02.jpg"],
            } for r in sorted(items, key=lambda r: (r['packaging'], r['weight_g']))],
            '_reference_source': {'brand': brand, 'url': first['source_url'] or sources.get(brand)},
        })

    categories = [{'name': v[0], 'tea_type': v[1], 'description': v[2], 'sort_order': k} for k, v in CATEGORY.items()]
    (out_dir / 'catalog.json').write_text(json.dumps({'categories': categories, 'products': products}, ensure_ascii=False, indent=1), encoding='utf-8')

    customers = [{
        'code': f"KH{int(c['id']):03d}", 'name': c['name'], 'email': c['email'],
        'preferred_taste': TASTE.get((c['preferred_taste'] or '').strip()), 'budget': c['budget_vnd'],
    } for c in rows(wb['customers'])]
    (out_dir / 'customers.json').write_text(json.dumps(customers, ensure_ascii=False, indent=1), encoding='utf-8')

    sku_by_id = {r['id']: r['sku'] for r in products_rows}
    items_by_order: dict = {}
    for it in rows(wb['order_items']):
        items_by_order.setdefault(it['order_id'], []).append({'sku': sku_by_id[it['product_id']], 'quantity': int(it['quantity'])})
    payments = {p['order_id']: p for p in rows(wb['payments'])}
    orders = []
    for o in rows(wb['orders']):
        p = payments.get(o['id'])
        orders.append({
            'code': f"DH{int(o['id']):03d}", 'customer': f"KH{int(o['customer_id']):03d}", 'date': str(o['created_date']),
            'method': {'MOMO_SANDBOX': 'momo', 'VIETQR': 'vietqr', 'COD': 'cod'}[o['method']],
            'status': o['status'], 'items': items_by_order.get(o['id'], []),
            'payment_status': p['status'] if p else None,
        })
    (out_dir / 'orders.json').write_text(json.dumps(orders, ensure_ascii=False, indent=1), encoding='utf-8')

    cat_slug = {k: v[1] for k, v in CATEGORY.items()}
    tests = [{
        'code': f"AI{int(t['id']):02d}", 'prompt': strip_brand(t['prompt']), 'max_budget': t['max_budget_vnd'],
        'tea_type': cat_slug.get(t['category_id']), 'expected_skus': [s.strip() for s in (t['example_expected_skus'] or '').split(',') if s.strip()],
        'expected_behavior': t['expected_behavior'],
    } for t in rows(wb['ai_tests'])]
    (out_dir / 'ai_tests.json').write_text(json.dumps(tests, ensure_ascii=False, indent=1), encoding='utf-8')
    print(f'{len(products)} sản phẩm, {sum(len(p["variants"]) for p in products)} biến thể, {len(customers)} khách, {len(orders)} đơn, {len(tests)} tình huống AI')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
