<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, errorMessage } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

/** Kết nối Viettel Post: đang dùng thật hay mô phỏng, môi trường nào, URL webhook cần khai báo, nút kiểm tra đăng nhập. */
interface Carrier {
  configured: boolean;
  auth: 'token' | 'password' | null;
  sandbox: boolean;
  base_url: string;
  service: string;
  webhook_url: string;
  webhook_secret_set: boolean;
}
const ui = useUiStore();
const info = ref<Carrier | null>(null);
const result = ref<{ ok: boolean; message: string } | null>(null);
const busy = ref(false);

onMounted(async () => (info.value = (await api.get<{ data: Carrier }>('/admin/carrier')).data));

async function check() {
  busy.value = true;
  try {
    result.value = (await api.post<{ data: { ok: boolean; message: string } }>('/admin/carrier/check')).data;
  } catch (e) {
    result.value = { ok: false, message: errorMessage(e) };
  } finally {
    busy.value = false;
  }
}
async function copy(text: string) {
  await navigator.clipboard?.writeText(text);
  ui.toast('Đã sao chép.');
}
</script>

<template>
  <section v-if="info" class="card mt-6 p-5 ring-1 ring-paper-200 sm:p-6" data-test="carrier-panel">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-center gap-3">
        <span class="flex size-10 items-center justify-center rounded-full bg-leaf-100 text-tea-900"><Icon name="truck" :size="20" /></span>
        <div>
          <h2 class="font-display text-xl">Viettel Post</h2>
          <p class="text-sm text-ink-muted">
            <template v-if="info.configured">Đã kết nối bằng {{ info.auth === 'token' ? 'token dài hạn (VTP_TOKEN)' : 'tài khoản (VTP_USERNAME/VTP_PASSWORD)' }} · dịch vụ {{ info.service }}</template>
            <template v-else>Chưa cấu hình: bàn giao sẽ tạo vận đơn mô phỏng (mã MP + mã đơn).</template>
          </p>
        </div>
      </div>
      <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="info.sandbox ? 'bg-bronze-200 text-ink' : 'bg-tea-700 text-white'">
        {{ info.sandbox ? 'Môi trường thử nghiệm' : 'Môi trường thật' }}
      </span>
    </div>

    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
      <div><dt class="text-ink-muted">Địa chỉ API</dt><dd class="font-mono text-xs break-all">{{ info.base_url }}</dd></div>
      <div>
        <dt class="text-ink-muted">URL nhận hành trình (khai báo trên trang đối tác Viettel Post)</dt>
        <dd class="flex items-center gap-2"><span class="font-mono text-xs break-all">{{ info.webhook_url }}</span>
          <button type="button" class="text-xs font-semibold text-tea-700 underline" @click="copy(info.webhook_url)">Sao chép</button></dd>
        <dd v-if="!info.webhook_secret_set" class="mt-1 text-xs text-danger">Chưa đặt VTP_WEBHOOK_SECRET nên hệ thống từ chối mọi webhook.</dd>
      </div>
    </dl>
    <p v-if="info.sandbox" class="mt-3 rounded-lg bg-leaf-50 p-3 text-sm">
      Môi trường thử nghiệm không có bưu tá thật nên vận đơn không tự đổi trạng thái. Ở trang chi tiết đơn đang giao, dùng khung "Mô phỏng hành trình" để đi từng bước bằng mã trạng thái của Viettel Post.
    </p>

    <div class="mt-4 flex flex-wrap items-center gap-3">
      <button type="button" class="btn-secondary" :disabled="busy || !info.configured" data-test="carrier-check" @click="check">Kiểm tra kết nối</button>
      <p v-if="result" class="text-sm" :class="result.ok ? 'text-tea-700' : 'text-danger'" role="status">{{ result.message }}</p>
    </div>
  </section>
</template>
