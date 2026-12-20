import { expect, test, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';

/**
 * Chụp màn hình cho báo cáo (chỉ chạy khi SCREENSHOTS=1). Ảnh lưu ở bao-cao/hinh/man-hinh/NN-ten-{desktop|mobile}.png.
 * Cần dữ liệu đã seed và E2E_CUSTOMER_*, E2E_ADMIN_* như các spec khác.
 */
test.skip(!process.env.SCREENSHOTS, 'Đặt SCREENSHOTS=1 để chụp màn hình');
test.use({ reducedMotion: 'reduce' });
test.setTimeout(240_000);
test.use({ actionTimeout: 15_000 });

const OUT = 'bao-cao/hinh/man-hinh';
const customer = { email: process.env.E2E_CUSTOMER_EMAIL!, password: process.env.E2E_CUSTOMER_PASSWORD! };
const admin = { email: process.env.E2E_ADMIN_EMAIL!, password: process.env.E2E_ADMIN_PASSWORD! };

async function settle(page: Page) {
  await page.waitForLoadState('networkidle');
  await expect(page.locator('main').first()).toBeVisible();
  await page.addStyleTag({ content: '*{caret-color:transparent!important}' });
  await page.waitForTimeout(300);
}

async function shot(page: Page, name: string, device: string, fullPage = true) {
  await settle(page);
  if (fullPage) await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({ path: `${OUT}/${name}-${device}.png`, fullPage });
}

async function login(page: Page, who: { email: string; password: string }, redirect: string) {
  await page.goto(`/dang-nhap?redirect=${encodeURIComponent(redirect)}`);
  await page.locator('[data-test="field-email"]').fill(who.email);
  await page.locator('[data-test="field-password"]').fill(who.password);
  await page.locator('[data-test="login-submit"]').click();
  await page.waitForURL((u) => !u.pathname.startsWith('/dang-nhap'));
}

test('chụp màn hình cửa hàng và khách hàng', async ({ page, isMobile }) => {
  const d = isMobile ? 'mobile' : 'desktop';
  mkdirSync(OUT, { recursive: true });

  await page.goto('/');
  await shot(page, '01-trang-chu', d);
  await page.goto('/san-pham?type=moc_cau&sort=price_asc');
  await shot(page, '02-danh-sach-san-pham', d);
  await page.locator('[data-test="product-card"]').first().getByRole('link').first().click();
  await expect(page.locator('[data-test="product-name"]')).toBeVisible();
  await shot(page, '03-chi-tiet-san-pham', d);
  await page.goto('/cach-pha-che');
  await shot(page, '10-cach-pha-che', d);
  await page.goto('/dang-ky');
  await shot(page, '09-dang-ky', d);
  await page.goto('/dang-nhap');
  await shot(page, '08-dang-nhap', d);

  await page.goto('/');
  await page.getByRole('button', { name: 'Hỏi trợ lý chè' }).click();
  const panel = page.locator('[data-test="chat-panel"]');
  await panel.getByRole('button', { name: 'Chè uống hằng ngày, vị đậm, dưới 100 nghìn' }).click();
  await expect(panel.locator('[data-test="suggestion"]').first()).toBeVisible();
  await shot(page, '12-khung-chat-noi', d, false);

  await login(page, customer, '/tai-khoan/don-hang');
  await page.goto('/tai-khoan/don-hang');
  await shot(page, '07-don-cua-toi', d);
  await page.goto((await page.locator('main a[href^="/tai-khoan/don-hang/"]').first().getAttribute('href'))!);
  await expect(page.locator('[data-test="status-badge"]').first()).toBeVisible();
  await shot(page, '07b-chi-tiet-don-khach', d);

  await page.goto('/tu-van');
  const thread = page.locator('main');
  await thread.locator('[data-test="chat-input"]').fill('Mình cần chè móc câu làm quà biếu khoảng 500 nghìn');
  await thread.locator('[data-test="chat-send"]').click();
  await expect(thread.locator('[data-test="chat-reply"]').last()).toBeVisible();
  await shot(page, '11-tro-ly-tu-van', d);

  await page.goto('/san-pham?sort=price_asc');
  await page.locator('[data-test="product-card"]').first().getByRole('link').first().click();
  await page.locator('[data-test="add-to-cart"]').click();
  await page.goto('/gio-hang');
  await expect(page.locator('[data-test="cart-line"]').first()).toBeVisible();
  await shot(page, '04-gio-hang', d);
  await page.getByRole('button', { name: 'Tiến hành đặt hàng' }).click();
  await expect(page.locator('[data-test="shipping-fee"]')).toBeVisible();
  await shot(page, '05-dat-hang', d);
  if (!isMobile) {
    await page.locator('[data-test="method-vietqr"]').click();
    await page.locator('[data-test="place-order"]').click();
    await page.waitForURL(/\/thanh-toan\/[A-Z0-9]+/);
    const qr = page.getByAltText('Mã QR chuyển khoản');
    await qr.scrollIntoViewIfNeeded();
    await expect.poll(() => qr.evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0), { timeout: 20_000 }).toBe(true);
    await shot(page, '06-thanh-toan-vietqr', d);
  }
});

test('chụp màn hình quản trị', async ({ page, isMobile }) => {
  test.skip(isMobile, 'Trang quản trị chụp trên máy tính');
  mkdirSync(OUT, { recursive: true });
  await login(page, admin, '/quan-tri');
  await expect(page.locator('[data-test="dashboard-stats"]')).toBeVisible();
  const pages: [string, string][] = [
    ['20-quan-tri-tong-quan', '/quan-tri'],
    ['21-quan-tri-san-pham', '/quan-tri/san-pham'],
    ['22-quan-tri-ton-kho', '/quan-tri/ton-kho'],
    ['23-quan-tri-don-hang', '/quan-tri/don-hang'],
    ['25-quan-tri-doi-soat', '/quan-tri/doi-soat'],
    ['26-quan-tri-khach-hang', '/quan-tri/khach-hang'],
    ['27-quan-tri-thong-ke', '/quan-tri/thong-ke?from=2026-11-01&to=2026-11-30'],
    ['28-quan-tri-kien-thuc', '/quan-tri/kien-thuc'],
    ['29-quan-tri-hoi-thoai-ai', '/quan-tri/hoi-thoai-ai'],
    ['30-quan-tri-van-chuyen', '/quan-tri/van-chuyen'],
  ];
  for (const [name, path] of pages) {
    await page.goto(path);
    await shot(page, name, 'desktop');
  }
  await page.goto('/quan-tri/don-hang');
  await page.goto((await page.locator('main a[href^="/quan-tri/don-hang/"]').first().getAttribute('href'))!);
  await expect(page.locator('[data-test="status-badge"]').first()).toBeVisible();
  await shot(page, '24-quan-tri-chi-tiet-don', 'desktop');
});
