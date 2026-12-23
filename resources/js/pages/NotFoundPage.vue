<script setup lang="ts">
import TeaArt from '@/components/art/TeaArt.vue';
</script>

<template>
  <div class="container-page flex flex-col items-center py-24 text-center" data-test="not-found">
    <TeaArt name="hat" :size="140" />
    <h1 class="mt-6 text-4xl">Không tìm thấy trang này</h1>
    <p class="mt-3 max-w-md text-ink-muted">Đường dẫn có thể đã thay đổi hoặc sản phẩm đã ngừng bán.</p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
      <RouterLink to="/san-pham" class="btn-primary">Xem sản phẩm</RouterLink>
      <RouterLink to="/" class="btn-secondary">Về trang chủ</RouterLink>
    </div>
  </div>
</template>
