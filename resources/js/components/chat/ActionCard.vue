<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { errorMessage } from '@/api/client';
import { money } from '@/format';
import { useAdvisorStore, type ActionCard } from '@/stores/advisor';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/**
 * Thẻ đề xuất của trợ lý (đặt hàng / hủy đơn). Chỉ khi khách bấm xác nhận thì máy chủ mới tạo đơn;
 * đơn chuyển khoản hiện mã QR SePay ngay trong chat và tự cập nhật khi tiền về. Đơn chờ cửa hàng duyệt cũng tự cập nhật.
 */
const props = defineProps<{ card: ActionCard }>();
const advisor = useAdvisorStore();
const ui = useUiStore();
const busy = ref(false);
let timer: ReturnType<typeof setTimeout> | null = null;

const isOrder = computed(() => props.card.kind === 'place_order');
const waiting = computed(() => props.card.status === 'awaiting_confirmation');
const tone = computed(() =>
  ({ executed: 'bg-leaf-100 text-tea-900', awaiting_admin_approval: 'bg-bronze-200 text-bronze-600', awaiting_confirmation: 'bg-paper-200 text-ink' })[props.card.status] ??
  'bg-danger/10 text-danger',
);
// Cần hỏi lại máy chủ khi: chờ cửa hàng duyệt, hoặc đơn đã tạo đang chờ thanh toán QR.
const shouldPoll = computed(
  () => props.card.status === 'awaiting_admin_approval' || (props.card.status === 'executed' && props.card.order?.status === 'pending_payment'),
);

async function act(verb: 'confirm' | 'dismiss') {
  busy.value = true;
  try {
    const c = await advisor.actOn(props.card.id, verb);
    if (verb === 'confirm' && c.status === 'executed' && c.kind === 'place_order') ui.toast(`Đã tạo đơn ${c.order?.code}.`);
  } catch (e) {
    ui.toast(errorMessage(e), 'error');
  } finally {
    busy.value = false;
  }
}

function schedule() {
  if (timer) clearTimeout(timer);
  timer = null;
  if (!shouldPoll.value) return;
  timer = setTimeout(async () => {
    try {
      await advisor.refreshAction(props.card.id);
    } catch {
      /* thử lại lượt sau */
    }
    schedule();
  }, 5000);
}
watch(shouldPoll, schedule, { immediate: true });
watch(() => props.card.order?.payment_status, (now, before) => {
  if (before && now === 'paid') ui.toast('Đã nhận được tiền chuyển khoản, cảm ơn bạn!');
});
onBeforeUnmount(() => timer && clearTimeout(timer));
</script>

<template>
  <article class="w-full max-w-[92%] rounded-2xl bg-white p-4 text-sm ring-1 ring-paper-200" data-test="action-card">
    <header class="flex items-center justify-between gap-2">
      <h3 class="flex items-center gap-2 font-semibold text-ink"><Icon :name="isOrder ? 'bag' : 'ban'" :size="18" class="text-tea-700" />{{ isOrder ? (card.order ? 'Đơn hàng đã tạo' : 'Đơn hàng dự kiến') : 'Yêu cầu hủy đơn' }}</h3>
      <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="tone" data-test="action-status">{{ card.status_label }}</span>
    </header>

    <template v-if="isOrder">
      <ul class="mt-3 space-y-1">
        <li v-for="l in card.preview.lines" :key="l.variant_id" class="flex justify-between gap-3">
          <span class="text-ink">{{ l.quantity }} × {{ l.name }} <span class="text-ink-muted">({{ l.label }})</span></span>
          <span class="shrink-0">{{ money(l.line_total) }}</span>
        </li>
      </ul>
      <dl class="mt-3 space-y-1 border-t border-paper-200 pt-3 text-ink-muted">
        <div class="flex justify-between"><dt>Tiền hàng</dt><dd>{{ money(card.preview.subtotal ?? 0) }}</dd></div>
        <div class="flex justify-between"><dt>Phí giao hàng</dt><dd>{{ card.preview.shipping_fee ? money(card.preview.shipping_fee) : 'Miễn phí' }}</dd></div>
        <div class="flex justify-between font-semibold text-ink"><dt>Tổng cộng</dt><dd data-test="action-total">{{ money(card.preview.total ?? 0) }}</dd></div>
        <div class="flex justify-between"><dt>Thanh toán</dt><dd>{{ card.preview.payment_method_label }}</dd></div>
        <div class="flex justify-between gap-3"><dt>Giao tới</dt><dd class="text-right">{{ card.preview.recipient }}<template v-if="card.preview.province"> · {{ card.preview.province }}</template></dd></div>
        <div v-if="card.preview.note" class="flex justify-between gap-3"><dt>Ghi chú</dt><dd class="text-right">{{ card.preview.note }}</dd></div>
      </dl>
    </template>
    <dl v-else class="mt-3 space-y-1 text-ink-muted">
      <div class="flex justify-between"><dt>Đơn</dt><dd class="font-medium text-ink">{{ card.preview.order_code }}</dd></div>
      <div class="flex justify-between"><dt>Trạng thái</dt><dd>{{ card.preview.order_status }}</dd></div>
      <div class="flex justify-between gap-3"><dt>Lý do</dt><dd class="text-right">{{ card.preview.reason }}</dd></div>
    </dl>

    <p v-if="card.review_reasons.length && card.status !== 'executed'" class="mt-3 rounded-xl bg-bronze-200/50 px-3 py-2 text-xs text-bronze-600">
      Đơn này cần cửa hàng duyệt sau khi bạn xác nhận: {{ card.review_reasons.join('; ') }}.
    </p>
    <p v-if="card.message" class="mt-3 rounded-xl bg-danger/10 px-3 py-2 text-xs text-danger">{{ card.message }}</p>
    <p v-if="card.status === 'awaiting_admin_approval'" class="mt-3 text-xs text-ink-muted">Cửa hàng sẽ xem và phản hồi sớm; thẻ này tự cập nhật.</p>
    <p v-if="!isOrder && card.status === 'executed'" class="mt-3 text-xs text-ink-muted">Đã gửi yêu cầu. Cửa hàng sẽ duyệt và bạn theo dõi trong trang đơn hàng.</p>

    <div v-if="card.order" class="mt-3 rounded-xl bg-leaf-50 p-3" data-test="action-order">
      <p class="flex flex-wrap items-center justify-between gap-2">
        <span>Mã đơn <RouterLink :to="card.order.url" class="font-semibold text-tea-900 underline underline-offset-2">{{ card.order.code }}</RouterLink></span>
        <span class="text-xs">{{ card.order.status_label }} · {{ card.order.payment_status_label }}</span>
      </p>
      <div v-if="card.order.qr" class="mt-3 flex flex-col items-center gap-2 text-center" data-test="action-qr">
        <img :src="card.order.qr.image_url" alt="Mã QR chuyển khoản SePay" class="size-48 rounded-xl bg-white p-1 ring-1 ring-paper-200" />
        <p>Chuyển <strong>{{ money(card.order.qr.amount) }}</strong>, nội dung <strong>{{ card.order.qr.content }}</strong></p>
        <p class="text-xs text-ink-muted">Quét bằng ứng dụng ngân hàng. Đơn tự xác nhận khi tiền về.</p>
        <RouterLink :to="card.order.qr.pay_url" class="text-xs underline underline-offset-2">Mở trang thanh toán</RouterLink>
      </div>
    </div>

    <div v-if="waiting" class="mt-4 flex flex-wrap gap-2">
      <button type="button" class="btn-primary px-4 py-2 text-sm" :disabled="busy" data-test="action-confirm" @click="act('confirm')">
        <Icon name="check" :size="16" />{{ isOrder ? 'Xác nhận đặt hàng' : 'Gửi yêu cầu hủy' }}
      </button>
      <button type="button" class="btn-ghost px-4 py-2 text-sm" :disabled="busy" data-test="action-dismiss" @click="act('dismiss')">Bỏ qua</button>
    </div>
  </article>
</template>
