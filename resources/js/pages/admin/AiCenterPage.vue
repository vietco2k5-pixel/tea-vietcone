<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { api, errorMessage } from '@/api/client';
import { dateTime, money } from '@/format';
import { useUiStore } from '@/stores/ui';
import type { ActionCard } from '@/stores/advisor';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import Pager from '@/components/admin/Pager.vue';
import StatCard from '@/components/admin/StatCard.vue';

/**
 * Trung tâm AI: hàng đợi đơn do trợ lý soạn cần duyệt (Human-in-the-Loop), kho tri thức RAG,
 * nhật ký mọi lần trợ lý gọi công cụ và chỉ số 7 ngày.
 */
type Row = ActionCard & {
  customer: { id: number; name: string; email: string; phone: string | null };
  decided_by: string | null;
  decided_at: string | null;
  decision_note: string | null;
  created_at: string;
};
interface Overview {
  actions: { awaiting_admin: number; awaiting_confirmation: number; executed_7d: number; orders_7d: number };
  kb: { documents: number; chunks: number; embedded: number; by_type: Record<string, number>; synced_at: string | null; embedding_model: string | null; embedding_provider: string | null; embedded_current: number; vector_enabled: boolean };
  llm: { configured: boolean; provider: string; model: string; agent_enabled: boolean };
  usage_7d: { replies: number; agent: number; rules: number; guarded: number; avg_latency_ms: number; tool_calls: number; blocked: number };
  hitl: { max_total: number; cod_max_total: number; line_quantity: number; total_quantity: number };
}
interface Log { id: number; tool: string; scope: string; status: string; arguments: Record<string, unknown> | null; result_summary: string | null; latency_ms: number; user_id: number | null; created_at: string }
type Meta = { current_page: number; last_page: number; total: number } | null;

const STATUS: [string, string][] = [
  ['awaiting_admin_approval', 'Chờ duyệt'], ['awaiting_confirmation', 'Chờ khách xác nhận'], ['executed', 'Đã thực hiện'],
  ['rejected', 'Đã từ chối'], ['failed', 'Lỗi'], ['expired', 'Hết hạn'], ['dismissed', 'Khách bỏ qua'], ['', 'Tất cả'],
];
const DOC_TYPES: Record<string, string> = { product: 'sản phẩm', knowledge: 'kiến thức', policy: 'chính sách' };
const PROVIDERS: Record<string, string> = { voyage: 'Voyage AI', orcarouter: 'OrcaRouter', openrouter: 'OpenRouter', deepseek: 'DeepSeek' };
const LOG_STATUS: Record<string, string> = { ok: 'OK', login_required: 'Cần đăng nhập', denied: 'Từ chối', invalid: 'Sai tham số', blocked: 'Chặn', error: 'Lỗi' };

const ui = useUiStore();
const ov = ref<Overview | null>(null);
const status = ref('awaiting_admin_approval');
const rows = ref<Row[]>([]);
const meta = ref<Meta>(null);
const page = ref(1);
const logs = ref<Log[]>([]);
const logMeta = ref<Meta>(null);
const logPage = ref(1);
const logTool = ref('');
const syncing = ref(false);
const target = ref<Row | null>(null);
const mode = ref<'approve' | 'reject'>('approve');
const busy = ref(false);
const dialogError = ref('');

const agentShare = computed(() => (ov.value && ov.value.usage_7d.replies ? Math.round((ov.value.usage_7d.agent / ov.value.usage_7d.replies) * 100) : 0));

async function loadOverview() {
  ov.value = (await api.get<{ data: Overview }>('/admin/ai/overview')).data;
}
async function loadActions() {
  const r = await api.get<{ data: Row[]; meta: Meta }>('/admin/ai/actions', { page: page.value, status: status.value || undefined });
  rows.value = r.data;
  meta.value = r.meta;
}
async function loadLogs() {
  const r = await api.get<{ data: Log[]; meta: Meta }>('/admin/ai/tool-logs', { page: logPage.value, tool: logTool.value || undefined });
  logs.value = r.data;
  logMeta.value = r.meta;
}
async function sync() {
  syncing.value = true;
  try {
    const r = (
      await api.post<{ data: { documents: number; chunks: number; changed: number; embedded: number; embedding_pending: number; embedding_error: string | null; retry_after: number | null } }>(
        '/admin/ai/kb/sync',
      )
    ).data;
    const msg = `Đã đồng bộ ${r.documents} tài liệu, ${r.chunks} đoạn (${r.changed} tài liệu thay đổi, ${r.embedded} đoạn mới có vector).`;
    if (r.embedding_error && r.embedding_pending > 0) {
      const wait = r.retry_after ? ` Bấm đồng bộ lại sau khoảng ${r.retry_after} giây để làm tiếp.` : '';
      ui.toast(`${msg} Còn ${r.embedding_pending} đoạn chưa có vector: ${r.embedding_error}${wait}`, 'error');
    } else {
      ui.toast(msg);
    }
    await loadOverview();
  } catch (e) {
    ui.toast(errorMessage(e), 'error');
  } finally {
    syncing.value = false;
  }
}
function ask(r: Row, m: 'approve' | 'reject') {
  target.value = r;
  mode.value = m;
  dialogError.value = '';
}
async function decide(note: string) {
  if (!target.value) return;
  busy.value = true;
  try {
    const r = (await api.post<{ data: Row }>(`/admin/ai/actions/${target.value.id}/${mode.value}`, { note: note || null })).data;
    ui.toast(r.status === 'executed' ? `Đã tạo đơn ${r.order?.code}.` : r.status === 'failed' ? `Không tạo được đơn: ${r.message}` : 'Đã từ chối đề xuất.', r.status === 'failed' ? 'error' : 'success');
    target.value = null;
    await Promise.all([loadActions(), loadOverview()]);
  } catch (e) {
    dialogError.value = errorMessage(e);
  } finally {
    busy.value = false;
  }
}

watch(page, loadActions);
watch(status, () => (page.value === 1 ? loadActions() : (page.value = 1)));
watch(logPage, loadLogs);
watch(logTool, () => (logPage.value === 1 ? loadLogs() : (logPage.value = 1)));
onMounted(() => Promise.all([loadOverview(), loadActions(), loadLogs()]));
</script>

<template>
  <h1 class="text-3xl">Trung tâm AI</h1>
  <p class="mt-1 text-sm text-ink-muted">
    Trợ lý chỉ soạn đề xuất. Đơn do trợ lý soạn được tạo khi khách bấm xác nhận; đơn có rủi ro chờ bạn duyệt ở đây.
  </p>

  <section v-if="ov" class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <StatCard label="Chờ quản trị duyệt" :value="ov.actions.awaiting_admin" icon="shield" tone="warn" />
    <StatCard label="Chờ khách xác nhận" :value="ov.actions.awaiting_confirmation" icon="chat" />
    <StatCard label="Đơn qua trợ lý (7 ngày)" :value="ov.actions.orders_7d" icon="bag" />
    <StatCard label="Đoạn trong kho tri thức" :value="ov.kb.chunks" icon="leaf" />
  </section>

  <section v-if="ov" class="mt-6 grid gap-4 lg:grid-cols-2">
    <div class="card p-5 ring-1 ring-paper-200">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 class="text-xl">Kho tri thức</h2>
          <p class="mt-1 text-sm text-ink-muted">
            {{ ov.kb.documents }} tài liệu
            <template v-for="(n, t) in ov.kb.by_type" :key="t">· {{ n }} {{ DOC_TYPES[t] ?? t }} </template>
          </p>
        </div>
        <button class="btn-primary px-4 py-2 text-sm" :disabled="syncing" data-test="kb-sync" @click="sync">{{ syncing ? 'Đang đồng bộ…' : 'Đồng bộ kho tri thức' }}</button>
      </div>
      <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
        <dt class="text-ink-muted">Tìm kiếm</dt>
        <dd>{{ ov.kb.vector_enabled ? 'BM25 tiếng Việt + vector (RRF)' : 'BM25 tiếng Việt (chưa bật vector)' }}</dd>
        <dt class="text-ink-muted">Model embedding</dt>
        <dd data-test="kb-embedding">{{ ov.kb.embedding_model ? `${PROVIDERS[ov.kb.embedding_provider ?? ''] ?? ov.kb.embedding_provider} · ${ov.kb.embedding_model}` : 'Chưa bật (đặt VOYAGE_API_KEY)' }}</dd>
        <dt class="text-ink-muted">Đoạn có vector</dt>
        <dd>{{ ov.kb.vector_enabled ? ov.kb.embedded_current : ov.kb.embedded }}/{{ ov.kb.chunks }}<span v-if="ov.kb.vector_enabled && ov.kb.embedded_current < ov.kb.chunks" class="text-ink-muted"> (bấm đồng bộ để tạo vector còn thiếu)</span></dd>
        <dt class="text-ink-muted">Đồng bộ lần cuối</dt>
        <dd>{{ dateTime(ov.kb.synced_at) || 'Chưa đồng bộ' }}</dd>
      </dl>
    </div>
    <div class="card p-5 ring-1 ring-paper-200">
      <h2 class="text-xl">Hoạt động 7 ngày</h2>
      <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
        <dt class="text-ink-muted">Mô hình</dt>
        <dd>{{ ov.llm.configured ? `${PROVIDERS[ov.llm.provider] ?? ov.llm.provider} · ${ov.llm.model}` : 'Chưa có khóa LLM (chạy theo luật)' }}</dd>
        <dt class="text-ink-muted">Câu trả lời</dt>
        <dd>{{ ov.usage_7d.replies }} ({{ agentShare }}% do agent)</dd>
        <dt class="text-ink-muted">Lần gọi công cụ</dt>
        <dd>{{ ov.usage_7d.tool_calls }} ({{ ov.usage_7d.blocked }} bị chặn/từ chối)</dd>
        <dt class="text-ink-muted">Lời bị thay vì sai dữ liệu</dt>
        <dd>{{ ov.usage_7d.guarded }}</dd>
        <dt class="text-ink-muted">Độ trễ trung bình</dt>
        <dd>{{ ov.usage_7d.avg_latency_ms }} ms</dd>
        <dt class="text-ink-muted">Ngưỡng duyệt</dt>
        <dd>Tổng ≥ {{ money(ov.hitl.max_total) }}; COD ≥ {{ money(ov.hitl.cod_max_total) }}; ≥ {{ ov.hitl.line_quantity }} gói/dòng hoặc ≥ {{ ov.hitl.total_quantity }} gói</dd>
      </dl>
    </div>
  </section>

  <section class="mt-8">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h2 class="text-2xl">Đề xuất của trợ lý</h2>
      <div>
        <label for="ai-status" class="label">Trạng thái</label>
        <select id="ai-status" v-model="status" class="field"><option v-for="[v, l] in STATUS" :key="v" :value="v">{{ l }}</option></select>
      </div>
    </div>
    <p v-if="!rows.length" class="mt-4 text-sm text-ink-muted">Không có đề xuất nào.</p>
    <div v-else class="mt-4 grid gap-4 xl:grid-cols-2">
      <article v-for="r in rows" :key="r.id" class="card p-5 text-sm ring-1 ring-paper-200" data-test="ai-action-row">
        <header class="flex flex-wrap items-center justify-between gap-2">
          <h3 class="font-semibold">#{{ r.id }} · {{ r.kind_label }} · {{ r.customer.name }}</h3>
          <span class="rounded-full bg-paper-200 px-2.5 py-0.5 text-xs">{{ r.status_label }}</span>
        </header>
        <p class="mt-1 text-xs text-ink-muted">{{ r.customer.email }}<template v-if="r.customer.phone"> · {{ r.customer.phone }}</template> · {{ dateTime(r.created_at) }}</p>
        <ul v-if="r.preview.lines" class="mt-3 space-y-1">
          <li v-for="l in r.preview.lines" :key="l.variant_id" class="flex justify-between gap-3"><span>{{ l.quantity }} × {{ l.name }} ({{ l.label }})</span><span>{{ money(l.line_total) }}</span></li>
          <li class="flex justify-between border-t border-paper-200 pt-1 font-semibold"><span>Tổng ({{ r.preview.payment_method_label }}, giao {{ r.preview.province }})</span><span>{{ money(r.preview.total ?? 0) }}</span></li>
        </ul>
        <p v-else class="mt-3">Đơn {{ r.preview.order_code }} · {{ r.preview.reason }}</p>
        <p v-if="r.preview.note" class="mt-2">Ghi chú: {{ r.preview.note }}</p>
        <p v-if="r.review_reasons.length" class="mt-2 rounded-xl bg-bronze-200/50 px-3 py-2 text-xs text-bronze-600">Lý do cần duyệt: {{ r.review_reasons.join('; ') }}</p>
        <p v-if="r.message" class="mt-2 text-xs text-danger">{{ r.message }}</p>
        <p v-if="r.order" class="mt-2">Đơn đã tạo: <RouterLink :to="`/quan-tri/don-hang/${r.order.code}`" class="underline underline-offset-2">{{ r.order.code }}</RouterLink> · {{ r.order.status_label }} · {{ r.order.payment_status_label }}</p>
        <p v-if="r.decided_by" class="mt-2 text-xs text-ink-muted">{{ r.decided_by }} xử lý {{ dateTime(r.decided_at) }}<template v-if="r.decision_note">: {{ r.decision_note }}</template></p>
        <div v-if="r.status === 'awaiting_admin_approval'" class="mt-4 flex gap-2">
          <button class="btn-primary px-4 py-2 text-sm" data-test="ai-approve" @click="ask(r, 'approve')">Duyệt và tạo đơn</button>
          <button class="btn-ghost px-4 py-2 text-sm text-danger" data-test="ai-reject" @click="ask(r, 'reject')">Từ chối</button>
        </div>
      </article>
    </div>
    <Pager :meta="meta" @go="(p) => (page = p)" />
  </section>

  <section class="mt-10">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h2 class="text-2xl">Nhật ký công cụ</h2>
      <div>
        <label for="ai-tool" class="label">Công cụ</label>
        <select id="ai-tool" v-model="logTool" class="field">
          <option value="">Tất cả</option>
          <option v-for="t in ['search_products', 'get_product_detail', 'search_knowledge', 'quote_shipping', 'suggest_add_to_cart', 'view_cart', 'my_orders', 'propose_order', 'propose_cancel_order', 'prompt_shield']" :key="t" :value="t">{{ t }}</option>
        </select>
      </div>
    </div>
    <div class="mt-4 overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="text-xs text-ink-muted uppercase">
          <tr><th class="py-2 pr-3">Thời gian</th><th class="py-2 pr-3">Công cụ</th><th class="py-2 pr-3">Quyền</th><th class="py-2 pr-3">Kết quả</th><th class="py-2 pr-3">Tóm tắt</th><th class="py-2 text-right">ms</th></tr>
        </thead>
        <tbody>
          <tr v-for="l in logs" :key="l.id" class="border-t border-paper-200 align-top">
            <td class="py-2 pr-3 whitespace-nowrap">{{ dateTime(l.created_at) }}</td>
            <td class="py-2 pr-3 font-mono text-xs">{{ l.tool }}</td>
            <td class="py-2 pr-3 text-xs">{{ l.scope }}</td>
            <td class="py-2 pr-3 text-xs">{{ LOG_STATUS[l.status] ?? l.status }}</td>
            <td class="py-2 pr-3 text-xs text-ink-muted">{{ l.result_summary }}</td>
            <td class="py-2 text-right text-xs">{{ l.latency_ms }}</td>
          </tr>
        </tbody>
      </table>
      <p v-if="!logs.length" class="mt-3 text-sm text-ink-muted">Chưa có lần gọi công cụ nào.</p>
    </div>
    <Pager :meta="logMeta" @go="(p) => (logPage = p)" />
  </section>

  <ConfirmDialog
    :open="!!target"
    :title="mode === 'approve' ? `Duyệt đề xuất #${target?.id}` : `Từ chối đề xuất #${target?.id}`"
    :message="mode === 'approve' ? 'Hệ thống sẽ tạo đơn cho khách theo giá hiện hành (giá đổi thì không tạo). Đơn chuyển khoản sẽ có mã QR SePay để khách trả.' : 'Khách sẽ thấy lý do này ngay trong khung chat.'"
    :confirm-label="mode === 'approve' ? 'Duyệt và tạo đơn' : 'Từ chối'"
    :reason-label="mode === 'reject' ? 'Lý do từ chối' : undefined"
    :busy="busy"
    :error="dialogError"
    @confirm="decide"
    @cancel="target = null"
  />
</template>
