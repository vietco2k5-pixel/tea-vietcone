<script setup lang="ts">
import { computed, ref } from 'vue';
import { money } from '@/format';

/**
 * Cột doanh thu theo ngày (một chuỗi, một màu): đầu cột bo 4px neo vào trục 0, lưới mờ,
 * chú thích khi rê chuột/focus, và bảng số liệu cho trình đọc màn hình.
 */
const props = defineProps<{ data: { date: string; revenue: number }[] }>();
const W = 640, H = 220, PAD = { l: 56, r: 8, t: 12, b: 28 };
const hover = ref<number | null>(null);

const max = computed(() => Math.max(...props.data.map((d) => d.revenue), 0));
/** Bước lưới "đẹp" (1, 2, 5 × 10^n) để có khoảng 4 vạch. */
const ticks = computed(() => {
  if (!max.value) return [0];
  const raw = max.value / 4, p = 10 ** Math.floor(Math.log10(raw));
  const step = [1, 2, 5, 10].map((m) => m * p).find((s) => s >= raw)!;
  return Array.from({ length: Math.ceil(max.value / step) + 1 }, (_, i) => i * step);
});
const top = computed(() => ticks.value[ticks.value.length - 1] || 1);
const plotW = W - PAD.l - PAD.r, plotH = H - PAD.t - PAD.b;
const band = computed(() => plotW / Math.max(props.data.length, 1));
const y = (v: number) => PAD.t + plotH - (v / top.value) * plotH;
const short = (v: number) => (v >= 1e6 ? `${+(v / 1e6).toFixed(1)} tr` : v >= 1e3 ? `${Math.round(v / 1e3)} k` : `${v}`);
const day = (iso: string) => `${iso.slice(8, 10)}/${iso.slice(5, 7)}`;
/** Cột có đầu bo 4px, đáy vuông nằm trên trục. */
function barPath(i: number, v: number) {
  const w = Math.max(band.value - 6, 2), x = PAD.l + i * band.value + 3, y0 = PAD.t + plotH, y1 = y(v), r = Math.min(4, w / 2, y0 - y1);
  return `M${x},${y0}V${y1 + r}Q${x},${y1} ${x + r},${y1}H${x + w - r}Q${x + w},${y1} ${x + w},${y1 + r}V${y0}Z`;
}
const total = computed(() => props.data.reduce((s, d) => s + d.revenue, 0));
</script>

<template>
  <div class="overflow-x-auto">
  <figure class="relative min-w-[560px]">
    <svg :viewBox="`0 0 ${W} ${H}`" class="w-full" role="img" :aria-label="`Doanh thu 14 ngày, tổng ${money(total)}`" @mouseleave="hover = null">
      <g class="text-[11px]" fill="currentColor">
        <g v-for="t in ticks" :key="t">
          <line :x1="PAD.l" :x2="W - PAD.r" :y1="y(t)" :y2="y(t)" class="stroke-paper-200" :stroke-width="t === 0 ? 1.5 : 1" />
          <text :x="PAD.l - 8" :y="y(t) + 4" text-anchor="end" class="fill-ink-muted tabular-nums">{{ short(t) }}</text>
        </g>
        <template v-for="(d, i) in data" :key="d.date">
          <path v-if="d.revenue > 0" :d="barPath(i, d.revenue)" class="transition-colors" :class="hover === i ? 'fill-tea-700' : 'fill-tea-500'" />
          <text v-if="i % 2 === data.length % 2 || data.length <= 7" :x="PAD.l + i * band + band / 2" :y="H - 8" text-anchor="middle" class="fill-ink-muted">{{ day(d.date) }}</text>
          <rect :x="PAD.l + i * band" :y="PAD.t" :width="band" :height="plotH" fill="transparent" tabindex="0" class="outline-none"
            :aria-label="`${day(d.date)}: ${money(d.revenue)}`" @mouseenter="hover = i" @focus="hover = i" @blur="hover = null" />
        </template>
      </g>
    </svg>
    <div v-if="hover !== null" data-test="bar-tip" class="pointer-events-none absolute top-0 rounded-lg bg-white px-3 py-2 text-sm shadow-md ring-1 ring-paper-200"
      :style="{ left: `${((PAD.l + hover * band + band / 2) / W) * 100}%`, transform: 'translateX(-50%)' }">
      <p class="text-ink-muted">{{ day(data[hover].date) }}</p>
      <p class="font-semibold tabular-nums">{{ money(data[hover].revenue) }}</p>
    </div>
    <p v-if="!total" class="absolute inset-x-0 top-1/3 text-center text-sm text-ink-muted">Chưa có đơn hoàn thành trong 14 ngày qua.</p>
    <table class="sr-only">
      <caption>Doanh thu theo ngày</caption>
      <tr><th scope="col">Ngày</th><th scope="col">Doanh thu</th></tr>
      <tr v-for="d in data" :key="d.date"><td>{{ day(d.date) }}</td><td>{{ money(d.revenue) }}</td></tr>
    </table>
  </figure>
  </div>
</template>
