import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { useAdvisorStore, GUEST_CHAT_KEY } from './advisor';

const reply = {
  data: {
    session_id: null,
    reply: 'Mình gợi ý 1 lựa chọn.',
    mode: 'rules',
    intent: 'buy',
    follow_up: null,
    products: [{ variant_id: 3, product_slug: 'che-a', name: 'Chè A', variant_label: 'Gói 200g', price: 90000, available: true, image_url: null, reasons: ['Đúng loại'] }],
    knowledge: [],
  },
};

function mockFetch(handler: (url: string, init?: RequestInit) => Response) {
  return vi.spyOn(globalThis, 'fetch').mockImplementation((input, init) => {
    const url = String(input);
    if (url.includes('csrf-cookie')) return Promise.resolve(new Response(null, { status: 204 }));
    return Promise.resolve(handler(url, init));
  });
}
const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

describe('advisor store', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    sessionStorage.clear();
    vi.restoreAllMocks();
  });

  it('send() thêm tin của khách và tin trả lời kèm sản phẩm', async () => {
    const f = mockFetch(() => json(reply));
    const s = useAdvisorStore();
    await s.send('chè móc câu dưới 100 nghìn');
    expect(s.messages.map((m) => m.role)).toEqual(['user', 'assistant']);
    expect(s.messages[0].content).toBe('chè móc câu dưới 100 nghìn');
    expect(s.messages[1].content).toBe('Mình gợi ý 1 lựa chọn.');
    expect(s.messages[1].mode).toBe('rules');
    expect(s.messages[1].products[0].variant_id).toBe(3);
    expect(s.sending).toBe(false);
    const call = f.mock.calls.find(([u]) => String(u).endsWith('/advisor/messages'));
    expect(JSON.parse(String(call?.[1]?.body))).toEqual({ message: 'chè móc câu dưới 100 nghìn' });
  });

  it('lỗi mạng hiện "Trợ lý đang bận, thử lại sau"', async () => {
    vi.spyOn(globalThis, 'fetch').mockImplementation((input) =>
      String(input).includes('csrf-cookie') ? Promise.resolve(new Response(null, { status: 204 })) : Promise.reject(new TypeError('Failed to fetch')),
    );
    const s = useAdvisorStore();
    await s.send('xin chào');
    expect(s.messages[1].role).toBe('assistant');
    expect(s.messages[1].error).toBe(true);
    expect(s.messages[1].content).toContain('Trợ lý đang bận, thử lại sau');
  });

  it('khách vãng lai giữ tin khi tải lại trang', async () => {
    mockFetch(() => json(reply));
    await useAdvisorStore().send('chè móc câu');
    expect(JSON.parse(sessionStorage.getItem(GUEST_CHAT_KEY)!)).toHaveLength(2);

    setActivePinia(createPinia());
    const again = useAdvisorStore();
    expect(again.messages.map((m) => m.content)).toEqual(['chè móc câu', 'Mình gợi ý 1 lựa chọn.']);
  });
});
