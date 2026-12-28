import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import ShopLayout from '@/layouts/ShopLayout.vue';
import HomePage from '@/pages/HomePage.vue';
import { useAuthStore } from '@/stores/auth';


export const routes: RouteRecordRaw[] = [
  {
    path: '/quan-tri',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { admin: true },
    children: [
      { path: '', component: () => import('@/pages/admin/DashboardPage.vue'), meta: { admin: true, title: 'Quản trị' } },
      { path: 'danh-muc', component: () => import('@/pages/admin/CategoriesPage.vue'), meta: { admin: true, title: 'Danh mục' } },
      { path: 'san-pham', component: () => import('@/pages/admin/ProductsPage.vue'), meta: { admin: true, title: 'Sản phẩm' } },
      { path: 'san-pham/:id', component: () => import('@/pages/admin/ProductEditPage.vue'), meta: { admin: true, title: 'Sửa sản phẩm' } },
      { path: 'ton-kho', component: () => import('@/pages/admin/InventoryPage.vue'), meta: { admin: true, title: 'Tồn kho' } },
      { path: 'ton-kho/:variantId', component: () => import('@/pages/admin/InventoryMovementsPage.vue'), meta: { admin: true, title: 'Lịch sử kho' } },
      { path: 'don-hang', component: () => import('@/pages/admin/OrdersPage.vue'), meta: { admin: true, title: 'Đơn hàng' } },
      { path: 'don-hang/:code', component: () => import('@/pages/admin/OrderDetailPage.vue'), meta: { admin: true, title: 'Chi tiết đơn' } },
      { path: 'yeu-cau-huy', component: () => import('@/pages/admin/CancellationsPage.vue'), meta: { admin: true, title: 'Yêu cầu hủy đơn' } },
      { path: 'doi-soat', component: () => import('@/pages/admin/ReconciliationsPage.vue'), meta: { admin: true, title: 'Đối soát thanh toán' } },
      { path: 'hoan-tien', component: () => import('@/pages/admin/RefundsPage.vue'), meta: { admin: true, title: 'Hoàn tiền' } },
      { path: 'tra-hang', component: () => import('@/pages/admin/ReturnsPage.vue'), meta: { admin: true, title: 'Trả hàng' } },
      { path: 'van-chuyen', component: () => import('@/pages/admin/ShippingPage.vue'), meta: { admin: true, title: 'Vận chuyển' } },
      { path: 'thong-ke', component: () => import('@/pages/admin/ReportsPage.vue'), meta: { admin: true, title: 'Thống kê' } },
      { path: 'tro-ly-ai', component: () => import('@/pages/admin/AiCenterPage.vue'), meta: { admin: true, title: 'Trung tâm AI' } },
      { path: 'hoi-thoai-ai', component: () => import('@/pages/admin/AdvisorSessionsPage.vue'), meta: { admin: true, title: 'Hội thoại AI' } },
      { path: 'kien-thuc', component: () => import('@/pages/admin/TeaKnowledgePage.vue'), meta: { admin: true, title: 'Kiến thức chè' } },
      { path: 'khach-hang', component: () => import('@/pages/admin/CustomersPage.vue'), meta: { admin: true, title: 'Khách hàng' } },
      { path: 'lien-he', component: () => import('@/pages/admin/ContactMessagesPage.vue'), meta: { admin: true, title: 'Tin nhắn liên hệ' } },
      { path: 'nhat-ky', component: () => import('@/pages/admin/AuditLogPage.vue'), meta: { admin: true, title: 'Nhật ký thao tác' } },
    ],
  },
  {
    path: '/',
    component: ShopLayout,
    children: [
      { path: '', component: HomePage, meta: { title: 'Chè Thái Nguyên – Chè búp hái sớm, sao tay' } },
      { path: 'san-pham', component: () => import('@/pages/ProductListPage.vue'), meta: { title: 'Sản phẩm' } },
      { path: 'san-pham/:slug', component: () => import('@/pages/ProductDetailPage.vue') },
      { path: 'qua-bieu', component: () => import('@/pages/ProductListPage.vue'), props: { gift: true }, meta: { title: 'Quà biếu' } },
      { path: 'dang-nhap', component: () => import('@/pages/LoginPage.vue'), meta: { guest: true, title: 'Đăng nhập' } },
      { path: 'dang-ky', component: () => import('@/pages/RegisterPage.vue'), meta: { guest: true, title: 'Đăng ký' } },
      { path: 'xac-minh-email', component: () => import('@/pages/VerifyEmailPage.vue'), meta: { title: 'Xác minh email' } },
      { path: 'quen-mat-khau', component: () => import('@/pages/ForgotPasswordPage.vue'), meta: { guest: true, title: 'Quên mật khẩu' } },
      { path: 'dat-lai-mat-khau', component: () => import('@/pages/ResetPasswordPage.vue'), meta: { title: 'Đặt lại mật khẩu' } },
      {
        path: 'tai-khoan',
        component: () => import('@/pages/account/AccountLayout.vue'),
        meta: { auth: true },
        children: [
          { path: '', redirect: '/tai-khoan/ho-so' },
          { path: 'ho-so', component: () => import('@/pages/account/ProfilePage.vue'), meta: { title: 'Hồ sơ' } },
          { path: 'mat-khau', component: () => import('@/pages/account/PasswordPage.vue'), meta: { title: 'Đổi mật khẩu' } },
          { path: 'dia-chi', component: () => import('@/pages/account/AddressesPage.vue'), meta: { title: 'Sổ địa chỉ' } },
          { path: 'don-hang', component: () => import('@/pages/account/OrdersPage.vue'), meta: { title: 'Đơn hàng' } },
          { path: 'don-hang/:code', component: () => import('@/pages/account/OrderDetailPage.vue'), meta: { title: 'Chi tiết đơn' } },
        ],
      },
      { path: 'gio-hang', component: () => import('@/pages/CartPage.vue'), meta: { title: 'Giỏ hàng' } },
      { path: 'thanh-toan', component: () => import('@/pages/CheckoutPage.vue'), meta: { auth: true, title: 'Đặt hàng' } },
      { path: 'thanh-toan/:code', component: () => import('@/pages/PaymentPage.vue'), meta: { auth: true, title: 'Thanh toán' } },
      { path: 'tu-van', component: () => import('@/pages/AdvisorPage.vue'), meta: { title: 'Tư vấn AI' } },
      { path: 'cach-pha-che', component: () => import('@/pages/TeaGuidePage.vue'), meta: { title: 'Cách pha chè' } },
      { path: 've-chung-toi', component: () => import('@/pages/AboutPage.vue'), meta: { title: 'Về chúng tôi' } },
      { path: 'lien-he', component: () => import('@/pages/ContactPage.vue'), meta: { title: 'Liên hệ' } },
      { path: 'chinh-sach/:slug', component: () => import('@/pages/PolicyPage.vue'), meta: { title: 'Chính sách' } },
      { path: ':pathMatch(.*)*', component: () => import('@/pages/NotFoundPage.vue'), meta: { title: 'Không tìm thấy trang' } },
    ],
  },
];

export const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: (to, from, saved) => {
    if (saved) return saved;
    if (to.hash) return { el: to.hash };
    // Đổi bộ lọc trên cùng một trang danh sách thì giữ vị trí cuộn.
    if (to.path === from.path) return false;
    return { top: 0 };
  },
});

router.beforeEach((to) => {
  const auth = useAuthStore();
  if (to.matched.some((r) => r.meta.auth) && !auth.user) return { path: '/dang-nhap', query: { redirect: to.fullPath } };
  if (to.matched.some((r) => r.meta.admin) && !auth.isAdmin) return auth.user ? '/' : { path: '/dang-nhap', query: { redirect: to.fullPath } };
  if (to.meta.guest && auth.user) return '/';
});

router.afterEach((to) => {
  const t = to.meta.title as string | undefined;
  if (t) document.title = t.includes('Chè Thái Nguyên') ? t : `${t} | Chè Thái Nguyên`;
  // Máy chủ ghi canonical cho trang mở đầu; chuyển trang trong SPA phải cập nhật, nếu không nút Chia sẻ của điện thoại gửi nhầm địa chỉ cũ.
  const canonical = document.querySelector<HTMLLinkElement>('link[rel="canonical"]');
  if (canonical) {
    const category = to.path === '/san-pham' && typeof to.query.category === 'string' ? `?category=${encodeURIComponent(to.query.category)}` : '';
    canonical.href = new URL(to.path + category, canonical.href).href;
  }
});
