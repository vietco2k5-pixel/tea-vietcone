<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import { dateTime } from '@/format';

interface Msg { id: number; name: string; email: string; phone: string | null; message: string; status: 'new' | 'handled'; created_at: string }
const rows = ref<Msg[]>([]);
const loading = ref(true);
onMounted(async () => {
  try {
    rows.value = (await api.get<{ data: Msg[] }>('/admin/contact-messages')).data;
  } finally {
    loading.value = false;
  }
});
async function handled(m: Msg) {
  const r = await api.post<{ data: Msg }>(`/admin/contact-messages/${m.id}/handled`);
  rows.value = rows.value.map((x) => (x.id === m.id ? r.data : x));
}
</script>

<template>
  <h1 class="text-2xl sm:text-3xl">Tin nhắn liên hệ</h1>
  <p v-if="loading" class="mt-6 text-ink-muted">Đang tải…</p>
  <p v-else-if="!rows.length" class="mt-6 text-ink-muted">Chưa có tin nhắn nào.</p>
  <ul class="mt-6 space-y-3">
    <li v-for="m in rows" :key="m.id" class="card p-5 ring-1 ring-paper-200" :class="{ 'opacity-70': m.status === 'handled' }">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <p class="font-semibold">{{ m.name }}</p>
          <p class="text-sm text-ink-muted">
            <a :href="`mailto:${m.email}`" class="hover:underline">{{ m.email }}</a><span v-if="m.phone">, {{ m.phone }}</span>, {{ dateTime(m.created_at) }}
          </p>
        </div>
        <button v-if="m.status === 'new'" class="btn-secondary px-4 py-1.5" @click="handled(m)">Đánh dấu đã xử lý</button>
        <span v-else class="text-sm text-tea-700">Đã xử lý</span>
      </div>
      <p class="mt-3 whitespace-pre-line">{{ m.message }}</p>
    </li>
  </ul>
</template>
