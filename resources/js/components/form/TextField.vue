<script setup lang="ts">
import { computed, ref } from 'vue';
import Icon from '@/components/ui/Icon.vue';

/**
 * Ô nhập có nhãn và thông báo lỗi; gắn aria-invalid/aria-describedby để trình đọc màn hình đọc được lỗi.
 * Ô mật khẩu (type="password") có nút con mắt để ẩn/hiện mật khẩu.
 */
const model = defineModel<string>({ default: '' });
const props = defineProps<{ id: string; label: string; type?: string; error?: string; autocomplete?: string; required?: boolean; readonly?: boolean; hint?: string }>();

const isPassword = computed(() => props.type === 'password');
const shown = ref(false);
const inputType = computed(() => (isPassword.value && shown.value ? 'text' : (props.type ?? 'text')));
</script>

<template>
  <div>
    <label :for="props.id" class="label">{{ label }}</label>
    <div class="relative">
      <input
        :id="props.id"
        v-model="model"
        :type="inputType"
        :name="props.id"
        class="field"
        :class="{ 'border-danger': error, 'bg-paper-200/50': readonly, 'pr-11': isPassword }"
        :autocomplete="autocomplete"
        :required="required"
        :readonly="readonly"
        :aria-invalid="!!error"
        :aria-describedby="error ? `${props.id}-error` : hint ? `${props.id}-hint` : undefined"
        :data-test="`field-${props.id}`"
      />
      <button
        v-if="isPassword"
        type="button"
        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-ink-muted hover:text-tea-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-tea-700"
        :aria-label="shown ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"
        :aria-pressed="shown"
        :aria-controls="props.id"
        :data-test="`toggle-${props.id}`"
        @click="shown = !shown"
      >
        <Icon :name="shown ? 'eye-off' : 'eye'" :size="20" />
      </button>
    </div>
    <p v-if="error" :id="`${props.id}-error`" class="field-error">{{ error }}</p>
    <p v-else-if="hint" :id="`${props.id}-hint`" class="mt-1 text-sm text-ink-muted">{{ hint }}</p>
  </div>
</template>
