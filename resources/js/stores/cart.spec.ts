import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { useCartStore, GUEST_KEY } from './cart';
import { useAuthStore } from './auth';

const summary = (lines: { variant_id: number; quantity: number }[]) => ({
  data: { lines: lines.map((l) => ({ ...l, price: 100000, purchasable: true })), subtotal: 0, warnings: [] },
});

function mockFetch(handler: (url: string, init?: RequestInit) => unknown) {
  return vi.spyOn(globalThis, 'fetch').mockImplementation((input, init) => {
    const url = String(input);
    if (url.includes('csrf-cookie')) return Promise.resolve(new Response(null, { status: 204 }));
    return Promise.resolve(new Response(JSON.stringify(handler(url, init)), { status: 200, headers: { 'Content-Type': 'application/json' } }));
  });
}

describe('cart store', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    localStorage.clear();
    vi.restoreAllMocks();
  });

  it('add() khi chưa đăng nhập lưu localStorage', async () => {
    mockFetch((_url, init) => summary(JSON.parse(String(init?.body)).items));
    const cart = useCartStore();
    await cart.add(7, 2);
    await cart.add(7, 1);
    expect(JSON.parse(localStorage.getItem(GUEST_KEY)!)).toEqual([{ variantId: 7, quantity: 3 }]);
    expect(cart.count).toBe(3);
  });

  it('mergeGuest() gọi /cart/merge rồi xóa localStorage', async () => {
    localStorage.setItem(GUEST_KEY, JSON.stringify([{ variantId: 5, quantity: 2 }]));
    useAuthStore().user = { id: 1 } as never;
    const fetchMock = mockFetch(() => summary([{ variant_id: 5, quantity: 2 }]));
    const cart = useCartStore();
    await cart.mergeGuest();
    const call = fetchMock.mock.calls.find(([u]) => String(u).endsWith('/cart/merge'));
    expect(call).toBeTruthy();
    expect(JSON.parse(String(call![1]!.body))).toEqual({ items: [{ variant_id: 5, quantity: 2 }] });
    expect(localStorage.getItem(GUEST_KEY)).toBeNull();
    expect(cart.count).toBe(2);
  });

  it('add() khi đã đăng nhập gọi PUT với số lượng cộng dồn', async () => {
    useAuthStore().user = { id: 1 } as never;
    const fetchMock = mockFetch((url, init) =>
      init?.method === 'PUT' ? summary([{ variant_id: 9, quantity: 3 }]) : summary([{ variant_id: 9, quantity: 1 }]),
    );
    const cart = useCartStore();
    await cart.load();
    await cart.add(9, 2);
    const put = fetchMock.mock.calls.find(([, i]) => i?.method === 'PUT');
    expect(String(put![0])).toContain('/cart/items/9');
    expect(JSON.parse(String(put![1]!.body))).toEqual({ quantity: 3 });
    expect(cart.count).toBe(3);
  });
});
