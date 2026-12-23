<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import HillScene from '@/components/art/HillScene.vue';
import { heroMedia, type HeroFiles } from './heroMedia';

/**
 * Cảnh nền đầu trang. Có đủ file trong resources/media/hero thì hiện ảnh bìa rồi video, chưa có thì hiện cảnh đồi chè vẽ sẵn.
 * - Máy có chuột: chạy khi con trỏ nằm trong khối đầu trang, rời đi thì dừng tại khung hình đó.
 * - Màn hình cảm ứng: tự chạy, lặp lại, có nút dừng.
 * - Cuộn khỏi màn hình thì dừng. Bật tiết kiệm dữ liệu hoặc giảm chuyển động thì chỉ có ảnh bìa.
 */
const props = defineProps<{ files?: HeroFiles }>();
const files = props.files ?? heroMedia;

const root = ref<HTMLElement | null>(null);
const video = ref<HTMLVideoElement | null>(null);
const src = ref<string>();
const started = ref(false);
const hovering = ref(false);
const onScreen = ref(false);
const stopped = ref(false);
const media = (q: string) => typeof window !== 'undefined' && !!window.matchMedia?.(q).matches;
const mouse = media('(hover: hover) and (pointer: fine)');
const active = computed(() => onScreen.value && (mouse ? hovering.value : !stopped.value));

/** Trình duyệt có thể từ chối tự chạy (chế độ tiết kiệm pin): khi đó ảnh bìa vẫn hiện. */
function sync() {
  const v = video.value;
  if (!v || !src.value) return;
  if (active.value) v.play()?.catch(() => {});
  else v.pause();
}
const set = (r: typeof hovering, on: boolean) => { r.value = on; sync(); };
const enter = () => set(hovering, true);
const leave = () => set(hovering, false);
const toggle = () => set(stopped, !stopped.value);

let area: HTMLElement | null = null;
let observer: IntersectionObserver | null = null;
let alive = true;

/** Chỉ tải video sau khi trang đã tải xong và trình duyệt rảnh, để không tranh băng thông với nội dung chính. */
function loadVideo() {
  if (alive && files) src.value = mouse ? files.desktop : files.mobile;
}
const whenIdle = () => ('requestIdleCallback' in window ? window.requestIdleCallback(loadVideo, { timeout: 2000 }) : setTimeout(loadVideo, 300));

onMounted(() => {
  const saveData = (navigator as Navigator & { connection?: { saveData?: boolean } }).connection?.saveData;
  if (!files || saveData || media('(prefers-reduced-motion: reduce)')) return;
  area = root.value?.closest('section') ?? root.value;
  if (mouse && area) {
    hovering.value = area.matches(':hover');
    area.addEventListener('pointerenter', enter);
    area.addEventListener('pointerleave', leave);
  }
  observer = new IntersectionObserver(([e]) => set(onScreen, e.isIntersecting), { threshold: 0.2 });
  observer.observe(root.value!);
  if (document.readyState === 'complete') whenIdle();
  else window.addEventListener('load', whenIdle, { once: true });
});
onBeforeUnmount(() => {
  alive = false;
  observer?.disconnect();
  area?.removeEventListener('pointerenter', enter);
  area?.removeEventListener('pointerleave', leave);
  window.removeEventListener('load', whenIdle);
});
</script>

<template>
  <HillScene v-if="!files" />
  <div v-else ref="root" class="overflow-hidden bg-tea-950">
    <img :src="files.poster" alt="" fetchpriority="high" class="absolute inset-0 size-full object-cover" />
    <video
      v-if="src" ref="video" :src="src" muted loop playsinline preload="auto" disablepictureinpicture tabindex="-1" aria-hidden="true"
      class="absolute inset-0 size-full object-cover transition-opacity duration-500" :class="started ? 'opacity-100' : 'opacity-0'"
      data-test="hero-video" @canplay.once="sync" @playing.once="started = true"
    />
    <!-- Nền tối dần để chữ trên video luôn đọc được -->
    <div class="absolute inset-0 hidden bg-linear-to-t from-tea-950/90 via-tea-950/35 to-transparent xl:block" />
    <button
      v-if="src && !mouse" type="button" class="absolute right-3 bottom-3 rounded-full bg-tea-950/70 px-4 py-2 text-sm font-semibold text-paper"
      data-test="hero-toggle" @click="toggle"
    >
      {{ stopped ? 'Chạy video' : 'Dừng video' }}
    </button>
  </div>
</template>
