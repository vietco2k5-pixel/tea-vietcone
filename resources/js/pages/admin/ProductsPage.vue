<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import { money, PRODUCT_STATUS } from '@/format';
import DataTable from '@/components/admin/DataTable.vue';
import Pager from '@/components/admin/Pager.vue';
import Icon from '@/components/ui/Icon.vue';

interface Row { id: number; name: string; slug: string; status: string; image: string | null; category?: { name: string }; variants: { sku: string; price: number; available: number }[] }
const route = useRoute();
const router = useRouter();
const rows = ref<Row[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const q = ref((route.query.q as string) ?? '');
const status = ref((route.query.status as string) ?? '');

async function load() {
  loading.value = true;
  try {
    const r = await api.get<{ data: Row[]; meta: typeof meta.value }>('/admin/products', { q: route.query.q as string, status: route.query.status as string, page: route.query.page as string });
    rows.value = r.data;
    meta.value = r.meta;
    picked.value = [];
  } finally {
    loading.value = false;
  }
}
watch(() => route.query, load, { immediate: true });
const apply = () => router.replace({ query: { q: q.value || undefined, status: status.value || undefined } });

/* Gỡ sản phẩm: chưa có đơn thì xóa hẳn, đã có đơn thì "Ngừng bán", trừ khi quản trị viên chọn xóa hẳn. */
const ui = useUiStore();
const picked = ref<number[]>([]);
/* Sản phẩm đang hỏi xác nhận xóa: các dòng đã tích, hoặc một dòng khi bấm nút Xóa của dòng đó. */
const target = ref<Row[]>([]);
const permanent = ref(false);
const removing = ref(false);
const removeError = ref('');
const allPicked = computed({
  get: () => rows.value.length > 0 && rows.value.every((r) => picked.value.includes(r.id)),
  set: (on) => (picked.value = on ? rows.value.map((r) => r.id) : []),
});
function askRemove(list: Row[]) {
  removeError.value = '';
  permanent.value = false;
  target.value = list;
}
async function removeTarget() {
  removing.value = true;
  removeError.value = '';
  try {
    const { data } = await api.post<{ data: { deleted: number; deactivated: number } }>('/admin/products/remove', { ids: target.value.map((r) => r.id), permanent: permanent.value });
    const parts = [data.deleted && `Đã xóa ${data.deleted} sản phẩm.`, data.deactivated && `${data.deactivated} sản phẩm ${permanent.value ? 'còn đơn của khách đang xử lý hoặc còn hạn trả hàng' : 'đã có đơn'} nên chuyển sang Ngừng bán.`];
    ui.toast(parts.filter(Boolean).join(' '));
    target.value = [];
    await load();
  } catch (e) {
    removeError.value = e instanceof ApiError ? e.message : 'Không gỡ được sản phẩm, vui lòng thử lại.';
  } finally {
    removing.value = false;
  }
}

const prices = (r: Row) => (r.variants.length ? money(Math.min(...r.variants.map((v) => v.price))) : '–');
const codes = (r: Row) => r.variants.map((v) => v.sku).join(', ') || '–';
const stock = (r: Row) => r.variants.reduce((s, v) => s + v.available, 0);
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl sm:text-3xl">Sản phẩm</h1>
    <RouterLink to="/quan-tri/san-pham/moi" class="btn-primary" data-test="product-new"><Icon name="plus" :size="18" />Thêm sản phẩm</RouterLink>
  </div>
  <form class="mt-6 flex flex-wrap gap-3" @submit.prevent="apply">
    <input v-model="q" type="search" class="field max-w-xs" placeholder="Tên hoặc mã sản phẩm" aria-label="Tìm sản phẩm" />
    <select v-model="status" class="field w-auto" aria-label="Trạng thái" @change="apply">
      <option value="">Mọi trạng thái</option>
      <option v-for="(l, k) in PRODUCT_STATUS" :key="k" :value="k">{{ l }}</option>
    </select>
    <button class="btn-secondary">Tìm</button>
  </form>
  <div v-if="rows.length" class="mt-4 flex min-h-11 flex-wrap items-center gap-4 text-sm">
    <label class="flex items-center gap-2"><input v-model="allPicked" type="checkbox" class="size-4 accent-tea-700" data-test="pick-all" />Chọn cả trang</label>
    <button v-if="picked.length" type="button" class="btn-ghost text-danger" data-test="products-remove" @click="askRemove(rows.filter((r) => picked.includes(r.id)))">
      <Icon name="trash" :size="18" />Xóa {{ picked.length }} sản phẩm
    </button>
  </div>
  <ConfirmDialog
    :open="target.length > 0" danger :title="target.length === 1 ? `Xóa ${target[0].name}?` : `Xóa ${target.length} sản phẩm?`" confirm-label="Xóa sản phẩm" :busy="removing" :error="removeError"
    message="Sản phẩm chưa có đơn sẽ bị xóa hẳn cùng biến thể và tồn kho, không khôi phục được. Ảnh đã tải lên vẫn ở trong kho ảnh. Sản phẩm đã có đơn chỉ chuyển sang Ngừng bán để giữ lịch sử đơn."
    @confirm="removeTarget" @cancel="target = []"
  >
    <label class="mt-4 flex cursor-pointer gap-3 rounded-[10px] border border-paper-200 p-3 text-sm has-[:checked]:border-danger">
      <input v-model="permanent" type="checkbox" class="mt-0.5 size-4 shrink-0 accent-danger" data-test="remove-permanent" />
      <span><b class="font-semibold">Xóa hẳn cả sản phẩm đã có đơn.</b> Không khôi phục được. Đơn cũ vẫn giữ tên và giá sản phẩm. Sản phẩm trong đơn của khách đang xử lý hoặc còn hạn trả hàng thì chỉ ngừng bán.</span>
    </label>
  </ConfirmDialog>
  <div class="mt-2">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      :columns="[
        { key: 'name', label: 'Sản phẩm' },
        { key: 'sku', label: 'Mã' },
        { key: 'category', label: 'Danh mục' },
        { key: 'price', label: 'Giá từ', align: 'right' },
        { key: 'stock', label: 'Khả dụng', align: 'right' },
        { key: 'status', label: 'Trạng thái' },
        { key: 'actions', label: 'Thao tác', align: 'right' },
      ]"
    >
      <template #cell-name="{ row }">
        <div class="flex items-center gap-3">
        <input v-model="picked" type="checkbox" :value="row.id" class="size-4 shrink-0 accent-tea-700" :aria-label="`Chọn ${row.name}`" data-test="pick" />
        <RouterLink :to="`/quan-tri/san-pham/${row.id}`" class="flex items-center gap-3 font-medium text-tea-900 hover:underline">
          <img v-if="row.image" :src="row.image" alt="" class="size-10 rounded-lg object-cover" />
          <span v-else class="size-10 rounded-lg bg-leaf-100" />
          {{ row.name }}
        </RouterLink>
        </div>
      </template>
      <template #cell-sku="{ row }"><span class="font-mono text-xs">{{ codes(row) }}</span></template>
      <template #cell-category="{ row }">{{ row.category?.name }}</template>
      <template #cell-price="{ row }">{{ prices(row) }}</template>
      <template #cell-stock="{ row }">{{ stock(row) }}</template>
      <template #cell-status="{ row }">{{ PRODUCT_STATUS[row.status] }}</template>
      <template #cell-actions="{ row }">
        <div class="flex justify-end gap-2">
          <RouterLink :to="`/quan-tri/san-pham/${row.id}`" class="btn-secondary px-4 py-1.5" :aria-label="`Sửa ${row.name}`" data-test="product-edit">Sửa</RouterLink>
          <button type="button" class="btn-ghost px-4 py-1.5 text-danger" :aria-label="`Xóa ${row.name}`" data-test="product-remove" @click="askRemove([row])">Xóa</button>
        </div>
      </template>
    </DataTable>
    <Pager :meta="meta" @go="(p) => router.replace({ query: { ...route.query, page: String(p) } })" />
  </div>
</template>
