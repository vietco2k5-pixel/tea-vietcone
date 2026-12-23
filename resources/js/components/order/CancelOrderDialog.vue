<script setup lang="ts">
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { api } from '@/api/client';

/**
 * Hộp thoại yêu cầu hủy đơn: chọn một lý do có sẵn, chỉ "Khác" mới cho tự nhập.
 * Đơn đã thanh toán thì khách khai tài khoản nhận hoàn tiền để cửa hàng chuyển trả.
 */
export interface CancelPayload {
  reason_code: string;
  reason_note?: string;
  refund_bank?: string;
  refund_account_no?: string;
  refund_account_name?: string;
}
interface Option { value: string; label: string }

const props = defineProps<{ open: boolean; paid: boolean; amount: number; busy?: boolean; error?: string }>();
const emit = defineEmits<{ confirm: [payload: CancelPayload]; cancel: [] }>();
const dlg = ref<HTMLDialogElement | null>(null);
const reasons = ref<Option[]>([]);
const banks = ref<Option[]>([]);
const form = reactive({ reason_code: '', reason_note: '', refund_bank: '', refund_account_no: '', refund_account_name: '' });

const isOther = computed(() => form.reason_code === 'khac');
const valid = computed(() =>
  !!form.reason_code
  && (!isOther.value || form.reason_note.trim().length >= 5)
  && (!props.paid || (!!form.refund_bank && /^[0-9]{6,20}$/.test(form.refund_account_no) && !!form.refund_account_name.trim())),
);

async function loadOptions() {
  if (reasons.value.length) return;
  const r = (await api.get<{ data: { reasons: Option[]; banks: Option[] } }>('/cancel-options')).data;
  reasons.value = r.reasons;
  banks.value = r.banks;
}

watch(
  () => props.open,
  async (o) => {
    await nextTick();
    if (o) {
      Object.assign(form, { reason_code: '', reason_note: '', refund_bank: '', refund_account_no: '', refund_account_name: '' });
      dlg.value?.showModal?.();
      loadOptions().catch(() => undefined);
    } else dlg.value?.close?.();
  },
);

function submit() {
  if (!valid.value) return;
  const p: CancelPayload = { reason_code: form.reason_code };
  if (isOther.value) p.reason_note = form.reason_note.trim();
  if (props.paid) Object.assign(p, { refund_bank: form.refund_bank, refund_account_no: form.refund_account_no, refund_account_name: form.refund_account_name.trim() });
  emit('confirm', p);
}
</script>

<template>
  <dialog ref="dlg" class="m-auto w-[min(94vw,480px)] rounded-[var(--radius-card)] bg-white p-0 backdrop:bg-ink/40" @cancel.prevent="emit('cancel')">
    <form class="max-h-[90vh] overflow-y-auto p-6" @submit.prevent="submit">
      <h2 class="font-display text-xl">Yêu cầu hủy đơn</h2>
      <p class="mt-2 text-ink-muted">Cửa hàng sẽ xem xét và phản hồi. Đơn chưa bị hủy cho đến khi cửa hàng chấp nhận.</p>

      <fieldset class="mt-4">
        <legend class="label">Lý do hủy</legend>
        <div class="space-y-2" data-test="cancel-reasons">
          <label v-for="r in reasons" :key="r.value" class="flex cursor-pointer items-center gap-2 rounded-lg border border-paper-200 px-3 py-2 has-[:checked]:border-tea-600 has-[:checked]:bg-leaf-50">
            <input v-model="form.reason_code" type="radio" name="cancel-reason" :value="r.value" required />
            <span>{{ r.label }}</span>
          </label>
          <p v-if="!reasons.length" class="text-sm text-ink-muted">Đang tải…</p>
        </div>
      </fieldset>
      <div v-if="isOther" class="mt-3">
        <label for="cancel-note" class="label">Lý do khác</label>
        <textarea id="cancel-note" v-model="form.reason_note" rows="3" class="field" minlength="5" maxlength="500" required placeholder="Ít nhất 5 ký tự" data-test="cancel-note" />
      </div>

      <fieldset v-if="paid" class="mt-5 rounded-[10px] bg-leaf-50 p-4">
        <legend class="sr-only">Tài khoản nhận hoàn tiền</legend>
        <p class="font-semibold">Tài khoản nhận hoàn tiền</p>
        <p class="text-sm text-ink-muted">Đơn đã thanh toán. Khi cửa hàng duyệt hủy, số tiền sẽ được chuyển khoản hoàn về tài khoản này.</p>
        <div class="mt-3 space-y-3">
          <div>
            <label for="refund-bank" class="label">Ngân hàng</label>
            <select id="refund-bank" v-model="form.refund_bank" class="field" required>
              <option value="" disabled>Chọn ngân hàng</option>
              <option v-for="b in banks" :key="b.value" :value="b.value">{{ b.label }}</option>
            </select>
          </div>
          <div>
            <label for="refund-no" class="label">Số tài khoản</label>
            <input id="refund-no" v-model.trim="form.refund_account_no" class="field" inputmode="numeric" pattern="[0-9]{6,20}" maxlength="20" required />
          </div>
          <div>
            <label for="refund-name" class="label">Tên chủ tài khoản</label>
            <input id="refund-name" v-model="form.refund_account_name" class="field uppercase" maxlength="100" required placeholder="NGUYEN VAN A" />
          </div>
        </div>
      </fieldset>

      <p v-if="error" class="field-error" role="alert">{{ error }}</p>
      <div class="mt-6 flex justify-end gap-2">
        <button type="button" class="btn-ghost" @click="emit('cancel')">Đóng</button>
        <button type="submit" class="btn bg-danger text-white hover:bg-danger/90" :disabled="busy || !valid" data-test="cancel-submit">Gửi yêu cầu</button>
      </div>
    </form>
  </dialog>
</template>
