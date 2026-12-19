<script setup lang="ts">
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/** Trang giữ chỗ cho các mục của đợt sau (giỏ hàng, đơn hàng, tư vấn toàn trang, cách pha chè). */
defineProps<{ title: string; text: string }>();
const ui = useUiStore();
</script>

<template>
  <div class="container-page flex flex-col items-center py-24 text-center">
    <h1 class="text-4xl">{{ title }}</h1>
    <p class="mt-3 max-w-md text-ink-muted">{{ text }}</p>
    <div class="mt-8 flex flex-wrap justify-center gap-3">
      <button type="button" class="btn-primary" @click="ui.openChat()"><Icon name="chat" :size="18" />Hỏi trợ lý AI</button>
      <RouterLink to="/san-pham" class="btn-secondary">Xem sản phẩm</RouterLink>
    </div>
  </div>
</template>
