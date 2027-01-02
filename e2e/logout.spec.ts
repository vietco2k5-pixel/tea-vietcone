import { expect, test, type Page } from '@playwright/test';

/** Đăng xuất phải phản hồi ngay cả khi máy chủ hoặc đường truyền chậm. Cần E2E_CUSTOMER_*. */
const customer = { email: process.env.E2E_CUSTOMER_EMAIL, password: process.env.E2E_CUSTOMER_PASSWORD };
test.skip(!customer.email || !customer.password, 'Chưa đặt E2E_CUSTOMER_*');

const LOGOUT = '**/api/v1/auth/logout';
async function login(page: Page) {
  await page.locator('[data-test="field-email"]').fill(customer.email!);
  await page.locator('[data-test="field-password"]').fill(customer.password!);
  await page.locator('[data-test="login-submit"]').click();
  await page.waitForURL((u) => !u.pathname.startsWith('/dang-nhap'));
}
const loggedIn = (page: Page) => page.evaluate(async () => (await fetch('/api/v1/auth/me', { headers: { Accept: 'application/json' } })).status === 200);

test('đăng xuất ở trang tài khoản: về trang chủ ngay dù máy chủ trả lời chậm, rồi đăng nhập lại được', async ({ page }) => {
  await page.goto('/dang-nhap');
  await login(page);
  await page.goto('/tai-khoan/ho-so');
  await page.route(LOGOUT, async (r) => {
    await new Promise((ok) => setTimeout(ok, 3000));
    await r.continue();
  });
  await page.locator('main').getByRole('button', { name: 'Đăng xuất' }).click();
  await expect(page.getByRole('link', { name: 'Đăng nhập' }).first()).toBeVisible({ timeout: 1000 });
  await expect(page).toHaveURL('/', { timeout: 1000 });

  // Đăng nhập lại khi lệnh cũ chưa xong: phiên mới không được bị hủy theo.
  await page.getByRole('link', { name: 'Đăng nhập' }).first().click();
  await login(page);
  expect(await loggedIn(page)).toBe(true);
});

test('đăng xuất lỗi mạng: báo lỗi và vẫn đang đăng nhập', async ({ page }) => {
  await page.goto('/dang-nhap');
  await login(page);
  await page.goto('/tai-khoan/ho-so');
  await page.route(LOGOUT, (r) => r.abort());
  await page.locator('main').getByRole('button', { name: 'Đăng xuất' }).click();
  await expect(page.getByText('Chưa đăng xuất được')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Tài khoản của tôi' })).toBeVisible();
  await page.unroute(LOGOUT);
});

test('phiên hết hạn giữa chừng: mời đăng nhập lại rồi quay về đúng trang', async ({ page, context }) => {
  await page.goto('/dang-nhap');
  await login(page);
  await page.goto('/tai-khoan/ho-so');
  await page.waitForLoadState('networkidle'); // phản hồi đến muộn sẽ đặt lại cookie
  await context.clearCookies();
  await page.locator('main').getByRole('link', { name: 'Đơn hàng' }).click();
  await expect(page).toHaveURL(/\/dang-nhap\?redirect=\/tai-khoan\/don-hang/);
  await login(page);
  await expect(page).toHaveURL(/\/tai-khoan\/don-hang$/);
});
