import { defineStore } from 'pinia';
import { computed, ref, watch } from 'vue';
import { api, ApiError, ValidationError } from '@/api/client';
import { useAuthStore } from '@/stores/auth';

export const GUEST_CHAT_KEY = 'cv_chat';

export interface ProductCard {
  variant_id: number;
  product_slug: string;
  name: string;
  variant_label: string;
  price: number;
  available: boolean;
  image_url: string | null;
  reasons: string[];
}
export interface ChatMsg {
  id: string;
  role: 'user' | 'assistant';
  content: string;
  mode?: 'llm' | 'rules' | null;
  products: ProductCard[];
  knowledge?: { id: number; title: string }[];
  error?: boolean;
}
export interface SessionItem {
  id: number;
  title: string;
  messages_count: number;
  last_message_at: string | null;
}
interface ReplyBody {
  data: { session_id: number | null; reply: string; mode: 'llm' | 'rules'; intent: string; follow_up: string | null; products: ProductCard[]; knowledge: { id: number; title: string }[] };
}
interface SessionBody {
  data: { id: number; messages: { id: number; role: 'user' | 'assistant'; content: string; mode: 'llm' | 'rules' | null; products: ProductCard[] }[] };
}

let seq = 0;
const uid = () => `m${Date.now().toString(36)}${++seq}`;

function readGuest(): ChatMsg[] {
  try {
    const raw = JSON.parse(sessionStorage.getItem(GUEST_CHAT_KEY) ?? '[]');
    return Array.isArray(raw) ? raw : [];
  } catch {
    return [];
  }
}

/** Hội thoại với trợ lý chọn chè. Khách vãng lai: tin nhắn giữ trong sessionStorage; đã đăng nhập: lưu trên máy chủ. */
export const useAdvisorStore = defineStore('advisor', () => {
  const auth = useAuthStore();
  const loggedIn = computed(() => !!auth.user);
  const messages = ref<ChatMsg[]>(loggedIn.value ? [] : readGuest());
  const sessionId = ref<number | null>(null);
  const sessions = ref<SessionItem[]>([]);
  const sending = ref(false);

  watch(
    messages,
    (list) => {
      if (!loggedIn.value) sessionStorage.setItem(GUEST_CHAT_KEY, JSON.stringify(list.slice(-40)));
    },
    { deep: true },
  );
  watch(loggedIn, () => newSession());

  async function send(text: string) {
    const message = text.trim();
    if (!message || sending.value) return;
    messages.value.push({ id: uid(), role: 'user', content: message, products: [] });
    sending.value = true;
    try {
      const post = () => {
        const body: Record<string, unknown> = { message };
        if (sessionId.value) body.session_id = sessionId.value;
        return api.post<ReplyBody>('/advisor/messages', body);
      };
      let r: ReplyBody['data'];
      try {
        r = (await post()).data;
      } catch (e) {
        // Hội thoại đã bị xóa ở tab khác: bắt đầu hội thoại mới và gửi lại đúng một lần.
        if (!(e instanceof ApiError && e.status === 404 && sessionId.value)) throw e;
        sessionId.value = null;
        r = (await post()).data;
      }
      messages.value.push({ id: uid(), role: 'assistant', content: r.reply, mode: r.mode, products: r.products, knowledge: r.knowledge });
      if (r.session_id && r.session_id !== sessionId.value) {
        sessionId.value = r.session_id;
        loadSessions();
      }
    } catch (e) {
      const content =
        e instanceof ValidationError
          ? e.message
          : e instanceof ApiError && e.status === 429
            ? 'Bạn hỏi hơi nhanh, đợi một phút rồi hỏi tiếp nhé.'
            : 'Trợ lý đang bận, thử lại sau ít phút nhé.';
      messages.value.push({ id: uid(), role: 'assistant', content, products: [], error: true });
    } finally {
      sending.value = false;
    }
  }

  async function loadSessions() {
    if (!loggedIn.value) return;
    try {
      sessions.value = (await api.get<{ data: SessionItem[] }>('/advisor/sessions')).data;
    } catch {
      sessions.value = [];
    }
  }

  async function openSession(id: number) {
    const s = (await api.get<SessionBody>(`/advisor/sessions/${id}`)).data;
    sessionId.value = s.id;
    messages.value = s.messages.map((m) => ({ id: `s${m.id}`, role: m.role, content: m.content, mode: m.mode, products: m.products }));
  }

  function newSession() {
    sessionId.value = null;
    messages.value = [];
    sessionStorage.removeItem(GUEST_CHAT_KEY);
  }

  async function removeSession(id: number) {
    await api.delete(`/advisor/sessions/${id}`);
    sessions.value = sessions.value.filter((s) => s.id !== id);
    if (sessionId.value === id) newSession();
  }

  return { messages, sessionId, sessions, sending, loggedIn, send, loadSessions, openSession, newSession, removeSession };
});
