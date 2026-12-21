<template>
  <div>
    <section class="relative isolate overflow-hidden bg-tea-900 text-paper">
      <img src="/images/about.jpg" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-40" />
      <div class="container-page py-24">
        <h1 class="max-w-2xl text-4xl text-paper sm:text-5xl">Chè Tân Cương, từ đồi chè tới ấm chè nhà bạn</h1>
        <p class="mt-5 max-w-xl text-lg text-paper/85">Chè Việt là cửa hàng nhỏ bán chè búp vùng Tân Cương, Thái Nguyên, mua trực tiếp từ các hộ làm chè quanh hồ Núi Cốc.</p>
      </div>
    </section>
    <section class="container-page grid gap-12 py-12 sm:py-20 lg:grid-cols-3">
      <div v-for="b in blocks" :key="b.title">
        <h2 class="text-2xl">{{ b.title }}</h2>
        <p class="mt-3 text-ink/80">{{ b.text }}</p>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
const blocks = [
  { title: 'Vùng chè', text: 'Tân Cương nằm ở phía tây thành phố Thái Nguyên, đất đồi pha cát và sương sớm cho búp chè nhỏ, xoăn, nước xanh và hậu ngọt.' },
  { title: 'Cách chúng tôi chọn chè', text: 'Mỗi mẻ chè được nếm thử trước khi đóng gói. Chúng tôi ghi rõ loại búp, khối lượng và vị để bạn chọn đúng thứ mình thích.' },
  { title: 'Trợ lý chọn chè', text: 'Trợ lý AI trên website giúp bạn chọn chè theo mục đích, ngân sách và khẩu vị, chỉ gợi ý những sản phẩm đang còn hàng.' },
];
</script>
