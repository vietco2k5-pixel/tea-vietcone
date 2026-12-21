<script setup lang="ts">
import Icon from '@/components/ui/Icon.vue';

const tiers = [
  { title: 'Dưới 200 nghìn', text: 'Gói chè nhỏ gọn để biếu đồng nghiệp, bạn bè.', to: '/qua-bieu?max_price=200000' },
  { title: 'Từ 200 đến 500 nghìn', text: 'Hộp chè đinh, nõn tôm cho người lớn tuổi trong nhà.', to: '/qua-bieu?min_price=200000&max_price=500000' },
  { title: 'Trên 500 nghìn', text: 'Hộp gỗ, hộp sơn mài cho dịp Tết và đối tác.', to: '/qua-bieu?min_price=500000' },
];
</script>

<template>
  <section class="container-page py-12 sm:py-20" aria-labelledby="gift-title">
    <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:items-end">
      <div>
        <h2 id="gift-title" class="text-3xl sm:text-4xl">Chọn quà biếu theo ngân sách</h2>
        <p class="mt-3 text-ink-muted">Mọi hộp quà đều đóng sẵn, có túi giấy và thiệp viết tay nếu bạn ghi chú khi đặt hàng.</p>
      </div>
      <ul class="grid gap-4 sm:grid-cols-3">
        <li v-for="t in tiers" :key="t.title">
          <RouterLink
            :to="t.to"
            class="flex h-full flex-col rounded-[var(--radius-card)] border border-bronze-200 bg-white p-5 transition-colors hover:border-bronze-500"
          >
            <Icon name="gift" :size="24" class="text-bronze-500" />
            <span class="mt-4 font-display text-xl text-tea-900">{{ t.title }}</span>
            <span class="mt-2 text-sm text-ink-muted">{{ t.text }}</span>
          </RouterLink>
        </li>
      </ul>
    </div>
  </section>
</template>
