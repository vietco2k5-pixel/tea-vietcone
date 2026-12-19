import { ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, errorMessage } from '@/api/client';
import { useUiStore } from '@/stores/ui';

export interface PageMeta { current_page: number; last_page: number; total: number }

/**
 * Hàng đợi xử lý của quản trị (yêu cầu hủy, đối soát, hoàn tiền, trả hàng):
 * tải danh sách phân trang theo `?status=`, gửi một thao tác rồi thay dòng vừa đổi.
 */
export function useAdminQueue<T extends { id: number }>(url: string) {
  const route = useRoute();
  const router = useRouter();
  const ui = useUiStore();
  const rows = ref<T[]>([]) as { value: T[] };
  const meta = ref<PageMeta | null>(null);
  const loading = ref(false);
  const busy = ref(false);
  const error = ref('');
  const status = ref((route.query.status as string) ?? '');

  async function load() {
    loading.value = true;
    try {
      const r = await api.get<{ data: T[]; meta: PageMeta }>(url, { status: route.query.status as string, page: route.query.page as string });
      rows.value = r.data;
      meta.value = r.meta;
    } finally {
      loading.value = false;
    }
  }
  watch(() => route.query, load, { immediate: true });

  const filter = () => router.replace({ query: { status: status.value || undefined } });
  const go = (page: number) => router.replace({ query: { ...route.query, page } });

  /** Gửi thao tác; trả về true khi thành công. */
  async function act(id: number, action: string, body: Record<string, unknown>, done: string): Promise<boolean> {
    busy.value = true;
    error.value = '';
    try {
      const r = await api.post<{ data: T }>(`${url}/${id}/${action}`, body);
      rows.value = rows.value.map((x) => (x.id === id ? r.data : x));
      ui.toast(done);
      return true;
    } catch (e) {
      error.value = errorMessage(e);
      return false;
    } finally {
      busy.value = false;
    }
  }

  return { rows, meta, loading, busy, error, status, filter, go, act, load };
}
