<script setup lang="ts">
import type { Traceability } from '@/types';
import Icon from '@/components/ui/Icon.vue';

/** Truy xuất nguồn gốc ở trang sản phẩm: chỉ hiện mục và ô đã có thông tin. */
defineProps<{ trace: Traceability; name: string }>();
const mapUrl = (address: string) => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
</script>

<template>
  <section aria-labelledby="trace-title" data-test="traceability">
    <h2 id="trace-title" class="text-3xl text-tea-900">Truy xuất nguồn gốc</h2>
    <ul v-if="trace.certificates.length" class="mt-4 flex flex-wrap gap-2" aria-label="Chứng nhận">
      <li v-for="c in trace.certificates" :key="c" class="flex items-center gap-2 rounded-[10px] bg-sun-300 px-3 py-1.5 text-sm font-semibold"><Icon name="shield" :size="18" class="text-tea-700" />{{ c }}</li>
    </ul>

    <div class="mt-6 space-y-3">
      <details v-for="(s, i) in trace.sections" :key="s.key" :open="i === 0" class="group overflow-hidden rounded-[var(--radius-card)] border border-paper-200 bg-white" :data-test="`trace-section-${s.key}`">
        <summary class="flex cursor-pointer list-none items-center gap-3 px-5 py-4 font-display text-xl font-semibold text-tea-900 group-open:bg-leaf-100 sm:px-6 [&::-webkit-details-marker]:hidden">
          <Icon :name="s.icon" :size="24" class="shrink-0 text-tea-700" />
          <h3 class="min-w-0 flex-1 text-xl">{{ s.title }}</h3>
          <Icon name="plus" :size="20" class="shrink-0 group-open:hidden" />
          <Icon name="minus" :size="20" class="hidden shrink-0 group-open:block" />
        </summary>
        <div class="grid gap-8 px-5 py-6 sm:px-6" :class="{ 'lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:gap-12': s.images.length }">
          <div class="min-w-0 space-y-7">
            <dl v-if="s.rows.length" class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
              <div v-for="r in s.rows" :key="r.key" :class="{ 'sm:col-span-2': r.map }">
                <dt class="text-sm text-ink-muted">{{ r.label }}</dt>
                <dd class="mt-0.5 font-semibold break-words">
                  {{ r.value }}
                  <a v-if="r.map" :href="mapUrl(r.value)" target="_blank" rel="noopener" class="ml-1 inline-flex items-center gap-1 text-sm text-tea-700 underline underline-offset-4"><Icon name="map" :size="16" />Xem bản đồ</a>
                </dd>
              </div>
            </dl>
            <div v-if="s.steps.length">
              <h4 class="font-display text-lg font-semibold text-tea-900">{{ s.steps_title }}</h4>
              <ol class="mt-3 space-y-3">
                <li v-for="(t, n) in s.steps" :key="n" class="flex gap-4"><b class="w-5 shrink-0 text-right font-display text-lg leading-7 text-tea-700">{{ n + 1 }}</b><span class="min-w-0 leading-7 break-words">{{ t }}</span></li>
              </ol>
            </div>
            <p v-if="s.note" class="max-w-prose leading-relaxed break-words whitespace-pre-line text-ink/85">{{ s.note }}</p>
          </div>
          <ul v-if="s.images.length" class="grid grid-cols-2 content-start gap-3">
            <li v-for="(url, n) in s.images" :key="url" :class="{ 'col-span-2': n === 0 && s.images.length % 2 }">
              <a :href="url" target="_blank" rel="noopener" :aria-label="`Mở ảnh ${n + 1}, ${s.title.toLowerCase()}`"><img :src="url" :alt="`${s.title} của ${name}`" loading="lazy" class="aspect-[4/3] w-full rounded-[10px] bg-leaf-100 object-cover" /></a>
            </li>
          </ul>
        </div>
      </details>
    </div>
  </section>
</template>
