<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { api, errorMessage } from '@/api/client';
import { money } from '@/format';
import RevenueBars from '@/components/admin/RevenueBars.vue';
import Icon from '@/components/ui/Icon.vue';

interface Report {
  from: string;
  to: string;
  total_revenue: number;
  completed_orders: number;
  revenue_by_day: { date: string; revenue: number }[];
  revenue_by_category: { category: string; revenue: number; quantity: number }[];
  orders_by_method: { method: string; label: string; orders: number; amount: number }[];
  cancel_rate: { orders: number; cancelled: number; rate: number };
  advisor: { sessions: number; messages: number; llm_share: number; rules_share: number; avg_latency_ms: number; guarded_count: number };
}

const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const today = new Date();
const range = reactive({ from: iso(new Date(today.getFullYear(), today.getMonth(), today.getDate() - 29)), to: iso(today) });
const report = ref<Report | null>(null);
const loading = ref(false);
const error = ref('');
const pct = (n: number) => `${(n * 100).toLocaleString('vi-VN', { maximumFractionDigits: 1 })}%`;
const maxCategory = computed(() => Math.max(1, ...(report.value?.revenue_by_category ?? []).map((c) => c.revenue)));
const exportUrl = computed(() => `/api/v1/admin/reports/export.csv?from=${range.from}&to=${range.to}`);

async function load() {
  loading.value = true;
  error.value = '';
  try {
    report.value = (await api.get<{ data: Report }>('/admin/reports', { from: range.from, to: range.to })).data;
  } catch (e) {
    error.value = errorMessage(e);
  } finally {
    loading.value = false;
  }
}
function preset(days: number) {
  const end = new Date();
  range.to = iso(end);
  range.from = iso(new Date(end.getFullYear(), end.getMonth(), end.getDate() - days + 1));
  load();
}
onMounted(load);
</script>

<template>
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl sm:text-3xl">Thống kê</h1>
      <p class="mt-1 text-sm text-ink-muted">Doanh thu chỉ tính đơn hoàn thành, theo ngày hoàn thành. Tối đa 366 ngày mỗi lần xem.</p>
    </div>
    <a :href="exportUrl" class="btn-ghost border border-paper-200" data-test="report-export"><Icon name="download" :size="18" />Xuất CSV</a>
  </div>

  <form class="mt-6 flex flex-wrap items-end gap-3" @submit.prevent="load">
    <div><label for="r-from" class="label">Từ ngày</label><input id="r-from" v-model="range.from" type="date" class="field" required /></div>
    <div><label for="r-to" class="label">Đến ngày</label><input id="r-to" v-model="range.to" type="date" class="field" required /></div>
    <button type="submit" class="btn-primary" :disabled="loading" data-test="report-apply">Xem thống kê</button>
    <div class="flex gap-1">
      <button v-for="d in [7, 30, 90, 365]" :key="d" type="button" class="rounded-lg px-3 py-1.5 text-sm ring-1 ring-paper-200 hover:bg-white" @click="preset(d)">{{ d }} ngày</button>
    </div>
  </form>
  <p v-if="error" class="field-error mt-3" role="alert">{{ error }}</p>

  <template v-if="report">
    <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card p-5 ring-1 ring-paper-200"><dt class="text-sm text-ink-muted">Doanh thu</dt><dd class="mt-2 font-semibold text-3xl tabular-nums text-tea-900" data-test="report-revenue">{{ money(report.total_revenue) }}</dd></div>
      <div class="card p-5 ring-1 ring-paper-200"><dt class="text-sm text-ink-muted">Đơn hoàn thành</dt><dd class="mt-2 font-semibold text-3xl tabular-nums">{{ report.completed_orders }}</dd></div>
      <div class="card p-5 ring-1 ring-paper-200"><dt class="text-sm text-ink-muted">Tỷ lệ hủy</dt><dd class="mt-2 font-semibold text-3xl tabular-nums">{{ pct(report.cancel_rate.rate) }}</dd><dd class="mt-1 text-sm text-ink-muted">{{ report.cancel_rate.cancelled }}/{{ report.cancel_rate.orders }} đơn đặt trong kỳ</dd></div>
      <div class="card p-5 ring-1 ring-paper-200"><dt class="text-sm text-ink-muted">Hội thoại trợ lý</dt><dd class="mt-2 font-semibold text-3xl tabular-nums">{{ report.advisor.sessions }}</dd><dd class="mt-1 text-sm text-ink-muted">{{ report.advisor.messages }} câu trả lời</dd></div>
    </dl>

    <section class="card mt-6 p-5 ring-1 ring-paper-200">
      <h2 class="font-display text-xl">Doanh thu theo ngày</h2>
      <div class="mt-4"><RevenueBars :data="report.revenue_by_day" aria-label="Doanh thu theo ngày trong kỳ" empty-text="Không có đơn hoàn thành trong khoảng này." /></div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
      <section class="card p-5 ring-1 ring-paper-200">
        <h2 class="font-display text-xl">Tiền hàng theo danh mục</h2>
        <p class="text-sm text-ink-muted">Không gồm phí giao hàng.</p>
        <p v-if="!report.revenue_by_category.length" class="mt-4 text-sm text-ink-muted">Chưa có đơn hoàn thành.</p>
        <table v-else class="mt-4 w-full text-sm">
          <thead class="sr-only"><tr><th>Danh mục</th><th>Tiền hàng</th><th>Số lượng</th></tr></thead>
          <tbody>
            <tr v-for="c in report.revenue_by_category" :key="c.category" class="align-middle">
              <td class="py-2 pr-3">{{ c.category }}</td>
              <td class="w-1/2 py-2"><span class="block h-2.5 rounded-r bg-tea-500" :style="{ width: `${Math.max(2, (c.revenue / maxCategory) * 100)}%` }" /></td>
              <td class="py-2 pl-3 text-right tabular-nums">{{ money(c.revenue) }}<span class="block text-xs text-ink-muted">{{ c.quantity }} sản phẩm</span></td>
            </tr>
          </tbody>
        </table>
      </section>
      <section class="card p-5 ring-1 ring-paper-200">
        <h2 class="font-display text-xl">Phương thức thanh toán</h2>
        <p class="text-sm text-ink-muted">Đơn đặt trong kỳ, mọi trạng thái.</p>
        <p v-if="!report.orders_by_method.length" class="mt-4 text-sm text-ink-muted">Chưa có đơn.</p>
        <table v-else class="mt-4 w-full text-sm">
          <thead><tr class="text-left text-ink-muted"><th class="py-1 font-normal">Phương thức</th><th class="py-1 text-right font-normal">Số đơn</th><th class="py-1 text-right font-normal">Giá trị</th></tr></thead>
          <tbody><tr v-for="m in report.orders_by_method" :key="m.method" class="border-t border-paper-200"><td class="py-2">{{ m.label }}</td><td class="py-2 text-right tabular-nums">{{ m.orders }}</td><td class="py-2 text-right tabular-nums">{{ money(m.amount) }}</td></tr></tbody>
        </table>
      </section>
    </div>

    <section class="card mt-6 p-5 ring-1 ring-paper-200">
      <h2 class="font-display text-xl">Trợ lý chọn chè</h2>
      <p class="text-sm text-ink-muted">Chỉ tính hội thoại của khách đã đăng nhập; khách vãng lai không được lưu.</p>
      <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-4">
        <div><dt class="text-ink-muted">Có hỗ trợ AI</dt><dd class="mt-1 text-lg tabular-nums">{{ pct(report.advisor.llm_share) }}</dd></div>
        <div><dt class="text-ink-muted">Theo dữ liệu cửa hàng (luật)</dt><dd class="mt-1 text-lg tabular-nums">{{ pct(report.advisor.rules_share) }}</dd></div>
        <div><dt class="text-ink-muted">Độ trễ trung bình</dt><dd class="mt-1 text-lg tabular-nums">{{ report.advisor.avg_latency_ms }} ms</dd></div>
        <div><dt class="text-ink-muted">Lần chặn hoặc thay lời</dt><dd class="mt-1 text-lg tabular-nums">{{ report.advisor.guarded_count }}</dd></div>
      </dl>
      <RouterLink to="/quan-tri/hoi-thoai-ai" class="mt-4 inline-block text-sm underline underline-offset-2">Xem các hội thoại</RouterLink>
    </section>
  </template>
</template>
