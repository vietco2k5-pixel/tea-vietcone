<script setup lang="ts">
import { onBeforeUnmount, ref } from 'vue';
import Icon from '@/components/ui/Icon.vue';

/** Nhập câu hỏi bằng giọng nói (Web Speech API, tiếng Việt). Trình duyệt không hỗ trợ thì ẩn nút. */
interface Recognition {
  lang: string;
  interimResults: boolean;
  onresult: ((e: { results: ArrayLike<ArrayLike<{ transcript: string }>> }) => void) | null;
  onend: (() => void) | null;
  onerror: (() => void) | null;
  start(): void;
  stop(): void;
}
type Ctor = new () => Recognition;

const emit = defineEmits<{ result: [text: string] }>();
const w = window as unknown as { SpeechRecognition?: Ctor; webkitSpeechRecognition?: Ctor };
const Rec = w.SpeechRecognition ?? w.webkitSpeechRecognition;
const listening = ref(false);
let rec: Recognition | null = null;

function toggle() {
  if (!Rec) return;
  if (listening.value) {
    rec?.stop();
    return;
  }
  rec = new Rec();
  rec.lang = 'vi-VN';
  rec.interimResults = false;
  rec.onresult = (e) => {
    const text = Array.from(e.results).map((r) => r[0]?.transcript ?? '').join(' ').trim();
    if (text) emit('result', text);
  };
  rec.onend = () => (listening.value = false);
  rec.onerror = () => (listening.value = false);
  listening.value = true;
  rec.start();
}
onBeforeUnmount(() => rec?.stop());
</script>

<template>
  <button
    v-if="Rec"
    type="button"
    class="rounded-full p-3 transition"
    :class="listening ? 'animate-pulse bg-bronze-500 text-white' : 'bg-white text-tea-900 ring-1 ring-tea-300 hover:bg-leaf-100'"
    :aria-label="listening ? 'Dừng nghe' : 'Nói câu hỏi'"
    :aria-pressed="listening"
    data-test="voice-button"
    @click="toggle"
  >
    <Icon name="mic" :size="20" />
  </button>
</template>
