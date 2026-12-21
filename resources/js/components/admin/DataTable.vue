<script setup lang="ts" generic="T extends Record<string, any>">
/**
 * Bảng dữ liệu quản trị: cột khai báo, ô tùy biến qua slot `cell-<key>`, trạng thái tải và rỗng.
 * Trên điện thoại mỗi dòng hiện thành một thẻ (cột đầu làm tiêu đề, các cột còn lại dạng nhãn: giá trị) để không phải cuộn ngang.
 */
import { onBeforeUnmount, ref } from 'vue';

defineProps<{ columns: { key: string; label: string; align?: 'right' | 'left' }[]; rows: T[]; loading?: boolean; empty?: string; rowKey?: string }>();

// Chỉ dựng một kiểu hiển thị (bảng hoặc thẻ) để mỗi ô, nút và data-test chỉ có một bản trong trang.
const mq = typeof window !== 'undefined' && window.matchMedia ? window.matchMedia('(max-width: 639px)') : null;
const mobile = ref(mq?.matches ?? false);
const onChange = (e: MediaQueryListEvent) => (mobile.value = e.matches);
mq?.addEventListener?.('change', onChange);
onBeforeUnmount(() => mq?.removeEventListener?.('change', onChange));
</script>

<template>
  <div>
    <div v-if="!mobile" class="card overflow-x-auto ring-1 ring-paper-200">
      <table class="w-full min-w-[640px] text-sm">
        <thead class="border-b border-paper-200 bg-leaf-50 text-left text-ink-muted">
          <tr>
            <th v-for="c in columns" :key="c.key" scope="col" class="px-4 py-3 font-medium" :class="{ 'text-right': c.align === 'right' }">{{ c.label }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-paper-200">
          <tr v-if="loading && !rows.length"><td :colspan="columns.length" class="px-4 py-10 text-center text-ink-muted">Đang tải…</td></tr>
          <tr v-else-if="!rows.length"><td :colspan="columns.length" class="px-4 py-10 text-center text-ink-muted">{{ empty ?? 'Chưa có dữ liệu.' }}</td></tr>
          <tr v-for="(row, i) in rows" :key="rowKey ? row[rowKey] : i" class="hover:bg-paper/60">
            <td v-for="c in columns" :key="c.key" class="px-4 py-3 align-middle" :class="{ 'text-right tabular-nums': c.align === 'right' }">
              <slot :name="`cell-${c.key}`" :row="row">{{ row[c.key] }}</slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <ul v-else class="space-y-3" data-test="table-cards">
      <li v-if="loading && !rows.length" class="card p-6 text-center text-sm text-ink-muted ring-1 ring-paper-200">Đang tải…</li>
      <li v-else-if="!rows.length" class="card p-6 text-center text-sm text-ink-muted ring-1 ring-paper-200">{{ empty ?? 'Chưa có dữ liệu.' }}</li>
      <li v-for="(row, i) in rows" :key="rowKey ? row[rowKey] : i" class="card p-4 text-sm ring-1 ring-paper-200">
        <div class="font-medium"><slot :name="`cell-${columns[0].key}`" :row="row">{{ row[columns[0].key] }}</slot></div>
        <dl class="mt-2 space-y-1.5">
          <div v-for="c in columns.slice(1)" :key="c.key" class="flex items-start justify-between gap-3">
            <dt class="shrink-0 text-ink-muted">{{ c.label }}</dt>
            <dd class="min-w-0 text-right"><slot :name="`cell-${c.key}`" :row="row">{{ row[c.key] }}</slot></dd>
          </div>
        </dl>
      </li>
    </ul>
  </div>
</template>
