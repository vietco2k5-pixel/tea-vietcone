<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import type { Variant } from '@/types';
import { money } from '@/format';
import Icon from '@/components/ui/Icon.vue';

/** Chọn khối lượng + bao bì; giá, tồn kho và nút thêm giỏ đổi theo biến thể (FR-04). */
const props = defineProps<{ variants: Variant[] }>();
const emit = defineEmits<{ add: [payload: { variantId: number; quantity: number }] }>();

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

const label = (w: number) => (w >= 1000 ? `${w / 1000} kg` : `${w} g`);
const canAdd = computed(() => !!selected.value?.in_stock && quantity.value <= selected.value.available);

function add() {
  if (selected.value && canAdd.value) emit('add', { variantId: selected.value.id, quantity: quantity.value });
}
</script>

<template>
  <div v-if="selected" class="space-y-5">
    <div class="flex flex-wrap items-baseline gap-3">
      <p class="font-display text-3xl text-tea-900" data-test="price">{{ money(selected.price) }}</p>
      <p v-if="selected.compare_at_price && selected.compare_at_price > selected.price" class="text-ink-muted line-through">
        {{ money(selected.compare_at_price) }}
      </p>
    </div>

    <fieldset>
      <legend class="label">Khối lượng</legend>
      <div class="flex flex-wrap gap-2">
        <button
          v-for="w in weights"
          :key="w"
          type="button"
          :data-test="`weight-${w}`"
          :aria-pressed="w === weight"
          class="rounded-full border px-4 py-2 text-sm font-medium transition-colors"
          :class="w === weight ? 'border-tea-900 bg-tea-900 text-paper' : 'border-paper-200 bg-white hover:border-tea-500'"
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
          class="rounded-full border px-4 py-2 text-sm font-medium transition-colors"
          :class="v.packaging === selected.packaging ? 'border-tea-900 bg-tea-900 text-paper' : 'border-paper-200 bg-white hover:border-tea-500'"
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

    <div class="flex flex-wrap items-center gap-3">
      <div class="flex items-center rounded-full border border-paper-200 bg-white">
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
      <button type="button" class="btn-primary flex-1 py-3 sm:flex-none sm:px-8" data-test="add-to-cart" :disabled="!canAdd" @click="add">
        <Icon name="cart" :size="18" />
        {{ selected.in_stock ? 'Thêm vào giỏ' : 'Hết hàng' }}
      </button>
    </div>
  </div>
</template>
