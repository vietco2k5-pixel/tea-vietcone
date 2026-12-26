<script setup lang="ts">
import { ref, watch } from 'vue';
import Icon from './Icon.vue';

/** Ô số lượng: bấm +/- hoặc gõ số. Giá trị gõ sai trả về 0 để nơi dùng báo lỗi, không tự sửa số của khách. */
const props = defineProps<{ modelValue: number; max?: number; label: string; invalid?: boolean; describedby?: string }>();
const emit = defineEmits<{ 'update:modelValue': [value: number] }>();
const text = ref(String(props.modelValue));
watch(() => props.modelValue, (v) => {
  if (v !== parse(text.value)) text.value = String(v);
});

function parse(s: string) {
  return /^\d{1,4}$/.test(s.trim()) ? Number(s.trim()) : 0;
}
function onInput(e: Event) {
  text.value = (e.target as HTMLInputElement).value;
  emit('update:modelValue', parse(text.value));
}
function step(n: number) {
  const next = Math.max(1, Math.min(props.modelValue + n, props.max ?? Infinity));
  text.value = String(next);
  emit('update:modelValue', next);
}
</script>

<template>
  <div class="inline-flex items-center rounded-[10px] border bg-white focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-tea-700" :class="invalid ? 'border-danger' : 'border-tea-300'">
    <button type="button" class="p-3 disabled:opacity-40" aria-label="Giảm số lượng" data-test="q-minus" :disabled="modelValue <= 1" @click="step(-1)"><Icon name="minus" :size="16" /></button>
    <input
      :value="text" type="text" inputmode="numeric" autocomplete="off" maxlength="4" class="w-12 bg-transparent outline-none focus-visible:outline-none py-2 text-center font-semibold tabular-nums"
      :aria-label="label" :aria-invalid="invalid" :aria-describedby="describedby" data-test="q-input" @input="onInput"
    />
    <button type="button" class="p-3 disabled:opacity-40" aria-label="Tăng số lượng" data-test="q-plus" :disabled="max !== undefined && modelValue >= max" @click="step(1)"><Icon name="plus" :size="16" /></button>
  </div>
</template>
