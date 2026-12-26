import { beforeEach, describe, expect, it } from 'vitest';
import { rememberAfterLogin, safePath, takeAfterLogin } from './afterLogin';

describe('Quay lại trang đang mua sau khi đăng nhập Google', () => {
  beforeEach(() => sessionStorage.clear());

  it('nhớ đường dẫn một lần rồi quên', () => {
    rememberAfterLogin('/thanh-toan?mua=3&sl=2');
    expect(takeAfterLogin()).toBe('/thanh-toan?mua=3&sl=2');
    expect(takeAfterLogin()).toBeNull();
  });

  it('không nhận địa chỉ ngoài site', () => {
    for (const bad of ['https://xau.vn', '//xau.vn', '/\\xau.vn', 'javascript:alert(1)', undefined, ['/a']]) expect(safePath(bad)).toBeNull();
  });
});
