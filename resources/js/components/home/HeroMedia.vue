<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import HillScene from '@/components/art/HillScene.vue';
import { heroMedia, type HeroFiles } from './heroMedia';

/**
 * Cảnh nền đầu trang. Có đủ file trong resources/media/hero thì hiện ảnh và video, chưa có thì hiện cảnh đồi chè vẽ sẵn.
 * - Máy có chuột: video chạy khi con trỏ nằm trong khối đầu trang; rời đi hoặc cuộn qua thì dừng tại khung hình đó.
 * - Điện thoại, máy tính bảng, máy bật tiết kiệm dữ liệu hoặc giảm chuyển động: chỉ có ảnh, không tải video.
 */
const props = defineProps<{ files?: HeroFiles }>();
const files = props.files ?? heroMedia;
const MOUSE = '(hover: hover) and (pointer: fine)';

const root = ref<HTMLElement | null>(null);
const video = ref<HTMLVideoElement | null>(null);
const src = ref<string>();
const started = ref(false);
const hovering = ref(false);
const onScreen = ref(false);
const active = computed(() => onScreen.value && hovering.value);
const media = (q: string) => !!window.matchMedia?.(q).matches;

/** Trình duyệt có thể từ chối phát: khi đó ảnh vẫn hiện. */
function sync() {
  const v = video.value;
  if (!v || !src.value) return;
  if (active.value) v.play()?.catch(() => {});
  else v.pause();
}
const enter = () => { hovering.value = true; sync(); };
const leave = () => { hovering.value = false; sync(); };

let area: HTMLElement | null = null;
let observer: IntersectionObserver | null = null;
let alive = true;

/** Chỉ tải video sau khi trang đã tải xong và trình duyệt rảnh, để không tranh băng thông với nội dung chính. */
function loadVideo() {
  if (alive && files) src.value = files.video;
}
const whenIdle = () => ('requestIdleCallback' in window ? window.requestIdleCallback(loadVideo, { timeout: 2000 }) : setTimeout(loadVideo, 300));

onMounted(() => {
  const saveData = (navigator as Navigator & { connection?: { saveData?: boolean } }).connection?.saveData;
  if (!files || saveData || !media(MOUSE) || media('(prefers-reduced-motion: reduce)')) return;
  area = root.value!.closest('section') ?? root.value!;
  hovering.value = area.matches(':hover');
  area.addEventListener('pointerenter', enter);
  area.addEventListener('pointerleave', leave);
  observer = new IntersectionObserver(([e]) => { onScreen.value = e.isIntersecting; sync(); }, { threshold: 0.2 });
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
    <picture>
      <source :media="MOUSE" :srcset="files.poster" />
      <img :src="files.photo" alt="Người hái chè đội nón lá giữa đồi chè" fetchpriority="high" class="absolute inset-0 size-full object-cover object-[25%_60%]" />
    </picture>
    <video
      v-if="src" ref="video" :src="src" muted loop playsinline preload="auto" disablepictureinpicture tabindex="-1" aria-hidden="true"
      class="absolute inset-0 size-full object-cover object-[25%_60%] transition-opacity duration-500" :class="started ? 'opacity-100' : 'opacity-0'"
      data-test="hero-video" @canplay.once="sync" @playing.once="started = true"
    />
    <!-- Nền tối dần để chữ trên video luôn đọc được -->
    <div class="absolute inset-0 hidden bg-linear-to-r from-tea-950/85 via-tea-950/45 via-45% to-transparent to-75% xl:block" />
    <div class="absolute inset-0 hidden bg-linear-to-t from-tea-950/60 to-transparent to-50% xl:block" />
  </div>
</template>
