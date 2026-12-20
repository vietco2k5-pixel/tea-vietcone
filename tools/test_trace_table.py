"""Kiểm tra công cụ bảng truy vết FR → UC → API → màn hình → TC."""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import trace_table  # noqa: E402

UC = 'uc,ten,tac_nhan,fr,trang_thai\nUC-01,Đăng ký,Khách,FR-01,x\nUC-04,Xem,Khách,FR-02 FR-03,x\n'
API = ('| Phương thức | Đường dẫn | Quyền | Xử lý | FR |\n| --- | --- | --- | --- | --- |\n'
       '| POST | `/api/v1/auth/register` | Công khai | `RegisterController` | FR-01 |\n'
       '| GET | `/api/v1/products/{slug}` | Công khai | `ProductController@show` | FR-02, FR-03 |\n')
SCREENS = ('| Ảnh | Màn hình | FR / UC liên quan | Thiết bị |\n| --- | --- | --- | --- |\n'
           '| 09-dang-ky | Đăng ký | FR-01, FR-30 | máy tính |\n| 02-danh-sach | Danh sách | FR-02 | máy tính |\n')
TC = ('ma_tc,fr,lop,phuong_thuc,ket_qua,thoi_gian_ms\nTC-FR01-01,FR-01,A,t1,đạt,1\nTC-FR01-02,FR-01,A,t2,đạt,1\n'
      'TC-FR02-01,FR-02,B,t3,đạt,1\nTC-NFR-01,NFR,C,t4,đạt,1\n')


def write(tmp, name, text):
    p = tmp / name
    p.write_text(text, encoding='utf-8')
    return p


def test_rows_join_all_sources_per_fr(tmp_path):
    rows = trace_table.build(write(tmp_path, 'uc.csv', UC), write(tmp_path, 'api.md', API),
                             write(tmp_path, 'README.md', SCREENS), write(tmp_path, 'tc.csv', TC))
    by = {r['fr']: r for r in rows}
    assert list(by) == ['FR-01', 'FR-02', 'FR-03', 'FR-30']  # FR chỉ có ở ảnh vẫn có dòng
    assert by['FR-01'] == {'fr': 'FR-01', 'uc': 'UC-01', 'endpoint': 'POST /api/v1/auth/register',
                           'man_hinh': '09-dang-ky', 'ma_tc': 'TC-FR01-01..TC-FR01-02 (2)'}
    assert by['FR-02']['uc'] == 'UC-04'
    assert by['FR-03']['ma_tc'] == 'chưa có test'
    assert by['FR-03']['man_hinh'] == ''


def test_check_reports_unknown_endpoint_and_missing_image(tmp_path):
    api = write(tmp_path, 'api.md', API)
    (tmp_path / 'hinh').mkdir()
    (tmp_path / 'hinh' / 'co.png').write_bytes(b'x')
    ch = write(tmp_path, 'ch3.md', 'Gọi `GET /api/v1/products/{slug}` và `/api/v1/auth/register`.\n'
               'Sai: `POST /api/v1/khong-co`.\n![a](hinh/co.png){#hinh:a}\n![b](hinh/thieu.png){#hinh:b}\n')
    errors = trace_table.check([ch], api)
    assert len(errors) == 2
    assert any('/api/v1/khong-co' in e for e in errors)
    assert any('thieu.png' in e for e in errors)


def test_check_accepts_parameter_names_that_differ(tmp_path):
    api = write(tmp_path, 'api.md', API)
    ch = write(tmp_path, 'ch3.md', 'Xem `/api/v1/products/{product}`.\n')
    assert trace_table.check([ch], api) == []


def test_check_accepts_group_prefixes_but_not_partial_segments(tmp_path):
    api = write(tmp_path, 'api.md', API)
    ch = write(tmp_path, 'ch3.md', 'Nhóm `/api/v1/auth`, `/api/v1/products/...`; sai `/api/v1/prod`.\n')
    errors = trace_table.check([ch], api)
    assert errors == ['ch3.md: endpoint /api/v1/prod không có trong route:list']


def test_routes_with_several_methods_are_counted(tmp_path):
    api = API + '| GET|POST | `/cron/payments/expire` | Hệ thống | `CronController` | FR-26 |\n'
    rows = trace_table.build(write(tmp_path, 'uc.csv', UC), write(tmp_path, 'api.md', api),
                             write(tmp_path, 'README.md', SCREENS), write(tmp_path, 'tc.csv', TC))
    assert {r['fr']: r for r in rows}['FR-26']['endpoint'] == 'GET|POST /cron/payments/expire'
