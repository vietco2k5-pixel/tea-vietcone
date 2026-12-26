<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, errorMessage } from '@/api/client';
import { money } from '@/format';
import type { CartSummary } from '@/stores/cart';
import QuantityInput from '@/components/ui/QuantityInput.vue';
import Icon from '@/components/ui/Icon.vue';

/**
 * Mua ngay: chọn quy cách, số lượng rồi sang thẳng trang đặt hàng, không đụng tới giỏ.
 * Tồn và giá hỏi lại máy chủ khi mở và khi bấm Thanh toán. Hiện khi được gắn vào trang, đóng thì gỡ ra.
 */
interface Option { id: number; label: string; price: number }
const props = defineProps<{ name: string; image?: string | null; options: Option[]; variantId: number; quantity?: number }>();
const emit = defineEmits<{ close: [] }>();
const MAX = 99;

const router = useRouter();
const dlg = ref<HTMLDialogElement | null>(null);
const chosen = ref(props.variantId);
const quantity = ref(props.quantity ?? 1);
const live = ref<Record<number, { price: number; available: number }>>({});
const checking = ref(true);
const failed = ref('');

const option = computed(() => props.options.find((o) => o.id === chosen.value) ?? props.options[0]);
const price = computed(() => live.value[option.value.id]?.price ?? option.value.price);
const available = computed(() => live.value[option.value.id]?.available);
const problem = computed(() => {
  if (available.value === undefined) return '';
  if (available.value === 0) return 'Quy cách này vừa hết hàng.';
  return '';
});
/** Số lượng không bao giờ vượt số còn: gõ quá, đổi quy cách hay kho vừa giảm đều tự về mức tối đa và báo cho khách. */
const max = computed(() => (available.value ? Math.min(available.value, MAX) : undefined));
const capped = ref(false);
watch(max, (m) => {
  if (m && quantity.value > m) {
    quantity.value = m;
    capped.value = true;
  }
}, { flush: 'sync' });
watch(chosen, () => (capped.value = false), { flush: 'sync' });
const stockText = computed(() => {
  if (available.value === undefined) return 'Đang kiểm tra kho…';
  if (!capped.value) return `Còn ${available.value} sản phẩm`;
  return available.value > MAX ? `Mỗi lần mua tối đa ${MAX} sản phẩm` : `Chỉ còn ${available.value} sản phẩm, đã chọn tối đa`;
});
const ready = computed(() => available.value !== undefined && !problem.value);

async function check() {
  checking.value = true;
  failed.value = '';
  try {
    const s = (await api.post<{ data: CartSummary }>('/cart/preview', { items: props.options.map((o) => ({ variant_id: o.id, quantity: 1 })) })).data;
    const next: typeof live.value = Object.fromEntries(props.options.map((o) => [o.id, { price: o.price, available: 0 }]));
    for (const l of s.lines) next[l.variant_id] = { price: l.price, available: l.available };
    live.value = next;
    return true;
  } catch (e) {
    failed.value = errorMessage(e);
    return false;
  } finally {
    checking.value = false;
  }
}
onMounted(() => {
  dlg.value?.showModal?.();
  check();
});

async function pay() {
  if (checking.value || !ready.value) return;
  const wanted = quantity.value;
  if (!(await check()) || !ready.value || quantity.value !== wanted) return; // kho vừa giảm: để khách xem lại số mới
  emit('close');
  router.push({ path: '/thanh-toan', query: { mua: String(option.value.id), sl: String(quantity.value) } });
}
</script>

<template>
  <dialog ref="dlg" class="m-auto w-[min(94vw,460px)] rounded-[var(--radius-card)] bg-paper p-0 text-ink backdrop:bg-ink/40" aria-labelledby="buy-title" data-test="buy-dialog" @cancel.prevent="emit('close')" @click.self="emit('close')">
    <form class="max-h-[90vh] space-y-5 overflow-y-auto p-5 sm:p-6" @submit.prevent="pay">
      <div class="flex gap-4">
        <img v-if="image" :src="image" alt="" class="size-20 shrink-0 rounded-[10px] object-cover" />
        <div class="min-w-0 flex-1">
          <h2 id="buy-title" class="text-xl leading-snug text-tea-900">{{ name }}</h2>
          <p class="mt-1 font-semibold tabular-nums" data-test="buy-price">{{ money(price) }}</p>
        </div>
        <button type="button" class="-mt-1 -mr-1 h-fit rounded-lg p-2 hover:bg-leaf-100" aria-label="Đóng" @click="emit('close')"><Icon name="close" /></button>
      </div>

      <fieldset v-if="options.length > 1">
        <legend class="label">Quy cách</legend>
        <div class="flex flex-wrap gap-2">
          <button v-for="o in options" :key="o.id" type="button" class="chip disabled:line-through disabled:opacity-45" :class="{ 'chip-on': o.id === option.id }"
            :aria-pressed="o.id === option.id" :disabled="live[o.id]?.available === 0" :data-test="`buy-option-${o.id}`" @click="chosen = o.id">{{ o.label }}</button>
        </div>
      </fieldset>

      <div>
        <p class="label">Số lượng</p>
        <div class="flex flex-wrap items-center gap-3">
          <QuantityInput v-model="quantity" label="Số lượng" :max="max" :invalid="!!problem" describedby="buy-stock" @capped="capped = true" @update:model-value="capped = false" />
          <p v-if="!problem" id="buy-stock" class="text-sm" :class="capped ? 'font-semibold text-son-600' : 'text-ink-muted'" role="status" data-test="buy-stock">{{ stockText }}</p>
        </div>
        <p v-if="problem" id="buy-stock" class="field-error mt-2" role="alert" data-test="buy-problem">{{ problem }}</p>
        <p v-if="failed" class="field-error mt-2" role="alert">{{ failed }} <button type="button" class="font-semibold underline" @click="check">Kiểm tra lại</button></p>
      </div>

      <div class="flex items-center justify-between border-t border-paper-200 pt-4">
        <span>Tiền hàng</span><b class="text-lg tabular-nums" data-test="buy-total">{{ problem ? '–' : money(price * quantity) }}</b>
      </div>
      <button type="submit" class="btn-primary w-full py-3.5 text-base" data-test="buy-pay" :disabled="!ready || checking">Thanh toán</button>
      <p class="text-center text-xs text-ink-muted">Phí giao hàng tính theo địa chỉ ở bước sau.</p>
    </form>
  </dialog>
</template>
