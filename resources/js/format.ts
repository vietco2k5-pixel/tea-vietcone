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
