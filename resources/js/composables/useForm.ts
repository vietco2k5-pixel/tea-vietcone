import { reactive, ref } from 'vue';
import { ApiError, ValidationError } from '@/api/client';

/** Trạng thái gửi form: lỗi theo trường (422) và lỗi chung, dùng chung cho các trang form. */
export function useForm<T extends Record<string, unknown>>(initial: T) {
  const data = reactive({ ...initial }) as T;
  const errors = ref<Record<string, string>>({});
  const message = ref('');
  const busy = ref(false);

  async function submit<R>(fn: (d: T) => Promise<R>): Promise<R | undefined> {
    busy.value = true;
    errors.value = {};
    message.value = '';
    try {
      return await fn(data);
    } catch (e) {
      if (e instanceof ValidationError) {
        errors.value = Object.fromEntries(Object.entries(e.errors).map(([k, v]) => [k, v[0]]));
        message.value = Object.keys(errors.value).length ? '' : e.message;
      } else if (e instanceof ApiError) {
        message.value = e.message;
      } else {
        message.value = 'Không kết nối được máy chủ. Kiểm tra mạng rồi thử lại.';
      }
      return undefined;
    } finally {
      busy.value = false;
    }
  }

  return { data, errors, message, busy, submit };
}
