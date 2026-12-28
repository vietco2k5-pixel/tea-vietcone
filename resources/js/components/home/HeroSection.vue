<script setup lang="ts">
import HeroMedia from './HeroMedia.vue';

/** Cảnh đồi chè chiếm trọn màn hình đầu. Máy tính: chữ đặt trên sườn đồi tối. Điện thoại: cảnh ở trên, chữ ở dưới. */
</script>

<template>
  <section class="relative overflow-hidden bg-tea-950 text-white" data-test="hero">
    <HeroMedia class="relative block h-72 w-full sm:h-96 xl:absolute xl:inset-0 xl:h-full" />
    <div class="relative mx-auto w-full max-w-[86rem] px-4 pt-6 pb-12 sm:px-6 xl:flex xl:min-h-[min(760px,calc(100vh-36px))] xl:flex-col xl:justify-end xl:pt-72 xl:pb-14">
      <div class="xl:max-w-[46rem]">
        <h1 class="text-[2.35rem] leading-[1.08] text-paper sm:text-6xl xl:text-[4.1rem]">Chè búp Thái&nbsp;Nguyên, hái sớm và sao tay trong ngày</h1>
        <p class="mt-4 max-w-xl text-lg text-balance text-paper sm:text-xl">Móc câu, nõn tôm, chè đinh từ các đồi chè quanh hồ Núi Cốc.</p>
        <div class="mt-7 flex flex-wrap gap-3">
          <RouterLink to="/san-pham" class="btn-sun px-8 py-3.5 text-base" data-test="hero-shop">Mua ngay</RouterLink>
          <RouterLink to="/qua-bieu" class="btn border border-paper px-7 py-3.5 text-base text-paper hover:bg-paper hover:text-tea-900">Xem chè làm quà</RouterLink>
        </div>
      </div>
    </div>
  </section>
</template>
