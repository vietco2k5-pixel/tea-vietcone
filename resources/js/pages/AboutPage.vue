<template>
  <div>
    <section class="grid bg-tea-900 text-white lg:grid-cols-2">
      <HillScene class="h-72 w-full sm:h-96 lg:order-2 lg:h-full lg:min-h-[520px]" />
      <div class="flex flex-col justify-center px-4 py-12 sm:px-10 lg:py-20 lg:pr-12 lg:pl-[max(2rem,calc((100vw-80rem)/2+2rem))]">
        <h1 class="max-w-2xl text-4xl text-white sm:text-5xl">Chè Tân Cương, từ đồi chè tới ấm chè nhà bạn</h1>
        <p class="mt-5 max-w-xl text-lg text-white/90">Chè Việt là cửa hàng nhỏ bán chè búp vùng Tân Cương, Thái Nguyên, mua trực tiếp từ các hộ làm chè quanh hồ Núi Cốc.</p>
      </div>
    </section>
    <section class="container-page grid gap-12 py-12 sm:py-20 lg:grid-cols-3">
      <div v-for="b in blocks" :key="b.title">
        <TeaArt :name="b.art" :size="88" />
        <h2 class="mt-4 text-3xl">{{ b.title }}</h2>
        <p class="mt-3 text-lg text-ink/85">{{ b.text }}</p>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import HillScene from '@/components/art/HillScene.vue';
import TeaArt from '@/components/art/TeaArt.vue';

const blocks = [
  { art: 'hat', title: 'Vùng chè', text: 'Tân Cương nằm ở phía tây thành phố Thái Nguyên, đất đồi pha cát và sương sớm cho búp chè nhỏ, xoăn, nước xanh và hậu ngọt.' },
  { art: 'bud', title: 'Cách chúng tôi chọn chè', text: 'Mỗi mẻ chè được nếm thử trước khi đóng gói. Chúng tôi ghi rõ loại búp, khối lượng và vị để bạn chọn đúng thứ mình thích.' },
  { art: 'pot', title: 'Trợ lý chọn chè', text: 'Trợ lý AI trên website giúp bạn chọn chè theo mục đích, ngân sách và khẩu vị, chỉ gợi ý những sản phẩm đang còn hàng.' },
] as const;
</script>
