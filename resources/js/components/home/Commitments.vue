<script setup lang="ts">
import Icon from '@/components/ui/Icon.vue';

const items = [
  { icon: 'leaf', title: 'Nguồn gốc rõ ràng', text: 'Chè từ vùng Tân Cương, ghi rõ loại búp và ngày đóng gói.' },
  { icon: 'truck', title: 'Giao toàn quốc', text: 'Miễn phí giao hàng cho đơn từ 500.000 đ.' },
  { icon: 'shield', title: 'Đổi trả trong 3 ngày', text: 'Sản phẩm lỗi hoặc không đúng mô tả được đổi hoặc hoàn tiền.' },
  { icon: 'phone', title: 'Tư vấn tận tình', text: 'Gọi 0379 386 955 hoặc hỏi trợ lý AI bất cứ lúc nào.' },
];
</script>

<template>
  <section class="border-y border-paper-200 bg-white" aria-label="Cam kết của cửa hàng">
    <ul class="container-page grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
      <li v-for="c in items" :key="c.title" class="flex gap-4">
        <Icon :name="c.icon" :size="28" class="shrink-0 text-tea-700" />
        <div>
          <p class="font-semibold text-tea-900">{{ c.title }}</p>
          <p class="text-sm text-ink-muted">{{ c.text }}</p>
        </div>
      </li>
    </ul>
  </section>
</template>
