import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import { createMemoryHistory, createRouter } from 'vue-router';
import ProductFilters from './ProductFilters.vue';

async function setup(url: string) {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/san-pham', component: { template: '<div />' } }] });
  await router.push(url);
  const replace = vi.spyOn(router, 'replace');
  const w = mount(ProductFilters, { global: { plugins: [router] } });
  await flushPromises();
  return { w, router, replace };
}

describe('ProductFilters (FR-03)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify({ data: [] }), { status: 200 })));
  });

  it('fr03 changing a filter replaces the query string and keeps the search term', async () => {
    const { w, replace } = await setup('/san-pham?q=moc+cau&page=3');
    await w.get('[data-test="filter-tea_type"]').setValue('moc_cau');
    await flushPromises();
    expect(replace).toHaveBeenLastCalledWith({ query: { q: 'moc cau', tea_type: 'moc_cau' } });
  });

  it('fr03 price preset maps to min_price/max_price', async () => {
    const { w, replace } = await setup('/san-pham');
    await w.get('[data-test="filter-price"]').setValue('200000-500000');
    await flushPromises();
    expect(replace).toHaveBeenLastCalledWith({ query: { min_price: '200000', max_price: '500000' } });
  });

  it('fr03 loading with a query fills the inputs', async () => {
    const { w } = await setup('/san-pham?tea_type=non_tom&packaging=hop&max_price=200000&in_stock=1&sort=price_asc');
    expect((w.get('[data-test="filter-tea_type"]').element as HTMLSelectElement).value).toBe('non_tom');
    expect((w.get('[data-test="filter-packaging"]').element as HTMLSelectElement).value).toBe('hop');
    expect((w.get('[data-test="filter-price"]').element as HTMLSelectElement).value).toBe('-200000');
    expect((w.get('[data-test="filter-in_stock"]').element as HTMLInputElement).checked).toBe(true);
    expect((w.get('[data-test="filter-sort"]').element as HTMLSelectElement).value).toBe('price_asc');
  });
});
