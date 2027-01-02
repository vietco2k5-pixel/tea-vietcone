/** Lớp gọi REST API /api/v1 dùng chung cho toàn SPA (cookie phiên Sanctum + CSRF). */
export class ApiError extends Error {
  constructor(public status: number, message: string, public code?: string, public body?: unknown) {
    super(message);
  }
}

export class ValidationError extends ApiError {
  constructor(message: string, public errors: Record<string, string[]>) {
    super(422, message, 'validation');
  }
}

/** Thông báo mặc định tiếng Anh của Laravel → câu tiếng Việt cho khách. Thông báo nghiệp vụ của cửa hàng giữ nguyên. */
function friendly(status: number, message?: string): string {
  if (status === 429 && (!message || message === 'Too Many Attempts.')) return 'Bạn thao tác hơi nhanh, đợi một phút rồi thử lại nhé.';
  if (message === 'Unauthenticated.') return 'Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.';
  if (message === 'CSRF token mismatch.') return 'Phiên làm việc đã hết hạn, hãy tải lại trang rồi thử lại.';
  if (status === 404 && (!message || /^(No query results|The route)/.test(message))) return 'Không tìm thấy dữ liệu này.';
  if (status >= 500 && (!message || message === 'Server Error' || message === 'Service Unavailable')) return 'Hệ thống đang bận, vui lòng thử lại sau ít phút.';
  return message || 'Đã có lỗi xảy ra, vui lòng thử lại.';
}
const offline = () => new ApiError(0, 'Không kết nối được máy chủ. Kiểm tra mạng rồi thử lại.', 'offline');

type Params = Record<string, string | number | boolean | null | undefined | (string | number)[]>;
type Handler = (e: ApiError) => void;

const BASE = '/api/v1';
let csrfReady: Promise<void> | null = null;
const handlers: Handler[] = [];
/** Lệnh đăng xuất đang chạy nền: các thao tác ghi khác phải chờ xong để không dùng nhầm phiên cũ. */
let closing: Promise<unknown> | null = null;

export function resetCsrf() {
  csrfReady = null;
}

/** Đăng ký xử lý lỗi chung (401 → xóa phiên, 403 email_unverified → chuyển trang). */
export function onApiError(h: Handler) {
  handlers.push(h);
}

function readCookie(name: string): string | null {
  const m = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
  return m ? decodeURIComponent(m[1]) : null;
}

/** Mọi phản hồi của máy chủ đều kèm cookie XSRF-TOKEN mới nhất, nên chỉ xin riêng khi chưa có hoặc khi máy chủ báo hết hạn (419). */
function ensureCsrf(refresh: boolean): Promise<void> {
  if (!refresh && readCookie('XSRF-TOKEN')) return Promise.resolve();
  csrfReady ??= fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' }).then(
    () => undefined,
    () => {
      csrfReady = null; // mất mạng: lần sau xin lại, không giữ kết quả hỏng
      throw offline();
    },
  );
  return csrfReady;
}

export function buildQuery(params?: Params): string {
  if (!params) return '';
  const qs = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) {
    if (v === undefined || v === null || v === '') continue;
    qs.append(k, Array.isArray(v) ? v.join(',') : String(v));
  }
  const s = qs.toString();
  return s ? `?${s}` : '';
}

async function request<T>(method: string, url: string, body?: unknown, params?: Params, retried = false, extra: Record<string, string> = {}, init: RequestInit = {}): Promise<T> {
  const write = method !== 'GET';
  if (write && closing && !init.keepalive) await closing;
  if (write) await ensureCsrf(retried);
  const headers: Record<string, string> = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...extra };
  const xsrf = readCookie('XSRF-TOKEN');
  if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;
  let payload: BodyInit | undefined;
  if (body instanceof FormData) payload = body;
  else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }

  const res = await fetch(BASE + url + buildQuery(params), { method, headers, body: payload, credentials: 'same-origin', ...init }).catch(() => {
    throw offline();
  });

  if (res.status === 419 && !retried) {
    resetCsrf();
    return request<T>(method, url, body, params, true, extra, init);
  }
  if (res.status === 204) return undefined as T;

  const data = await res.json().catch(() => ({}));
  if (res.ok) return data as T;

  const message = friendly(res.status, (data as { message?: string }).message);
  const err =
    res.status === 422
      ? new ValidationError(message, (data as { errors?: Record<string, string[]> }).errors ?? {})
      : new ApiError(res.status, message, (data as { code?: string }).code, data);
  handlers.forEach((h) => h(err));
  throw err;
}

/** Kết thúc phiên ở chế độ nền: `keepalive` giữ yêu cầu chạy tiếp kể cả khi khách đóng hoặc tải lại trang. */
export function closeSession(): Promise<void> {
  const p = request<void>('POST', '/auth/logout', {}, undefined, false, {}, { keepalive: true, priority: 'high' });
  const settled = p.catch(() => undefined).finally(() => {
    if (closing === settled) closing = null;
  });
  closing = settled;
  return p;
}

export const api = {
  get: <T>(url: string, params?: Params) => request<T>('GET', url, undefined, params),
  post: <T>(url: string, body?: unknown) => request<T>('POST', url, body ?? {}),
  postWithHeaders: <T>(url: string, body: unknown, headers: Record<string, string>) => request<T>('POST', url, body, undefined, false, headers),
  patch: <T>(url: string, body?: unknown) => request<T>('PATCH', url, body ?? {}),
  put: <T>(url: string, body?: unknown) => request<T>('PUT', url, body ?? {}),
  delete: <T>(url: string) => request<T>('DELETE', url),
};

export function firstError(e: unknown, field: string): string | undefined {
  return e instanceof ValidationError ? e.errors[field]?.[0] : undefined;
}

/** Thông báo lỗi đầu tiên để hiển thị (lỗi kiểm tra dữ liệu lấy trường đầu tiên). */
export function errorMessage(e: unknown): string {
  if (e instanceof ValidationError) return Object.values(e.errors)[0]?.[0] ?? e.message;
  return e instanceof Error ? e.message : 'Có lỗi xảy ra, thử lại sau.';
}
