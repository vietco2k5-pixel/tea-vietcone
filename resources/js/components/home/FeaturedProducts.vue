<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue';
import { api } from '@/api/client';
import type { Paginated, ProductCard as Card } from '@/types';
import ProductCard from '@/components/product/ProductCard.vue';
import Carousel from '@/components/ui/Carousel.vue';
import Testimonials from './Testimonials.vue';

const products = ref<Card[]>([]);
const loading = ref(true);
const carousel = ref<InstanceType<typeof Carousel> | null>(null);
onMounted(async () => {
  try {
    products.value = (await api.get<Paginated<Card>>('/products', { sort: 'popular', per_page: 8, in_stock: 1 })).data;
  } finally {
    loading.value = false;
    await nextTick();
    carousel.value?.update();
  }
});
</script>

<template>
  <section class="container-page grid gap-10 py-14 sm:py-20 lg:grid-cols-[300px_minmax(0,1fr)] lg:gap-12" aria-labelledby="featured-title">
    <div class="order-2 flex flex-col lg:order-1">
      <Testimonials />
      <RouterLink to="/san-pham" class="btn-primary mt-8 self-start px-7 py-3">Xem tất cả sản phẩm</RouterLink>
    </div>
    <div class="order-1 min-w-0 lg:order-2">
      <Carousel ref="carousel" label="Sản phẩm bán chạy">
        <template #title><h2 id="featured-title" class="text-3xl sm:text-[2.6rem]">Được chọn mua nhiều</h2></template>
        <template v-if="loading">
          <li v-for="i in 4" :key="i" class="aspect-[3/5] w-[72%] shrink-0 animate-pulse rounded-[var(--radius-card)] bg-leaf-100 sm:w-[260px]" />
        </template>
        <li v-else-if="!products.length" class="w-full text-ink-muted">Cửa hàng đang cập nhật sản phẩm mới, mời bạn quay lại sau.</li>
        <li v-for="(p, i) in products" v-else :key="p.id" class="w-[72%] shrink-0 snap-start sm:w-[260px]">
          <ProductCard :product="p" :badge="i < 3 ? 'Bán chạy' : undefined" />
        </li>
      </Carousel>
    </div>
  </section>
</template>
