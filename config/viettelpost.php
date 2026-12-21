<?php

/*
 * Viettel Post — dùng môi trường Dev/Test của đối tác (người dùng chốt 19/12/2026, nhắc lại 21/12/2026).
 *
 * Kết nối (một trong hai cách):
 *  - VTP_TOKEN: token dài hạn lấy trên trang đối tác (Cấu hình tài khoản → Token), hoặc
 *  - VTP_USERNAME + VTP_PASSWORD: hệ thống gọi /user/Login lấy token tạm rồi /user/ownerconnect đổi token dài hạn.
 * Không có cả hai thì dùng vận chuyển mô phỏng (mã MP + mã đơn).
 *
 * Môi trường Dev không có bưu tá thật nên vận đơn không tự đổi trạng thái: khi VTP_SANDBOX bật (mặc định bật nếu
 * base_url là partnerdev), trang quản trị cho bấm mô phỏng hành trình bằng đúng mã trạng thái của Viettel Post.
 * Mã trạng thái lấy theo bảng "Luồng chuyển trạng thái đơn hàng" trong tài liệu kết nối API TMĐT của Viettel Post.
 */
$baseUrl = rtrim((string) env('VTP_BASE_URL', 'https://partnerdev.viettelpost.vn/v2'), '/');

return [
    'base_url' => $baseUrl,
    'token' => env('VTP_TOKEN'),
    'username' => env('VTP_USERNAME'),
    'password' => env('VTP_PASSWORD'),
    'webhook_secret' => env('VTP_WEBHOOK_SECRET'),
    'service' => env('VTP_SERVICE', 'VCN'),
    // Tùy chọn: mã kho lấy hàng và mã khách hàng trên Viettel Post (Cấu hình tài khoản → Kho hàng). Để trống thì dùng địa chỉ cửa hàng.
    'group_address_id' => env('VTP_GROUPADDRESS_ID'),
    'cus_id' => env('VTP_CUS_ID'),
    'timeout' => (int) env('VTP_TIMEOUT', 15),
    'sandbox' => filter_var(env('VTP_SANDBOX', str_contains($baseUrl, 'partnerdev')), FILTER_VALIDATE_BOOL),

    // Mã trạng thái → hành động trên đơn. Mã khác chỉ ghi vào hành trình.
    'status_map' => [
        '501' => 'deliver',          // Phát thành công
        '505' => 'delivery_failed',  // Tồn: thông báo chuyển hoàn
        '506' => 'delivery_failed',  // Tồn: khách nghỉ, không có nhà, không liên lạc được
        '507' => 'delivery_failed',  // Tồn: khách đến bưu cục nhận
        '508' => 'redeliver',        // Phát tiếp
        '550' => 'redeliver',        // Đơn vị yêu cầu phát tiếp
        '502' => 'return',           // Chuyển hoàn bưu cục gốc
        '503' => 'return',           // Hủy theo yêu cầu khách hàng
        '504' => 'return',           // Hoàn thành công, chuyển trả người gửi
        '515' => 'return',           // Bưu cục phát duyệt hoàn
    ],

    // Mã hãng đã hủy hoặc từ chối vận đơn: đơn không tự đổi, trang quản trị nhắc xử lý.
    'void_codes' => ['101', '107', '201', '-100', '-108', '-109', '-110'],

    // Tên trạng thái chuẩn, dùng khi hãng không gửi STATUS_NAME và khi mô phỏng.
    'status_names' => [
        '-100' => 'Đơn hàng mới tạo, chưa duyệt',
        '-108' => 'Đơn gửi tại bưu cục',
        '-109' => 'Đơn đã gửi tại điểm thu gom',
        '-110' => 'Đơn đang bàn giao qua bưu cục',
        '100' => 'Tiếp nhận đơn hàng từ đối tác',
        '101' => 'Viettel Post yêu cầu hủy đơn hàng',
        '102' => 'Đơn hàng chờ xử lý',
        '103' => 'Giao cho bưu cục',
        '104' => 'Giao cho bưu tá đi nhận',
        '105' => 'Bưu tá đã nhận hàng',
        '106' => 'Đối tác yêu cầu lấy lại hàng',
        '107' => 'Đối tác yêu cầu hủy qua API',
        '200' => 'Nhận từ bưu tá - bưu cục gốc',
        '201' => 'Hủy nhập phiếu gửi',
        '202' => 'Sửa phiếu gửi',
        '300' => 'Khai thác đi',
        '400' => 'Khai thác đến',
        '500' => 'Giao bưu tá đi phát',
        '501' => 'Phát thành công',
        '502' => 'Chuyển hoàn bưu cục gốc',
        '503' => 'Hủy theo yêu cầu khách hàng',
        '504' => 'Hoàn thành công - chuyển trả người gửi',
        '505' => 'Tồn - thông báo chuyển hoàn bưu cục gốc',
        '506' => 'Tồn - khách hàng nghỉ, không có nhà, không liên lạc được',
        '507' => 'Tồn - khách hàng đến bưu cục nhận',
        '508' => 'Phát tiếp',
        '509' => 'Chuyển tiếp bưu cục khác',
        '515' => 'Bưu cục phát duyệt hoàn',
        '550' => 'Đơn vị yêu cầu phát tiếp',
    ],

    // Hành trình giao thành công, dùng cho nút "Bước tiếp theo" khi mô phỏng.
    'simulate_path' => ['105', '200', '300', '400', '500', '501'],

    // Mã cho phép mô phỏng từ trang quản trị (đơn mô phỏng, hoặc vận đơn Viettel Post môi trường Dev).
    'simulate_codes' => ['105', '200', '300', '400', '500', '501', '506', '505', '508', '504'],
];
