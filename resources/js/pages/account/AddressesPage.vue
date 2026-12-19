<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import type { Address } from '@/types';
import { useUiStore } from '@/stores/ui';
import { useForm } from '@/composables/useForm';
import TextField from '@/components/form/TextField.vue';
import Icon from '@/components/ui/Icon.vue';

/** Sổ địa chỉ (UC-03), theo mô hình hành chính 2 cấp: tỉnh/thành và phường/xã. */
const ui = useUiStore();
const addresses = ref<Address[]>([]);
const provinces = ref<{ code: string; name: string }[]>([]);
const loading = ref(true);
const editing = ref<number | 'new' | null>(null);
const blank = { recipient_name: '', phone: '', province_code: '', ward: '', street: '', is_default: false };
const { data, errors, message, busy, submit } = useForm({ ...blank });

async function refresh() {
  addresses.value = (await api.get<{ data: Address[] }>('/account/addresses')).data;
}
onMounted(async () => {
  try {
    const [, p] = await Promise.all([refresh(), api.get<{ data: { code: string; name: string }[] }>('/provinces')]);
    provinces.value = p.data;
  } finally {
    loading.value = false;
  }
});

function startNew() {
  Object.assign(data, blank, { is_default: addresses.value.length === 0 });
  errors.value = {};
  editing.value = 'new';
}
function startEdit(a: Address) {
  Object.assign(data, { recipient_name: a.recipient_name, phone: a.phone, province_code: a.province_code, ward: a.ward, street: a.street, is_default: a.is_default });
  errors.value = {};
  editing.value = a.id;
}

async function save() {
  const id = editing.value;
  const ok = await submit(async (d) => {
    if (id === 'new') await api.post('/account/addresses', d);
    else await api.patch(`/account/addresses/${id}`, d);
    return true;
  });
  if (ok) {
    editing.value = null;
    await refresh();
    ui.toast(id === 'new' ? 'Đã thêm địa chỉ.' : 'Đã lưu địa chỉ.');
  }
}
async function remove(a: Address) {
  if (!window.confirm(`Xóa địa chỉ của ${a.recipient_name}?`)) return;
  await api.delete(`/account/addresses/${a.id}`);
  await refresh();
  ui.toast('Đã xóa địa chỉ.');
}
async function makeDefault(a: Address) {
  await api.post(`/account/addresses/${a.id}/default`);
  await refresh();
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-2xl">Sổ địa chỉ</h2>
    <button v-if="editing === null" type="button" class="btn-secondary" data-test="address-new" @click="startNew"><Icon name="plus" :size="18" />Thêm địa chỉ</button>
  </div>

  <form v-if="editing !== null" class="mt-6 grid gap-4 rounded-2xl bg-leaf-50 p-5 sm:grid-cols-2" novalidate @submit.prevent="save">
    <TextField id="recipient_name" v-model="data.recipient_name" label="Người nhận" autocomplete="name" :error="errors.recipient_name" required />
    <TextField id="phone" v-model="data.phone" label="Số điện thoại" type="tel" autocomplete="tel" :error="errors.phone" required />
    <div>
      <label for="province_code" class="label">Tỉnh/Thành phố</label>
      <select id="province_code" v-model="data.province_code" class="field" :aria-invalid="!!errors.province_code" required>
        <option value="" disabled>Chọn tỉnh/thành</option>
        <option v-for="p in provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
      </select>
      <p v-if="errors.province_code" class="field-error">{{ errors.province_code }}</p>
    </div>
    <TextField id="ward" v-model="data.ward" label="Phường/Xã" :error="errors.ward" required />
    <div class="sm:col-span-2">
      <TextField id="street" v-model="data.street" label="Số nhà, tên đường, thôn/xóm" autocomplete="street-address" :error="errors.street" required />
    </div>
    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input v-model="data.is_default" type="checkbox" class="size-4 accent-tea-700" />Đặt làm địa chỉ mặc định</label>
    <p v-if="message" class="field-error sm:col-span-2" role="alert">{{ message }}</p>
    <div class="flex gap-3 sm:col-span-2">
      <button type="submit" class="btn-primary" :disabled="busy">Lưu địa chỉ</button>
      <button type="button" class="btn-ghost" @click="editing = null">Hủy</button>
    </div>
  </form>

  <p v-if="loading" class="mt-6 text-ink-muted">Đang tải…</p>
  <p v-else-if="!addresses.length && editing === null" class="mt-6 text-ink-muted">Bạn chưa lưu địa chỉ nào. Thêm một địa chỉ để đặt hàng nhanh hơn.</p>
  <ul v-else class="mt-6 divide-y divide-paper-200">
    <li v-for="a in addresses" :key="a.id" class="flex flex-wrap items-start justify-between gap-4 py-4">
      <div>
        <p class="font-semibold">
          {{ a.recipient_name }}, {{ a.phone }}
          <span v-if="a.is_default" class="ml-2 rounded-full bg-leaf-100 px-2.5 py-0.5 text-xs font-medium text-tea-900">Mặc định</span>
        </p>
        <p class="text-ink-muted">{{ a.full_address }}</p>
      </div>
      <div class="flex gap-1 text-sm">
        <button v-if="!a.is_default" type="button" class="btn-ghost px-3 py-1.5" @click="makeDefault(a)">Đặt mặc định</button>
        <button type="button" class="btn-ghost px-3 py-1.5" @click="startEdit(a)">Sửa</button>
        <button type="button" class="btn-ghost px-3 py-1.5 text-danger" @click="remove(a)">Xóa</button>
      </div>
    </li>
  </ul>
</template>
