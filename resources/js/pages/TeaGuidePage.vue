<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { api } from '@/api/client';
import { TEA_TYPES } from '@/format';
import { useUiStore } from '@/stores/ui';

/** Cách pha và bảo quản chè, lấy từ kho kiến thức của cửa hàng (FR-12). */
interface Entry { id: number; topic: 'brewing' | 'storage' | 'general'; tea_type: string | null; title: string; content: string }
const ui = useUiStore();
const entries = ref<Entry[] | null>(null);
const failed = ref(false);
onMounted(async () => {
  try {
    entries.value = (await api.get<{ data: Entry[] }>('/tea-guide')).data;
  } catch {
    failed.value = true;
  }
});
/** Mỗi loại chè một khối, theo thứ tự trong TEA_TYPES; mục chung xếp cuối. */
const groups = computed(() => {
  const list = entries.value ?? [];
  const byType = Object.keys(TEA_TYPES)
    .map((t) => ({ key: t, name: TEA_TYPES[t], brewing: list.filter((e) => e.tea_type === t && e.topic === 'brewing'), storage: list.filter((e) => e.tea_type === t && e.topic === 'storage') }))
    .filter((g) => g.brewing.length || g.storage.length);
  return { byType, general: list.filter((e) => !e.tea_type) };
});
/** Tách hướng dẫn thành từng câu để đọc theo bước. */
const steps = (text: string) => text.split(/(?<=\.)\s+/).filter(Boolean);
</script>

<template>
  <div class="container-page py-12">
    <header class="max-w-2xl">
      <h1 class="text-4xl sm:text-5xl">Cách pha chè</h1>
      <p class="mt-4 text-lg text-ink/80">Mỗi loại búp cần lượng chè, nhiệt độ nước và thời gian hãm khác nhau. Hướng dẫn dưới đây do cửa hàng biên soạn cho từng dòng chè đang bán.</p>
    </header>

    <div v-if="!entries && !failed" class="mt-10 h-64 animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
    <p v-if="failed" class="mt-10 text-ink-muted" role="alert">Chưa tải được hướng dẫn. Bạn thử tải lại trang nhé.</p>
    <p v-else-if="entries && !entries.length" class="mt-10 text-ink-muted">Cửa hàng đang biên soạn hướng dẫn.</p>

    <nav v-if="groups.byType.length > 1" aria-label="Loại chè" class="mt-8 flex flex-wrap gap-2">
      <a v-for="g in groups.byType" :key="g.key" :href="`#${g.key}`" class="rounded-full border border-tea-300 bg-white px-4 py-1.5 text-sm hover:bg-leaf-100">{{ g.name }}</a>
    </nav>

    <section v-for="g in groups.byType" :id="g.key" :key="g.key" class="mt-12 scroll-mt-24 border-t border-paper-200 pt-10" data-test="guide-group">
      <h2 class="text-3xl">{{ g.name }}</h2>
      <div class="mt-6 grid gap-8 lg:grid-cols-[3fr_2fr]">
        <div v-for="e in g.brewing" :key="e.id">
          <h3 class="font-sans text-sm font-semibold text-tea-700">Pha</h3>
          <ol class="mt-3 space-y-2">
            <li v-for="(s, i) in steps(e.content)" :key="i" class="flex gap-3">
              <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-leaf-100 text-xs font-semibold text-tea-900">{{ i + 1 }}</span>
              <span class="leading-relaxed">{{ s }}</span>
            </li>
          </ol>
        </div>
        <div v-for="e in g.storage" :key="e.id" class="rounded-[var(--radius-card)] bg-white p-6 ring-1 ring-paper-200">
          <h3 class="font-sans text-sm font-semibold text-tea-700">Bảo quản</h3>
          <p class="mt-3 leading-relaxed text-ink/85">{{ e.content }}</p>
        </div>
      </div>
    </section>

    <section v-if="groups.general.length" class="mt-12 border-t border-paper-200 pt-10">
      <h2 class="text-3xl">Kiến thức chung</h2>
      <article v-for="e in groups.general" :key="e.id" class="mt-6 max-w-3xl">
        <h3 class="text-xl">{{ e.title }}</h3>
        <p class="mt-2 leading-relaxed text-ink/85">{{ e.content }}</p>
      </article>
    </section>

    <aside class="mt-14 flex flex-wrap items-center justify-between gap-4 rounded-[var(--radius-card)] bg-tea-900 p-8 text-paper">
      <p class="max-w-xl font-display text-2xl text-paper">Chưa chắc loại chè của mình pha thế nào? Hỏi trợ lý, câu trả lời lấy từ chính hướng dẫn này.</p>
      <button class="btn bg-paper text-tea-900 hover:bg-leaf-100" @click="ui.openChat('Pha chè móc câu thế nào cho ngon?')">Hỏi trợ lý chè</button>
    </aside>
  </div>
</template>
