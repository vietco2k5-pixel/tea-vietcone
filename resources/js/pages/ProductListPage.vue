<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import type { Paginated, ProductCard as Card } from '@/types';
import { useCatalogStore } from '@/stores/catalog';
import { useUiStore } from '@/stores/ui';
import ProductCard from '@/components/product/ProductCard.vue';
import ProductFilters from '@/components/product/ProductFilters.vue';
import Icon from '@/components/ui/Icon.vue';

/** Danh sách sản phẩm (FR-02, FR-03); `/qua-bieu` dùng lại trang này với purpose=qua_bieu. */
const props = defineProps<{ gift?: boolean }>();
const route = useRoute();
const router = useRouter();
const catalog = useCatalogStore();
const ui = useUiStore();

const result = ref<Paginated<Card> | null>(null);
const loading = ref(false);
const failed = ref(false);
const filtersOpen = ref(false);

const params = computed(() => {
  const q: Record<string, string> = {};
  for (const [k, v] of Object.entries(route.query)) if (typeof v === 'string' && v) q[k] = v;
  if (props.gift) q.purpose = 'qua_bieu';
  q.per_page = '12';
  return q;
});

let seq = 0;
async function load() {
  const mine = ++seq;
  loading.value = true;
  failed.value = false;
  try {
    const r = await api.get<Paginated<Card>>('/products', params.value);
    if (mine === seq) result.value = r;
  } catch {
    if (mine === seq) failed.value = true;
  } finally {
    if (mine === seq) loading.value = false;
  }
}
watch(params, load, { immediate: true });
watch(() => route.fullPath, () => (filtersOpen.value = false));

const searchTerm = computed(() => (typeof route.query.q === 'string' ? route.query.q : ''));
const categoryName = computed(() => catalog.categories.find((c) => c.slug === route.query.category)?.name);
const title = computed(() => {
  if (props.gift) return 'Chè làm quà biếu';
  if (searchTerm.value) return `Kết quả cho “${searchTerm.value}”`;
  return categoryName.value ?? 'Tất cả sản phẩm';
});

const budgets = [
  { label: 'Dưới 200 nghìn', query: { max_price: '200000' } },
  { label: '200 – 500 nghìn', query: { min_price: '200000', max_price: '500000' } },
  { label: 'Trên 500 nghìn', query: { min_price: '500000' } },
];
const budgetActive = (q: { min_price?: string; max_price?: string }) =>
  (route.query.min_price ?? '') === (q.min_price ?? '') && (route.query.max_price ?? '') === (q.max_price ?? '');

function goPage(page: number) {
  router.push({ query: { ...route.query, page: page > 1 ? String(page) : undefined } });
}
const pages = computed(() => {
  const m = result.value?.meta;
  if (!m || m.last_page <= 1) return [];
  return Array.from({ length: m.last_page }, (_, i) => i + 1).filter((p) => p === 1 || p === m.last_page || Math.abs(p - m.current_page) <= 1);
});
</script>

<template>
  <div>
    <div class="container-page pt-6">
      <nav aria-label="Đường dẫn" class="text-sm text-ink-muted">
        <RouterLink to="/" class="hover:text-tea-700">Trang chủ</RouterLink><span class="mx-2">/</span><span class="text-ink">{{ gift ? 'Quà biếu' : 'Sản phẩm' }}</span>
      </nav>
      <h1 class="mt-6 text-4xl sm:text-5xl" data-test="list-title">{{ title }}</h1>
      <p v-if="gift" class="mt-2 max-w-2xl text-ink-muted">Hộp và gói chè đóng sẵn để biếu. Chọn theo ngân sách hoặc lọc theo loại chè bạn muốn.</p>
      <div v-if="gift" class="no-scrollbar -mx-4 mt-6 flex gap-2.5 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0" data-test="gift-budgets">
        <RouterLink v-for="b in budgets" :key="b.label" :to="{ path: '/qua-bieu', query: b.query }" class="chip" :class="{ 'chip-on': budgetActive(b.query) }">{{ b.label }}</RouterLink>
      </div>
      <nav v-else class="no-scrollbar -mx-4 mt-6 flex gap-2.5 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Danh mục chè">
        <RouterLink to="/san-pham" class="chip" :class="{ 'chip-on': !route.query.category }">Tất cả</RouterLink>
        <RouterLink v-for="c in catalog.categories" :key="c.slug" :to="{ path: '/san-pham', query: { category: c.slug } }" class="chip" :class="{ 'chip-on': route.query.category === c.slug }">{{ c.name }}</RouterLink>
      </nav>
    </div>

    <div class="container-page mt-8"><div class="border-t border-paper-200" /></div>
    <div class="container-page grid gap-8 pt-8 pb-16 lg:grid-cols-[250px_1fr] lg:gap-10">
      <aside>
        <button type="button" class="btn-secondary w-full lg:hidden" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">
          <Icon name="list" :size="18" />{{ filtersOpen ? 'Ẩn bộ lọc' : 'Bộ lọc và sắp xếp' }}
        </button>
        <div class="mt-4 lg:sticky lg:top-24 lg:mt-0 lg:block" :class="filtersOpen ? 'block' : 'hidden'">
          <ProductFilters />
        </div>
      </aside>

      <div>
        <p v-if="result" class="mb-6 text-sm text-ink-muted" data-test="result-count" aria-live="polite">{{ result.meta.total }} sản phẩm</p>

        <div v-if="failed" class="card p-8 text-center">
          <p>Không tải được danh sách sản phẩm. Kiểm tra kết nối mạng rồi thử lại.</p>
          <button class="btn-secondary mt-4" @click="load">Tải lại</button>
        </div>

        <div v-else-if="result && result.data.length === 0 && !loading" class="card p-10 text-center" data-test="empty">
          <h2 class="text-2xl">Chưa có sản phẩm phù hợp</h2>
          <p class="mx-auto mt-2 max-w-md text-ink-muted">Thử bỏ bớt bộ lọc, hoặc mô tả điều bạn cần để trợ lý gợi ý loại chè gần nhất.</p>
          <div class="mt-6 flex flex-wrap justify-center gap-3">
            <button class="btn-primary" @click="ui.openChat(searchTerm)"><Icon name="chat" :size="18" />Hỏi trợ lý AI</button>
            <RouterLink :to="gift ? '/qua-bieu' : '/san-pham'" class="btn-secondary">Xóa bộ lọc</RouterLink>
          </div>
        </div>

        <div v-else class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3" :class="{ 'opacity-60': loading && result }">
          <template v-if="!result">
            <div v-for="i in 6" :key="i" class="aspect-[3/5] animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
          </template>
          <ProductCard v-for="p in result?.data ?? []" :key="p.id" :product="p" />
        </div>

        <nav v-if="pages.length" class="mt-12 flex justify-center gap-2" aria-label="Phân trang">
          <template v-for="(p, i) in pages" :key="p">
            <span v-if="i > 0 && p - pages[i - 1] > 1" class="px-2 py-2 text-ink-muted">…</span>
            <button
              type="button"
              class="chip size-11 px-0"
              :class="{ 'chip-on': p === result?.meta.current_page }"
              :aria-current="p === result?.meta.current_page ? 'page' : undefined"
              @click="goPage(p)"
            >
              {{ p }}
            </button>
          </template>
        </nav>
      </div>
    </div>
  </div>
</template>
