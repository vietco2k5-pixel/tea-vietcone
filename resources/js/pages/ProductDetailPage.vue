<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api, ApiError, firstError } from '@/api/client';
import type { ProductCard as Card, ProductDetail } from '@/types';
import { useUiStore } from '@/stores/ui';
import { useCartStore } from '@/stores/cart';
import ImageGallery from '@/components/product/ImageGallery.vue';
import VariantPicker from '@/components/product/VariantPicker.vue';
import BuyNowDialog from '@/components/product/BuyNowDialog.vue';
import TasteMeter from '@/components/product/TasteMeter.vue';
import ProductCard from '@/components/product/ProductCard.vue';
import NotFoundPage from './NotFoundPage.vue';
import TraceSections from '@/components/product/TraceSections.vue';
import Accordion from '@/components/ui/Accordion.vue';
import Icon from '@/components/ui/Icon.vue';

/** Chi tiết sản phẩm (FR-04). */
const route = useRoute();
const ui = useUiStore();
const cart = useCartStore();
const product = ref<ProductDetail | null>(null);
const related = ref<Card[]>([]);
const notFound = ref(false);
const failed = ref(false);
const buying = ref<{ variantId: number; quantity: number } | null>(null);

let latest = '';
async function load(slug: string) {
  latest = slug; // bấm nhanh qua nhiều sản phẩm: chỉ nhận kết quả của sản phẩm sau cùng
  notFound.value = failed.value = false;
  related.value = [];
  product.value = null;
  buying.value = null;
  try {
    const { data } = await api.get<{ data: ProductDetail }>(`/products/${encodeURIComponent(slug)}`);
    if (latest !== slug) return;
    product.value = data;
    document.title = `${product.value.name} | Chè Thái Nguyên`;
  } catch (e) {
    if (latest !== slug) return;
    if (e instanceof ApiError && e.status === 404) notFound.value = true;
    else failed.value = true;
    return;
  }
  // Sản phẩm liên quan chỉ là phần phụ: tải lỗi thì ẩn, không ảnh hưởng trang.
  const more = await api.get<{ data: Card[] }>(`/products/${encodeURIComponent(slug)}/related`).catch(() => null);
  if (more && latest === slug) related.value = more.data;
}
watch(() => route.params.slug as string, (s) => s && load(s), { immediate: true });

/** Tách hướng dẫn pha thành từng câu để đọc theo bước. */
const brewSteps = computed(() => (product.value?.brewing_guide ?? '').split(/(?<=\.)\s+/).filter(Boolean));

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
  <div v-else-if="failed" class="container-page py-16">
    <div class="card p-8 text-center">
      <p>Không tải được sản phẩm. Kiểm tra kết nối mạng rồi thử lại.</p>
      <button type="button" class="btn-secondary mt-4" @click="load(route.params.slug as string)">Tải lại</button>
    </div>
  </div>
  <div v-else-if="!product" class="container-page grid gap-10 py-10 lg:grid-cols-2" aria-busy="true">
    <div class="aspect-square animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
    <div class="space-y-4">
      <div class="h-10 w-3/4 animate-pulse rounded bg-leaf-100" />
      <div class="h-6 w-1/3 animate-pulse rounded bg-leaf-100" />
    </div>
  </div>
  <div v-else>
    <BuyNowDialog v-if="buying" :name="product.name" :image="product.images[0]?.url" :options="product.variants" :variant-id="buying.variantId" :quantity="buying.quantity" @close="buying = null" />
    <div class="container-page py-6 sm:py-8">
      <nav aria-label="Đường dẫn" class="text-sm text-ink-muted">
        <RouterLink to="/" class="hover:text-tea-700">Trang chủ</RouterLink><span class="mx-2">/</span>
        <RouterLink :to="`/san-pham?category=${product.category.slug}`" class="hover:text-tea-700">{{ product.category.name }}</RouterLink>
        <span class="mx-2">/</span><span class="text-ink">{{ product.name }}</span>
      </nav>

      <div class="mt-5 grid grid-cols-1 gap-8 lg:grid-cols-2 lg:gap-14">
        <div class="lg:sticky lg:top-24 lg:self-start"><ImageGallery :images="product.images" :name="product.name" /></div>
        <div class="lg:py-3">
          <h1 class="text-4xl text-tea-900 sm:text-5xl" data-test="product-name">{{ product.name }}</h1>
          <p class="mt-2 text-ink-muted">{{ product.tea_type_label }}, {{ product.origin }}</p>
          <p v-if="product.short_description" class="mt-4 text-lg leading-relaxed">{{ product.short_description }}</p>
          <TasteMeter class="mt-5" :value="product.astringency" :label="product.taste_label" />
          <div class="mt-6"><VariantPicker :key="product.id" :variants="product.variants" :name="product.name" :image="product.images[0]?.url" @add="onAdd" @buy="buying = $event" /></div>
          <button type="button" class="mt-5 flex items-center gap-2 text-sm font-semibold text-tea-700 underline underline-offset-4" @click="ui.openChat(`Tư vấn giúp mình về ${product.name}`)">
            <Icon name="chat" :size="18" />Hỏi trợ lý về sản phẩm này
          </button>

          <div class="mt-8 space-y-4">
            <Accordion v-if="product.description && !product.traceability?.sections.length" title="Mô tả" open><p class="whitespace-pre-line">{{ product.description }}</p></Accordion>
            <Accordion v-if="brewSteps.length" title="Cách pha">
              <ol class="space-y-2">
                <li v-for="(s, i) in brewSteps" :key="i" class="flex gap-3"><b class="font-display text-lg leading-6 text-tea-700">{{ i + 1 }}</b><span>{{ s }}</span></li>
              </ol>
            </Accordion>
            <Accordion v-if="product.storage_guide" title="Bảo quản"><p class="whitespace-pre-line">{{ product.storage_guide }}</p></Accordion>
            <Accordion title="Giao hàng và đổi trả">
              <p>Giao toàn quốc, miễn phí cho đơn từ 500.000 đ. Bạn gửi yêu cầu trả hàng trong 3 ngày kể từ khi nhận, ngay ở trang chi tiết đơn.</p>
              <p class="mt-2"><RouterLink to="/chinh-sach/doi-tra" class="font-semibold text-tea-700 underline underline-offset-4">Xem chính sách đổi trả</RouterLink></p>
            </Accordion>
          </div>
        </div>
      </div>
      <TraceSections v-if="product.traceability" :key="product.id" class="mt-12 sm:mt-16" :trace="product.traceability" :name="product.name" />
    </div>

    <section v-if="related.length" class="mt-10 bg-leaf-100 py-14 sm:py-16">
      <div class="container-page">
        <h2 class="text-3xl">Có thể bạn cũng thích</h2>
        <div class="mt-7 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
          <ProductCard v-for="p in related.slice(0, 4)" :key="p.id" :product="p" />
        </div>
      </div>
    </section>
  </div>
</template>
