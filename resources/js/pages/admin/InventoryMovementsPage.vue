<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '@/api/client';
import { dateTime } from '@/format';
import DataTable from '@/components/admin/DataTable.vue';
import Pager from '@/components/admin/Pager.vue';

interface Mv { id: number; type: string; quantity: number; on_hand_after: number; reserved_after: number; reference: string | null; note: string | null; actor: string | null; created_at: string }
const TYPE: Record<string, string> = { receive: 'Nhập kho', issue: 'Xuất kho', adjust: 'Điều chỉnh', reserve: 'Giữ hàng', release: 'Trả lại giữ', commit: 'Xuất bán', return: 'Hàng trả về' };
const route = useRoute();
const rows = ref<Mv[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const page = ref(1);

async function load() {
  loading.value = true;
  try {
    const r = await api.get<{ data: Mv[]; meta: typeof meta.value }>(`/admin/inventory/${route.params.variantId}/movements`, { page: page.value });
    rows.value = r.data;
    meta.value = r.meta;
  } finally {
    loading.value = false;
  }
}
watch([() => route.params.variantId, page], load, { immediate: true });
</script>

<template>
  <RouterLink to="/quan-tri/ton-kho" class="text-sm text-tea-700 hover:underline">Tồn kho</RouterLink>
  <h1 class="mt-1 text-3xl">Lịch sử biến động kho</h1>
  <div class="mt-6">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      empty="Chưa có biến động nào."
      :columns="[
        { key: 'created_at', label: 'Thời gian' },
        { key: 'type', label: 'Loại' },
        { key: 'quantity', label: 'Thay đổi', align: 'right' },
        { key: 'on_hand_after', label: 'Tồn sau', align: 'right' },
        { key: 'note', label: 'Ghi chú' },
        { key: 'actor', label: 'Người thực hiện' },
      ]"
    >
      <template #cell-created_at="{ row }">{{ dateTime(row.created_at) }}</template>
      <template #cell-type="{ row }">{{ TYPE[row.type] ?? row.type }}</template>
      <template #cell-quantity="{ row }"><span :class="row.quantity < 0 ? 'text-danger' : 'text-tea-700'">{{ row.quantity > 0 ? '+' : '' }}{{ row.quantity }}</span></template>
      <template #cell-note="{ row }">{{ row.note }}<span v-if="row.reference" class="text-ink-muted"> ({{ row.reference }})</span></template>
    </DataTable>
    <Pager :meta="meta" @go="(p) => (page = p)" />
  </div>
</template>
