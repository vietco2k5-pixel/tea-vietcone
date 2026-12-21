<script setup lang="ts">
/* Nội dung minh họa cho đồ án: các nhận xét dưới đây là mẫu, không phải đánh giá thật của khách hàng. */
const items = [
  { name: 'Chị Lan', place: 'Hà Nội', text: 'Chè móc câu nước xanh, uống có hậu ngọt. Đóng gói kỹ, giao hai ngày là tới.' },
  { name: 'Anh Tuấn', place: 'TP. Hồ Chí Minh', text: 'Mua hộp quà biếu Tết, hộp đẹp và chắc chắn. Nhờ trợ lý chọn nên không phải đắn đo lâu.' },
  { name: 'Cô Hạnh', place: 'Thái Nguyên', text: 'Nõn tôm thơm cốm, pha nước thứ ba vẫn còn vị. Sẽ đặt lại cho cả nhà.' },
];
</script>

<template>
  <section class="container-page py-12 sm:py-20" aria-labelledby="review-title">
    <h2 id="review-title" class="text-3xl sm:text-4xl">Khách hàng nói gì</h2>
    <ul class="mt-10 grid gap-6 md:grid-cols-3">
      <li v-for="r in items" :key="r.name">
        <figure class="h-full border-l-2 border-tea-300 pl-5">
          <blockquote class="font-display text-lg leading-relaxed text-ink">“{{ r.text }}”</blockquote>
          <figcaption class="mt-4 text-sm text-ink-muted">
            <span class="font-semibold text-ink">{{ r.name }}</span>, {{ r.place }}
          </figcaption>
        </figure>
      </li>
    </ul>
  </section>
</template>
