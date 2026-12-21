<script setup lang="ts">
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

const ui = useUiStore();
const prompts = [
  { q: 'Mình cần hộp chè biếu sếp, khoảng 1 triệu, sang trọng một chút', a: 'Gợi ý hộp quà còn hàng trong tầm giá, kèm lý do chọn.' },
  { q: 'Uống mỗi sáng, thích vị đậm, chát nhẹ hậu ngọt, dưới 150 nghìn', a: 'Lọc theo vị, độ chát và ngân sách, chỉ đề xuất sản phẩm có thật.' },
  { q: 'Pha chè nõn tôm bằng nước bao nhiêu độ?', a: 'Hướng dẫn nhiệt độ, lượng chè và thời gian hãm cho từng loại.' },
];
</script>

<template>
  <section class="relative overflow-hidden bg-tea-900 py-12 sm:py-20 text-paper" aria-labelledby="ai-title">
    <div class="tea-rows absolute inset-x-0 bottom-0 h-24 opacity-20" aria-hidden="true" />
    <div class="container-page relative grid gap-12 lg:grid-cols-[1fr_1.25fr] lg:items-center">
      <div>
        <h2 id="ai-title" class="text-3xl text-paper sm:text-4xl">Kể cho trợ lý nghe bạn cần gì, trợ lý chọn chè giúp bạn</h2>
        <p class="mt-4 max-w-md text-paper/80">
          Trợ lý đọc mục đích, ngân sách và khẩu vị của bạn rồi chọn trong những sản phẩm đang còn hàng. Giá và tồn kho lấy trực tiếp từ cửa hàng.
        </p>
        <button type="button" class="btn-bronze mt-7 px-7 py-3" @click="ui.openChat()"><Icon name="chat" :size="18" />Bắt đầu trò chuyện</button>
      </div>
      <ul class="space-y-3" data-test="ai-prompts">
        <li v-for="p in prompts" :key="p.q">
          <button
            type="button"
            class="w-full rounded-2xl bg-tea-950/60 p-5 text-left ring-1 ring-paper/10 transition-colors hover:bg-tea-950 hover:ring-tea-300/40"
            @click="ui.openChat(p.q)"
          >
            <span class="block font-display text-lg text-paper">“{{ p.q }}”</span>
            <span class="mt-1 block text-sm text-paper/65">{{ p.a }}</span>
          </button>
        </li>
      </ul>
    </div>
  </section>
</template>
