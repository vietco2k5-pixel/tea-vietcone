import { describe, expect, it, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import SiteHeader from './SiteHeader.vue';
import { useAuthStore } from '@/stores/auth';

function makeRouter() {
  const C = { template: '<div />' };
  return createRouter({ history: createMemoryHistory(), routes: [{ path: '/:p(.*)*', component: C }] });
}

describe('SiteHeader', () => {
  beforeEach(() => setActivePinia(createPinia()));

  it('shows the 7 main navigation items in order', async () => {
    const router = makeRouter();
    const w = mount(SiteHeader, { global: { plugins: [router] } });
    const labels = w.findAll('[data-test="main-nav"] > li > :first-child').map((n) => n.text());
    expect(labels).toEqual(['Trang chủ', 'Sản phẩm', 'Quà biếu', 'Tư vấn AI', 'Cách pha chè', 'Về chúng tôi', 'Liên hệ']);
  });

  it('adds "Quản trị" for admins', async () => {
    const auth = useAuthStore();
    auth.user = { id: 1, name: 'A', email: 'a@x', phone: null, role: 'admin', email_verified: true };
    const w = mount(SiteHeader, { global: { plugins: [makeRouter()] } });
    expect(w.find('[data-test="main-nav"]').text()).toContain('Quản trị');
  });

  it('search submits to /san-pham?q=', async () => {
    const router = makeRouter();
    const w = mount(SiteHeader, { global: { plugins: [router] } });
    await w.find('[data-test="search-input"]').setValue('móc câu');
    await w.find('[data-test="search-form"]').trigger('submit');
    await flushPromises();
    expect(router.currentRoute.value.path).toBe('/san-pham');
    expect(router.currentRoute.value.query.q).toBe('móc câu');
  });
});
