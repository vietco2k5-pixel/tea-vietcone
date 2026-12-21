<template>
  <section class="bg-leaf-100 py-12 sm:py-20" aria-labelledby="brew-title">
    <div class="container-page grid gap-12 lg:grid-cols-2 lg:items-center">
      <img src="/images/about.jpg" alt="Đồi chè Tân Cương" loading="lazy" class="aspect-[16/10] w-full rounded-[var(--radius-card)] object-cover" />
      <div>
        <h2 id="brew-title" class="text-3xl sm:text-4xl">Pha một ấm chè ngon trong bốn bước</h2>
        <ol class="mt-8 space-y-5">
          <li v-for="(s, i) in steps" :key="s.title" class="flex gap-4">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-tea-900 font-display text-paper">{{ i + 1 }}</span>
            <div>
              <p class="font-semibold text-tea-900">{{ s.title }}</p>
              <p class="text-ink-muted">{{ s.text }}</p>
            </div>
          </li>
        </ol>
        <RouterLink to="/cach-pha-che" class="btn-secondary mt-8">Xem hướng dẫn cho từng loại chè</RouterLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const steps = [
  { title: 'Tráng ấm', text: 'Tráng ấm chén bằng nước sôi để giữ nhiệt.' },
  { title: 'Cho chè', text: 'Khoảng 8 đến 10 gram chè cho ấm 150 ml.' },
  { title: 'Đánh thức chè', text: 'Rót nước 80 đến 85 độ, chắt bỏ nước đầu sau 5 giây.' },
  { title: 'Hãm và thưởng thức', text: 'Hãm 1 đến 2 phút rồi rót đều ra các chén.' },
];
</script>
