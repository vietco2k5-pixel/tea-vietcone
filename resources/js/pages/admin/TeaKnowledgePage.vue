<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import { useForm } from '@/composables/useForm';
import { TEA_TYPES } from '@/format';
import DataTable from '@/components/admin/DataTable.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import TextField from '@/components/form/TextField.vue';
import Icon from '@/components/ui/Icon.vue';

interface Entry { id: number; topic: string; tea_type: string | null; title: string; content: string; keywords: string; is_active: boolean }
const TOPICS: Record<string, string> = { brewing: 'Cách pha', storage: 'Bảo quản', general: 'Kiến thức chung' };

const ui = useUiStore();
const rows = ref<Entry[]>([]);
const loading = ref(true);
const editing = ref<number | 'new' | null>(null);
const toDelete = ref<Entry | null>(null);
const deleteError = ref('');
const blank = () => ({ topic: 'brewing', tea_type: '', title: '', content: '', keywords: '', is_active: true });
const { data, errors, message, busy, submit } = useForm(blank());

async function load() {
  loading.value = true;
  rows.value = (await api.get<{ data: Entry[] }>('/admin/tea-knowledge')).data;
  loading.value = false;
}
onMounted(load);

function edit(e?: Entry) {
  Object.assign(data, e ? { topic: e.topic, tea_type: e.tea_type ?? '', title: e.title, content: e.content, keywords: e.keywords, is_active: e.is_active } : blank());
  errors.value = {};
  editing.value = e ? e.id : 'new';
}
async function save() {
  const id = editing.value;
  const payload = { ...data, tea_type: data.tea_type || null };
  const ok = await submit(async () => {
    if (id === 'new') await api.post('/admin/tea-knowledge', payload);
    else await api.patch(`/admin/tea-knowledge/${id}`, payload);
    return true;
  });
  if (ok) {
    editing.value = null;
    ui.toast(id === 'new' ? 'Đã thêm mục kiến thức.' : 'Đã lưu mục kiến thức.');
    load();
  }
}
async function confirmDelete() {
  if (!toDelete.value) return;
  try {
    await api.delete(`/admin/tea-knowledge/${toDelete.value.id}`);
    toDelete.value = null;
    ui.toast('Đã xóa mục kiến thức.');
    load();
  } catch (e) {
    deleteError.value = e instanceof ApiError ? e.message : 'Không xóa được mục kiến thức.';
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-2xl sm:text-3xl">Kiến thức chè</h1>
      <p class="mt-1 text-sm text-ink-muted">Trang “Cách pha chè” và trợ lý tư vấn chỉ dùng các mục đang hiển thị ở đây.</p>
    </div>
    <button class="btn-primary" data-test="knowledge-new" @click="edit()"><Icon name="plus" :size="18" />Thêm mục</button>
  </div>

  <form v-if="editing !== null" class="card mt-6 grid gap-4 p-5 ring-1 ring-paper-200 sm:grid-cols-2" novalidate @submit.prevent="save">
    <div>
      <label class="label" for="topic">Chủ đề</label>
      <select id="topic" v-model="data.topic" class="field">
        <option v-for="(label, key) in TOPICS" :key="key" :value="key">{{ label }}</option>
      </select>
      <p v-if="errors.topic" class="field-error">{{ errors.topic }}</p>
    </div>
    <div>
      <label class="label" for="tea_type">Loại chè</label>
      <select id="tea_type" v-model="data.tea_type" class="field">
        <option value="">Áp dụng chung</option>
        <option v-for="(label, key) in TEA_TYPES" :key="key" :value="key">{{ label }}</option>
      </select>
      <p v-if="errors.tea_type" class="field-error">{{ errors.tea_type }}</p>
    </div>
    <div class="sm:col-span-2"><TextField id="title" v-model="data.title" label="Tiêu đề" :error="errors.title" required /></div>
    <div class="sm:col-span-2">
      <label class="label" for="content">Nội dung</label>
      <textarea id="content" v-model="data.content" rows="6" class="field" />
      <p v-if="errors.content" class="field-error">{{ errors.content }}</p>
    </div>
    <div class="sm:col-span-2"><TextField id="keywords" v-model="data.keywords" label="Từ khóa (cách nhau bởi dấu phẩy)" :error="errors.keywords" /></div>
    <label class="flex items-center gap-2 text-sm"><input v-model="data.is_active" type="checkbox" class="size-4 accent-tea-700" />Hiển thị và cho trợ lý dùng</label>
    <p v-if="message" class="field-error sm:col-span-2">{{ message }}</p>
    <div class="flex gap-2 sm:col-span-2">
      <button type="submit" class="btn-primary" :disabled="busy" data-test="knowledge-save">Lưu mục kiến thức</button>
      <button type="button" class="btn-ghost" @click="editing = null">Hủy</button>
    </div>
  </form>

  <div class="mt-6">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      :columns="[
        { key: 'title', label: 'Tiêu đề' },
        { key: 'topic', label: 'Chủ đề' },
        { key: 'tea_type', label: 'Loại chè' },
        { key: 'is_active', label: 'Trạng thái' },
        { key: 'actions', label: '', align: 'right' },
      ]"
    >
      <template #cell-topic="{ row }">{{ TOPICS[row.topic] ?? row.topic }}</template>
      <template #cell-tea_type="{ row }">{{ row.tea_type ? TEA_TYPES[row.tea_type] ?? row.tea_type : 'Chung' }}</template>
      <template #cell-is_active="{ row }">
        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="row.is_active ? 'bg-leaf-100 text-tea-900' : 'bg-paper-200 text-ink-muted'">
          {{ row.is_active ? 'Hiển thị' : 'Đang ẩn' }}
        </span>
      </template>
      <template #cell-actions="{ row }">
        <button class="btn-ghost px-3 py-1" @click="edit(row)">Sửa</button>
        <button class="btn-ghost px-3 py-1 text-danger" @click="(toDelete = row), (deleteError = '')">Xóa</button>
      </template>
    </DataTable>
  </div>

  <ConfirmDialog
    :open="!!toDelete"
    title="Xóa mục kiến thức?"
    :message="toDelete ? `Mục “${toDelete.title}” sẽ bị xóa và trợ lý sẽ không dùng nội dung này nữa.` : ''"
    confirm-label="Xóa mục"
    danger
    :error="deleteError"
    @confirm="confirmDelete"
    @cancel="toDelete = null"
  />
</template>
