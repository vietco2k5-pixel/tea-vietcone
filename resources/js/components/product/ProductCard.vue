<script setup lang="ts">
import type { ProductCard } from '@/types';
import { money } from '@/format';

defineProps<{ product: ProductCard }>();
</script>

<template>
  <article class="group relative flex flex-col" data-test="product-card">
    <div class="relative aspect-[4/5] overflow-hidden rounded-[var(--radius-card)] bg-leaf-100">
      <img
        v-if="product.image"
        :src="product.image"
        :alt="product.name"
        loading="lazy"
        class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
      />
      <span v-if="!product.in_stock" class="absolute top-3 left-3 rounded-full bg-ink/80 px-3 py-1 text-xs font-medium text-paper">Hết hàng</span>
      <span
        v-else-if="product.purposes.includes('qua_bieu')"
        class="absolute top-3 left-3 rounded-full bg-bronze-200 px-3 py-1 text-xs font-medium text-bronze-600"
      >Hợp làm quà</span>
    </div>
    <div class="mt-3 flex flex-1 flex-col">
      <p class="text-sm text-ink-muted">{{ product.category.name }}</p>
      <h3 class="mt-0.5 font-display text-lg leading-snug">
        <RouterLink :to="`/san-pham/${product.slug}`" class="after:absolute after:inset-0 hover:text-tea-700">{{ product.name }}</RouterLink>
      </h3>
      <p class="mt-auto pt-2 font-semibold text-tea-900">
        <span v-if="product.min_price !== product.max_price" class="text-sm font-normal text-ink-muted">Từ </span>{{ money(product.min_price) }}
      </p>
    </div>
  </article>
</template>
