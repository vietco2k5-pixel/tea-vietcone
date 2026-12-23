export interface HeroFiles { desktop: string; mobile: string; poster: string }

/** Video đầu trang lấy theo tên file trong resources/media/hero (xem README ở đó). Thiếu file thì trả null. */
const found = import.meta.glob<string>('../../../media/hero/*.{mp4,jpg}', { eager: true, query: '?url', import: 'default' });
const file = (name: string) => found[`../../../media/hero/${name}`];
const [desktop, mobile, poster] = [file('may-tinh.mp4'), file('dien-thoai.mp4'), file('anh-bia.jpg')];

export const heroMedia: HeroFiles | null = desktop && mobile && poster ? { desktop, mobile, poster } : null;
