<script setup lang="ts">
import { ref } from 'vue';
import { money } from '@/format';
import { useCartStore } from '@/stores/cart';
import { useUiStore } from '@/stores/ui';
import type { ProductCard } from '@/stores/advisor';
import Icon from '@/components/ui/Icon.vue';

const props = withDefaults(defineProps<{ card: ProductCard; quantity?: number }>(), { quantity: 1 });
const cart = useCartStore();
const ui = useUiStore();
const adding = ref(false);

async function add() {
  adding.value = true;
  try {
    await cart.add(props.card.variant_id, props.quantity);
    ui.toast(`Đã thêm ${props.quantity > 1 ? props.quantity + ' × ' : ''}${props.card.name} vào giỏ.`);
  } catch {
    ui.toast('Không thêm được vào giỏ, thử lại sau.', 'error');
  } finally {
    adding.value = false;
  }
}
</script>

<template>
  <article class="flex gap-3 rounded-2xl bg-white p-3 ring-1 ring-paper-200" data-test="suggestion">
    <img v-if="card.image_url" :src="card.image_url" :alt="card.name" class="size-16 shrink-0 rounded-xl object-cover" loading="lazy" />
    <div v-else class="grid size-16 shrink-0 place-items-center rounded-xl bg-leaf-100 text-tea-700"><Icon name="leaf" /></div>
    <div class="min-w-0 flex-1">
      <h3 class="font-sans truncate text-sm font-semibold text-ink">{{ card.name }}</h3>
      <p class="text-xs text-ink-muted">{{ card.variant_label }} · <span class="font-semibold text-tea-900" data-test="suggestion-price">{{ money(card.price) }}</span></p>
      <ul v-if="card.reasons.length" class="mt-1 space-y-0.5 text-xs text-ink-muted">
        <li v-for="r in card.reasons.slice(0, 3)" :key="r" class="flex gap-1"><Icon name="check" :size="14" class="mt-px shrink-0 text-tea-700" />{{ r }}</li>
      </ul>
      <div class="mt-2 flex flex-wrap items-center gap-2">
        <RouterLink :to="`/san-pham/${card.product_slug}`" class="rounded-md px-3 py-1 text-xs font-medium text-tea-900 ring-1 ring-tea-300 hover:bg-leaf-100">Xem</RouterLink>
        <button
          type="button"
          class="rounded-md bg-tea-900 px-3 py-1 text-xs font-medium text-paper hover:bg-tea-700 disabled:cursor-not-allowed disabled:opacity-40"
          :disabled="!card.available || adding"
          data-test="suggestion-add"
          @click="add"
        >Thêm vào giỏ</button>
        <span v-if="!card.available" class="text-xs font-medium text-danger">Đã hết hàng</span>
      </div>
    </div>
  </article>
</template>
