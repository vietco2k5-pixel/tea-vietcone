<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, ApiError } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import { useForm } from '@/composables/useForm';
import DataTable from '@/components/admin/DataTable.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import TextField from '@/components/form/TextField.vue';
import Icon from '@/components/ui/Icon.vue';

interface Cat { id: number; name: string; slug: string; description: string | null; is_active: boolean; sort_order: number; products_count: number }
const ui = useUiStore();
const rows = ref<Cat[]>([]);
const loading = ref(true);
const editing = ref<number | 'new' | null>(null);
const toDelete = ref<Cat | null>(null);
const deleteError = ref('');
const { data, errors, message, busy, submit } = useForm({ name: '', slug: '', description: '', is_active: true, sort_order: 0 });

async function load() {
  loading.value = true;
  rows.value = (await api.get<{ data: Cat[] }>('/admin/categories')).data;
  loading.value = false;
}
onMounted(load);

function edit(c?: Cat) {
  Object.assign(data, c ? { name: c.name, slug: c.slug, description: c.description ?? '', is_active: c.is_active, sort_order: c.sort_order } : { name: '', slug: '', description: '', is_active: true, sort_order: 0 });
  errors.value = {};
  editing.value = c ? c.id : 'new';
}
async function save() {
  const id = editing.value;
  const payload = { ...data, slug: data.slug || null, description: data.description || null };
  const ok = await submit(async () => {
    if (id === 'new') await api.post('/admin/categories', payload);
    else await api.patch(`/admin/categories/${id}`, payload);
    return true;
  });
  if (ok) {
    editing.value = null;
    ui.toast(id === 'new' ? 'Đã thêm danh mục.' : 'Đã lưu danh mục.');
    load();
  }
}
async function confirmDelete() {
  if (!toDelete.value) return;
  try {
    await api.delete(`/admin/categories/${toDelete.value.id}`);
    toDelete.value = null;
    ui.toast('Đã xóa danh mục.');
    load();
  } catch (e) {
    deleteError.value = e instanceof ApiError ? e.message : 'Không xóa được danh mục.';
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl sm:text-3xl">Danh mục</h1>
    <button class="btn-primary" data-test="category-new" @click="edit()"><Icon name="plus" :size="18" />Thêm danh mục</button>
  </div>

  <form v-if="editing !== null" class="card mt-6 grid gap-4 p-5 ring-1 ring-paper-200 sm:grid-cols-2" novalidate @submit.prevent="save">
    <TextField id="name" v-model="data.name" label="Tên danh mục" :error="errors.name" required />
    <TextField id="slug" v-model="data.slug" label="Đường dẫn (để trống để tự tạo)" :error="errors.slug" />
    <div class="sm:col-span-2">
      <label class="label" for="description">Mô tả</label>
      <textarea id="description" v-model="data.description" rows="2" class="field" />
    </div>
    <div>
      <label class="label" for="sort_order">Thứ tự hiển thị</label>
      <input id="sort_order" v-model.number="data.sort_order" type="number" min="0" class="field" />
    </div>
    <label class="flex items-center gap-2 self-end pb-3 text-sm"><input v-model="data.is_active" type="checkbox" class="size-4 accent-tea-700" />Hiển thị trên cửa hàng</label>
    <p v-if="message" class="field-error sm:col-span-2">{{ message }}</p>
    <div class="flex gap-2 sm:col-span-2">
      <button type="submit" class="btn-primary" :disabled="busy" data-test="category-save">Lưu danh mục</button>
      <button type="button" class="btn-ghost" @click="editing = null">Hủy</button>
    </div>
  </form>

  <div class="mt-6">
    <DataTable
      :rows="rows"
      :loading="loading"
      row-key="id"
      :columns="[
        { key: 'name', label: 'Tên' },
        { key: 'slug', label: 'Đường dẫn' },
        { key: 'products_count', label: 'Sản phẩm', align: 'right' },
        { key: 'is_active', label: 'Trạng thái' },
        { key: 'actions', label: '', align: 'right' },
      ]"
    >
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
    title="Xóa danh mục?"
    :message="toDelete ? `Danh mục “${toDelete.name}” sẽ bị xóa. Danh mục còn sản phẩm thì không xóa được, hãy ẩn danh mục thay vì xóa.` : ''"
    confirm-label="Xóa danh mục"
    danger
    :error="deleteError"
    @confirm="confirmDelete"
    @cancel="toDelete = null"
  />
</template>
