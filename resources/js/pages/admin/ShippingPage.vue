<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { api, errorMessage } from '@/api/client';
import { money } from '@/format';
import { useUiStore } from '@/stores/ui';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import CarrierPanel from '@/components/admin/CarrierPanel.vue';

/** FR-25: khu vực giao hàng (tỉnh/thành, phí, COD) và ngưỡng miễn phí vận chuyển. Đơn đã đặt giữ phí cũ. */
interface Zone { id: number; name: string; shipping_fee: number; cod_enabled: boolean; is_active: boolean; province_codes: string[] }
interface Province { code: string; name: string }
const ui = useUiStore();
const zones = ref<Zone[]>([]);
const provinces = ref<Province[]>([]);
const settings = reactive({ free_shipping_enabled: false, free_shipping_threshold: 0 });
const editing = ref<Zone | null>(null);
const form = reactive({ name: '', shipping_fee: 30000, cod_enabled: true, is_active: true, province_codes: [] as string[] });
const error = ref('');
const busy = ref(false);
const deleting = ref<Zone | null>(null);
const provinceName = computed(() => Object.fromEntries(provinces.value.map((p) => [p.code, p.name])));
/** Tỉnh đã thuộc khu vực khác thì không chọn được (mỗi tỉnh một khu vực). */
const takenBy = computed(() => {
  const m: Record<string, string> = {};
  zones.value.forEach((z) => z.id !== editing.value?.id && z.province_codes.forEach((c) => (m[c] = z.name)));
  return m;
});
const uncovered = computed(() => provinces.value.filter((p) => !zones.value.some((z) => z.province_codes.includes(p.code))));

onMounted(async () => {
  const [z, p, s] = await Promise.all([
    api.get<{ data: Zone[] }>('/admin/shipping-zones'),
    api.get<{ data: Province[] }>('/provinces'),
    api.get<{ data: typeof settings }>('/admin/shipping-settings'),
  ]);
  zones.value = z.data;
  provinces.value = p.data;
  Object.assign(settings, s.data);
});

function edit(z: Zone | null) {
  error.value = '';
  editing.value = z ?? { id: 0, name: '', shipping_fee: 30000, cod_enabled: true, is_active: true, province_codes: [] };
  Object.assign(form, { ...editing.value, province_codes: [...editing.value.province_codes] });
}
async function save() {
  busy.value = true;
  error.value = '';
  try {
    const id = editing.value?.id;
    const r = id ? await api.patch<{ data: Zone }>(`/admin/shipping-zones/${id}`, form) : await api.post<{ data: Zone }>('/admin/shipping-zones', form);
    zones.value = id ? zones.value.map((z) => (z.id === id ? r.data : z)) : [...zones.value, r.data];
    editing.value = null;
    ui.toast('Đã lưu khu vực giao hàng.');
  } catch (e) {
    error.value = errorMessage(e);
  } finally {
    busy.value = false;
  }
}
async function remove() {
  if (!deleting.value) return;
  const id = deleting.value.id;
  await api.delete(`/admin/shipping-zones/${id}`);
  zones.value = zones.value.filter((z) => z.id !== id);
  deleting.value = null;
  ui.toast('Đã xóa khu vực.');
}
async function saveSettings() {
  try {
    Object.assign(settings, (await api.put<{ data: typeof settings }>('/admin/shipping-settings', settings)).data);
    ui.toast('Đã lưu cài đặt miễn phí vận chuyển.');
  } catch (e) {
    ui.toast(errorMessage(e), 'error');
  }
}
</script>

<template>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl sm:text-3xl">Vận chuyển</h1>
    <button class="btn-primary" @click="edit(null)">Thêm khu vực</button>
  </div>
  <p class="mt-1 text-ink-muted">Phí giao hàng tính theo tỉnh/thành của địa chỉ nhận. Tỉnh chưa thuộc khu vực nào thì khách không đặt hàng được.</p>

  <CarrierPanel />

  <form class="card mt-6 flex flex-wrap items-end gap-4 p-5 ring-1 ring-paper-200" @submit.prevent="saveSettings">
    <label class="flex items-center gap-2 pb-2.5 font-medium"><input v-model="settings.free_shipping_enabled" type="checkbox" />Miễn phí vận chuyển cho đơn từ</label>
    <label class="block text-sm">Ngưỡng (đ)<input v-model.number="settings.free_shipping_threshold" type="number" min="0" step="1000" class="field w-40" :disabled="!settings.free_shipping_enabled" /></label>
    <button class="btn-secondary">Lưu</button>
  </form>

  <form v-if="editing" class="card mt-4 space-y-4 p-5 ring-2 ring-tea-500" @submit.prevent="save">
    <h2 class="font-display text-xl">{{ editing.id ? `Sửa khu vực ${editing.name}` : 'Khu vực mới' }}</h2>
    <div class="grid gap-3 sm:grid-cols-2">
      <label class="block text-sm">Tên khu vực<input v-model="form.name" class="field" required maxlength="100" /></label>
      <label class="block text-sm">Phí vận chuyển (đ)<input v-model.number="form.shipping_fee" type="number" min="0" step="1000" class="field" required /></label>
    </div>
    <div class="flex flex-wrap gap-6">
      <label class="flex items-center gap-2"><input v-model="form.cod_enabled" type="checkbox" />Cho phép COD</label>
      <label class="flex items-center gap-2"><input v-model="form.is_active" type="checkbox" />Đang áp dụng</label>
    </div>
    <fieldset>
      <legend class="label">Tỉnh/thành ({{ form.province_codes.length }} đã chọn)</legend>
      <div class="grid max-h-72 gap-1 overflow-y-auto rounded-[10px] border border-paper-200 p-3 sm:grid-cols-2 lg:grid-cols-3">
        <label v-for="p in provinces" :key="p.code" class="flex items-center gap-2 text-sm" :class="{ 'text-ink-muted': takenBy[p.code] }">
          <input v-model="form.province_codes" type="checkbox" :value="p.code" :disabled="!!takenBy[p.code]" />
          {{ p.name }}<span v-if="takenBy[p.code]" class="text-xs">({{ takenBy[p.code] }})</span>
        </label>
      </div>
    </fieldset>
    <p v-if="error" class="field-error" role="alert">{{ error }}</p>
    <div class="flex gap-2">
      <button class="btn-primary" :disabled="busy || !form.province_codes.length">Lưu khu vực</button>
      <button type="button" class="btn-ghost" @click="editing = null">Hủy</button>
    </div>
  </form>

  <p v-if="uncovered.length && provinces.length" class="mt-4 rounded-[10px] bg-sun-200/60 px-4 py-3 text-sm">
    {{ uncovered.length }} tỉnh/thành chưa có khu vực: {{ uncovered.map((p) => p.name).join(', ') }}.
  </p>

  <ul class="mt-4 grid gap-3 lg:grid-cols-2">
    <li v-for="z in zones" :key="z.id" class="card p-5 ring-1 ring-paper-200" :class="{ 'opacity-60': !z.is_active }">
      <div class="flex items-start justify-between gap-3">
        <div>
          <p class="font-semibold">{{ z.name }}<span v-if="!z.is_active" class="ml-2 text-sm font-normal text-ink-muted">(tạm ngừng)</span></p>
          <p class="text-sm text-ink-muted">Phí {{ money(z.shipping_fee) }}, {{ z.cod_enabled ? 'nhận COD' : 'không nhận COD' }}</p>
        </div>
        <div class="flex gap-1">
          <button class="btn-ghost px-3 py-1.5" @click="edit(z)">Sửa</button>
          <button class="btn-ghost px-3 py-1.5 text-danger" @click="deleting = z">Xóa</button>
        </div>
      </div>
      <p class="mt-3 text-sm">{{ z.province_codes.map((c) => provinceName[c] ?? c).join(', ') }}</p>
    </li>
  </ul>


  <ConfirmDialog
    :open="!!deleting"
    :title="`Xóa khu vực ${deleting?.name}`"
    message="Khách ở các tỉnh này sẽ không đặt hàng được cho đến khi chúng thuộc khu vực khác. Đơn đã đặt không bị ảnh hưởng."
    confirm-label="Xóa"
    danger
    @confirm="remove"
    @cancel="deleting = null"
  />
</template>
