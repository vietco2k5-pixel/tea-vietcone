<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import Icon from './Icon.vue';

/** Dải cuộn ngang có hai nút tròn; vẫn vuốt, cuộn chuột và dùng bàn phím được. Phần tử con đặt trong slot, tự chia bề rộng. */
const props = withDefaults(defineProps<{ label: string; tone?: 'dark' | 'light' }>(), { tone: 'dark' });
const track = ref<HTMLElement | null>(null);
const atStart = ref(true);
const atEnd = ref(false);
let ro: ResizeObserver | undefined;

function update() {
  const t = track.value;
  if (!t) return;
  atStart.value = t.scrollLeft <= 4;
  atEnd.value = t.scrollLeft + t.clientWidth >= t.scrollWidth - 4;
}
function go(dir: 1 | -1) {
  track.value?.scrollBy({ left: dir * track.value.clientWidth * 0.85, behavior: 'smooth' });
}
onMounted(async () => {
  await nextTick();
  update();
  if (typeof ResizeObserver !== 'undefined' && track.value) {
    ro = new ResizeObserver(update);
    ro.observe(track.value);
  }
});
onBeforeUnmount(() => ro?.disconnect());
defineExpose({ update });
</script>

<template>
  <div>
    <div class="flex items-end justify-between gap-6">
      <div class="min-w-0 flex-1"><slot name="title" /></div>
      <div v-show="!(atStart && atEnd)" class="hidden shrink-0 gap-2 sm:flex">
        <button
          v-for="d in ([-1, 1] as const)"
          :key="d"
          type="button"
          class="grid size-11 place-items-center rounded-full border transition-colors disabled:cursor-default disabled:opacity-35"
          :class="props.tone === 'dark' ? 'border-tea-900 text-tea-900 enabled:hover:bg-tea-900 enabled:hover:text-white' : 'border-white text-white enabled:hover:bg-white enabled:hover:text-tea-900'"
          :disabled="d === -1 ? atStart : atEnd"
          :aria-label="`${d === -1 ? 'Lùi' : 'Tiến'}: ${label}`"
          @click="go(d)"
        >
          <Icon :name="d === -1 ? 'chevron-left' : 'chevron-right'" :size="20" />
        </button>
      </div>
    </div>
    <ul ref="track" class="no-scrollbar -mx-4 mt-6 flex snap-x scroll-px-4 gap-4 overflow-x-auto px-4 py-1 sm:mx-0 sm:scroll-px-1 sm:px-1" :aria-label="label" tabindex="0" @scroll.passive="update">
      <slot />
    </ul>
  </div>
</template>
