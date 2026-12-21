<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import type { Paginated, ProductCard as Card } from '@/types';
import ProductCard from '@/components/product/ProductCard.vue';

const products = ref<Card[]>([]);
const loading = ref(true);
onMounted(async () => {
  try {
    products.value = (await api.get<Paginated<Card>>('/products', { sort: 'popular', per_page: 8, in_stock: 1 })).data;
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section class="bg-white py-12 sm:py-20" aria-labelledby="featured-title">
    <div class="container-page">
      <h2 id="featured-title" class="text-3xl sm:text-4xl">Được chọn mua nhiều</h2>
      <p class="mt-3 max-w-xl text-ink-muted">Những loại khách quen đặt lại nhiều lần, xếp theo số lượng đã bán.</p>
      <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
        <template v-if="loading">
          <div v-for="i in 8" :key="i" class="aspect-[4/5] animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
        </template>
        <ProductCard v-for="p in products" v-else :key="p.id" :product="p" />
      </div>
    </div>
  </section>
</template>
