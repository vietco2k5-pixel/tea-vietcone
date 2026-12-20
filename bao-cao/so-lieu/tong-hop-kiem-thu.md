# Tổng hợp kiểm thử

Số liệu dưới đây sinh từ lượt chạy ngày 20/12/2026 (giờ Việt Nam) trên nhánh `dot-4-kiem-thu`. Sẽ chạy lại và cập nhật ở cuối đợt 4.

## Theo bộ kiểm thử

| Bộ | Lệnh | Môi trường | Kết quả |
| --- | --- | --- | --- |
| PHPUnit (Feature + Unit) | `php artisan test --log-junit build/junit.xml` | PHP 8.4, SQLite trong bộ nhớ | 341/341 đạt, 2.324 phép kiểm |
| PHPUnit trên MySQL | job `php-mysql` của GitHub Actions | MySQL 8 trong CI | Đạt ở commit `4bb20d3` (main sau đợt 3): [lượt chạy](https://github.com/vietco2k5-pixel/tea-vietcone/actions/runs/50556520224/job/155997055205); cập nhật cho commit cuối đợt 4 |
| Vitest (store, component Vue) | `npx vitest run` | Node, jsdom | 34/34 đạt (13 file) |
| pytest (công cụ Python) | `python3 -m pytest -q tools` | Python 3 | 8/8 đạt |
| Playwright (đầu cuối) | `npx playwright test` | Chromium, máy chủ cục bộ | chạy lại ở cuối đợt 4 |

## Test case theo FR

Bảng chi tiết: `test-cases.csv` (sinh bằng `python3 tools/tc_report.py --tests tests --junit build/junit.xml --fr docs/PROGRESS.md --out bao-cao/so-lieu/test-cases.csv`). Một test thuộc nhiều FR được tính ở mỗi FR, nên tổng số dòng (422) lớn hơn số test (341). NFR gồm kiểm tra bảo mật, sức khỏe hệ thống, seeder và các test không gắn một FR cụ thể.

| FR | Số TC | Đạt |
| --- | --- | --- |
| FR-01 | 26 | 26 |
| FR-02 | 13 | 13 |
| FR-03 | 11 | 11 |
| FR-04 | 11 | 11 |
| FR-06 | 29 | 29 |
| FR-08 | 19 | 19 |
| FR-09 | 33 | 33 |
| FR-10 | 9 | 9 |
| FR-11 | 44 | 44 |
| FR-12 | 4 | 4 |
| FR-13 | 11 | 11 |
| FR-14 | 17 | 17 |
| FR-15 | 29 | 29 |
| FR-16 | 19 | 19 |
| FR-17 | 8 | 8 |
| FR-18 | 15 | 15 |
| FR-21 | 6 | 6 |
| FR-23 | 5 | 5 |
| FR-25 | 9 | 9 |
| FR-26 | 9 | 9 |
| FR-29 | 12 | 12 |
| FR-30 | 7 | 7 |
| FR-31 | 7 | 7 |
| FR-32 | 10 | 10 |
| FR-33 | 8 | 8 |
| FR-34 | 19 | 19 |
| NFR | 32 | 32 |

Tổng: 422 TC, 422 đạt. Không có FR nào trong bảng tiến độ thiếu test.
