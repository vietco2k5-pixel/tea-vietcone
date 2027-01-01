<script setup lang="ts">
import { ref, watch } from 'vue';
import TeaArt from '@/components/art/TeaArt.vue';

const props = defineProps<{ images: { url: string; alt: string }[]; name: string }>();
const current = ref(0);
watch(() => props.images, () => (current.value = 0));
</script>

<template>
  <div>
    <div class="aspect-square overflow-hidden rounded-[var(--radius-card)] bg-leaf-100">
      <img v-if="images[current]" :src="images[current].url" :alt="images[current].alt || name" class="size-full object-contain" />
      <div v-else class="grid size-full place-items-center bg-sun-500"><TeaArt name="bud" :size="160" /></div>
    </div>
    <div v-if="images.length > 1" class="mt-3 flex gap-3">
      <button
        v-for="(img, i) in images"
        :key="img.url"
        type="button"
        class="aspect-square w-20 min-w-0 overflow-hidden rounded-[10px] border-2 transition-colors"
        :class="i === current ? 'border-tea-900' : 'border-transparent opacity-70 hover:opacity-100'"
        :aria-label="`Xem ảnh ${i + 1}`"
        :aria-current="i === current"
        @click="current = i"
      >
        <img :src="img.url" alt="" class="size-full object-cover" />
      </button>
    </div>
  </div>
</template>
