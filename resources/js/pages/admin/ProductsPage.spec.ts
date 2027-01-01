import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { api } from '@/api/client';
import ProductsPage from './ProductsPage.vue';

const row = (id: number, variants: object[]) => ({ id, name: `Chè ${id}`, slug: `che-${id}`, status: 'active', image: null, category: { name: 'Chè đinh' }, variants });

describe('ProductsPage', () => {
  beforeEach(() => setActivePinia(createPinia()));

  it('hiện mã sản phẩm và nút Sửa ở từng dòng, kể cả sản phẩm chưa có mã', async () => {
    vi.spyOn(api, 'get').mockResolvedValue({ data: [row(7, [{ sku: 'TC001', price: 60000, available: 3 }]), row(8, [])], meta: { current_page: 1, last_page: 1, total: 2 } });
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: ProductsPage }] });
    await router.push('/quan-tri/san-pham');
    const w = mount(ProductsPage, { global: { plugins: [router] } });
    await flushPromises();

    const lines = w.findAll('tbody tr');
    expect(lines[0].text()).toContain('TC001');
    expect(lines[1].findAll('td')[1].text()).toBe('–');
    expect(w.findAll('[data-test="product-edit"]').map((a) => a.attributes('href'))).toEqual(['/quan-tri/san-pham/7', '/quan-tri/san-pham/8']);
  });

  it('nút Xóa của dòng chỉ xóa dòng đó, sau khi xác nhận, dù đang tích dòng khác', async () => {
    vi.spyOn(api, 'get').mockResolvedValue({ data: [row(7, []), row(8, [])], meta: { current_page: 1, last_page: 1, total: 2 } });
    const post = vi.spyOn(api, 'post').mockResolvedValue({ data: { deleted: 1, deactivated: 0 } });
    const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: ProductsPage }] });
    await router.push('/quan-tri/san-pham');
    const w = mount(ProductsPage, { attachTo: document.body, global: { plugins: [router] } });
    await flushPromises();

    await w.findAll('[data-test="pick"]')[0].setValue(true);
    await w.findAll('[data-test="product-remove"]')[1].trigger('click');
    expect(post).not.toHaveBeenCalled();
    expect(document.body.textContent).toContain('Xóa Chè 8?');
    document.querySelector<HTMLElement>('[data-test="confirm-ok"]')!.click();
    await flushPromises();
    expect(post).toHaveBeenCalledWith('/admin/products/remove', { ids: [8], permanent: false });
    w.unmount();
  });
});
