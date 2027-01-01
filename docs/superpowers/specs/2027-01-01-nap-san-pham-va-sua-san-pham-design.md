# Nạp sản phẩm, ảnh mới và nút sửa sản phẩm

Ngày 01/01/2027. Trạng thái: đã duyệt 01/01/2027.

## Mục đích

Web thật đang có 0 sản phẩm hiển thị. Cần nạp lại đủ sản phẩm với ảnh trong `anhSP` (24 ảnh) và `anhSP2` (80 ảnh), đủ thông tin, và quản trị viên sửa được dễ dàng.

## Mục tiêu

- Mỗi mã sản phẩm có đúng ảnh của nó: TC001–TC040 (2 ảnh mỗi mã), TC041–TC048 (1 đến 6 ảnh).
- Đủ thông tin: danh mục, loại chè, vị, độ chát, mục đích, mô tả ngắn, mô tả chi tiết, cách pha, bảo quản, mã, khối lượng, đóng gói, giá, tồn kho.
- Danh sách sản phẩm ở quản trị hiện mã và có nút Sửa ở từng dòng.

## Không làm

- Không nạp lại khách mẫu, đơn mẫu.
- Không ghi công dụng chữa bệnh có in trên hộp (chống ung thư, chống phóng xạ).
- Không tự bịa vùng trồng, chứng nhận, ngày sản xuất. Trường nào không có nguồn thì để trống.
- Không ghi đè sản phẩm mà quản trị viên đã sửa.

## Các cách làm

| | Cách gộp | Được | Mất |
|---|---|---|---|
| 1 (đề xuất) | 37 sản phẩm: cùng loại chè, khác khối lượng thì chung một trang. Mỗi khối lượng vẫn là một mã riêng, chọn khối lượng thì ảnh chuyển sang ảnh của mã đó | Khách so giá 100 g, 500 g, 1 kg ngay một chỗ; danh sách không lặp tên | Thêm phần gắn ảnh theo mã |
| 2 | 48 sản phẩm: mỗi mã một trang | Khớp từng mã một, đơn giản nhất | Danh sách có nhiều sản phẩm gần trùng tên, chỉ khác khối lượng; tên phải kèm khối lượng |

Người dùng chọn: cách 2, tách thành 48 sản phẩm. Tên kèm khối lượng chỉ ở các loại có nhiều mã (ví dụ "Chè móc câu đặc biệt 100g").

## 8 mã mới từ `anhSP`

Giá tham khảo bảng giá ngày 15/09/2026 của HTX Tâm Trà Việt và khoảng giá thị trường trên trang Trà Xanh Phú Quý. Không tìm được giá công khai của Hà Thái, nên ba mã Hà Thái tính theo giá mỗi kg của cùng hạng chè.

| Mã | Tên | Danh mục | Khối lượng | Giá | Ảnh |
|---|---|---|---|---|---|
| TC041 | Chè búp bình dân | Chè xanh đặc sản | 200 g (ước lượng) | 40.000 | 2 |
| TC042 | Chè búp loại 1 túi nhỏ | Chè xanh đặc sản | 200 g (ước lượng) | 75.000 | 4 |
| TC043 | Chè búp thượng hạng | Chè xanh đặc sản | 500 g (trên bao bì) | 170.000 | 3 |
| TC044 | Chè búp thượng hạng loại 2 | Chè xanh đặc sản | 500 g (trên bao bì) | 140.000 | 2 |
| TC045 | Chè đinh thượng hạng | Chè đinh | 200 g (ước lượng) | 550.000 | 1 |
| TC046 | Đinh trà Đông Chí | Chè đinh | 450 g (trên nhãn) | 1.350.000 | 3 |
| TC047 | Đinh trà Tiến Xuân | Chè đinh | 200 g (trên nhãn) | 600.000 | 6 |
| TC048 | Trà Tiến Xuân | Trà tuyển chọn | 500 g (trên nhãn) | 450.000 | 3 |

- TC047 gồm cả hộp xanh và hộp vàng: nhãn hai hộp ghi cùng khối lượng và cùng mã vạch.
- Tồn kho ban đầu 50 mỗi mã, là số tạm.
- TC046–TC048: thành phần, cách pha, bảo quản, hạn dùng, cơ sở sản xuất, lưu ý chép từ nhãn hộp vào phần truy xuất nguồn gốc.

## TC001–TC040

Giữ tên, giá, tồn kho, mô tả đã có trong `database/data/catalog.json`. Hai tên đổi vì ảnh thật không phải hộp sơn mài hay hộp gỗ: TC021 thành "Đỉnh Thái Trà hộp quà", TC022 thành "Đỉnh Vương Trà hộp quà" (tên in trên hộp).

Nếu CSDL còn sản phẩm mẫu cũ đã ngừng bán và không còn ảnh, lệnh nạp chuyển mã sang sản phẩm mới, giữ đơn cũ và tồn kho. Mã đang dùng ở sản phẩm khác thì bỏ qua và báo lại.

## Trang quản trị

- Danh sách: thêm cột Mã sản phẩm và nút Sửa. Tìm theo mã đã có sẵn.
- Trang sửa: sửa được toàn bộ thông tin, ảnh, mã, khối lượng, giá như hiện có.
- Chỉ với cách 1: mỗi ảnh có ô chọn "Ảnh của mã nào"; để trống là ảnh chung. Trang khách chuyển ảnh theo mã đang chọn.

## Cách nạp lên web thật

- Ảnh thu về tối đa 1600 px, lưu WebP trong mã nguồn, tên theo mã (`TC001-01.webp`).
- Một lệnh nạp riêng, chạy lại nhiều lần không tạo trùng và bỏ qua mã đã có. Thêm lựa chọn này vào quy trình "Khởi tạo CSDL" trên GitHub.
- Thứ tự: merge, deploy bản mới, chạy quy trình nạp. Nạp vào CSDL thật chỉ làm khi người dùng đồng ý.

## Kiểm thử

Nạp hai lần không trùng; không ghi đè sản phẩm đã sửa; đủ 48 mã và 104 ảnh, không thiếu file; nút Sửa mở đúng sản phẩm; chọn khối lượng thì đổi ảnh (cách 1). Xem thử trên máy tính và điện thoại.

## Người làm tự quyết

Tên lệnh, cách viết mô tả từng sản phẩm, mức nén ảnh, thứ tự ảnh (ảnh bao bì làm ảnh chính).
