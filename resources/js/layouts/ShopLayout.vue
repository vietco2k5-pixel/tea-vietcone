<script setup lang="ts">
import SiteHeader from '@/components/layout/SiteHeader.vue';
import SiteFooter from '@/components/layout/SiteFooter.vue';
import ChatLauncher from '@/components/chat/ChatLauncher.vue';
import ToastStack from '@/components/ui/ToastStack.vue';
</script>

<template>
  <a href="#noi-dung" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Bỏ qua đến nội dung chính</a>
  <SiteHeader />
  <main id="noi-dung"><RouterView /></main>
  <SiteFooter />
  <ChatLauncher />
  <ToastStack />
</template>
