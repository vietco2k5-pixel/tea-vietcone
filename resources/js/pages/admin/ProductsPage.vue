<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '@/api/client';
import { money, PRODUCT_STATUS } from '@/format';
import DataTable from '@/components/admin/DataTable.vue';
import Pager from '@/components/admin/Pager.vue';
import Icon from '@/components/ui/Icon.vue';

interface Row { id: number; name: string; slug: string; status: string; image: string | null; category?: { name: string }; variants: { price: number; available: number }[] }
const route = useRoute();
const router = useRouter();
const rows = ref<Row[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const q = ref((route.query.q as string) ?? '');
const status = ref((route.query.status as string) ?? '');

async function load() {
  loading.value = true;
  const r = await api.get<{ data: Row[]; meta: typeof meta.value }>('/admin/products', { q: route.query.q as string, status: route.query.status as string, page: route.query.page as string });
  rows.value = r.data;
  meta.value = r.meta;
  loading.value = false;
}
watch(() => route.query, load, { immediate: true });
const apply = () => router.replace({ query: { q: q.value || undefined, status: status.value || undefined } });
const prices = (r: Row) => (r.variants.length ? money(Math.min(...r.variants.map((v) => v.price))) : '–');
const stock = (r: Row) => r.variants.reduce((s, v) => s + v.available, 0);
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl sm:text-3xl">Sản phẩm</h1>
    <RouterLink to="/quan-tri/san-pham/moi" class="btn-primary" data-test="product-new"><Icon name="plus" :size="18" />Thêm sản phẩm</RouterLink>
  </div>
  <form class="mt-6 flex flex-wrap gap-3" @submit.prevent="apply">
    <input v-model="q" type="search" class="field max-w-xs" placeholder="Tên sản phẩm hoặc SKU" aria-label="Tìm sản phẩm" />
    <select v-model="status" class="field w-auto" aria-label="Trạng thái" @change="apply">
      <option value="">Mọi trạng thái</option>
      <option v-for="(l, k) in PRODUCT_STATUS" :key="k" :value="k">{{ l }}</option>
    </select>
    <button class="btn-secondary">Tìm</button>
  </form>
  <div class="mt-4">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      :columns="[
        { key: 'name', label: 'Sản phẩm' },
        { key: 'category', label: 'Danh mục' },
        { key: 'price', label: 'Giá từ', align: 'right' },
        { key: 'stock', label: 'Khả dụng', align: 'right' },
        { key: 'status', label: 'Trạng thái' },
      ]"
    >
      <template #cell-name="{ row }">
        <RouterLink :to="`/quan-tri/san-pham/${row.id}`" class="flex items-center gap-3 font-medium text-tea-900 hover:underline">
          <img v-if="row.image" :src="row.image" alt="" class="size-10 rounded-lg object-cover" />
          <span v-else class="size-10 rounded-lg bg-leaf-100" />
          {{ row.name }}
        </RouterLink>
      </template>
      <template #cell-category="{ row }">{{ row.category?.name }}</template>
      <template #cell-price="{ row }">{{ prices(row) }}</template>
      <template #cell-stock="{ row }">{{ stock(row) }}</template>
      <template #cell-status="{ row }">{{ PRODUCT_STATUS[row.status] }}</template>
    </DataTable>
    <Pager :meta="meta" @go="(p) => router.replace({ query: { ...route.query, page: String(p) } })" />
  </div>
</template>
