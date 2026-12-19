<script setup lang="ts">
import { nextTick, ref, watch } from 'vue';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/**
 * Nút trợ lý nổi trên mọi trang khách hàng. Đợt 1: khung hội thoại và câu hỏi gợi ý;
 * đợt 3 nối với API tư vấn (Gemini + luật dự phòng).
 */
const ui = useUiStore();
const input = ref('');
const textarea = ref<HTMLTextAreaElement | null>(null);
const messages = ref<{ from: 'bot' | 'me'; text: string }[]>([
  { from: 'bot', text: 'Xin chào! Mình là trợ lý chè của Chè Việt. Bạn cho mình biết mua chè để làm gì, ngân sách khoảng bao nhiêu và thích vị đậm hay dịu nhé.' },
]);
const suggestions = ['Chè biếu bố mẹ khoảng 500 nghìn', 'Chè uống hằng ngày, vị đậm, dưới 100 nghìn', 'Pha chè móc câu thế nào cho ngon?', 'Nên bảo quản chè ra sao?'];

watch(
  () => ui.chatOpen,
  async (open) => {
    if (open) {
      if (ui.chatPrefill) input.value = ui.chatPrefill;
      await nextTick();
      textarea.value?.focus();
    }
  },
);

function send(text = input.value) {
  const t = text.trim();
  if (!t) return;
  messages.value.push({ from: 'me', text: t });
  messages.value.push({ from: 'bot', text: 'Tính năng tư vấn đang được hoàn thiện. Trong lúc chờ, bạn có thể xem danh sách sản phẩm và lọc theo ngân sách.' });
  input.value = '';
}
</script>

<template>
  <div>
    <button
      v-show="!ui.chatOpen"
      class="fixed right-5 bottom-5 z-40 flex items-center gap-2 rounded-full bg-tea-900 py-3 pr-5 pl-4 text-paper shadow-[0_10px_30px_-8px_rgba(31,61,43,.6)] transition hover:bg-tea-700 sm:right-8 sm:bottom-8"
      aria-label="Hỏi trợ lý chè"
      @click="ui.openChat()"
    >
      <Icon name="leaf" :size="22" />
      <span class="hidden text-sm font-semibold sm:inline">Hỏi trợ lý chè</span>
    </button>

    <section
      v-if="ui.chatOpen"
      data-test="chat-panel"
      class="fixed inset-0 z-50 flex flex-col bg-paper shadow-2xl sm:inset-auto sm:right-8 sm:bottom-8 sm:h-[600px] sm:max-h-[calc(100vh-4rem)] sm:w-[400px] sm:rounded-3xl sm:border sm:border-paper-200"
      role="dialog"
      aria-label="Trợ lý chè"
      @keydown.esc="ui.closeChat()"
    >
      <header class="flex items-center gap-3 rounded-t-3xl bg-tea-900 px-5 py-4 text-paper">
        <span class="grid h-9 w-9 place-items-center rounded-full bg-tea-700"><Icon name="leaf" /></span>
        <div class="flex-1">
          <h2 class="font-display text-lg text-paper">Trợ lý chè</h2>
          <p class="text-xs text-paper/70">Gợi ý theo nhu cầu, ngân sách và hàng còn trong kho</p>
        </div>
        <RouterLink to="/tu-van" class="text-xs underline underline-offset-2" @click="ui.closeChat()">Mở toàn trang</RouterLink>
        <button class="rounded-full p-1.5 hover:bg-tea-700" aria-label="Đóng trợ lý" @click="ui.closeChat()"><Icon name="close" /></button>
      </header>

      <ol class="flex-1 space-y-3 overflow-y-auto px-4 py-4" aria-live="polite">
        <li v-for="(m, i) in messages" :key="i" :class="m.from === 'me' ? 'flex justify-end' : 'flex'">
          <p
            class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed"
            :class="m.from === 'me' ? 'rounded-br-md bg-tea-700 text-paper' : 'rounded-bl-md bg-white text-ink'"
          >{{ m.text }}</p>
        </li>
      </ol>

      <div v-if="messages.length < 3" class="flex flex-wrap gap-2 px-4 pb-3">
        <button v-for="s in suggestions" :key="s" class="rounded-full border border-tea-300 bg-white px-3 py-1.5 text-xs text-tea-900 hover:bg-leaf-100" @click="send(s)">{{ s }}</button>
      </div>

      <form class="flex items-end gap-2 border-t border-paper-200 p-3" @submit.prevent="send()">
        <label for="chat-input" class="sr-only">Câu hỏi của bạn</label>
        <textarea
          id="chat-input"
          ref="textarea"
          v-model="input"
          data-test="chat-input"
          rows="1"
          class="field max-h-32 resize-none rounded-2xl"
          placeholder="Bạn cần tìm chè như thế nào?"
          @keydown.enter.exact.prevent="send()"
        />
        <button type="submit" class="rounded-full bg-tea-900 p-3 text-paper hover:bg-tea-700 disabled:opacity-40" :disabled="!input.trim()" aria-label="Gửi">
          <Icon name="send" />
        </button>
      </form>
    </section>
  </div>
</template>
