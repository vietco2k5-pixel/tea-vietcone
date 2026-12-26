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

  it('báo ngay và khóa thanh toán khi vượt tồn hoặc nhập sai', async () => {
    const w = await open();
    for (const [typed, text] of [['4', 'Chỉ còn 3'], ['0', 'từ 1'], ['-2', 'từ 1'], ['1.5', 'từ 1'], ['', 'từ 1']]) {
      await w.get('[data-test="q-input"]').setValue(typed);
      expect(w.get('[data-test="buy-problem"]').text()).toContain(text);
      expect(disabled(w)).toBe(true);
    }
    await w.get('[data-test="q-input"]').setValue('3');
    expect(disabled(w)).toBe(false);
    expect(w.get('[data-test="q-plus"]').attributes('disabled')).toBeDefined();
    expect(w.get('[data-test="buy-total"]').text()).toContain('150.000');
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
    expect(w.get('[data-test="buy-problem"]').text()).toContain('Chỉ còn 1');
  });
});
