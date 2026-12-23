import { defineStore } from 'pinia';
import { ref } from 'vue';

export interface Toast {
  id: number;
  text: string;
  tone: 'success' | 'error' | 'info';
}

export const useUiStore = defineStore('ui', () => {
  const chatOpen = ref(false);
  const chatPrefill = ref('');
  /** Trang đang có thanh mua cố định ở đáy: nút trợ lý nổi phải nhường chỗ. */
  const bottomBar = ref(false);
  const toasts = ref<Toast[]>([]);
  let seq = 0;

  function openChat(prefill = '') {
    chatPrefill.value = prefill;
    chatOpen.value = true;
  }
  function closeChat() {
    chatOpen.value = false;
  }
  function toast(text: string, tone: Toast['tone'] = 'success') {
    const id = ++seq;
    toasts.value.push({ id, text, tone });
    setTimeout(() => (toasts.value = toasts.value.filter((t) => t.id !== id)), 4000);
  }

  return { chatOpen, chatPrefill, bottomBar, toasts, openChat, closeChat, toast };
});
