import { beforeEach, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import { useAuthStore } from './auth';

const json = (status: number, body: unknown = {}) => new Response(status === 204 ? null : JSON.stringify(body), { status });
/** fetch giả: lệnh đăng xuất treo cho tới khi bài kiểm tra trả lời. */
function slowLogout() {
  const calls: string[] = [];
  let answer!: (r: Response | Error) => void;
  const pending = new Promise<Response>((ok, fail) => (answer = (r) => (r instanceof Error ? fail(r) : ok(r))));
  const spy = vi.spyOn(globalThis, 'fetch').mockImplementation((url) => {
    calls.push(String(url).replace('/api/v1', ''));
    return String(url).endsWith('/auth/logout') ? pending : Promise.resolve(json(200, { data: { id: 2, lines: [], subtotal: 0, warnings: [] } }));
  });
  return { calls, answer, spy };
}
const tick = () => new Promise((r) => setTimeout(r));

beforeEach(() => {
  setActivePinia(createPinia());
  vi.restoreAllMocks();
  document.cookie = 'XSRF-TOKEN=cu';
});

it('đăng xuất đổi giao diện ngay, không chờ máy chủ, và vẫn gửi khi đóng trang', async () => {
  const { answer, spy } = slowLogout();
  const auth = useAuthStore();
  auth.user = { id: 1 } as never;
  const done = auth.logout();
  expect(auth.user).toBeNull();
  await tick();
  expect(spy.mock.calls[0][1]).toMatchObject({ method: 'POST', keepalive: true });
  answer(json(204));
  await done;
  expect(auth.user).toBeNull();
});

it('đăng nhập lại khi lệnh đăng xuất chưa xong thì chờ, để phiên mới không bị hủy nhầm', async () => {
  const { calls, answer } = slowLogout();
  const auth = useAuthStore();
  auth.user = { id: 1 } as never;
  const out = auth.logout();
  const login = auth.login('a@b.vn', 'x');
  await tick();
  expect(calls).toEqual(['/auth/logout']);
  answer(json(204));
  await Promise.all([out, login]);
  expect(calls).toEqual(['/auth/logout', '/auth/login', '/cart']);
  expect(auth.user).toMatchObject({ id: 2 });
});

it.each([['mất mạng', new TypeError('Failed to fetch')], ['máy chủ lỗi', json(500)]])('%s: báo lỗi và giữ trạng thái đăng nhập', async (_, r) => {
  const { answer } = slowLogout();
  const auth = useAuthStore();
  auth.user = { id: 1 } as never;
  const done = auth.logout();
  answer(r);
  await expect(done).rejects.toThrow();
  expect(auth.user).toMatchObject({ id: 1 });
});

it('phiên đã hết hạn (401) coi như đã đăng xuất', async () => {
  const { answer } = slowLogout();
  const auth = useAuthStore();
  auth.user = { id: 1 } as never;
  const done = auth.logout();
  answer(json(401));
  await done;
  expect(auth.user).toBeNull();
});
