<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import type { Address } from '@/types';
import { useForm } from '@/composables/useForm';
import TextField from '@/components/form/TextField.vue';

/** Chọn địa chỉ giao hàng từ sổ địa chỉ, hoặc thêm nhanh một địa chỉ mới. */
const model = defineModel<number | null>({ default: null });
const addresses = ref<Address[]>([]);
const provinces = ref<{ code: string; name: string }[]>([]);
const adding = ref(false);
const loading = ref(true);
const { data, errors, message, busy, submit } = useForm({ recipient_name: '', phone: '', province_code: '', ward: '', street: '', is_default: false });

async function load() {
  addresses.value = (await api.get<{ data: Address[] }>('/account/addresses')).data;
  if (!model.value || !addresses.value.some((a) => a.id === model.value)) {
    model.value = (addresses.value.find((a) => a.is_default) ?? addresses.value[0])?.id ?? null;
  }
  adding.value = addresses.value.length === 0;
}
onMounted(async () => {
  try {
    const [, p] = await Promise.all([load(), api.get<{ data: { code: string; name: string }[] }>('/provinces')]);
    provinces.value = p.data;
  } finally {
    loading.value = false;
  }
});

async function save() {
  const created = await submit((d) => api.post<{ data: Address }>('/account/addresses', { ...d, is_default: addresses.value.length === 0 }));
  if (created) {
    await load();
    model.value = created.data.id;
    adding.value = false;
  }
}
</script>

<template>
  <div>
    <div v-if="loading" class="h-20 animate-pulse rounded-[10px] bg-leaf-100" />
    <fieldset v-else-if="addresses.length && !adding">
      <legend class="sr-only">Chọn địa chỉ giao hàng</legend>
      <div class="space-y-3">
        <label v-for="a in addresses" :key="a.id" class="flex cursor-pointer gap-3 rounded-[10px] border p-4 transition-colors"
          :class="model === a.id ? 'border-tea-700 bg-leaf-50' : 'border-paper-200 hover:border-tea-300'">
          <input v-model="model" type="radio" name="address" :value="a.id" class="mt-1 accent-tea-700" />
          <span>
            <span class="font-semibold">{{ a.recipient_name }}</span> · {{ a.phone }}
            <span v-if="a.is_default" class="ml-1 text-xs text-tea-700">Mặc định</span>
            <span class="block text-sm text-ink-muted">{{ a.full_address }}</span>
          </span>
        </label>
      </div>
      <button type="button" class="mt-3 text-sm font-semibold text-tea-700 hover:underline" @click="adding = true">+ Thêm địa chỉ khác</button>
    </fieldset>
    <form v-else class="grid gap-4 sm:grid-cols-2" @submit.prevent="save">
      <TextField id="ap-name" v-model="data.recipient_name" label="Người nhận" :error="errors.recipient_name" required autocomplete="name" />
      <TextField id="ap-phone" v-model="data.phone" label="Số điện thoại" type="tel" :error="errors.phone" required autocomplete="tel" />
      <div>
        <label for="ap-province" class="label">Tỉnh/thành</label>
        <select id="ap-province" v-model="data.province_code" class="field" required>
          <option value="" disabled>Chọn tỉnh/thành</option>
          <option v-for="p in provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
        </select>
        <p v-if="errors.province_code" class="field-error">{{ errors.province_code }}</p>
      </div>
      <TextField id="ap-ward" v-model="data.ward" label="Phường/xã" :error="errors.ward" required />
      <div class="sm:col-span-2"><TextField id="ap-street" v-model="data.street" label="Số nhà, đường, thôn/xóm" :error="errors.street" required autocomplete="street-address" /></div>
      <p v-if="message" class="field-error sm:col-span-2">{{ message }}</p>
      <div class="flex gap-3 sm:col-span-2">
        <button class="btn-primary" :disabled="busy">Lưu địa chỉ</button>
        <button v-if="addresses.length" type="button" class="btn-ghost" @click="adding = false">Hủy</button>
      </div>
    </form>
  </div>
</template>
