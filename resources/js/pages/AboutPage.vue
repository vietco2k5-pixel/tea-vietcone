<template>
  <div>
    <section class="grid bg-tea-900 text-white lg:grid-cols-2">
      <div class="relative h-72 sm:h-96 lg:order-2 lg:h-auto lg:min-h-[520px]">
        <img src="/images/banners/hai-che.webp" alt="Người hái chè nâng nắm búp tươi trên chiếc thúng giữa nương chè" class="absolute inset-0 size-full object-cover" />
      </div>
      <div class="flex flex-col justify-center px-4 py-12 sm:px-10 lg:py-20 lg:pr-12 lg:pl-[max(2rem,calc((100vw-80rem)/2+2rem))]">
        <h1 class="max-w-2xl text-4xl text-white sm:text-5xl">Chè Thái Nguyên, từ đồi chè tới ấm chè nhà bạn</h1>
        <p class="mt-5 max-w-xl text-lg text-white/90">Chè Thái Nguyên là cửa hàng nhỏ bán chè búp, mua trực tiếp từ các hộ làm chè quanh hồ Núi Cốc.</p>
      </div>
    </section>
    <section class="container-page grid gap-12 py-12 sm:py-20 lg:grid-cols-3">
      <div v-for="b in blocks" :key="b.title">
        <img :src="`/images/banners/${b.image}.webp`" alt="" loading="lazy" class="aspect-[3/2] w-full rounded-[var(--radius-card)] object-cover" />
        <h2 class="mt-4 text-3xl">{{ b.title }}</h2>
        <p class="mt-3 text-lg text-ink/85">{{ b.text }}</p>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
const blocks = [
  { image: 'vung-che', title: 'Vùng chè', text: 'Thái Nguyên là vùng trung du có đất đồi pha cát và sương sớm cho búp chè nhỏ, xoăn, nước xanh và hậu ngọt.' },
  { image: 'chon-che', title: 'Cách chúng tôi chọn chè', text: 'Mỗi mẻ chè được nếm thử trước khi đóng gói. Chúng tôi ghi rõ loại búp, khối lượng và vị để bạn chọn đúng thứ mình thích.' },
  { image: 'chen-che', title: 'Trợ lý chọn chè', text: 'Trợ lý AI trên website giúp bạn chọn chè theo mục đích, ngân sách và khẩu vị, chỉ gợi ý những sản phẩm đang còn hàng.' },
] as const;
</script>
