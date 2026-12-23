<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { api, ApiError, ValidationError } from '@/api/client';
import { money } from '@/format';
import type { Order, PaymentMethod, ShippingQuote } from '@/types';
import { useCartStore } from '@/stores/cart';
import { useAuthStore } from '@/stores/auth';
import AddressPicker from '@/components/order/AddressPicker.vue';
import Icon from '@/components/ui/Icon.vue';

/** Đặt hàng (UC-06): địa chỉ → phí theo khu vực → phương thức → đặt, có khóa chống đặt trùng. */
interface Preview {
  lines: { variant_id: number; product_name: string; label: string; price: number; quantity: number; line_total: number }[];
  subtotal: number;
  shipping: ShippingQuote | null;
  total: number;
  payment_methods: PaymentMethod[];
}
const METHODS: Record<PaymentMethod, { title: string; text: string }> = {
  cod: { title: 'Thanh toán khi nhận hàng (COD)', text: 'Trả tiền mặt cho người giao hàng.' },
  momo: { title: 'Ví MoMo', text: 'Đã ngừng hỗ trợ.' },
  vietqr: { title: 'Chuyển khoản QR', text: 'Quét mã bằng ứng dụng ngân hàng, đơn tự xác nhận khi tiền về (qua SePay). Hạn 30 phút.' },
};

const router = useRouter();
const cart = useCartStore();
const auth = useAuthStore();
const addressId = ref<number | null>(null);
const method = ref<PaymentMethod>('cod');
const note = ref('');
const preview = ref<Preview | null>(null);
const previewError = ref('');
const loading = ref(false);
const placing = ref(false);
const error = ref('');
const priceNotice = ref('');
const idempotencyKey = crypto.randomUUID();

const variantIds = computed(() => cart.lines.filter((l) => l.purchasable).map((l) => l.variant_id));

async function loadPreview() {
  if (!variantIds.value.length) return;
  loading.value = true;
  previewError.value = '';
  try {
    preview.value = (await api.post<{ data: Preview }>('/checkout/preview', { variant_ids: variantIds.value, address_id: addressId.value ?? undefined })).data;
    if (!preview.value.payment_methods.includes(method.value)) method.value = preview.value.payment_methods[0];
  } catch (e) {
    preview.value = null;
    previewError.value = (e as Error).message;
  } finally {
    loading.value = false;
  }
}

onMounted(async () => {
  await cart.load();
  if (!variantIds.value.length) router.replace('/gio-hang');
});
watch([addressId, () => variantIds.value.join(',')], loadPreview); // SHP-08: đổi địa chỉ thì tính lại phí

async function place() {
  if (!preview.value || !addressId.value) return;
  placing.value = true;
  error.value = '';
  priceNotice.value = '';
  try {
    const res = await api.postWithHeaders<{ data: Order }>('/orders', {
      address_id: addressId.value, payment_method: method.value, variant_ids: variantIds.value, note: note.value || undefined, expected_total: preview.value.total,
    }, { 'Idempotency-Key': idempotencyKey });
    await cart.load();
    const o = res.data;
    router.replace(o.status === 'pending_payment' ? `/thanh-toan/${o.order_code}` : `/tai-khoan/don-hang/${o.order_code}?moi=1`);
  } catch (e) {
    if (e instanceof ApiError && e.status === 409) {
      priceNotice.value = `${e.message} Tổng mới: ${money((e.body as { total: number }).total)}.`;
      await loadPreview();
    } else if (e instanceof ValidationError) {
      error.value = Object.values(e.errors)[0]?.[0] ?? e.message;
      await cart.load();
    } else error.value = (e as Error).message;
  } finally {
    placing.value = false;
  }
}
</script>

<template>
  <div class="container-page py-10">
    <h1 class="text-3xl sm:text-4xl">Đặt hàng</h1>
    <div v-if="!auth.isVerified" class="mt-5 rounded-[10px] bg-sun-200/60 p-4 text-sm">
      Bạn cần <RouterLink to="/xac-minh-email" class="font-semibold underline">xác minh email</RouterLink> trước khi đặt hàng.
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_380px]">
      <div class="space-y-8">
        <section aria-labelledby="h-address">
          <h2 id="h-address" class="text-2xl">Giao đến</h2>
          <div class="mt-4"><AddressPicker v-model="addressId" /></div>
          <p v-if="previewError" class="field-error mt-3" role="alert">{{ previewError }}</p>
        </section>

        <section v-if="preview" aria-labelledby="h-method">
          <h2 id="h-method" class="text-2xl">Thanh toán</h2>
          <fieldset class="mt-4 space-y-3">
            <legend class="sr-only">Chọn phương thức thanh toán</legend>
            <label v-for="m in preview.payment_methods" :key="m" class="flex cursor-pointer gap-3 rounded-[10px] border p-4"
              :class="method === m ? 'border-tea-900 bg-leaf-50 ring-1 ring-tea-900' : 'border-paper-200 bg-white hover:border-tea-500'" :data-test="`method-${m}`">
              <input v-model="method" type="radio" name="method" :value="m" class="mt-1 accent-tea-700" />
              <span><span class="font-semibold">{{ METHODS[m].title }}</span><span class="block text-sm text-ink-muted">{{ METHODS[m].text }}</span></span>
            </label>
          </fieldset>
          <p v-if="preview.shipping && !preview.shipping.cod_enabled" class="mt-2 text-sm text-ink-muted">Khu vực này chưa hỗ trợ thanh toán khi nhận hàng.</p>
        </section>

        <section aria-labelledby="h-note">
          <h2 id="h-note" class="text-2xl">Ghi chú cho cửa hàng</h2>
          <textarea id="order-note" v-model="note" maxlength="500" rows="3" class="field mt-3" placeholder="Ví dụ: gọi trước khi giao" />
        </section>
      </div>

      <aside class="h-fit rounded-[var(--radius-card)] bg-leaf-100 p-6 lg:sticky lg:top-24" aria-label="Tóm tắt đơn">
        <h2 class="text-2xl">Đơn của bạn</h2>
        <ul class="mt-4 space-y-3 text-sm">
          <li v-for="l in preview?.lines ?? []" :key="l.variant_id" class="flex justify-between gap-3">
            <span>{{ l.product_name }} <span class="text-ink-muted">· {{ l.label }} × {{ l.quantity }}</span></span>
            <span class="whitespace-nowrap tabular-nums">{{ money(l.line_total) }}</span>
          </li>
        </ul>
        <dl class="mt-4 space-y-2 border-t border-paper-200 pt-4 text-sm" :aria-busy="loading">
          <div class="flex justify-between"><dt>Tiền hàng</dt><dd class="tabular-nums">{{ money(preview?.subtotal ?? cart.subtotal) }}</dd></div>
          <div class="flex justify-between">
            <dt>Phí vận chuyển<span v-if="preview?.shipping" class="block text-xs text-ink-muted">{{ preview.shipping.zone_name }}</span></dt>
            <dd class="tabular-nums" data-test="shipping-fee">
              <template v-if="!preview?.shipping">Chọn địa chỉ</template>
              <template v-else-if="preview.shipping.fee === 0">Miễn phí</template>
              <template v-else>{{ money(preview.shipping.fee) }}</template>
            </dd>
          </div>
          <div class="flex justify-between border-t border-paper-200 pt-2 text-base font-semibold"><dt>Tổng thanh toán</dt><dd class="tabular-nums" data-test="checkout-total">{{ money(preview?.total ?? cart.subtotal) }}</dd></div>
        </dl>
        <p v-if="preview?.shipping?.free_shipping_remaining" class="mt-3 flex gap-2 rounded-lg bg-white p-3 text-sm">
          <Icon name="truck" :size="18" class="shrink-0 text-tea-700" />Mua thêm {{ money(preview.shipping.free_shipping_remaining) }} để được miễn phí giao hàng.
        </p>
        <p v-if="priceNotice" class="mt-3 rounded-lg bg-sun-200/60 p-3 text-sm" role="alert">{{ priceNotice }} Bấm "Đặt hàng" lần nữa để xác nhận.</p>
        <p v-if="error" class="field-error mt-3" role="alert">{{ error }}</p>
        <button type="button" class="btn-primary mt-6 w-full py-3.5 text-base" data-test="place-order"
          :disabled="!preview || !addressId || placing || loading || !auth.isVerified" @click="place">
          {{ placing ? 'Đang đặt hàng…' : 'Đặt hàng' }}
        </button>
        <p class="mt-3 text-xs text-ink-muted">Bằng việc đặt hàng, bạn đồng ý với <RouterLink to="/chinh-sach/doi-tra" class="underline">chính sách đổi trả</RouterLink> của cửa hàng.</p>
      </aside>
    </div>
  </div>
</template>
