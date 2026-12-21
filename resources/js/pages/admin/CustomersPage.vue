<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@/api/client';
import { dateTime } from '@/format';
import { useUiStore } from '@/stores/ui';
import DataTable from '@/components/admin/DataTable.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import Pager from '@/components/admin/Pager.vue';

interface Customer { id: number; name: string; email: string; phone: string | null; status: 'active' | 'locked'; email_verified: boolean; locked_reason: string | null; created_at: string }
const route = useRoute();
const router = useRouter();
const ui = useUiStore();
const rows = ref<Customer[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const loading = ref(false);
const q = ref((route.query.q as string) ?? '');
const status = ref((route.query.status as string) ?? '');
const target = ref<Customer | null>(null);
const error = ref('');
const busy = ref(false);

async function load() {
  loading.value = true;
  const r = await api.get<{ data: Customer[]; meta: typeof meta.value }>('/admin/customers', { q: route.query.q as string, status: route.query.status as string, page: route.query.page as string });
  rows.value = r.data;
  meta.value = r.meta;
  loading.value = false;
}
watch(() => route.query, load, { immediate: true });
const apply = () => router.replace({ query: { q: q.value || undefined, status: status.value || undefined } });

function replaceRow(c: Customer) {
  rows.value = rows.value.map((x) => (x.id === c.id ? c : x));
}
async function lock(reason: string) {
  if (!target.value) return;
  busy.value = true;
  error.value = '';
  try {
    const r = await api.post<{ data: Customer }>(`/admin/customers/${target.value.id}/lock`, { reason });
    replaceRow(r.data);
    ui.toast(`Đã khóa tài khoản ${r.data.email}.`);
    target.value = null;
  } catch (e) {
    error.value = e instanceof ApiError ? e.message : 'Không khóa được tài khoản.';
  } finally {
    busy.value = false;
  }
}
async function unlock(c: Customer) {
  const r = await api.post<{ data: Customer }>(`/admin/customers/${c.id}/unlock`);
  replaceRow(r.data);
  ui.toast(`Đã mở khóa ${r.data.email}.`);
}
</script>

<template>
  <h1 class="text-2xl sm:text-3xl">Khách hàng</h1>
  <form class="mt-6 flex flex-wrap gap-3" @submit.prevent="apply">
    <input v-model="q" type="search" class="field max-w-xs" placeholder="Tên, email hoặc số điện thoại" aria-label="Tìm khách hàng" />
    <select v-model="status" class="field w-auto" aria-label="Trạng thái" @change="apply">
      <option value="">Mọi trạng thái</option>
      <option value="active">Đang hoạt động</option>
      <option value="locked">Đã khóa</option>
    </select>
    <button class="btn-secondary">Tìm</button>
  </form>
  <div class="mt-4">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      :columns="[
        { key: 'name', label: 'Khách hàng' },
        { key: 'phone', label: 'Điện thoại' },
        { key: 'created_at', label: 'Ngày đăng ký' },
        { key: 'status', label: 'Trạng thái' },
        { key: 'actions', label: '', align: 'right' },
      ]"
    >
      <template #cell-name="{ row }">
        <p class="font-medium">{{ row.name }}</p>
        <p class="text-xs text-ink-muted">{{ row.email }}<span v-if="!row.email_verified">, chưa xác minh email</span></p>
      </template>
      <template #cell-created_at="{ row }">{{ dateTime(row.created_at) }}</template>
      <template #cell-status="{ row }">
        <span v-if="row.status === 'locked'" class="rounded-full bg-danger/10 px-2.5 py-0.5 text-xs font-medium text-danger" :title="row.locked_reason ?? ''">Đã khóa</span>
        <span v-else class="rounded-full bg-leaf-100 px-2.5 py-0.5 text-xs font-medium text-tea-900">Hoạt động</span>
      </template>
      <template #cell-actions="{ row }">
        <button v-if="row.status === 'locked'" class="btn-ghost px-3 py-1" @click="unlock(row)">Mở khóa</button>
        <button v-else class="btn-ghost px-3 py-1 text-danger" @click="(target = row), (error = '')">Khóa</button>
      </template>
    </DataTable>
    <Pager :meta="meta" @go="(p) => router.replace({ query: { ...route.query, page: String(p) } })" />
  </div>
  <ConfirmDialog
    :open="!!target"
    title="Khóa tài khoản?"
    :message="target ? `${target.name} (${target.email}) sẽ bị đăng xuất khỏi mọi thiết bị và không đăng nhập được cho tới khi được mở khóa.` : ''"
    confirm-label="Khóa tài khoản"
    reason-label="Lý do khóa"
    danger
    :busy="busy"
    :error="error"
    @confirm="lock"
    @cancel="target = null"
  />
</template>
