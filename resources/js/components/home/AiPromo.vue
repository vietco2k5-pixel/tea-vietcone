<script setup lang="ts">
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/** Khối chia đôi: ảnh chén chè bên trái, lời mời dùng trợ lý bên phải. */
const ui = useUiStore();
const prompts = [
  'Mình cần hộp chè biếu sếp, khoảng 1 triệu, sang trọng một chút',
  'Uống mỗi sáng, thích vị đậm, chát nhẹ hậu ngọt, dưới 150 nghìn',
  'Pha chè nõn tôm bằng nước bao nhiêu độ?',
];
</script>

<template>
  <section class="grid bg-tea-900 text-white lg:grid-cols-2" aria-labelledby="ai-title">
    <div class="h-64 overflow-hidden sm:h-96 lg:h-auto lg:min-h-[620px]">
      <img src="/images/banners/tro-ly.webp" alt="Chén nước chè vàng xanh đặt giữa những búp chè khô" loading="lazy" class="size-full object-cover" />
    </div>
    <div class="flex flex-col justify-center px-4 py-12 sm:px-10 lg:px-16">
      <h2 id="ai-title" class="max-w-xl text-3xl text-white sm:text-[2.6rem]">Kể cho trợ lý nghe bạn cần gì, trợ lý chọn chè giúp bạn</h2>
      <p class="mt-4 max-w-lg text-lg text-white/90">Trợ lý chỉ gợi ý sản phẩm đang còn hàng, giá lấy trực tiếp từ cửa hàng. Bấm một câu để thử:</p>
      <ul class="mt-6 max-w-xl space-y-3" data-test="ai-prompts">
        <li v-for="p in prompts" :key="p">
          <button type="button" class="flex w-full items-center justify-between gap-4 rounded-[10px] bg-tea-700 px-5 py-4 text-left font-medium transition-colors hover:bg-paper hover:text-tea-900" @click="ui.openChat(p)">
            {{ p }}<Icon name="chevron-right" :size="18" class="shrink-0" />
          </button>
        </li>
      </ul>
      <button type="button" class="btn-sun mt-7 self-start px-7 py-3" @click="ui.openChat()"><Icon name="chat" :size="18" />Bắt đầu trò chuyện</button>
    </div>
  </section>
</template>
