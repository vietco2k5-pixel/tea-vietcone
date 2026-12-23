<script setup lang="ts">
import { useRoute } from 'vue-router';
import { computed } from 'vue';
import { useUiStore } from '@/stores/ui';
import TeaArt from '@/components/art/TeaArt.vue';
import Icon from '@/components/ui/Icon.vue';
import ChatThread from './ChatThread.vue';

/** Nút trợ lý nổi trên trang khách hàng, mở ngăn hội thoại. Ẩn ở trang tư vấn toàn màn hình và các bước đặt hàng, thanh toán, đăng nhập để không che nút chính. */
const ui = useUiStore();
const route = useRoute();
const HIDE = ['/tu-van', '/thanh-toan', '/dang-nhap', '/dang-ky', '/quen-mat-khau', '/dat-lai-mat-khau', '/xac-minh-email'];
const hidden = computed(() => HIDE.some((p) => route?.path === p || route?.path.startsWith(`${p}/`)));
</script>

<template>
  <div v-if="!hidden">
    <button
      v-show="!ui.chatOpen"
      class="fixed right-4 z-30 flex items-center gap-2 rounded-full border-2 border-white bg-son-600 p-3.5 text-white shadow-[0_10px_30px_-8px_rgba(6,52,31,.6)] transition-[background-color,bottom] hover:bg-son-600/90 sm:right-8 sm:py-3 sm:pr-5 sm:pl-4"
      :class="ui.bottomBar ? 'bottom-24 sm:bottom-28' : 'bottom-4 sm:bottom-8'"
      aria-label="Hỏi trợ lý chè"
      @click="ui.openChat()"
    >
      <Icon name="chat" :size="22" />
      <span class="hidden text-sm font-semibold sm:inline">Hỏi trợ lý chè</span>
    </button>

    <section
      v-if="ui.chatOpen"
      data-test="chat-panel"
      class="fixed inset-0 z-50 flex flex-col bg-paper shadow-2xl sm:inset-auto sm:right-8 sm:bottom-8 sm:h-[640px] sm:max-h-[calc(100vh-4rem)] sm:w-[420px] sm:overflow-hidden sm:rounded-[var(--radius-card)] sm:ring-1 sm:ring-tea-900"
      role="dialog"
      aria-label="Trợ lý chè"
      @keydown.esc="ui.closeChat()"
    >
      <header class="flex items-center gap-3 bg-tea-900 px-5 py-4 text-paper ">
        <span class="grid size-11 place-items-center rounded-full bg-sun-500"><TeaArt name="hat" :size="34" /></span>
        <div class="flex-1">
          <h2 class="text-xl text-white">Trợ lý chè</h2>
          <p class="text-xs text-white/85">Gợi ý theo nhu cầu, ngân sách và hàng còn trong kho</p>
        </div>
        <RouterLink to="/tu-van" class="text-xs underline underline-offset-2" @click="ui.closeChat()">Mở toàn trang</RouterLink>
        <button class="rounded-full p-1.5 hover:bg-tea-700" aria-label="Đóng trợ lý" @click="ui.closeChat()"><Icon name="close" /></button>
      </header>
      <ChatThread :prefill="ui.chatPrefill" autofocus />
    </section>
  </div>
</template>
