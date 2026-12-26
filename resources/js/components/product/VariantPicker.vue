<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Variant } from '@/types';
import { money } from '@/format';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/** Chọn khối lượng + bao bì; giá, tồn kho và nút thêm giỏ đổi theo biến thể (FR-04). */
const props = defineProps<{ variants: Variant[]; name?: string; image?: string }>();
const emit = defineEmits<{ add: [payload: { variantId: number; quantity: number }]; buy: [payload: { variantId: number; quantity: number }] }>();

const weights = computed(() => [...new Set(props.variants.map((v) => v.weight_g))].sort((a, b) => a - b));
const firstInStock = () => props.variants.find((v) => v.in_stock) ?? props.variants[0];
const weight = ref<number | undefined>(firstInStock()?.weight_g);
const packaging = ref<string | undefined>(firstInStock()?.packaging);
const quantity = ref(1);

const packagingsForWeight = computed(() => props.variants.filter((v) => v.weight_g === weight.value));
const selected = computed(
  () => packagingsForWeight.value.find((v) => v.packaging === packaging.value) ?? packagingsForWeight.value[0],
);

function chooseWeight(w: number) {
  weight.value = w;
  const options = props.variants.filter((v) => v.weight_g === w);
  if (!options.some((v) => v.packaging === packaging.value)) {
    packaging.value = (options.find((v) => v.in_stock) ?? options[0])?.packaging;
  }
}

watch(selected, (v) => {
  if (v && quantity.value > Math.max(1, v.available)) quantity.value = Math.max(1, v.available);
});

/** Nút mua chính nằm trên mép màn hình thì hiện thanh mua cố định ở đáy. Lề dưới rất lớn để vị trí bên dưới luôn tính là đang thấy. */
const ui = useUiStore();
const buyRow = ref<HTMLElement | null>(null);
let io: IntersectionObserver | undefined;
onMounted(() => {
  if (!props.name || !buyRow.value || typeof IntersectionObserver === 'undefined') return;
  io = new IntersectionObserver(([e]) => (ui.bottomBar = !e.isIntersecting), { rootMargin: '0px 0px 100000px 0px' });
  io.observe(buyRow.value);
});
onBeforeUnmount(() => {
  io?.disconnect();
  ui.bottomBar = false;
});

const label = (w: number) => (w >= 1000 ? `${w / 1000} kg` : `${w} g`);
const canAdd = computed(() => !!selected.value?.in_stock && quantity.value <= selected.value.available);

function add() {
  if (selected.value && canAdd.value) emit('add', { variantId: selected.value.id, quantity: quantity.value });
}
function buy() {
  if (selected.value && canAdd.value) emit('buy', { variantId: selected.value.id, quantity: quantity.value });
}
</script>

<template>
  <div v-if="selected" class="space-y-5">
    <div class="flex flex-wrap items-baseline gap-3">
      <p class="text-3xl font-semibold tabular-nums" data-test="price">{{ money(selected.price) }}</p>
      <p v-if="selected.compare_at_price && selected.compare_at_price > selected.price" class="text-ink-muted line-through">
        {{ money(selected.compare_at_price) }}
      </p>
    </div>

    <fieldset>
      <legend class="label">Khối lượng</legend>
      <div class="flex flex-wrap overflow-hidden rounded-[10px] bg-leaf-50 ring-1 ring-tea-300">
        <button
          v-for="w in weights"
          :key="w"
          type="button"
          :data-test="`weight-${w}`"
          :aria-pressed="w === weight"
          class="min-w-24 flex-1 px-4 py-3 font-semibold transition-colors"
          :class="w === weight ? 'bg-tea-900 text-white' : 'text-tea-900 hover:bg-leaf-100'"
          @click="chooseWeight(w)"
        >
          {{ label(w) }}
        </button>
      </div>
    </fieldset>

    <fieldset v-if="packagingsForWeight.length > 1 || packagingsForWeight[0]?.packaging">
      <legend class="label">Quy cách đóng gói</legend>
      <div class="flex flex-wrap gap-2">
        <button
          v-for="v in packagingsForWeight"
          :key="v.id"
          type="button"
          :data-test="`packaging-${v.packaging}`"
          :aria-pressed="v.packaging === selected.packaging"
          class="chip px-5"
          :class="{ 'chip-on': v.packaging === selected.packaging }"
          @click="packaging = v.packaging"
        >
          {{ v.packaging_label }}
        </button>
      </div>
    </fieldset>

    <p data-test="stock" class="flex items-center gap-2 text-sm" :class="selected.in_stock ? 'text-tea-700' : 'text-danger'">
      <Icon :name="selected.in_stock ? 'check' : 'close'" :size="16" />
      {{ selected.in_stock ? `Còn ${selected.available} sản phẩm` : 'Hết hàng' }}
    </p>

    <div ref="buyRow" class="flex items-stretch gap-3">
      <div class="flex items-center rounded-[10px] border border-tea-300 bg-white">
        <button type="button" class="p-3 disabled:opacity-40" aria-label="Giảm số lượng" data-test="qty-minus" :disabled="quantity <= 1" @click="quantity--">
          <Icon name="minus" :size="16" />
        </button>
        <span class="w-8 text-center font-semibold" aria-live="polite" data-test="qty">{{ quantity }}</span>
        <button
          type="button"
          class="p-3 disabled:opacity-40"
          aria-label="Tăng số lượng"
          data-test="qty-plus"
          :disabled="quantity >= selected.available"
          @click="quantity++"
        >
          <Icon name="plus" :size="16" />
        </button>
      </div>
      <button type="button" class="btn-primary min-h-13 flex-1 text-base" data-test="add-to-cart" :disabled="!canAdd" @click="add">
        <Icon name="cart" :size="18" />
        {{ selected.in_stock ? 'Thêm vào giỏ' : 'Hết hàng' }}
        <span v-if="selected.in_stock" class="hidden tabular-nums sm:inline">{{ money(selected.price * quantity) }}</span>
      </button>
    </div>
    <button v-if="selected.in_stock" type="button" class="btn-sun min-h-13 w-full text-base" data-test="buy-now" :disabled="!canAdd" @click="buy">Mua hàng</button>

    <Teleport to="body">
      <div v-if="name && ui.bottomBar" class="fixed inset-x-0 bottom-0 z-30 border-t border-paper-200 bg-paper shadow-[0_-8px_24px_-16px_rgba(6,52,31,.5)]" data-test="sticky-buy">
        <div class="container-page flex items-center gap-4 py-3">
          <img v-if="image" :src="image" alt="" class="hidden size-14 rounded-lg object-cover sm:block" />
          <div class="min-w-0 flex-1">
            <p class="truncate font-display text-lg font-bold text-tea-900">{{ name }}</p>
            <p class="text-sm tabular-nums"><b class="font-semibold">{{ money(selected.price) }}</b> <span class="text-ink-muted">{{ selected.packaging_label }} {{ label(selected.weight_g) }}</span></p>
          </div>
          <button type="button" class="btn-primary shrink-0 px-4 py-3 sm:px-6" :disabled="!canAdd" :aria-label="selected.in_stock ? 'Thêm vào giỏ' : 'Hết hàng'" @click="add">
            <Icon v-if="selected.in_stock" name="cart" :size="18" class="sm:hidden" /><span :class="{ 'max-sm:hidden': selected.in_stock }">{{ selected.in_stock ? 'Thêm vào giỏ' : 'Hết hàng' }}</span>
          </button>
          <button v-if="selected.in_stock" type="button" class="btn-sun shrink-0 px-5 py-3 sm:px-6" :disabled="!canAdd" @click="buy">Mua hàng</button>
        </div>
      </div>
    </Teleport>
  </div>
</template>
