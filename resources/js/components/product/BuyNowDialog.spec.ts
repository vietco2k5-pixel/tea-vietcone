import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import BuyNowDialog from './BuyNowDialog.vue';
import { api } from '@/api/client';

const options = [{ id: 1, label: 'Gói 100g', price: 50000 }, { id: 2, label: 'Gói 200g', price: 90000 }];
let stock: Record<number, number>;
const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: { template: '<i/>' } }] });

async function open(quantity = 1) {
  const w = mount(BuyNowDialog, { props: { name: 'Chè A', options, variantId: 1, quantity }, global: { plugins: [router] } });
  await flushPromises();
  return w;
}
const disabled = (w: Awaited<ReturnType<typeof open>>) => w.get('[data-test="buy-pay"]').attributes('disabled') !== undefined;

describe('BuyNowDialog', () => {
  beforeEach(() => {
    stock = { 1: 3, 2: 10 };
    vi.spyOn(api, 'post').mockImplementation(async () => ({ data: { lines: options.map((o) => ({ variant_id: o.id, price: o.price, available: stock[o.id] })) } }) as never);
  });

  it('gõ quá số còn thì tự về đúng số còn', async () => {
    const w = await open();
    const input = w.get<HTMLInputElement>('[data-test="q-input"]');
    for (const typed of ['4', '30', '9999']) {
      await input.setValue(typed);
      expect(input.element.value).toBe('3');
      expect(w.get('[data-test="buy-stock"]').text()).toContain('Chỉ còn 3');
      expect(w.get('[data-test="buy-total"]').text()).toContain('150.000');
    }
    expect(w.get('[data-test="q-plus"]').attributes('disabled')).toBeDefined();
    expect(disabled(w)).toBe(false);
  });

  it('bỏ trống hoặc gõ 0 thì về 1 khi rời ô, bỏ ký tự không phải số', async () => {
    const w = await open(2);
    const input = w.get<HTMLInputElement>('[data-test="q-input"]');
    for (const typed of ['', '0', 'abc']) {
      await input.setValue('2');
      await input.setValue(typed);
      await input.trigger('blur');
      expect(input.element.value).toBe('1');
    }
    await input.setValue('-2');
    expect(input.element.value).toBe('2');
  });

  it('đổi sang quy cách còn ít hơn thì số lượng giảm theo', async () => {
    stock = { 1: 10, 2: 4 };
    const w = await open(8);
    await w.get('[data-test="buy-option-2"]').trigger('click');
    expect(w.get<HTMLInputElement>('[data-test="q-input"]').element.value).toBe('4');
  });

  it('hết hàng thì khóa thanh toán', async () => {
    stock = { 1: 0, 2: 4 };
    const w = await open();
    expect(w.get('[data-test="buy-problem"]').text()).toContain('hết hàng');
    expect(disabled(w)).toBe(true);
  });

  it('sang trang đặt hàng với đúng quy cách và số lượng', async () => {
    const push = vi.spyOn(router, 'push').mockResolvedValue(undefined);
    const w = await open(2);
    await w.get('[data-test="buy-option-2"]').trigger('click');
    await w.get('form').trigger('submit');
    await flushPromises();
    expect(push).toHaveBeenCalledWith({ path: '/thanh-toan', query: { mua: '2', sl: '2' } });
    expect(w.emitted('close')).toHaveLength(1);
  });

  it('kiểm tra lại kho lúc bấm thanh toán', async () => {
    const push = vi.spyOn(router, 'push').mockResolvedValue(undefined);
    push.mockClear();
    const w = await open(3);
    stock[1] = 1;
    await w.get('form').trigger('submit');
    await flushPromises();
    expect(push).not.toHaveBeenCalled();
    expect(w.get('[data-test="buy-stock"]').text()).toContain('Chỉ còn 1');
    expect(w.get<HTMLInputElement>('[data-test="q-input"]').element.value).toBe('1');
  });
});
