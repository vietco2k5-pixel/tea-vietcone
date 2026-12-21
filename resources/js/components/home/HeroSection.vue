<script setup lang="ts">
/** Ảnh đồi chè, một câu giới thiệu và hai nút chính. Trợ lý AI đã có nút nổi và khu riêng bên dưới nên không lặp ở đây. */
</script>

<template>
  <section class="relative isolate overflow-hidden bg-[#f6efdc]" data-test="hero">
    <img
      src="/images/hero.jpg"
      alt=""
      class="absolute inset-0 -z-10 size-full object-cover object-[center_30%]"
      fetchpriority="high"
    />
    <div class="absolute inset-x-0 top-0 -z-10 h-3/4 bg-gradient-to-b from-[#f6efdc] via-[#f6efdc]/85 to-transparent lg:hidden" aria-hidden="true" />
    <div class="absolute inset-y-0 left-0 -z-10 hidden w-3/5 bg-gradient-to-r from-[#f6efdc]/75 via-[#f6efdc]/35 to-transparent lg:block" aria-hidden="true" />

    <div class="container-page flex min-h-[460px] flex-col justify-center py-14 sm:min-h-[560px] lg:min-h-[620px]">
      <div class="max-w-2xl">
        <h1 class="text-[2.1rem] leading-tight font-semibold sm:text-5xl lg:text-[3.6rem] lg:leading-[1.08]">Chè búp Tân Cương, hái sớm và sao tay trong ngày</h1>
        <p class="mt-4 max-w-xl text-base text-ink/80 sm:mt-5 sm:text-lg">
          Móc câu, nõn tôm, chè đinh từ các đồi chè quanh hồ Núi Cốc. Có loại để uống mỗi sáng, có hộp để mang đi biếu.
        </p>
        <div class="mt-7 flex flex-wrap gap-3">
          <RouterLink to="/san-pham" class="btn-primary px-7 py-3" data-test="hero-shop">Mua ngay</RouterLink>
          <RouterLink to="/qua-bieu" class="btn border border-tea-900 bg-paper/70 px-7 py-3 text-tea-900 hover:bg-paper">Xem chè làm quà</RouterLink>
        </div>
      </div>

    </div>
  </section>
</template>
