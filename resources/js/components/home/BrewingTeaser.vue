<script setup lang="ts">
import TeaArt from '@/components/art/TeaArt.vue';

const steps = [
  { title: 'Tráng ấm', text: 'Tráng ấm chén bằng nước sôi để giữ nhiệt.' },
  { title: 'Cho chè', text: 'Khoảng 5 đến 7 gram chè cho ấm 150 ml.' },
  { title: 'Đánh thức chè', text: 'Rót nước 85 đến 90 độ, chắt bỏ nước đầu sau 5 giây.' },
  { title: 'Hãm và rót', text: 'Hãm 30 đến 45 giây rồi rót đều ra các chén.' },
];
</script>

<template>
  <section class="grid lg:grid-cols-[2fr_3fr]" aria-labelledby="brew-title">
    <div class="flex items-center justify-between gap-6 bg-son-600 px-4 py-10 sm:px-10 lg:flex-col lg:items-start lg:px-14 lg:py-16">
      <h2 id="brew-title" class="max-w-md text-3xl text-white sm:text-[2.6rem]">Pha một ấm chè móc câu trong bốn bước</h2>
      <div class="shrink-0 rounded-full bg-sun-500 p-5 lg:self-end lg:p-12">
        <TeaArt name="pot" class="size-20 lg:size-40" />
      </div>
    </div>
    <div class="bg-leaf-100 px-4 py-10 sm:px-10 lg:px-14 lg:py-16">
      <ol class="grid gap-x-10 gap-y-8 sm:grid-cols-2">
        <li v-for="(s, i) in steps" :key="s.title" class="border-t-2 border-tea-900 pt-4">
          <p class="font-display text-2xl font-bold text-tea-900">{{ i + 1 }}. {{ s.title }}</p>
          <p class="mt-1.5 text-lg text-ink">{{ s.text }}</p>
        </li>
      </ol>
      <RouterLink to="/cach-pha-che" class="btn-primary mt-9 px-7 py-3">Xem cách pha từng loại chè</RouterLink>
    </div>
  </section>
</template>
