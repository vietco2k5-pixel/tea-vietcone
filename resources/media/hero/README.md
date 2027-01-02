# Đầu trang chủ

- `may-tinh.mp4`: video cho máy có chuột, 1280×720, nên dưới 2 MB (video nặng làm các thao tác khác trên trang chủ chậm theo)
- `may-tinh.jpg`: khung hình đầu của video, hiện trong lúc chờ video
- `dien-thoai.jpg`: ảnh cho điện thoại và máy tính bảng (không tải video)

Thiếu một trong ba file thì trang giữ cảnh đồi chè vẽ sẵn. Đổi ảnh hoặc video: ghi đè cùng tên rồi build lại.
Tạo cả ba từ một video gốc: `tools/make_hero_video.sh video-goc.mp4 [giây bắt đầu vòng lặp] [giây lấy ảnh điện thoại]`

Video hiện tại do chủ cửa hàng cung cấp (23/12/2026), vòng lặp bắt đầu ở giây 9,2333, ảnh điện thoại ở giây 10,6.
