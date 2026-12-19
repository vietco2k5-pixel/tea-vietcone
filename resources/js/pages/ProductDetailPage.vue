<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError, firstError } from '@/api/client';
import type { ProductCard as Card, ProductDetail } from '@/types';
import { useUiStore } from '@/stores/ui';
import { useCartStore } from '@/stores/cart';
import ImageGallery from '@/components/product/ImageGallery.vue';
import VariantPicker from '@/components/product/VariantPicker.vue';
import TasteMeter from '@/components/product/TasteMeter.vue';
import ProductCard from '@/components/product/ProductCard.vue';
import NotFoundPage from './NotFoundPage.vue';
import Icon from '@/components/ui/Icon.vue';

/** Chi tiết sản phẩm (FR-04). */
const route = useRoute();
const ui = useUiStore();
const cart = useCartStore();
const product = ref<ProductDetail | null>(null);
const related = ref<Card[]>([]);
const notFound = ref(false);
const tab = ref<'mo-ta' | 'cach-pha' | 'bao-quan'>('mo-ta');

async function load(slug: string) {
  notFound.value = false;
  product.value = null;
  try {
    product.value = (await api.get<{ data: ProductDetail }>(`/products/${encodeURIComponent(slug)}`)).data;
    document.title = `${product.value.name} | Chè Việt Tân Cương`;
    related.value = (await api.get<{ data: Card[] }>(`/products/${encodeURIComponent(slug)}/related`)).data;
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) notFound.value = true;
    else throw e;
  }
}
watch(() => route.params.slug as string, (s) => s && load(s), { immediate: true });

const tabs = computed(() =>
  [
    { key: 'mo-ta' as const, label: 'Mô tả', body: product.value?.description },
    { key: 'cach-pha' as const, label: 'Cách pha', body: product.value?.brewing_guide },
    { key: 'bao-quan' as const, label: 'Bảo quản', body: product.value?.storage_guide },
  ].filter((t) => t.body),
);
const currentTab = computed(() => tabs.value.find((t) => t.key === tab.value) ?? tabs.value[0]);

async function onAdd(e: { variantId: number; quantity: number }) {
  try {
    await cart.add(e.variantId, e.quantity);
    ui.toast(`Đã thêm ${e.quantity} sản phẩm vào giỏ.`);
  } catch (err) {
    ui.toast(firstError(err, 'quantity') ?? (err as Error).message, 'error');
  }
}
</script>

<template>
  <NotFoundPage v-if="notFound" />
  <div v-else-if="!product" class="container-page grid gap-10 py-10 lg:grid-cols-2" aria-busy="true">
    <div class="aspect-square animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
    <div class="space-y-4">
      <div class="h-10 w-3/4 animate-pulse rounded bg-leaf-100" />
      <div class="h-6 w-1/3 animate-pulse rounded bg-leaf-100" />
    </div>
  </div>
  <div v-else>
    <div class="container-page py-8">
      <nav aria-label="Đường dẫn" class="text-sm text-ink-muted">
        <RouterLink to="/" class="hover:text-tea-700">Trang chủ</RouterLink><span class="mx-2">/</span>
        <RouterLink :to="`/san-pham?category=${product.category.slug}`" class="hover:text-tea-700">{{ product.category.name }}</RouterLink>
        <span class="mx-2">/</span><span class="text-ink">{{ product.name }}</span>
      </nav>

      <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-16">
        <ImageGallery :images="product.images" :name="product.name" />
        <div>
          <p class="text-sm text-ink-muted">{{ product.tea_type_label }}, {{ product.origin }}</p>
          <h1 class="mt-1 text-3xl sm:text-4xl" data-test="product-name">{{ product.name }}</h1>
          <p v-if="product.short_description" class="mt-4 text-ink/80">{{ product.short_description }}</p>
          <div class="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2">
            <TasteMeter :value="product.astringency" :label="product.taste_label" />
          </div>
          <div class="mt-8 border-t border-paper-200 pt-8">
            <VariantPicker :variants="product.variants" @add="onAdd" />
          </div>
          <button type="button" class="mt-6 flex items-center gap-2 text-sm font-semibold text-tea-700 hover:underline" @click="ui.openChat(`Tư vấn giúp mình về ${product.name}`)">
            <Icon name="chat" :size="18" />Hỏi trợ lý về sản phẩm này
          </button>
        </div>
      </div>

      <section v-if="tabs.length" class="mt-16 max-w-3xl">
        <div class="flex gap-6 border-b border-paper-200" role="tablist">
          <button
            v-for="t in tabs"
            :key="t.key"
            role="tab"
            type="button"
            :aria-selected="currentTab?.key === t.key"
            class="-mb-px border-b-2 py-3 font-semibold"
            :class="currentTab?.key === t.key ? 'border-tea-700 text-tea-900' : 'border-transparent text-ink-muted hover:text-ink'"
            @click="tab = t.key"
          >
            {{ t.label }}
          </button>
        </div>
        <div role="tabpanel" class="mt-6 whitespace-pre-line leading-relaxed">{{ currentTab?.body }}</div>
      </section>
    </div>

    <section v-if="related.length" class="bg-white py-16">
      <div class="container-page">
        <h2 class="text-2xl sm:text-3xl">Có thể bạn cũng thích</h2>
        <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-4 lg:gap-x-6">
          <ProductCard v-for="p in related.slice(0, 4)" :key="p.id" :product="p" />
        </div>
      </div>
    </section>
  </div>
</template>
