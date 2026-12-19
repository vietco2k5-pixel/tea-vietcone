<script setup lang="ts">
/** Ô nhập có nhãn và thông báo lỗi; gắn aria-invalid/aria-describedby để trình đọc màn hình đọc được lỗi. */
const model = defineModel<string>({ default: '' });
const props = defineProps<{ id: string; label: string; type?: string; error?: string; autocomplete?: string; required?: boolean; readonly?: boolean; hint?: string }>();
</script>

<template>
  <div>
    <label :for="props.id" class="label">{{ label }}</label>
    <input
      :id="props.id"
      v-model="model"
      :type="type ?? 'text'"
      :name="props.id"
      class="field"
      :class="{ 'border-danger': error, 'bg-paper-200/50': readonly }"
      :autocomplete="autocomplete"
      :required="required"
      :readonly="readonly"
      :aria-invalid="!!error"
      :aria-describedby="error ? `${props.id}-error` : hint ? `${props.id}-hint` : undefined"
      :data-test="`field-${props.id}`"
    />
    <p v-if="error" :id="`${props.id}-error`" class="field-error">{{ error }}</p>
    <p v-else-if="hint" :id="`${props.id}-hint`" class="mt-1 text-sm text-ink-muted">{{ hint }}</p>
  </div>
</template>
