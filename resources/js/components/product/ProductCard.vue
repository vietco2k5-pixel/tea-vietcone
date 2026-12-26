<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { firstError } from '@/api/client';
import type { ProductCard } from '@/types';
import { money } from '@/format';
import { useCartStore } from '@/stores/cart';
import { useUiStore } from '@/stores/ui';
import TeaArt from '@/components/art/TeaArt.vue';
import Icon from '@/components/ui/Icon.vue';
import BuyNowDialog from './BuyNowDialog.vue';

/** Thẻ sản phẩm: chọn quy cách rồi thêm vào giỏ hoặc mua ngay trên thẻ. Bấm ảnh hoặc tên để xem chi tiết. */
const props = defineProps<{ product: ProductCard; badge?: string }>();
const cart = useCartStore();
const ui = useUiStore();
const busy = ref(false);
const buying = ref(false);

const MAX_CHIPS = 3;
const options = computed(() => props.product.options ?? []);
const chosenId = ref<number>();
watch(options, (o) => (chosenId.value = (o.find((v) => v.in_stock) ?? o[0])?.id), { immediate: true });
const chosen = computed(() => options.value.find((o) => o.id === chosenId.value));
const price = computed(() => chosen.value?.price ?? props.product.min_price);
const was = computed(() => (chosen.value?.compare_at_price && chosen.value.compare_at_price > chosen.value.price ? chosen.value.compare_at_price : null));
const weight = (g: number) => (g >= 1000 ? `${g / 1000} kg` : `${g} g`);
/** Hai quy cách cùng khối lượng (gói và hộp) thì phải ghi rõ cả bao bì. */
const chipLabel = (o: { label: string; weight_g: number }) => (options.value.filter((x) => x.weight_g === o.weight_g).length > 1 ? o.label : weight(o.weight_g));

async function add() {
  if (!chosen.value) return;
  busy.value = true;
  try {
    await cart.add(chosen.value.id, 1);
    ui.toast(`Đã thêm ${props.product.name} (${chosen.value.label}) vào giỏ.`);
  } catch (e) {
    ui.toast(firstError(e, 'quantity') ?? (e as Error).message, 'error');
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <article class="group relative flex h-full flex-col overflow-hidden rounded-[var(--radius-card)] border border-paper-200 bg-paper" data-test="product-card">
    <div class="relative aspect-square overflow-hidden bg-leaf-100">
      <img
        v-if="product.image"
        :src="product.image"
        :alt="product.name"
        loading="lazy"
        class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
      />
      <div v-else class="grid size-full place-items-center bg-sun-500"><TeaArt name="bud" :size="110" /></div>
      <span v-if="!product.in_stock" class="flag bg-ink text-white">Hết hàng</span>
      <span v-else-if="was" class="flag bg-tea-950 text-sun-300">Giảm {{ Math.round((1 - price / was) * 100) }}%</span>
      <span v-else-if="badge" class="flag bg-tea-950 text-sun-300">{{ badge }}</span>
    </div>
    <div class="flex flex-1 flex-col p-3 sm:p-4">
      <h3 class="text-lg leading-snug text-tea-900 sm:text-xl">
        <RouterLink :to="`/san-pham/${product.slug}`" class="after:absolute after:inset-0">{{ product.name }}</RouterLink>
      </h3>
      <p class="mt-1.5 flex flex-wrap items-baseline gap-x-2 font-semibold tabular-nums">
        {{ money(price) }}
        <s v-if="was" class="text-sm font-normal text-ink-muted">{{ money(was) }}</s>
        <span v-if="options.length === 1" class="border-l border-paper-200 pl-2 text-sm font-normal text-ink-muted">{{ weight(options[0].weight_g) }}</span>
      </p>
      <p v-if="product.short_description" class="mt-1.5 line-clamp-2 text-sm leading-snug text-ink-muted max-sm:hidden">{{ product.short_description }}</p>
      <div v-if="options.length > 1" class="relative z-10 mt-auto flex flex-wrap gap-1.5 pt-3" role="group" :aria-label="`Quy cách ${product.name}`">
        <button
          v-for="o in options.slice(0, MAX_CHIPS)"
          :key="o.id"
          type="button"
          class="rounded-md border px-2 py-1 text-xs font-semibold transition-colors disabled:line-through disabled:opacity-45"
          :class="o.id === chosenId ? 'border-tea-900 bg-tea-900 text-white' : 'border-tea-300 bg-leaf-50 text-tea-900 hover:border-tea-900'"
          :aria-pressed="o.id === chosenId"
          :disabled="!o.in_stock"
          @click="chosenId = o.id"
        >{{ chipLabel(o) }}</button>
        <span v-if="options.length > MAX_CHIPS" class="self-center text-xs text-ink-muted">+{{ options.length - MAX_CHIPS }}</span>
      </div>
    </div>
    <div v-if="chosen" class="relative z-10 flex">
      <button
        type="button"
        class="grid min-h-12 place-items-center bg-tea-900 px-3 text-sm font-semibold text-white transition-colors hover:bg-tea-700 focus-visible:-outline-offset-4 focus-visible:outline-sun-500 disabled:bg-paper-200 disabled:text-ink-muted"
        :class="chosen.in_stock ? 'sm:flex-1' : 'flex-1'"
        :disabled="busy || !chosen.in_stock"
        :aria-label="`Thêm ${product.name} vào giỏ`"
        data-test="card-add"
        @click="add"
      ><Icon v-if="chosen.in_stock" name="cart" :size="20" class="sm:hidden" /><span :class="{ 'max-sm:hidden': chosen.in_stock }">{{ chosen.in_stock ? 'Thêm vào giỏ' : 'Hết hàng' }}</span></button>
      <button
        v-if="chosen.in_stock"
        type="button"
        class="min-h-12 flex-1 bg-sun-500 px-2 text-sm font-semibold text-tea-950 transition-colors hover:bg-sun-300 focus-visible:-outline-offset-4 focus-visible:outline-tea-900"
        :aria-label="`Mua ${product.name}`"
        data-test="card-buy"
        @click="buying = true"
      >Mua hàng</button>
    </div>
    <BuyNowDialog v-if="buying && chosen" :name="product.name" :image="product.image" :options="options" :variant-id="chosen.id" @close="buying = false" />
  </article>
</template>
