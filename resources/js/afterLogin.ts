/** Nhớ trang cần quay lại khi khách rời site sang Google để đăng nhập (máy chủ luôn trả về trang chủ). */
const KEY = 'cv_after_login';

/** Chỉ nhận đường dẫn trong site, tránh bị dẫn sang trang khác. */
export function safePath(r: unknown): string | null {
  return typeof r === 'string' && /^\/(?![/\\])/.test(r) ? r : null;
}

export function rememberAfterLogin(redirect: unknown) {
  const path = safePath(redirect);
  if (path) sessionStorage.setItem(KEY, path);
  else sessionStorage.removeItem(KEY);
}

export function takeAfterLogin(): string | null {
  const path = safePath(sessionStorage.getItem(KEY));
  sessionStorage.removeItem(KEY);
  return path;
}
