<script setup lang="ts">
import { useCatalogStore } from '@/stores/catalog';

const catalog = useCatalogStore();
catalog.loadCategories();
</script>

<template>
  <section class="container-page py-12 sm:py-20" aria-labelledby="cat-title">
    <div class="flex flex-wrap items-end justify-between gap-4">
      <h2 id="cat-title" class="text-3xl sm:text-4xl">Mỗi loại chè một búp, một vị</h2>
      <RouterLink to="/san-pham" class="font-semibold text-tea-700 underline-offset-4 hover:underline">Xem tất cả sản phẩm</RouterLink>
    </div>
    <ul class="mt-6 grid grid-cols-2 gap-3 sm:mt-10 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
      <li v-for="c in catalog.categories" :key="c.slug" class="group relative overflow-hidden rounded-[var(--radius-card)] bg-tea-900">
        <img v-if="c.image" :src="c.image" :alt="''" loading="lazy" class="aspect-[4/3] w-full object-cover sm:aspect-[3/4] opacity-90 transition-opacity group-hover:opacity-75" />
        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-tea-950/90 to-transparent p-4 pt-12">
          <RouterLink :to="`/san-pham?category=${c.slug}`" class="font-display text-lg text-paper after:absolute after:inset-0">{{ c.name }}</RouterLink>
          <p class="text-sm text-paper/75">{{ c.product_count }} sản phẩm</p>
        </div>
      </li>
    </ul>
  </section>
</template>
