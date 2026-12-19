<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { useAdvisorStore, type SessionItem } from '@/stores/advisor';
import { useUiStore } from '@/stores/ui';
import { dateTime } from '@/format';
import ChatThread from '@/components/chat/ChatThread.vue';
import ConfirmDialog from '@/components/admin/ConfirmDialog.vue';
import Icon from '@/components/ui/Icon.vue';

/** Tư vấn toàn trang (UC-13, UC-36). Khách đăng nhập có cột lịch sử để mở lại, tiếp tục hoặc xóa hội thoại. */
const advisor = useAdvisorStore();
const ui = useUiStore();
const toDelete = ref<SessionItem | null>(null);
const deleting = ref(false);
const prefill = ref(ui.chatPrefill);

onMounted(() => {
  ui.closeChat();
  advisor.loadSessions();
});
watch(() => advisor.loggedIn, () => advisor.loadSessions());

async function open(id: number) {
  try {
    await advisor.openSession(id);
  } catch {
    ui.toast('Không mở được cuộc trò chuyện này.', 'error');
  }
}
async function confirmDelete() {
  if (!toDelete.value) return;
  deleting.value = true;
  try {
    await advisor.removeSession(toDelete.value.id);
    ui.toast('Đã xóa cuộc trò chuyện.');
    toDelete.value = null;
  } catch {
    ui.toast('Không xóa được cuộc trò chuyện.', 'error');
  } finally {
    deleting.value = false;
  }
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-4xl">Tư vấn chọn chè</h1>
    <p class="mt-2 max-w-2xl text-ink-muted">Kể cho trợ lý nghe bạn mua chè để làm gì, ngân sách bao nhiêu, thích vị thế nào. Gợi ý chỉ lấy từ hàng còn trong kho, giá đúng như trên cửa hàng.</p>

    <div class="mt-8 grid gap-6 lg:grid-cols-[280px_1fr]">
      <aside class="order-2 lg:order-1" aria-label="Lịch sử trò chuyện">
        <template v-if="advisor.loggedIn">
          <button type="button" class="btn-primary w-full justify-center" data-test="chat-new" @click="advisor.newSession()"><Icon name="plus" :size="18" />Cuộc trò chuyện mới</button>
          <h2 class="mt-6 text-sm font-semibold text-ink-muted">Đã trò chuyện</h2>
          <p v-if="advisor.sessions.length === 0" class="mt-2 text-sm text-ink-muted">Chưa có cuộc trò chuyện nào. Câu hỏi đầu tiên của bạn sẽ được lưu ở đây.</p>
          <ul class="mt-2 space-y-1" data-test="chat-sessions">
            <li v-for="s in advisor.sessions" :key="s.id" class="group flex items-center gap-1 rounded-xl" :class="s.id === advisor.sessionId ? 'bg-leaf-100' : 'hover:bg-white'">
              <button type="button" class="min-w-0 flex-1 px-3 py-2 text-left" @click="open(s.id)">
                <span class="block truncate text-sm text-ink">{{ s.title }}</span>
                <span class="block text-xs text-ink-muted">{{ dateTime(s.last_message_at) }}</span>
              </button>
              <button type="button" class="rounded-full p-2 text-ink-muted hover:text-danger" :aria-label="`Xóa cuộc trò chuyện ${s.title}`" @click="toDelete = s"><Icon name="trash" :size="16" /></button>
            </li>
          </ul>
        </template>
        <div v-else class="rounded-2xl bg-white p-5 text-sm ring-1 ring-paper-200">
          <p class="text-ink">Đăng nhập để lưu cuộc trò chuyện và xem lại gợi ý sau.</p>
          <RouterLink to="/dang-nhap?redirect=/tu-van" class="btn-primary mt-4 w-full justify-center">Đăng nhập</RouterLink>
        </div>
      </aside>

      <div class="order-1 flex h-[70vh] min-h-[480px] flex-col overflow-hidden rounded-3xl bg-paper ring-1 ring-paper-200 lg:order-2">
        <ChatThread :prefill="prefill" autofocus />
      </div>
    </div>

    <ConfirmDialog
      :open="!!toDelete"
      title="Xóa cuộc trò chuyện?"
      :message="toDelete ? `Cuộc trò chuyện “${toDelete.title}” sẽ bị xóa và không khôi phục được.` : ''"
      confirm-label="Xóa cuộc trò chuyện"
      danger
      :busy="deleting"
      @confirm="confirmDelete"
      @cancel="toDelete = null"
    />
  </section>
</template>
