<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { api } from '@/api/client';
import { dateTime, money } from '@/format';
import Pager from '@/components/admin/Pager.vue';

interface Row { id: number; title: string; customer: string; customer_email: string | null; messages_count: number; last_mode: 'agent' | 'llm' | 'rules' | null; last_message_at: string | null }
interface Detail {
  id: number;
  title: string;
  customer: string | null;
  messages: { id: number; role: 'user' | 'assistant'; content: string; mode: string | null; intent: string | null; latency_ms: number | null; guarded: boolean; products: { variant_id: number; name: string; variant_label: string; price: number; available: boolean }[]; created_at: string }[];
}
const MODE: Record<string, string> = { agent: 'Agent AI', llm: 'Có AI', rules: 'Theo luật' };
const rows = ref<Row[]>([]);
const meta = ref<{ current_page: number; last_page: number; total: number } | null>(null);
const page = ref(1);
const mode = ref('');
const loading = ref(true);
const open = ref<Detail | null>(null);

async function load() {
  loading.value = true;
  const r = await api.get<{ data: Row[]; meta: typeof meta.value }>('/admin/advisor/sessions', { page: page.value, mode: mode.value || undefined });
  rows.value = r.data;
  meta.value = r.meta;
  loading.value = false;
}
async function show(id: number) {
  open.value = (await api.get<{ data: Detail }>(`/admin/advisor/sessions/${id}`)).data;
}
watch(page, load);
watch(mode, () => (page.value === 1 ? load() : (page.value = 1)));
onMounted(load);
</script>

<template>
  <h1 class="text-3xl">Hội thoại AI</h1>
  <p class="mt-1 text-sm text-ink-muted">Xem lại câu hỏi của khách đã đăng nhập và câu trả lời của trợ lý để đánh giá chất lượng. Khách vãng lai không được lưu.</p>

  <div class="mt-6 flex items-end gap-3">
    <div>
      <label for="mode" class="label">Chế độ trả lời cuối</label>
      <select id="mode" v-model="mode" class="field"><option value="">Tất cả</option><option value="agent">Agent AI</option><option value="llm">Có AI</option><option value="rules">Theo luật</option></select>
    </div>
  </div>

  <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1fr]">
    <div>
      <p v-if="loading" class="text-sm text-ink-muted">Đang tải…</p>
      <p v-else-if="!rows.length" class="text-sm text-ink-muted">Chưa có hội thoại nào.</p>
      <ul v-else class="space-y-2" data-test="advisor-sessions">
        <li v-for="r in rows" :key="r.id">
          <button type="button" class="card w-full p-4 text-left ring-1 hover:ring-tea-300" :class="open?.id === r.id ? 'ring-tea-500' : 'ring-paper-200'" @click="show(r.id)">
            <span class="block truncate font-medium">{{ r.title }}</span>
            <span class="mt-1 block text-xs text-ink-muted">{{ r.customer }} · {{ r.messages_count }} tin · {{ r.last_mode ? MODE[r.last_mode] : '–' }} · {{ dateTime(r.last_message_at) }}</span>
          </button>
        </li>
      </ul>
      <Pager :meta="meta" @go="(p) => (page = p)" />
    </div>

    <section v-if="open" class="card p-5 ring-1 ring-paper-200" aria-live="polite">
      <h2 class="font-display text-xl">{{ open.title }}</h2>
      <p class="text-sm text-ink-muted">{{ open.customer }}</p>
      <ol class="mt-4 space-y-3 text-sm">
        <li v-for="m in open.messages" :key="m.id" :class="m.role === 'user' ? 'text-right' : ''">
          <p class="inline-block max-w-[90%] rounded-2xl px-3 py-2 text-left whitespace-pre-line" :class="m.role === 'user' ? 'bg-tea-700 text-paper' : 'bg-white ring-1 ring-paper-200'">{{ m.content }}</p>
          <p v-if="m.role === 'assistant'" class="mt-1 text-xs text-ink-muted">
            {{ m.mode ? MODE[m.mode] : '' }}<template v-if="m.intent"> · ý định {{ m.intent }}</template><template v-if="m.latency_ms !== null"> · {{ m.latency_ms }} ms</template><template v-if="m.guarded"> · đã chặn/thay lời</template>
          </p>
          <ul v-if="m.products.length" class="mt-1 space-y-0.5 text-xs text-ink-muted">
            <li v-for="p in m.products" :key="p.variant_id">{{ p.name }} ({{ p.variant_label }}), {{ money(p.price) }}{{ p.available ? '' : ', hiện hết hàng' }}</li>
          </ul>
        </li>
      </ol>
    </section>
  </div>
</template>
