<script setup lang="ts">
import { ref } from 'vue';
import Icon from '@/components/ui/Icon.vue';

/* Nội dung minh họa cho đồ án: các nhận xét dưới đây là mẫu, không phải đánh giá thật nên có ghi chú ngay trên trang. */
const items = [
  { name: 'Chị Lan', place: 'Hà Nội', text: 'Chè móc câu nước xanh, uống có hậu ngọt. Đóng gói kỹ, giao hai ngày là tới.' },
  { name: 'Anh Tuấn', place: 'TP. Hồ Chí Minh', text: 'Mua hộp quà biếu Tết, hộp đẹp và chắc chắn. Nhờ trợ lý chọn nên không phải đắn đo lâu.' },
  { name: 'Cô Hạnh', place: 'Thái Nguyên', text: 'Nõn tôm thơm cốm, pha nước thứ ba vẫn còn vị. Sẽ đặt lại cho cả nhà.' },
];
const i = ref(0);
const go = (d: number) => (i.value = (i.value + d + items.length) % items.length);
</script>

<template>
  <figure aria-label="Nhận xét mẫu của khách hàng">
    <blockquote class="font-display text-[1.7rem] leading-snug font-semibold text-cham-900 lg:min-h-[13.5rem]" aria-live="polite">“{{ items[i].text }}”</blockquote>
    <figcaption class="mt-4 flex items-center justify-between gap-4">
      <span class="text-sm"><b class="font-semibold">{{ items[i].name }}</b>, {{ items[i].place }}<span class="block text-xs text-ink-muted">Nhận xét mẫu cho đồ án</span></span>
      <span class="flex gap-2">
        <button v-for="d in [-1, 1]" :key="d" type="button" class="grid size-10 place-items-center rounded-full border border-tea-900 text-tea-900 transition-colors hover:bg-tea-900 hover:text-white" :aria-label="d < 0 ? 'Nhận xét trước' : 'Nhận xét sau'" @click="go(d)">
          <Icon :name="d < 0 ? 'chevron-left' : 'chevron-right'" :size="18" />
        </button>
      </span>
    </figcaption>
  </figure>
</template>
