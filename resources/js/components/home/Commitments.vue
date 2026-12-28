<script setup lang="ts">
import TeaArt from '@/components/art/TeaArt.vue';

const items = [
  { art: 'bud', title: 'Chè vùng Thái Nguyên' },
  { art: 'pot', title: 'Ghi rõ loại búp và vị' },
  { art: 'truck', title: 'Giao hàng toàn quốc' },
  { art: 'return', title: 'Đổi trả trong 3 ngày' },
] as const;
</script>

<template>
  <section class="bg-sun-500" aria-label="Cam kết của cửa hàng">
    <ul class="container-page grid grid-cols-2 gap-y-6 py-7 md:grid-cols-4">
      <li v-for="(c, i) in items" :key="c.title" class="relative flex flex-col items-center gap-2 px-2 text-center">
        <TeaArt :name="c.art" :size="60" />
        <p class="font-semibold text-tea-900 sm:text-lg">{{ c.title }}</p>
        <span v-if="i < items.length - 1" class="absolute top-1/2 -right-1.5 hidden size-3 -translate-y-1/2 rotate-45 bg-son-600 md:block" aria-hidden="true" />
      </li>
    </ul>
  </section>
</template>
