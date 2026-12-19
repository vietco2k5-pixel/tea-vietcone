<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue';
import { useAdvisorStore } from '@/stores/advisor';
import Icon from '@/components/ui/Icon.vue';
import ProductSuggestion from './ProductSuggestion.vue';
import VoiceButton from './VoiceButton.vue';

/** Luồng hội thoại dùng chung cho khung nổi và trang /tu-van. */
const props = defineProps<{ prefill?: string; autofocus?: boolean }>();
const advisor = useAdvisorStore();
const input = ref('');
const textarea = ref<HTMLTextAreaElement | null>(null);
const list = ref<HTMLElement | null>(null);
const suggestions = ['Chè biếu bố mẹ khoảng 500 nghìn', 'Chè uống hằng ngày, vị đậm, dưới 100 nghìn', 'Pha chè móc câu thế nào cho ngon?', 'So sánh móc câu và nõn tôm'];

watch(
  () => props.prefill,
  (p) => {
    if (p) input.value = p;
  },
  { immediate: true },
);
watch(
  () => [advisor.messages.length, advisor.sending],
  async () => {
    await nextTick();
    if (list.value) list.value.scrollTop = list.value.scrollHeight;
  },
);
onMounted(() => {
  if (props.autofocus) textarea.value?.focus({ preventScroll: true });
  if (list.value) list.value.scrollTop = list.value.scrollHeight;
});

async function send(text = input.value) {
  const t = text.trim();
  if (!t || advisor.sending) return;
  input.value = '';
  await advisor.send(t);
}
function fromVoice(text: string) {
  send(text);
}
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col">
    <ol ref="list" class="flex-1 space-y-4 overflow-y-auto scroll-smooth px-4 py-4" aria-live="polite" data-test="chat-messages">
      <li class="flex">
        <p class="max-w-[85%] rounded-2xl rounded-bl-md bg-white px-4 py-2.5 text-sm leading-relaxed text-ink">
          Xin chào! Mình là trợ lý chè của Chè Việt. Bạn cho mình biết mua chè để làm gì, ngân sách khoảng bao nhiêu và thích vị đậm hay dịu nhé.
        </p>
      </li>
      <li v-for="m in advisor.messages" :key="m.id" :class="m.role === 'user' ? 'flex justify-end' : 'flex flex-col items-start gap-2'">
        <p
          class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed whitespace-pre-line"
          :class="m.role === 'user' ? 'rounded-br-md bg-tea-700 text-paper' : m.error ? 'rounded-bl-md bg-white text-danger ring-1 ring-danger/30' : 'rounded-bl-md bg-white text-ink'"
          :data-test="m.role === 'assistant' ? 'chat-reply' : undefined"
        >{{ m.content }}</p>
        <div v-if="m.products.length" class="grid w-full max-w-[92%] gap-2">
          <ProductSuggestion v-for="p in m.products" :key="p.variant_id" :card="p" />
        </div>
        <p v-if="m.knowledge?.length" class="text-xs text-ink-muted">
          Nguồn: <RouterLink to="/cach-pha-che" class="underline underline-offset-2">{{ m.knowledge.map((k) => k.title).join(', ') }}</RouterLink>
        </p>
        <p v-if="m.role === 'assistant' && m.mode" class="flex items-center gap-1 text-[11px] text-ink-muted" data-test="chat-mode">
          <Icon :name="m.mode === 'llm' ? 'chat' : 'shield'" :size="12" />{{ m.mode === 'llm' ? 'Có hỗ trợ AI' : 'Trả lời theo dữ liệu cửa hàng' }}
        </p>
      </li>
      <li v-if="advisor.sending" class="flex" aria-label="Trợ lý đang trả lời">
        <span class="flex gap-1 rounded-2xl rounded-bl-md bg-white px-4 py-3">
          <span v-for="i in 3" :key="i" class="size-1.5 animate-bounce rounded-full bg-tea-700" :style="{ animationDelay: `${i * 120}ms` }" />
        </span>
      </li>
    </ol>

    <div v-if="advisor.messages.length === 0" class="flex flex-wrap gap-2 px-4 pb-3">
      <button v-for="s in suggestions" :key="s" type="button" class="rounded-full border border-tea-300 bg-white px-3 py-1.5 text-xs text-tea-900 hover:bg-leaf-100" @click="send(s)">{{ s }}</button>
    </div>

    <form class="flex items-end gap-2 border-t border-paper-200 p-3" @submit.prevent="send()">
      <label for="chat-input" class="sr-only">Câu hỏi của bạn</label>
      <textarea
        id="chat-input"
        ref="textarea"
        v-model="input"
        data-test="chat-input"
        rows="1"
        maxlength="500"
        class="field max-h-32 resize-none rounded-2xl"
        placeholder="Bạn cần tìm chè như thế nào?"
        @keydown.enter.exact.prevent="send()"
      />
      <VoiceButton @result="fromVoice" />
      <button type="submit" class="rounded-full bg-tea-900 p-3 text-paper hover:bg-tea-700 disabled:opacity-40" :disabled="!input.trim() || advisor.sending" aria-label="Gửi" data-test="chat-send">
        <Icon name="send" />
      </button>
    </form>
  </div>
</template>
