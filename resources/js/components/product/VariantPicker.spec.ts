import { beforeEach, describe, expect, it } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { mount } from '@vue/test-utils';
import VariantPicker from './VariantPicker.vue';
import type { Variant } from '@/types';

const v = (id: number, weight_g: number, packaging: string, price: number, available: number): Variant => ({
  id,
  sku: `TC00${id}`,
  weight_g,
  packaging,
  packaging_label: packaging === 'hop' ? 'Hộp' : 'Gói',
  label: `${weight_g}g`,
  price,
  compare_at_price: null,
  available,
  in_stock: available > 0,
});

beforeEach(() => setActivePinia(createPinia()));

describe('VariantPicker (FR-04)', () => {
  it('fr04 shows the price of the chosen 500g variant', async () => {
    const w = mount(VariantPicker, { props: { variants: [v(1, 100, 'goi', 120000, 5), v(2, 500, 'goi', 520000, 3)] } });
    expect(w.get('[data-test="price"]').text()).toContain('120.000');
    await w.get('[data-test="weight-500"]').trigger('click');
    expect(w.get('[data-test="price"]').text()).toContain('520.000');
    expect(w.get('[data-test="stock"]').text()).toContain('Còn 3 sản phẩm');
  });

  it('fr04 disables add-to-cart and says "Hết hàng" when available is 0', async () => {
    const w = mount(VariantPicker, { props: { variants: [v(1, 100, 'goi', 120000, 5), v(2, 500, 'hop', 520000, 0)] } });
    await w.get('[data-test="weight-500"]').trigger('click');
    const btn = w.get('[data-test="add-to-cart"]');
    expect(btn.attributes('disabled')).toBeDefined();
    expect(w.text()).toContain('Hết hàng');
  });

  it('emits add with the chosen variant and quantity', async () => {
    const w = mount(VariantPicker, { props: { variants: [v(1, 100, 'goi', 120000, 5)] } });
    await w.get('[data-test="qty-plus"]').trigger('click');
    await w.get('[data-test="add-to-cart"]').trigger('click');
    expect(w.emitted('add')?.[0]).toEqual([{ variantId: 1, quantity: 2 }]);
  });
});
