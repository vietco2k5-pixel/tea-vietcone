export interface HeroFiles { video: string; poster: string; photo: string }

/** Video và ảnh đầu trang lấy theo tên file trong resources/media/hero (xem README ở đó). Thiếu file thì trả null. */
const found = import.meta.glob<string>('../../../media/hero/*.{mp4,jpg}', { eager: true, query: '?url', import: 'default' });
const file = (name: string) => found[`../../../media/hero/${name}`];
const [video, poster, photo] = [file('may-tinh.mp4'), file('may-tinh.jpg'), file('dien-thoai.jpg')];

export const heroMedia: HeroFiles | null = video && poster && photo ? { video, poster, photo } : null;
