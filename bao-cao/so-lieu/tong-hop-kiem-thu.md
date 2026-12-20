# Tổng hợp kiểm thử

Số liệu dưới đây sinh từ lượt chạy ngày 20/12/2026 (giờ Việt Nam) trên nhánh `dot-4-kiem-thu`. Cập nhật lần cuối ở cuối đợt 4.

## Theo bộ kiểm thử

| Bộ | Lệnh | Môi trường | Kết quả |
| --- | --- | --- | --- |
| PHPUnit (Feature + Unit) | `php artisan test --log-junit build/junit.xml` | PHP 8.4, SQLite trong bộ nhớ | 344/344 đạt, 2.401 phép kiểm |
| PHPUnit trên MySQL | job `php-mysql` của GitHub Actions | MySQL 8 trong CI | Đạt ở commit `4bb20d3` (main sau đợt 3): [lượt chạy](https://github.com/vietco2k5-pixel/tea-vietcone/actions/runs/50556520224/job/155997055205); commit cuối đợt 4: chưa chạy (CI chạy khi mở PR vào `main`) |
| Vitest (store, component Vue) | `npx vitest run` | Node, jsdom | 34/34 đạt (13 file) |
| pytest (công cụ Python, dựng báo cáo, sơ đồ) | `python3 -m pytest -q tools bao-cao/build bao-cao/so-do` | Python 3 | 27/27 đạt |
| Playwright (đầu cuối) | `npx playwright test --workers=1` | Chromium (máy tính, điện thoại), FrankenPHP cục bộ, SQLite vừa seed | 19 đạt, 3 bỏ qua có chủ đích (luồng chỉ chạy trên máy tính), 09:05 20/12/2026 |

## Test case theo FR

Bảng chi tiết: `test-cases.csv` (sinh bằng `python3 tools/tc_report.py --tests tests --junit build/junit.xml --fr docs/PROGRESS.md --out bao-cao/so-lieu/test-cases.csv`). Một test thuộc nhiều FR được tính ở mỗi FR, nên tổng số dòng (431) lớn hơn số test (344). NFR gồm kiểm tra bảo mật, sức khỏe hệ thống, seeder và các test không gắn một FR cụ thể.

| FR | Số TC | Đạt |
| --- | --- | --- |
| FR-01 | 26 | 26 |
| FR-02 | 13 | 13 |
| FR-03 | 11 | 11 |
| FR-04 | 11 | 11 |
| FR-06 | 29 | 29 |
| FR-08 | 22 | 22 |
| FR-09 | 33 | 33 |
| FR-10 | 9 | 9 |
| FR-11 | 44 | 44 |
| FR-12 | 4 | 4 |
| FR-13 | 11 | 11 |
| FR-14 | 17 | 17 |
| FR-15 | 29 | 29 |
| FR-16 | 19 | 19 |
| FR-17 | 8 | 8 |
| FR-18 | 18 | 18 |
| FR-21 | 6 | 6 |
| FR-23 | 5 | 5 |
| FR-25 | 9 | 9 |
| FR-26 | 12 | 12 |
| FR-29 | 12 | 12 |
| FR-30 | 7 | 7 |
| FR-31 | 7 | 7 |
| FR-32 | 10 | 10 |
| FR-33 | 8 | 8 |
| FR-34 | 19 | 19 |
| NFR | 32 | 32 |

Tổng: 431 TC, 431 đạt. Không có FR nào trong bảng tiến độ thiếu test.

## Lượt chạy trên TiDB Cloud

Chưa chạy. Lý do: TiDB dùng giao thức MySQL, không đi qua proxy HTTP của môi trường chạy kiểm thử. Người dùng chạy trên máy có kết nối TiDB (đặt `DB_*` trỏ tới cluster thử nghiệm, không dùng CSDL đang phục vụ):

```
php artisan migrate:fresh --seed --force
php artisan test --group=FR-06,FR-14
```
