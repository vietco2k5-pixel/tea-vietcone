import { expect, test, type Page } from '@playwright/test';

/**
 * FR-06/08/09/16/21: khách đặt COD và VietQR; quản trị viên xác nhận chuyển khoản rồi đưa đơn tới hoàn thành; khách tải phiếu PDF.
 * Cần tài khoản đã seed: E2E_CUSTOMER_EMAIL/PASSWORD (trùng SEED_E2E_CUSTOMER_*), E2E_ADMIN_EMAIL/PASSWORD,
 * và cửa hàng đã cấu hình SEPAY_* (nếu không, chuyển khoản QR bị ẩn ở trang đặt hàng).
 */
const customer = { email: process.env.E2E_CUSTOMER_EMAIL, password: process.env.E2E_CUSTOMER_PASSWORD };
const admin = { email: process.env.E2E_ADMIN_EMAIL, password: process.env.E2E_ADMIN_PASSWORD };

test.skip(!customer.email || !customer.password || !admin.email || !admin.password, 'Chưa đặt E2E_CUSTOMER_* / E2E_ADMIN_*');
test.skip(({ isMobile }) => isMobile, 'Luồng đặt hàng đầy đủ kiểm tra trên màn hình máy tính');

async function login(page: Page, who: { email?: string; password?: string }, redirect: string) {
  await page.goto(`/dang-nhap?redirect=${encodeURIComponent(redirect)}`);
  await page.locator('[data-test="field-email"]').fill(who.email!);
  await page.locator('[data-test="field-password"]').fill(who.password!);
  await page.locator('[data-test="login-submit"]').click();
  await page.waitForURL((u) => u.pathname === redirect.split('?')[0]);
}

async function addProduct(page: Page, index: number) {
  await page.goto('/san-pham?sort=price_asc');
  await page.locator('[data-test="product-card"]').nth(index).getByRole('link').first().click();
  await expect(page.locator('[data-test="product-name"]')).toBeVisible();
  await page.locator('[data-test="add-to-cart"]').click();
}

async function placeOrder(page: Page, method: 'cod' | 'vietqr') {
  await page.goto('/gio-hang');
  await page.getByRole('button', { name: 'Tiến hành đặt hàng' }).click();
  await expect(page.locator('[data-test="shipping-fee"]')).toBeVisible();
  await page.locator(`[data-test="method-${method}"]`).click();
  await page.locator('[data-test="place-order"]').click();
}

test('fr06 fr08 fr16 đặt COD và VietQR, xác nhận chuyển khoản, giao xong rồi tải phiếu PDF', async ({ page, browser }) => {
  await login(page, customer, '/san-pham');

  // Đơn COD với 2 sản phẩm
  await addProduct(page, 0);
  await addProduct(page, 1);
  await page.goto('/gio-hang');
  await expect(page.locator('[data-test="cart-line"]')).toHaveCount(2);
  await placeOrder(page, 'cod');
  await expect(page).toHaveURL(/\/tai-khoan\/don-hang\/[^/?]+\?moi=1/);
  await expect(page.locator('[data-test="status-badge"]')).toHaveText('Chờ xác nhận');

  // Đơn VietQR: thấy mã QR, chưa được coi là đã trả
  await addProduct(page, 2);
  await placeOrder(page, 'vietqr');
  await expect(page).toHaveURL(/\/thanh-toan\/[^/?]+$/);
  await expect(page.getByAltText('Mã QR chuyển khoản')).toBeVisible();
  const code = new URL(page.url()).pathname.split('/').pop()!;

  // Quản trị viên thấy tiền trong sao kê và xác nhận
  const adminCtx = await browser.newContext();
  const ap = await adminCtx.newPage();
  await login(ap, admin, `/quan-tri/don-hang/${code}`);
  await ap.locator('[data-test="action-confirm-transfer"]').click();
  await ap.locator('[data-test="transfer-ref"]').fill('FT' + Date.now().toString().slice(-10));
  await ap.locator('[data-test="transfer-note"]').fill('Sao kê có giao dịch đúng nội dung (kiểm thử tự động)');
  await ap.locator('[data-test="transfer-submit"]').click();
  // Nhận đủ tiền thì đơn tự xác nhận, không chờ quản trị duyệt
  await expect(ap.locator('[data-test="status-badge"]')).toHaveText('Đã xác nhận');

  await page.goto(`/tai-khoan/don-hang/${code}`);
  await expect(page.locator('[data-test="status-badge"]')).toHaveText('Đã xác nhận');
  await expect(page.locator('[data-test="invoice"]')).toHaveCount(0);

  // Chuẩn bị → bàn giao → giao thành công
  for (const action of ['process', 'ship', 'deliver']) {
    await ap.locator(`[data-test="action-${action}"]`).click();
    await expect(ap.locator(`[data-test="action-${action}"]`)).toHaveCount(0);
  }
  await expect(ap.locator('[data-test="status-badge"]')).toHaveText('Hoàn thành');
  await adminCtx.close();

  // Khách tải phiếu bán hàng
  await page.reload();
  await expect(page.locator('[data-test="status-badge"]')).toHaveText('Hoàn thành');
  const href = await page.locator('[data-test="invoice"]').getAttribute('href');
  // Bấm link trong trình duyệt gửi kèm Referer; Sanctum dựa vào đó để nhận phiên cookie.
  const pdf = await page.request.get(href!, { headers: { Referer: page.url() } });
  expect(pdf.status()).toBe(200);
  expect(pdf.headers()['content-type']).toContain('application/pdf');
  expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-');
});
