"""Sinh bảng danh sách API cho chương 3 từ `php artisan route:list --json`.

Dùng: php artisan route:list --json > build/routes.json && python3 tools/api_table.py build/routes.json bao-cao/so-lieu/api.md
Chỉ lấy route của API (/api/v1) và các điểm nhận từ bên ngoài (IPN MoMo, webhook Viettel Post, cron).
"""
import json
import sys
from pathlib import Path

PREFIXES = ('api/v1', 'payments/', 'webhooks/', 'cron/')

# Controller → FR chính (mã theo docs/PROGRESS.md). Controller chưa có trong bảng ghi "NFR".
FR = {
    'RegisterController': 'FR-01', 'LoginController': 'FR-01', 'SessionController': 'FR-01', 'PasswordResetController': 'FR-01',
    'ProfileController': 'FR-01', 'AddressController': 'FR-01', 'EmailVerificationController': 'FR-30, FR-31',
    'ProductController': 'FR-02, FR-03, FR-04', 'CategoryController': 'FR-03', 'ProvinceController': 'FR-06',
    'CartController': 'FR-06', 'CheckoutController': 'FR-06', 'ShippingQuoteController': 'FR-06',
    'OrderController': 'FR-06, FR-09, FR-21', 'PaymentController': 'FR-08, FR-23', 'MomoController': 'FR-08',
    'CancellationController': 'FR-10', 'ReturnRequestController': 'FR-34', 'CronController': 'FR-26',
    'AdvisorController': 'FR-11, FR-32', 'TeaGuideController': 'FR-12',
    'CategoryAdminController': 'FR-13', 'ProductAdminController': 'FR-13', 'VariantAdminController': 'FR-13',
    'ProductImageAdminController': 'FR-13', 'InventoryAdminController': 'FR-14', 'CustomerAdminController': 'FR-15',
    'OrderAdminController': 'FR-15, FR-16, FR-34', 'CancellationAdminController': 'FR-16', 'DashboardController': 'FR-17',
    'ReportController': 'FR-17', 'AdvisorAdminController': 'FR-17, FR-32', 'ReconciliationAdminController': 'FR-18, FR-33',
    'RefundAdminController': 'FR-29', 'ReturnAdminController': 'FR-34', 'ShippingAdminController': 'FR-25',
    'TeaKnowledgeAdminController': 'FR-12', 'ViettelPostWebhookController': 'FR-15', 'AuditLogController': 'FR-29',
    'ContactController': 'NFR', 'ContactMessageAdminController': 'NFR',
}


def access(middleware: list[str]) -> str:
    if any(m.endswith('EnsureAdmin') for m in middleware):
        return 'Quản trị viên'
    if any('Authenticate' in m for m in middleware):
        return 'Khách đã đăng nhập'
    return 'Công khai'


def rows(routes: list[dict]) -> list[dict]:
    out = []
    for r in routes:
        uri = r['uri']
        if not uri.startswith(PREFIXES):
            continue
        action = r['action'].split('\\')[-1]
        controller, _, method = action.partition('@')
        verbs = [v for v in r['method'].split('|') if v != 'HEAD']
        out.append({'method': '|'.join(verbs), 'uri': '/' + uri, 'access': access(r.get('middleware') or []),
                    'action': f'{controller}@{method}' if method else controller, 'fr': FR.get(controller, 'NFR')})
    return sorted(out, key=lambda x: (x['uri'], x['method']))


def markdown(items: list[dict]) -> str:
    lines = ['# Danh sách API', '', f'Sinh từ `php artisan route:list --json`. Tổng cộng {len(items)} endpoint.', '',
             '| Phương thức | Đường dẫn | Quyền | Xử lý | FR |', '| --- | --- | --- | --- | --- |']
    lines += [f"| {i['method']} | `{i['uri']}` | {i['access']} | `{i['action']}` | {i['fr']} |" for i in items]
    return '\n'.join(lines) + '\n'


def main(argv: list[str]) -> int:
    src, dst = Path(argv[0]), Path(argv[1])
    items = rows(json.loads(src.read_text(encoding='utf-8')))
    dst.parent.mkdir(parents=True, exist_ok=True)
    dst.write_text(markdown(items), encoding='utf-8')
    print(f'{len(items)} endpoint → {dst}')
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv[1:]))
