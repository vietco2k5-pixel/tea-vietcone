import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import ProductCard from './ProductCard.vue';
import { useCartStore } from '@/stores/cart';
import type { CardOption, ProductCard as Card } from '@/types';

const opt = (id: number, weight_g: number, price: number, in_stock = true): CardOption => ({ id, label: `Gói ${weight_g}g`, weight_g, price, compare_at_price: null, in_stock });
const make = (options: CardOption[]) =>
  mount(ProductCard, {
    props: {
      product: { id: 1, slug: 'a', name: 'Chè A', image: null, min_price: 1, max_price: 2, in_stock: options.some((o) => o.in_stock), options } as unknown as Card,
    },
    global: { stubs: { RouterLink: RouterLinkStub } },
  });

describe('ProductCard thêm nhanh vào giỏ', () => {
  beforeEach(() => setActivePinia(createPinia()));

  it('chọn sẵn quy cách còn hàng đầu tiên và đổi giá theo quy cách', async () => {
    const w = make([opt(1, 100, 30000, false), opt(2, 200, 60000), opt(3, 500, 140000)]);
    expect(w.text()).toContain('60.000');
    await w.findAll('[aria-pressed]')[2].trigger('click');
    expect(w.text()).toContain('140.000');
  });

  it('thêm đúng quy cách đang chọn', async () => {
    const add = vi.spyOn(useCartStore(), 'add').mockResolvedValue(undefined);
    const w = make([opt(1, 100, 30000), opt(2, 200, 60000)]);
    await w.findAll('[aria-pressed]')[1].trigger('click');
    await w.get('[data-test="card-add"]').trigger('click');
    await flushPromises();
    expect(add).toHaveBeenCalledWith(2, 1);
  });

  it('hết hàng thì khóa nút', () => {
    expect(make([opt(1, 100, 30000, false)]).get('[data-test="card-add"]').attributes('disabled')).toBeDefined();
  });
});
