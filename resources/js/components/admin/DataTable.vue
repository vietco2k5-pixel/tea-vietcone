<script setup lang="ts" generic="T extends Record<string, any>">
/** Bảng dữ liệu quản trị: cột khai báo, ô tùy biến qua slot `cell-<key>`, trạng thái tải và rỗng. */
defineProps<{ columns: { key: string; label: string; align?: 'right' | 'left' }[]; rows: T[]; loading?: boolean; empty?: string; rowKey?: string }>();
</script>

<template>
  <div class="card overflow-x-auto ring-1 ring-paper-200">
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
</template>
