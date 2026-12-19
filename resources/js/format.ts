const vnd = new Intl.NumberFormat('vi-VN');

export const money = (n: number) => `${vnd.format(n)} đ`;

export const priceRange = (min: number, max: number) => (min === max ? money(min) : `${money(min)} – ${money(max)}`);

export const PACKAGING: Record<string, string> = { goi: 'Gói', hop: 'Hộp', tui_loc: 'Túi lọc', hu: 'Hũ' };
export const PURPOSE: Record<string, string> = { uong_hang_ngay: 'Uống hằng ngày', qua_bieu: 'Quà biếu' };
export const TEA_TYPES: Record<string, string> = {
  moc_cau: 'Chè móc câu',
  non_tom: 'Chè nõn tôm',
  dinh: 'Chè đinh',
  dac_san: 'Chè xanh đặc sản',
  tuyen_chon: 'Trà tuyển chọn',
};
export const TASTE: Record<string, string> = { diu: 'Dịu', diu_nhe: 'Dịu nhẹ', dam_vua: 'Đậm vừa', dam: 'Đậm', chua_xac_dinh: 'Chưa xác định' };
export const PRODUCT_STATUS: Record<string, string> = { draft: 'Bản nháp', active: 'Đang bán', inactive: 'Ngừng bán' };
export const dateTime = (iso?: string | null) =>
  iso ? new Date(iso).toLocaleString('vi-VN', { dateStyle: 'short', timeStyle: 'short', timeZone: 'Asia/Ho_Chi_Minh' }) : '';

/** Trạng thái đơn theo thứ tự vòng đời, dùng cho bộ lọc và thống kê quản trị. */
export const ORDER_STATUS_OPTIONS: [string, string][] = [
  ['pending_payment', 'Chờ thanh toán'], ['pending_verification', 'Chờ xác minh thanh toán'], ['pending_confirmation', 'Chờ xác nhận'],
  ['confirmed', 'Đã xác nhận'], ['processing', 'Đang chuẩn bị hàng'], ['shipping', 'Đang giao'], ['completed', 'Hoàn thành'],
  ['delivery_failed', 'Giao không thành công'], ['returning', 'Đang hoàn hàng'], ['returned', 'Đã hoàn hàng'], ['cancelled', 'Đã hủy'],
];
