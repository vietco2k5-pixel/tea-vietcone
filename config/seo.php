<?php

/*
| Thông tin cho công cụ tìm kiếm và thẻ chia sẻ. Trang nào không có ở đây, không phải sản phẩm
| và không thuộc `private` thì trả mã 404 (xem App\Support\Seo\PageSeo).
*/
return [
    // Tên miền chính thức, ví dụ https://chevietcone.vn. Để trống thì dùng tên miền đang truy cập.
    'site_url' => env('SITE_URL'),
    // Mã xác minh Google Search Console (phần content của thẻ meta google-site-verification).
    'google_verification' => env('GOOGLE_SITE_VERIFICATION'),

    'site_name' => 'Chè Việt Tân Cương',
    'phone' => '+84379386955',
    'share_image' => 'chia-se.jpg',

    'pages' => [
        '/' => [
            'title' => 'Chè Việt Tân Cương – Chè búp Thái Nguyên',
            'heading' => 'Chè búp Tân Cương, hái sớm và sao tay trong ngày',
            'description' => 'Chè búp Tân Cương, Thái Nguyên: móc câu, nõn tôm, chè đinh từ các đồi chè quanh hồ Núi Cốc. Giao toàn quốc, miễn phí cho đơn từ 500.000 đ.',
        ],
        '/san-pham' => [
            'title' => 'Sản phẩm',
            'heading' => 'Tất cả sản phẩm',
            'description' => 'Các loại chè Tân Cương đang bán: chè móc câu, nõn tôm, chè đinh, trà tuyển chọn. Ghi rõ giá, khối lượng và độ chát để bạn dễ chọn.',
        ],
        '/qua-bieu' => [
            'title' => 'Quà biếu',
            'heading' => 'Chè làm quà biếu',
            'description' => 'Hộp chè Tân Cương làm quà biếu, chọn theo ngân sách từ dưới 200 nghìn đến trên 500 nghìn. Cần thiệp viết tay, bạn ghi chú khi đặt hàng.',
        ],
        '/cach-pha-che' => [
            'title' => 'Cách pha chè',
            'description' => 'Cách pha chè Thái Nguyên ngon: lượng chè, nhiệt độ nước và thời gian hãm cho từng loại móc câu, nõn tôm, chè đinh, kèm cách bảo quản.',
        ],
        '/ve-chung-toi' => [
            'title' => 'Về chúng tôi',
            'heading' => 'Chè Tân Cương, từ đồi chè tới ấm chè nhà bạn',
            'description' => 'Chè Việt là cửa hàng nhỏ bán chè búp vùng Tân Cương, Thái Nguyên, mua trực tiếp từ các hộ làm chè quanh hồ Núi Cốc.',
        ],
        '/lien-he' => [
            'title' => 'Liên hệ',
            'description' => 'Gọi hoặc nhắn Zalo 0379 386 955 để được tư vấn chọn chè Tân Cương. Giờ làm việc 7:30 đến 21:00 hằng ngày.',
        ],
        '/tu-van' => [
            'title' => 'Tư vấn chọn chè',
            'description' => 'Cho trợ lý biết bạn mua chè để uống hay làm quà, ngân sách và khẩu vị. Trợ lý gợi ý loại chè Tân Cương đang còn hàng.',
        ],
        '/chinh-sach/doi-tra' => [
            'title' => 'Chính sách đổi trả và hoàn tiền',
            'description' => 'Trả hàng trong 3 ngày kể từ khi nhận, kể cả khi đổi ý nếu gói chè chưa mở. Cách gửi yêu cầu và cách cửa hàng hoàn tiền.',
        ],
        '/chinh-sach/van-chuyen' => [
            'title' => 'Chính sách giao hàng',
            'description' => 'Giao chè Tân Cương toàn quốc, miễn phí cho đơn từ 500.000 đ. Phí theo khu vực với đơn nhỏ hơn, hiện rõ trước khi đặt.',
        ],
        '/chinh-sach/thanh-toan' => [
            'title' => 'Phương thức thanh toán',
            'description' => 'Thanh toán khi nhận hàng hoặc quét mã QR bằng ứng dụng ngân hàng. Đơn chuyển khoản được xác nhận tự động khi tiền về.',
        ],
        '/chinh-sach/bao-mat' => [
            'title' => 'Chính sách bảo mật thông tin',
            'description' => 'Cửa hàng thu thập thông tin gì khi bạn đặt chè, dùng vào việc gì và bảo vệ ra sao.',
        ],
    ],

    // Trang có thật nhưng không cho công cụ tìm kiếm lập chỉ mục (kèm các trang con).
    'private' => [
        '/quan-tri', '/tai-khoan', '/gio-hang', '/thanh-toan', '/dang-nhap', '/dang-ky',
        '/xac-minh-email', '/quen-mat-khau', '/dat-lai-mat-khau',
    ],
];
