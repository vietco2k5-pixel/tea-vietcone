<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import { dateTime, money } from '@/format';
import { useUiStore } from '@/stores/ui';

/**
 * Tình trạng SePay: cấu hình, lần cuối webhook đến, các giao dịch gần đây và nút hỏi SePay ngay.
 * Dùng để biết vì sao "SePay đã nhận tiền mà web chưa ghi nhận": không có dòng nào nguồn "webhook" nghĩa là webhook chưa đến web.
 */
interface Tx {
  id: number; source: string; transfer_type: string; amount: number; order_code: string | null; reference_code: string | null;
  content: string | null; outcome: string; outcome_label: string; created_at: string;
}
interface Info { config: { qr: boolean; webhook: boolean; api: boolean; webhook_url: string }; last_webhook_at: string | null; data: Tx[] }

const emit = defineEmits<{ synced: [] }>();
const ui = useUiStore();
const info = ref<Info | null>(null);
const open = ref(false);
const busy = ref(false);
const error = ref('');

async function load() {
  info.value = await api.get<Info>('/admin/sepay');
}
async function sync() {
  busy.value = true;
  error.value = '';
  try {
    const r = (await api.post<{ data: { checked: number; handled: Record<string, number> } }>('/admin/sepay/sync')).data;
    const n = Object.values(r.handled).reduce((a, b) => a + b, 0);
    ui.toast(`Đã hỏi SePay: ${r.checked} giao dịch gần đây, ${n} giao dịch có mã đơn được xử lý.`);
    await load();
    emit('synced');
  } catch (e) {
    error.value = (e as Error).message;
  } finally {
    busy.value = false;
  }
}
onMounted(() => load().catch((e) => (error.value = (e as Error).message)));
</script>

<template>
  <section class="card mt-6 p-5 ring-1 ring-paper-200" aria-labelledby="sepay-h">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div>
        <h2 id="sepay-h" class="text-xl">SePay</h2>
        <p v-if="info" class="mt-1 text-sm text-ink-muted">
          Webhook: <b :class="info.config.webhook ? 'text-tea-700' : 'text-danger'">{{ info.config.webhook ? 'đã cấu hình khóa' : 'chưa có SEPAY_API_KEY / SEPAY_WEBHOOK_SECRET' }}</b>,
          lần cuối đến: <b>{{ info.last_webhook_at ? dateTime(info.last_webhook_at) : 'chưa từng' }}</b>.
          Tự hỏi API: <b :class="info.config.api ? 'text-tea-700' : 'text-ink-muted'">{{ info.config.api ? 'bật' : 'tắt (chưa có SEPAY_API_TOKEN)' }}</b>.
        </p>
        <p v-if="info" class="mt-1 text-xs text-ink-muted">URL webhook cần khai trên my.sepay.vn: <span class="font-mono">{{ info.config.webhook_url }}</span></p>
      </div>
      <div class="flex gap-2">
        <button type="button" class="btn-ghost px-4 py-1.5" @click="open = !open">{{ open ? 'Ẩn giao dịch' : 'Xem giao dịch gần đây' }}</button>
        <button type="button" class="btn-primary px-4 py-1.5" :disabled="busy || !info?.config.api" data-test="sepay-sync" @click="sync">Hỏi SePay ngay</button>
      </div>
    </div>
    <p v-if="error" class="field-error mt-2" role="alert">{{ error }}</p>
    <div v-if="open && info" class="mt-4 overflow-x-auto">
      <p v-if="!info.data.length" class="text-sm text-ink-muted">Chưa nhận giao dịch nào từ SePay.</p>
      <table v-else class="w-full text-sm">
        <caption class="sr-only">Giao dịch SePay gần đây</caption>
        <thead class="text-left text-ink-muted"><tr><th class="p-2">Lúc</th><th class="p-2">Nguồn</th><th class="p-2 text-right">Số tiền</th><th class="p-2">Đơn</th><th class="p-2">Nội dung</th><th class="p-2">Kết quả</th></tr></thead>
        <tbody>
          <tr v-for="t in info.data" :key="t.id" class="border-t border-paper-200">
            <td class="p-2 whitespace-nowrap">{{ dateTime(t.created_at) }}</td>
            <td class="p-2">{{ t.source === 'webhook' ? 'Webhook' : 'Hỏi API' }}</td>
            <td class="p-2 text-right tabular-nums" :class="t.transfer_type === 'out' ? 'text-danger' : ''">{{ t.transfer_type === 'out' ? '−' : '+' }}{{ money(t.amount) }}</td>
            <td class="p-2 font-mono">{{ t.order_code ?? '—' }}</td>
            <td class="p-2 max-w-[16rem] truncate" :title="t.content ?? ''">{{ t.content }}</td>
            <td class="p-2">{{ t.outcome_label }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
