<script setup lang="ts">
import { nextTick, ref } from 'vue';
import { useCatalogStore } from '@/stores/catalog';
import TeaArt from '@/components/art/TeaArt.vue';
import Carousel from '@/components/ui/Carousel.vue';

const catalog = useCatalogStore();
const carousel = ref<InstanceType<typeof Carousel> | null>(null);
catalog.loadCategories().then(async () => {
  await nextTick();
  carousel.value?.update();
});
</script>

<template>
  <section v-if="catalog.categories.length" class="container-page pb-14 sm:pb-20" aria-label="Danh mục chè">
    <Carousel ref="carousel" label="Danh mục chè">
      <template #title><h2 class="text-3xl sm:text-[2.6rem]">Mỗi loại chè một búp, một vị</h2></template>
      <li v-for="c in catalog.categories" :key="c.slug" class="group relative w-[62%] shrink-0 snap-start sm:w-[calc((100%-2rem)/3)] lg:w-[calc((100%-4rem)/5)]">
        <div class="grid aspect-square place-items-center overflow-hidden rounded-[var(--radius-card)] bg-sun-500">
          <img v-if="c.image" :src="c.image" alt="" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.04]" />
          <TeaArt v-else name="bud" :size="120" />
        </div>
        <div class="mt-3 text-center">
          <RouterLink :to="`/san-pham?category=${c.slug}`" class="font-display text-xl font-bold text-tea-900 after:absolute after:inset-0 group-hover:underline">{{ c.name }}</RouterLink>
          <p class="text-sm text-ink-muted">{{ c.product_count }} sản phẩm</p>
        </div>
      </li>
    </Carousel>
  </section>
</template>
