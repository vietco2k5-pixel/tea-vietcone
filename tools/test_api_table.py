"""Kiểm tra bảng API sinh từ route:list."""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import api_table  # noqa: E402

ROUTES = [
    {'method': 'GET|HEAD', 'uri': 'api/v1/products', 'action': 'App\\Http\\Api\\V1\\Catalog\\ProductController@index', 'middleware': ['api']},
    {'method': 'POST', 'uri': 'api/v1/orders', 'action': 'App\\Http\\Api\\V1\\Order\\OrderController@store',
     'middleware': ['api', 'Illuminate\\Auth\\Middleware\\Authenticate:sanctum']},
    {'method': 'GET|HEAD', 'uri': 'api/v1/admin/reports', 'action': 'App\\Http\\Api\\V1\\Admin\\ReportController@show',
     'middleware': ['api', 'Illuminate\\Auth\\Middleware\\Authenticate:sanctum', 'App\\Http\\Middleware\\EnsureAdmin']},
    {'method': 'POST', 'uri': 'webhooks/viettelpost', 'action': 'App\\Http\\Api\\V1\\Delivery\\ViettelPostWebhookController', 'middleware': ['web']},
    {'method': 'GET|HEAD', 'uri': 'up', 'action': 'Closure', 'middleware': []},
    {'method': 'GET|HEAD', 'uri': 'api/v1/new-thing', 'action': 'App\\X\\NewController@index', 'middleware': ['api']},
]


def test_rows_map_access_controller_and_fr():
    r = {x['uri']: x for x in api_table.rows(ROUTES)}
    assert '/up' not in r
    assert r['/api/v1/products'] == {'method': 'GET', 'uri': '/api/v1/products', 'access': 'Công khai', 'action': 'ProductController@index', 'fr': 'FR-02, FR-03, FR-04'}
    assert r['/api/v1/orders']['access'] == 'Khách đã đăng nhập'
    assert r['/api/v1/admin/reports']['access'] == 'Quản trị viên'
    assert r['/webhooks/viettelpost']['action'] == 'ViettelPostWebhookController'
    assert r['/api/v1/new-thing']['fr'] == 'NFR'


def test_markdown_has_count_and_rows():
    md = api_table.markdown(api_table.rows(ROUTES))
    assert 'Tổng cộng 5 endpoint' in md
    assert '| POST | `/api/v1/orders` | Khách đã đăng nhập | `OrderController@store` | FR-06, FR-09, FR-21 |' in md
