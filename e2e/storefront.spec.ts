import { expect, test } from '@playwright/test';

/** Luồng khách hàng đợt 1: FR-01 (đăng ký), FR-02/03 (tìm, lọc), FR-04 (chi tiết, biến thể). */

test('fr02 trang chủ có header 7 mục và nút chat nổi', async ({ page, isMobile }) => {
  await page.goto('/');
  await expect(page.getByRole('heading', { level: 1 })).toContainText(/Chè búp Thái\sNguyên/);
  if (!isMobile) {
    await expect(page.locator('[data-test="main-nav"] > li')).toHaveCount(7);
  }
  await expect(page.getByRole('button', { name: /Hỏi trợ lý chè/ })).toBeVisible();
  await expect(page.locator('[data-test="product-card"]').first()).toBeVisible();
});

test('fr02 tìm "moc cau" không dấu ra chè móc câu', async ({ page }) => {
  await page.goto('/san-pham?q=moc+cau');
  await expect(page.locator('[data-test="product-card"]').first()).toBeVisible();
  const names = await page.locator('[data-test="product-card"] h3').allInnerTexts();
  expect(names.length).toBeGreaterThan(0);
  for (const n of names) expect(n.toLowerCase()).toContain('móc câu');
});

test('fr03 bộ lọc giữ nguyên sau khi tải lại trang', async ({ page }) => {
  await page.goto('/san-pham?tea_type=non_tom&sort=price_asc');
  await expect(page.locator('[data-test="product-card"]').first()).toBeVisible();
  await page.reload();
  await expect(page.locator('[data-test="filter-tea_type"]')).toHaveValue('non_tom');
  await expect(page.locator('[data-test="filter-sort"]')).toHaveValue('price_asc');
});

test('fr04 đổi biến thể thì giá đổi, F5 tại trang chi tiết vẫn hiển thị', async ({ page }) => {
  await page.goto('/san-pham/che-moc-cau-dac-biet');
  await expect(page.locator('[data-test="product-name"]')).toHaveText('Chè móc câu đặc biệt');
  const price = page.locator('[data-test="price"]');
  const before = await price.innerText();
  await page.locator('[data-test="weight-200"]').click();
  await expect(price).not.toHaveText(before);
  await page.reload();
  await expect(page.locator('[data-test="product-name"]')).toHaveText('Chè móc câu đặc biệt');
});

test('fr01 đăng ký tài khoản mới thấy nhắc kích hoạt qua email rồi sang đăng nhập', async ({ page }) => {
  const email = `e2e.${Date.now()}.${Math.floor(Math.random() * 1e6)}@example.com`;
  await page.goto('/dang-ky');
  await page.locator('[data-test="field-name"]').fill('Khách Kiểm Thử');
  await page.locator('[data-test="field-email"]').fill(email);
  await page.locator('[data-test="field-phone"]').fill('0912345678');
  await page.locator('[data-test="field-password"]').fill('matkhau123');
  await page.locator('[data-test="field-password_confirmation"]').fill('matkhau123');
  await page.locator('[data-test="register-submit"]').click();
  await expect(page.getByRole('heading', { name: 'Kiểm tra email của bạn' })).toBeVisible();
  await expect(page.getByText(email)).toBeVisible();
  await page.locator('[data-test="go-login"]').click();
  await expect(page).toHaveURL(/\/dang-nhap\?dang-ky=1/);
  await expect(page.locator('[data-test="registered-notice"]')).toBeVisible();
  await expect(page.locator('[data-test="field-email"]')).toHaveValue(email);
  // Chưa bấm liên kết kích hoạt thì chưa đăng nhập được, có nút gửi lại email kích hoạt.
  await page.locator('[data-test="field-password"]').fill('matkhau123');
  await page.locator('[data-test="login-submit"]').click();
  await expect(page.locator('[data-test="unverified-notice"]')).toBeVisible();
  await expect(page).toHaveURL(/\/dang-nhap/);
});

test('ô mật khẩu có nút con mắt để ẩn/hiện', async ({ page }) => {
  await page.goto('/dang-nhap');
  const pw = page.locator('[data-test="field-password"]');
  await expect(pw).toHaveAttribute('type', 'password');
  await page.locator('[data-test="toggle-password"]').click();
  await expect(pw).toHaveAttribute('type', 'text');
});

test('trang không tồn tại hiển thị thông báo, không trắng trang', async ({ page }) => {
  await page.goto('/khong-co-trang-nay');
  await expect(page.locator('[data-test="not-found"]')).toBeVisible();
});
