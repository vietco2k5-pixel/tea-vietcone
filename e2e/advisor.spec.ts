import { expect, test, type Page } from '@playwright/test';

/**
 * FR-11, FR-12, FR-32: trợ lý chọn chè ở chế độ theo luật (CI không có khóa OrcaRouter).
 * Phần lịch sử cần tài khoản khách đã seed: E2E_CUSTOMER_EMAIL/PASSWORD.
 */
const customer = { email: process.env.E2E_CUSTOMER_EMAIL, password: process.env.E2E_CUSTOMER_PASSWORD };
const priceOf = (text: string) => Number(text.replace(/\D/g, ''));

async function openChat(page: Page) {
  await page.goto('/');
  await page.getByRole('button', { name: 'Hỏi trợ lý chè' }).click();
  await expect(page.locator('[data-test="chat-panel"]')).toBeVisible();
}

test('fr11 gợi ý chè trong ngân sách và thêm vào giỏ từ khung trợ lý', async ({ page }) => {
  await openChat(page);
  const panel = page.locator('[data-test="chat-panel"]');
  await panel.getByRole('button', { name: 'Chè uống hằng ngày, vị đậm, dưới 100 nghìn' }).click();

  const cards = panel.locator('[data-test="suggestion"]');
  await expect(cards.first()).toBeVisible();
  const prices = await panel.locator('[data-test="suggestion-price"]').allTextContents();
  expect(prices.length).toBeGreaterThan(0);
  expect(prices.length).toBeLessThanOrEqual(3);
  for (const p of prices) expect(priceOf(p)).toBeLessThanOrEqual(100000);
  await expect(panel.locator('[data-test="chat-mode"]').last()).toHaveText(/Trả lời theo dữ liệu cửa hàng|Có hỗ trợ AI/);

  await cards.first().locator('[data-test="suggestion-add"]').click();
  await panel.getByRole('button', { name: 'Đóng trợ lý' }).click();
  await expect(page.getByRole('link', { name: /Giỏ hàng, 1 sản phẩm/ })).toBeVisible();
});

test('fr12 hỏi cách pha thì trả lời từ kho kiến thức', async ({ page }) => {
  await openChat(page);
  const panel = page.locator('[data-test="chat-panel"]');
  await panel.locator('[data-test="chat-input"]').fill('Pha chè móc câu thế nào?');
  await panel.locator('[data-test="chat-send"]').click();
  await expect(panel.locator('[data-test="chat-reply"]').last()).toContainText('Cách pha');
  await expect(panel.getByRole('link', { name: /Cách pha/ })).toBeVisible();
});

test('fr32 khách đăng nhập xem lại hội thoại sau khi tải lại trang', async ({ page, isMobile }) => {
  test.skip(!customer.email || !customer.password, 'Chưa đặt E2E_CUSTOMER_*');
  test.skip(isMobile, 'Cột lịch sử kiểm tra trên màn hình máy tính');
  await page.goto('/dang-nhap?redirect=/tu-van');
  await page.locator('[data-test="field-email"]').fill(customer.email!);
  await page.locator('[data-test="field-password"]').fill(customer.password!);
  await page.locator('[data-test="login-submit"]').click();
  await page.waitForURL((u) => u.pathname === '/tu-van');

  const question = `Chè nõn tôm dưới 300 nghìn ${Date.now()}`;
  await page.locator('[data-test="chat-input"]').fill(question);
  await page.locator('[data-test="chat-send"]').click();
  await expect(page.locator('[data-test="chat-reply"]').last()).toBeVisible();

  await page.reload();
  const item = page.locator('[data-test="chat-sessions"]').getByRole('button', { name: new RegExp(`^${question}`) });
  await expect(item).toBeVisible();
  await item.click();
  await expect(page.locator('[data-test="chat-messages"]')).toContainText(question);
});
