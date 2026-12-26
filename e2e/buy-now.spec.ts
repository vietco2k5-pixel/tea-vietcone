import { expect, test } from '@playwright/test';

/** Mua ngay: chọn số lượng trong hộp thoại, đăng nhập giữa chừng, đặt hàng mà giỏ không đổi. Cần E2E_CUSTOMER_*. */
const customer = { email: process.env.E2E_CUSTOMER_EMAIL, password: process.env.E2E_CUSTOMER_PASSWORD };
test.skip(!customer.email || !customer.password, 'Chưa đặt E2E_CUSTOMER_*');

test('fr06 mua ngay từ thẻ sản phẩm, đăng nhập rồi đặt COD', async ({ page }) => {
  await page.goto('/san-pham?sort=price_asc');
  await page.locator('[data-test="card-buy"]').first().click();
  const dialog = page.locator('[data-test="buy-dialog"]');
  await expect(dialog.locator('[data-test="buy-stock"]')).toContainText('Còn');

  // Vượt tồn: báo ngay, không cho thanh toán
  await dialog.locator('[data-test="q-input"]').fill('9999');
  await expect(dialog.locator('[data-test="buy-problem"]')).toContainText('Chỉ còn');
  await expect(dialog.locator('[data-test="buy-pay"]')).toBeDisabled();
  await dialog.locator('[data-test="q-input"]').fill('2');
  await dialog.locator('[data-test="buy-pay"]').click();

  await page.waitForURL(/\/dang-nhap\?redirect=/);
  await page.locator('[data-test="field-email"]').fill(customer.email!);
  await page.locator('[data-test="field-password"]').fill(customer.password!);
  await page.locator('[data-test="login-submit"]').click();
  await page.waitForURL(/\/thanh-toan\?mua=\d+&sl=2/);
  await expect(page.locator('[data-test="shipping-fee"]')).not.toHaveText('Chọn địa chỉ');

  // Sửa số lượng trên địa chỉ trang: máy chủ vẫn chặn
  const url = page.url();
  await page.goto(url.replace('sl=2', 'sl=9999'));
  await expect(page.locator('[data-test="buy-error"]')).toBeVisible();
  await expect(page.locator('[data-test="place-order"]')).toBeDisabled();

  const cart = () => page.evaluate(async () => JSON.stringify((await (await fetch('/api/v1/cart')).json()).data.lines.map((l: { variant_id: number; quantity: number }) => [l.variant_id, l.quantity])));
  await page.goto(url);
  const before = await cart();
  await page.locator('[data-test="method-cod"]').click();
  await page.locator('[data-test="place-order"]').click();
  await expect(page).toHaveURL(/\/tai-khoan\/don-hang\/[^/?]+\?moi=1/);
  expect(await cart()).toBe(before);
});
