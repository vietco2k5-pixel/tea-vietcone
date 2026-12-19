import { beforeEach, describe, expect, it } from 'vitest';
import { mount, RouterLinkStub } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import ProductSuggestion from './ProductSuggestion.vue';

const card = { variant_id: 3, product_slug: 'che-a', name: 'Chè A', variant_label: 'Gói 200g', price: 90000, available: true, image_url: null, reasons: ['Đúng loại chè móc câu'] };

describe('ProductSuggestion', () => {
  beforeEach(() => setActivePinia(createPinia()));

  it('hiện tên, giá, lý do và liên kết xem', () => {
    const w = mount(ProductSuggestion, { props: { card }, global: { stubs: { RouterLink: RouterLinkStub } } });
    expect(w.text()).toContain('Chè A');
    expect(w.text()).toContain('90.000');
    expect(w.text()).toContain('Đúng loại chè móc câu');
    expect(w.findComponent(RouterLinkStub).props('to')).toBe('/san-pham/che-a');
    expect(w.find('[data-test="suggestion-add"]').attributes('disabled')).toBeUndefined();
  });

  it('hết hàng thì nút Thêm vào giỏ bị vô hiệu và ghi Đã hết hàng', () => {
    const w = mount(ProductSuggestion, { props: { card: { ...card, available: false } }, global: { stubs: { RouterLink: RouterLinkStub } } });
    expect(w.find('[data-test="suggestion-add"]').attributes('disabled')).toBeDefined();
    expect(w.text()).toContain('Đã hết hàng');
  });
});
