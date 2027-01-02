<script setup lang="ts">
const tiers = [
  { title: 'Dưới 200 nghìn', text: 'Gói chè nhỏ gọn để biếu đồng nghiệp, bạn bè.', to: '/qua-bieu?max_price=200000', image: 'qua-duoi-200', bg: 'bg-sun-500' },
  { title: 'Từ 200 đến 500 nghìn', text: 'Hộp chè đinh, nõn tôm cho người lớn tuổi trong nhà.', to: '/qua-bieu?min_price=200000&max_price=500000', image: 'qua-200-500', bg: 'bg-[#f7b2be]' },
  { title: 'Trên 500 nghìn', text: 'Hộp quà cho dịp Tết và đối tác.', to: '/qua-bieu?min_price=500000', image: 'qua-tren-500', bg: 'bg-[#8fd0b8]' },
] as const;
</script>

<template>
  <section class="container-page py-14 sm:py-20" aria-labelledby="gift-title">
    <div class="mx-auto max-w-2xl text-center">
      <h2 id="gift-title" class="text-3xl sm:text-[2.6rem]">Chọn quà biếu theo ngân sách</h2>
      <p class="mt-3 text-ink-muted">Hộp quà đóng sẵn. Cần thiệp viết tay, bạn ghi chú khi đặt hàng.</p>
    </div>
    <ul class="mt-9 grid gap-4 md:grid-cols-3">
      <li v-for="t in tiers" :key="t.title">
        <RouterLink :to="t.to" class="group flex h-full flex-col overflow-hidden rounded-[var(--radius-card)]" :class="t.bg">
          <span class="block aspect-[3/2] overflow-hidden">
            <img :src="`/images/banners/${t.image}.webp`" alt="" loading="lazy" class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.04]" />
          </span>
          <span class="block p-6 md:p-8">
            <span class="block font-display text-2xl font-bold text-cham-900 group-hover:underline sm:text-3xl">{{ t.title }}</span>
            <span class="mt-1.5 block text-ink">{{ t.text }}</span>
          </span>
        </RouterLink>
      </li>
    </ul>
  </section>
</template>
