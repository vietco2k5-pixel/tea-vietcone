import { expect, test } from '@playwright/test';

/**
 * FR-13/14/15: quản trị viên tạo danh mục, sản phẩm có 2 biến thể, nhập kho, sản phẩm hiện ở cửa hàng.
 * Cần tài khoản quản trị đã seed: E2E_ADMIN_EMAIL / E2E_ADMIN_PASSWORD (trùng SEED_ADMIN_*).
 */
const email = process.env.E2E_ADMIN_EMAIL;
const password = process.env.E2E_ADMIN_PASSWORD;

test.skip(!email || !password, 'Chưa đặt E2E_ADMIN_EMAIL / E2E_ADMIN_PASSWORD');
test.skip(({ isMobile }) => isMobile, 'Luồng quản trị kiểm tra trên màn hình máy tính');

test('fr13 fr14 fr15 tạo danh mục, sản phẩm 2 biến thể, nhập kho rồi thấy ở cửa hàng', async ({ page }) => {
  const stamp = Date.now().toString().slice(-7);
  const categoryName = `Chè thử nghiệm ${stamp}`;
  const productName = `Chè kiểm thử tự động ${stamp}`;

  await page.goto('/dang-nhap?redirect=/quan-tri');
  await page.locator('[data-test="field-email"]').fill(email!);
  await page.locator('[data-test="field-password"]').fill(password!);
  await page.locator('[data-test="login-submit"]').click();
  await expect(page.locator('[data-test="dashboard-stats"]')).toBeVisible();

  await page.goto('/quan-tri/danh-muc');
  await page.locator('[data-test="category-new"]').click();
  await page.locator('[data-test="field-name"]').fill(categoryName);
  await page.locator('[data-test="category-save"]').click();
  await expect(page.getByRole('cell', { name: categoryName })).toBeVisible();

  await page.goto('/quan-tri/san-pham/moi');
  await page.locator('[data-test="field-name"]').fill(productName);
  await page.locator('[data-test="field-category_id"]').selectOption({ label: categoryName });
  await page.locator('[data-test="field-status"]').selectOption('active');
  // Hai ảnh từ máy và một mục truy xuất nguồn gốc, nhập ngay khi thêm sản phẩm.
  await page.locator('[data-test="images-file"]').setInputFiles(['public/images/categories/moc_cau.jpg', 'public/images/categories/dinh.jpg']);
  await expect(page.locator('[data-test="product-images"] li')).toHaveCount(2);
  await page.locator('[data-test="trace-material"]').click();
  await page.getByLabel('Vùng trồng', { exact: true }).fill('Đồi chè Hồng Thái');
  await page.locator('[data-test="product-save"]').click();
  await expect(page).toHaveURL(/\/quan-tri\/san-pham\/\d+$/);

  for (const [sku, weight, price] of [[`E2E${stamp}A`, '100', '90000'], [`E2E${stamp}B`, '200', '170000']]) {
    await page.locator('[data-test="variant-new"]').click();
    await page.locator('[data-test="field-sku"]').fill(sku);
    await page.locator('[data-test="field-weight_g"]').fill(weight);
    await page.locator('[data-test="field-price"]').fill(price);
    await page.locator('[data-test="variant-save"]').click();
    await expect(page.getByRole('cell', { name: sku })).toBeVisible();
  }

  await page.goto(`/quan-tri/ton-kho?q=E2E${stamp}A`);
  await page.locator(`[data-test="receive-E2E${stamp}A"]`).click();
  await page.locator('[data-test="inventory-qty"]').fill('10');
  await page.locator('[data-test="confirm-ok"]').click();
  await expect(page.getByRole('cell', { name: '10' }).first()).toBeVisible();

  await page.goto(`/san-pham?q=${encodeURIComponent(productName)}`);
  const card = page.locator('[data-test="product-card"]', { hasText: productName });
  await expect(card).toBeVisible();
  await card.getByRole('link').click();
  await expect(page.locator('[data-test="stock"]')).toContainText('Còn 10 sản phẩm');
  await expect(page.locator('[data-test="trace-section-material"]')).toContainText('Đồi chè Hồng Thái');
  await expect(page.getByRole('button', { name: 'Xem ảnh 2' })).toBeVisible();
  // FR-04: đổi khối lượng thì giá đổi theo.
  await expect(page.locator('[data-test="price"]')).toContainText('90.000');
  await page.locator('[data-test="weight-200"]').click();
  await expect(page.locator('[data-test="price"]')).toContainText('170.000');

  // Nút Sửa ở danh sách mở đúng sản phẩm, tìm được theo mã.
  await page.goto(`/quan-tri/san-pham?q=E2E${stamp}A`);
  await page.locator('[data-test="product-edit"]').click();
  await expect(page.locator('[data-test="field-name"]')).toHaveValue(productName);

  await page.goto('/quan-tri');
  await page.locator('[data-test="admin-logout"]').click();
  await expect(page).toHaveURL(/\/dang-nhap$/);
  await page.goto('/quan-tri');
  await expect(page).toHaveURL(/\/dang-nhap\?redirect=/);
});
