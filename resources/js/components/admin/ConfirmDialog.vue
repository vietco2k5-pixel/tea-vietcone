<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';

/**
 * Hộp thoại xác nhận dùng <dialog> gốc (bẫy focus, Esc để đóng).
 * Khi `reasonLabel` có giá trị thì bắt buộc nhập lý do trước khi xác nhận.
 */
const props = defineProps<{ open: boolean; title: string; message?: string; confirmLabel?: string; danger?: boolean; reasonLabel?: string; busy?: boolean; error?: string }>();
const emit = defineEmits<{ confirm: [reason: string]; cancel: [] }>();
const dlg = ref<HTMLDialogElement | null>(null);
const reason = ref('');

watch(
  () => props.open,
  async (o) => {
    await nextTick();
    if (o) {
      reason.value = '';
      dlg.value?.showModal?.();
    } else dlg.value?.close?.();
  },
);
</script>

<template>
  <dialog ref="dlg" class="m-auto w-[min(92vw,440px)] rounded-[var(--radius-card)] bg-white p-0 backdrop:bg-ink/40" @cancel.prevent="emit('cancel')">
    <form class="p-6" method="dialog" @submit.prevent="(!reasonLabel || reason.trim()) && emit('confirm', reason.trim())">
      <h2 class="font-display text-xl">{{ title }}</h2>
      <p v-if="message" class="mt-2 text-ink-muted">{{ message }}</p>
      <slot />
      <div v-if="reasonLabel" class="mt-4">
        <label for="confirm-reason" class="label">{{ reasonLabel }}</label>
        <textarea id="confirm-reason" v-model="reason" rows="3" class="field" required data-test="confirm-reason" />
      </div>
      <p v-if="error" class="field-error" role="alert">{{ error }}</p>
      <div class="mt-6 flex justify-end gap-2">
        <button type="button" class="btn-ghost" @click="emit('cancel')">Hủy</button>
        <button
          type="submit"
          :class="danger ? 'btn bg-danger text-white hover:bg-danger/90' : 'btn-primary'"
          :disabled="busy || (!!reasonLabel && !reason.trim())"
          data-test="confirm-ok"
        >
          {{ confirmLabel ?? 'Xác nhận' }}
        </button>
      </div>
    </form>
  </dialog>
</template>
