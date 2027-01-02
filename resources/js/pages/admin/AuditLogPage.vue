<script setup lang="ts">
import { ref, watch } from 'vue';
import { api } from '@/api/client';
import { dateTime } from '@/format';
import DataTable from '@/components/admin/DataTable.vue';
import Pager from '@/components/admin/Pager.vue';

interface Log { id: number; action: string; subject_type: string | null; subject_id: number | null; changes: Record<string, unknown> | null; ip: string | null; actor: { name: string; email: string } | null; created_at: string }
const ACTIONS: Record<string, string> = {
  'category.': 'Danh mục', 'product.': 'Sản phẩm', 'variant.': 'Biến thể', 'product_image.': 'Ảnh', 'inventory.': 'Tồn kho', 'customer.': 'Khách hàng', 'contact.': 'Liên hệ',
};
const rows = ref<Log[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const action = ref('');
const page = ref(1);

async function load() {
  loading.value = true;
  try {
    const r = await api.get<{ data: Log[]; meta: typeof meta.value }>('/admin/audit-logs', { action: action.value, page: page.value });
    rows.value = r.data;
    meta.value = r.meta;
  } finally {
    loading.value = false;
  }
}
watch(action, () => (page.value = 1)); // đặt trước để đổi bộ lọc chỉ tải một lần, từ trang 1
watch([action, page], load, { immediate: true });
const summary = (c: Record<string, unknown> | null) => (c ? Object.entries(c).map(([k, v]) => `${k}: ${v === null || v === '' ? '(trống)' : typeof v === 'object' ? JSON.stringify(v) : v}`).join('; ') : '');
</script>

<template>
  <h1 class="text-2xl sm:text-3xl">Nhật ký thao tác</h1>
  <div class="mt-6">
    <select v-model="action" class="field w-auto" aria-label="Lọc theo nhóm thao tác">
      <option value="">Mọi thao tác</option>
      <option v-for="(l, k) in ACTIONS" :key="k" :value="k">{{ l }}</option>
    </select>
  </div>
  <div class="mt-4">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      :columns="[
        { key: 'created_at', label: 'Thời gian' },
        { key: 'actor', label: 'Người thực hiện' },
        { key: 'action', label: 'Thao tác' },
        { key: 'subject', label: 'Đối tượng' },
        { key: 'changes', label: 'Chi tiết' },
      ]"
    >
      <template #cell-created_at="{ row }"><span class="whitespace-nowrap">{{ dateTime(row.created_at) }}</span></template>
      <template #cell-actor="{ row }">{{ row.actor?.name ?? 'Hệ thống' }}</template>
      <template #cell-action="{ row }"><span class="font-mono text-xs">{{ row.action }}</span></template>
      <template #cell-subject="{ row }">{{ row.subject_type }} #{{ row.subject_id }}</template>
      <template #cell-changes="{ row }"><span class="line-clamp-2 max-w-md text-xs text-ink-muted" :title="summary(row.changes)">{{ summary(row.changes) }}</span></template>
    </DataTable>
    <Pager :meta="meta" @go="(p) => (page = p)" />
  </div>
</template>
