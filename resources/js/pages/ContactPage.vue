<script setup lang="ts">
import { ref } from 'vue';
import { api } from '@/api/client';
import { useAuthStore } from '@/stores/auth';
import { useForm } from '@/composables/useForm';
import TextField from '@/components/form/TextField.vue';
import Icon from '@/components/ui/Icon.vue';

const auth = useAuthStore();
const done = ref('');
const { data, errors, message, busy, submit } = useForm({
  name: auth.user?.name ?? '',
  email: auth.user?.email ?? '',
  phone: auth.user?.phone ?? '',
  message: '',
});

async function onSubmit() {
  const r = await submit((d) => api.post<{ message: string }>('/contact', d));
  if (r) done.value = r.message;
}

const channels = [
  { icon: 'phone', label: 'Điện thoại', value: '0379 386 955', href: 'tel:0379386955' },
  { icon: 'chat', label: 'Zalo', value: '0379 386 955', href: 'https://zalo.me/0379386955' },
  { icon: 'mail', label: 'Email', value: 'lienhe@cheviet.example', href: 'mailto:lienhe@cheviet.example' },
  { icon: 'map', label: 'Địa chỉ', value: 'Xã Tân Cương, Thái Nguyên', href: '' },
];
</script>

<template>
  <div class="container-page grid gap-12 py-14 lg:grid-cols-[1fr_1.2fr]">
    <div>
      <h1 class="text-4xl sm:text-5xl">Liên hệ</h1>
      <p class="mt-3 max-w-md text-ink/80">Gọi hoặc nhắn Zalo để được tư vấn nhanh. Giờ làm việc 7:30 đến 21:00 hằng ngày.</p>
      <ul class="mt-8 space-y-5">
        <li v-for="c in channels" :key="c.label" class="flex gap-4">
          <span class="flex size-12 shrink-0 items-center justify-center rounded-[10px] bg-sun-500 text-tea-950"><Icon :name="c.icon" :size="20" /></span>
          <div>
            <p class="text-sm text-ink-muted">{{ c.label }}</p>
            <a v-if="c.href" :href="c.href" class="font-semibold text-tea-900 hover:underline" :target="c.href.startsWith('http') ? '_blank' : undefined" rel="noopener">{{ c.value }}</a>
            <p v-else class="font-semibold text-tea-900">{{ c.value }}</p>
          </div>
        </li>
      </ul>
    </div>
    <div class="card p-6 sm:p-8">
      <h2 class="text-2xl">Gửi tin nhắn</h2>
      <p v-if="done" class="mt-6 rounded-[10px] bg-leaf-100 p-4 text-tea-900" role="status" data-test="contact-done">{{ done }}</p>
      <form v-else class="mt-6 grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="onSubmit">
        <div class="sm:col-span-2"><TextField id="name" v-model="data.name" label="Họ và tên" autocomplete="name" :error="errors.name" required /></div>
        <TextField id="email" v-model="data.email" label="Email" type="email" autocomplete="email" :error="errors.email" required />
        <TextField id="phone" v-model="data.phone" label="Số điện thoại (không bắt buộc)" type="tel" autocomplete="tel" :error="errors.phone" />
        <div class="sm:col-span-2">
          <label for="message" class="label">Nội dung</label>
          <textarea id="message" v-model="data.message" rows="5" class="field" :aria-invalid="!!errors.message" required />
          <p v-if="errors.message" class="field-error">{{ errors.message }}</p>
        </div>
        <p v-if="message" class="field-error sm:col-span-2" role="alert">{{ message }}</p>
        <div class="sm:col-span-2"><button type="submit" class="btn-primary" :disabled="busy">Gửi tin nhắn</button></div>
      </form>
    </div>
  </div>
</template>
