import { defineConfig, devices } from '@playwright/test';

/**
 * E2E chạy với ứng dụng đã seed: mặc định `docker compose up` (cổng 8080),
 * hoặc đặt E2E_BASE_URL (ví dụ http://localhost:8000 khi dùng `php artisan serve`).
 */
export default defineConfig({
  testDir: 'e2e',
  // Ảnh báo cáo chỉ chụp khi SCREENSHOTS=1, không chạy cùng bộ kiểm thử thường.
  testIgnore: process.env.SCREENSHOTS ? [] : ['**/screenshots.spec.ts'],
  timeout: 30_000,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? 'github' : 'list',
  use: {
    baseURL: process.env.E2E_BASE_URL ?? 'http://localhost:8080',
    trace: 'off',
    locale: 'vi-VN',
    // Máy không tải được trình duyệt của Playwright thì trỏ tới Chromium có sẵn.
    launchOptions: process.env.PW_CHROMIUM_PATH ? { executablePath: process.env.PW_CHROMIUM_PATH } : {},
  },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
    { name: 'mobile', use: { ...devices['Pixel 7'] } },
  ],
});
