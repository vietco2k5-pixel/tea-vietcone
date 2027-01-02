<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, firstError } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import DataTable from '@/components/admin/DataTable.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import Pager from '@/components/admin/Pager.vue';

interface Row { variant_id: number; sku: string; label: string; product: { id: number; name: string }; on_hand: number; reserved: number; available: number; low_stock_threshold: number }
type Action = 'receive' | 'issue' | 'adjust';
const ACTION_LABEL: Record<Action, string> = { receive: 'Nhập kho', issue: 'Xuất kho', adjust: 'Điều chỉnh tồn' };

const route = useRoute();
const router = useRouter();
const ui = useUiStore();
const rows = ref<Row[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const q = ref((route.query.q as string) ?? '');
const lowOnly = ref(route.query.low_stock === '1');

async function load() {
  loading.value = true;
  try {
    const r = await api.get<{ data: Row[]; meta: typeof meta.value }>('/admin/inventory', { q: route.query.q as string, low_stock: route.query.low_stock as string, page: route.query.page as string });
    rows.value = r.data;
    meta.value = r.meta;
  } finally {
    loading.value = false;
  }
}
watch(() => route.query, load, { immediate: true });
const apply = () => router.replace({ query: { q: q.value || undefined, low_stock: lowOnly.value ? '1' : undefined } });

const act = reactive<{ row: Row | null; type: Action; quantity: number; error: string; busy: boolean }>({ row: null, type: 'receive', quantity: 1, error: '', busy: false });
function open(row: Row, type: Action) {
  Object.assign(act, { row, type, quantity: type === 'adjust' ? row.on_hand : 1, error: '', busy: false });
}
const reasonLabel = computed(() => (act.type === 'receive' ? 'Ghi chú (ví dụ: số phiếu nhập)' : act.type === 'issue' ? 'Lý do xuất kho' : 'Lý do điều chỉnh'));
async function confirm(note: string) {
  if (!act.row) return;
  act.busy = true;
  act.error = '';
  try {
    const body = act.type === 'adjust' ? { on_hand: act.quantity, expected_on_hand: act.row.on_hand, reason: note } : { quantity: act.quantity, note };
    const r = await api.post<{ data: Row }>(`/admin/inventory/${act.row.variant_id}/${act.type}`, body);
    rows.value = rows.value.map((x) => (x.variant_id === r.data.variant_id ? r.data : x));
    ui.toast(`${ACTION_LABEL[act.type]}: ${r.data.sku} còn ${r.data.on_hand}.`);
    act.row = null;
  } catch (e) {
    act.error = firstError(e, 'quantity') ?? firstError(e, 'on_hand') ?? firstError(e, 'reason') ?? firstError(e, 'note') ?? (e as Error).message;
  } finally {
    act.busy = false;
  }
}
</script>

<template>
  <h1 class="text-2xl sm:text-3xl">Tồn kho</h1>
  <form class="mt-6 flex flex-wrap items-center gap-3" @submit.prevent="apply">
    <input v-model="q" type="search" class="field max-w-xs" placeholder="SKU hoặc tên sản phẩm" aria-label="Tìm biến thể" />
    <label class="flex items-center gap-2 text-sm"><input v-model="lowOnly" type="checkbox" class="size-4 accent-tea-700" @change="apply" />Chỉ hiện sắp hết hàng</label>
    <button class="btn-secondary">Tìm</button>
  </form>
  <div class="mt-4">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="variant_id"
      :columns="[
        { key: 'sku', label: 'SKU' },
        { key: 'product', label: 'Sản phẩm' },
        { key: 'on_hand', label: 'Tồn thực', align: 'right' },
        { key: 'reserved', label: 'Đang giữ', align: 'right' },
        { key: 'available', label: 'Khả dụng', align: 'right' },
        { key: 'actions', label: '', align: 'right' },
      ]"
    >
      <template #cell-sku="{ row }"><span class="font-mono text-xs">{{ row.sku }}</span></template>
      <template #cell-product="{ row }">{{ row.product.name }} <span class="text-ink-muted">({{ row.label }})</span></template>
      <template #cell-available="{ row }">
        <span :class="row.available <= row.low_stock_threshold ? 'font-semibold text-sun-600' : ''">{{ row.available }}</span>
      </template>
      <template #cell-actions="{ row }">
        <div class="flex justify-end gap-1 whitespace-nowrap">
          <button class="btn-ghost px-2.5 py-1" :data-test="`receive-${row.sku}`" @click="open(row, 'receive')">Nhập</button>
          <button class="btn-ghost px-2.5 py-1" @click="open(row, 'issue')">Xuất</button>
          <button class="btn-ghost px-2.5 py-1" @click="open(row, 'adjust')">Điều chỉnh</button>
          <RouterLink :to="`/quan-tri/ton-kho/${row.variant_id}`" class="btn-ghost px-2.5 py-1">Lịch sử</RouterLink>
        </div>
      </template>
    </DataTable>
    <Pager :meta="meta" @go="(p) => router.replace({ query: { ...route.query, page: String(p) } })" />
  </div>

  <ConfirmDialog
    :open="!!act.row"
    :title="`${ACTION_LABEL[act.type]} ${act.row?.sku ?? ''}`"
    :message="act.row ? `${act.row.product.name}. Tồn hiện tại ${act.row.on_hand}, khả dụng ${act.row.available}.` : ''"
    :confirm-label="ACTION_LABEL[act.type]"
    :reason-label="act.type === 'receive' ? undefined : reasonLabel"
    :busy="act.busy"
    :error="act.error"
    @confirm="confirm($event || 'Nhập kho')"
    @cancel="act.row = null"
  >
    <div class="mt-4">
      <label for="act-qty" class="label">{{ act.type === 'adjust' ? 'Tồn thực tế sau kiểm kê' : 'Số lượng' }}</label>
      <input id="act-qty" v-model.number="act.quantity" type="number" :min="act.type === 'adjust' ? 0 : 1" class="field" data-test="inventory-qty" />
    </div>
  </ConfirmDialog>
</template>
