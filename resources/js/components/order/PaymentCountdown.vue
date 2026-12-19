<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/** Đếm ngược tới hạn thanh toán. Chỉ để hiển thị; trạng thái đơn do server quyết định. */
const props = defineProps<{ expiresAt: string }>();
const emit = defineEmits<{ expired: [] }>();
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
let fired = false;

const left = computed(() => Math.max(0, Math.floor((new Date(props.expiresAt).getTime() - now.value) / 1000)));
const text = computed(() => `${String(Math.floor(left.value / 60)).padStart(2, '0')}:${String(left.value % 60).padStart(2, '0')}`);

function tick() {
  now.value = Date.now();
  if (left.value === 0 && !fired) {
    fired = true;
    emit('expired');
    clearInterval(timer);
  }
}
onMounted(() => {
  timer = setInterval(tick, 1000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
  <span class="tabular-nums" role="timer" :aria-label="`Còn ${text} để thanh toán`">{{ text }}</span>
</template>
