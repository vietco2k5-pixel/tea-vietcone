<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { firstError } from '@/api/client';
import { money } from '@/format';
import { useAuthStore } from '@/stores/auth';
import { useCartStore } from '@/stores/cart';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/** Giỏ hàng (FR-05, UC-05). Giá và tồn luôn lấy từ server; dòng không mua được bị loại khỏi tổng. */
const cart = useCartStore();
const auth = useAuthStore();
const ui = useUiStore();
const router = useRouter();
const busy = ref<number | null>(null);
const loading = ref(!cart.loaded);

onMounted(async () => {
  try {
    await cart.load();
  } finally {
    loading.value = false;
  }
});

async function change(variantId: number, quantity: number) {
  busy.value = variantId;
  try {
    await cart.setQuantity(variantId, quantity);
  } catch (e) {
    ui.toast(firstError(e, 'quantity') ?? (e as Error).message, 'error');
  } finally {
    busy.value = null;
  }
}

async function remove(variantId: number) {
  busy.value = variantId;
  try {
    await cart.remove(variantId);
  } finally {
    busy.value = null;
  }
}

function checkout() {
  if (!auth.user) router.push({ path: '/dang-nhap', query: { redirect: '/thanh-toan' } });
  else router.push('/thanh-toan');
}
</script>

<template>
  <div class="container-page py-10">
    <h1 class="text-3xl sm:text-4xl">Giỏ hàng</h1>

    <div v-if="loading" class="mt-8 space-y-4" aria-busy="true">
      <div v-for="i in 2" :key="i" class="h-24 animate-pulse rounded-[var(--radius-card)] bg-leaf-100" />
    </div>

    <div v-else-if="!cart.lines.length" class="card mt-8 flex flex-col items-start gap-4 p-8">
      <p class="text-lg">Giỏ hàng đang trống.</p>
      <p class="text-ink-muted">Chọn một loại chè bạn thích, hoặc hỏi trợ lý để được gợi ý theo khẩu vị.</p>
      <div class="flex flex-wrap gap-3">
        <RouterLink to="/san-pham" class="btn-primary">Xem sản phẩm</RouterLink>
        <button type="button" class="btn-secondary" @click="ui.openChat('Gợi ý giúp mình một loại chè')">Hỏi trợ lý chè</button>
      </div>
    </div>

    <div v-else class="mt-8 grid gap-8 lg:grid-cols-[1fr_340px]">
      <section aria-label="Sản phẩm trong giỏ">
        <ul v-if="cart.warnings.length" class="mb-4 space-y-1 rounded-lg border border-sun-200 bg-leaf-50 p-4 text-sm" role="status">
          <li v-for="w in cart.warnings" :key="w">{{ w }}</li>
        </ul>
        <ul class="divide-y divide-paper-200 border-y border-paper-200">
          <li v-for="line in cart.lines" :key="line.variant_id" class="flex gap-4 py-5" data-test="cart-line" :class="{ 'opacity-60': !line.purchasable }">
            <RouterLink :to="`/san-pham/${line.product.slug}`" class="shrink-0">
              <img v-if="line.product.image" :src="line.product.image" :alt="line.product.name" class="h-24 w-24 rounded-[10px] object-cover sm:h-28 sm:w-28" />
              <div v-else class="grid h-24 w-24 place-items-center rounded-[10px] bg-leaf-100 text-tea-700"><Icon name="leaf" /></div>
            </RouterLink>
            <div class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center">
              <div class="min-w-0 flex-1">
                <RouterLink :to="`/san-pham/${line.product.slug}`" class="font-display text-xl font-bold text-tea-900 hover:underline">{{ line.product.name }}</RouterLink>
                <p class="text-sm text-ink-muted">{{ line.label }}</p>
                <p class="mt-1 font-semibold">{{ money(line.price) }}</p>
              </div>
              <div class="flex items-center gap-3">
                <div class="flex items-center rounded-[10px] border border-paper-200 bg-white">
                  <button type="button" class="grid h-9 w-9 place-items-center disabled:opacity-40" :aria-label="`Giảm số lượng ${line.product.name}`"
                    :disabled="busy === line.variant_id || line.quantity <= 1" @click="change(line.variant_id, line.quantity - 1)">
                    <Icon name="minus" :size="16" />
                  </button>
                  <span class="w-8 text-center tabular-nums" aria-live="polite">{{ line.quantity }}</span>
                  <button type="button" class="grid h-9 w-9 place-items-center disabled:opacity-40" :aria-label="`Tăng số lượng ${line.product.name}`"
                    :disabled="busy === line.variant_id || line.quantity >= line.max_quantity" @click="change(line.variant_id, line.quantity + 1)">
                    <Icon name="plus" :size="16" />
                  </button>
                </div>
                <button type="button" class="btn-ghost px-2" :aria-label="`Xóa ${line.product.name} khỏi giỏ`" :disabled="busy === line.variant_id" @click="remove(line.variant_id)">
                  <Icon name="trash" :size="18" />
                </button>
              </div>
            </div>
          </li>
        </ul>
      </section>

      <aside class="h-fit rounded-[var(--radius-card)] bg-leaf-100 p-6 lg:sticky lg:top-24" aria-label="Tóm tắt">
        <h2 class="text-2xl">Tóm tắt</h2>
        <dl class="mt-4 space-y-2 text-sm">
          <div class="flex justify-between"><dt>Tiền hàng</dt><dd class="font-semibold tabular-nums" data-test="cart-subtotal">{{ money(cart.subtotal) }}</dd></div>
          <div class="flex justify-between text-ink-muted"><dt>Phí vận chuyển</dt><dd>Tính ở bước đặt hàng</dd></div>
        </dl>
        <button type="button" class="btn-primary mt-6 w-full py-3.5 text-base" :disabled="!cart.purchasable" @click="checkout">Tiến hành đặt hàng</button>
        <p v-if="!cart.purchasable" class="mt-3 text-sm text-ink-muted">Bỏ các sản phẩm hết hàng hoặc giảm số lượng để tiếp tục.</p>
      </aside>
    </div>
  </div>
</template>
