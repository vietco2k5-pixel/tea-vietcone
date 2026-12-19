<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useUiStore } from '@/stores/ui';
import { useCatalogStore } from '@/stores/catalog';
import { useCartStore } from '@/stores/cart';
import BrandLogo from './BrandLogo.vue';
import Icon from '@/components/ui/Icon.vue';

const auth = useAuthStore();
const ui = useUiStore();
const catalog = useCatalogStore();
const cart = useCartStore();
const router = useRouter();
const route = useRoute();

const q = ref('');
const mobileOpen = ref(false);
const accountOpen = ref(false);
const quickTerms = ['Móc câu', 'Nõn tôm', 'Chè đinh', 'Hộp quà'];

catalog.loadCategories();
watch(() => route.fullPath, () => {
  mobileOpen.value = false;
  accountOpen.value = false;
});
watch(
  () => route.query.q,
  (v) => (q.value = typeof v === 'string' ? v : ''),
  { immediate: true },
);

function search(term?: string) {
  const value = (term ?? q.value).trim();
  router.push({ path: '/san-pham', query: value ? { q: value } : {} });
}

async function logout() {
  await auth.logout();
  router.push('/');
}

const nav = computed(() => [
  { label: 'Trang chủ', to: '/' },
  { label: 'Sản phẩm', to: '/san-pham', children: catalog.categories.map((c) => ({ label: c.name, to: `/san-pham?category=${c.slug}` })) },
  { label: 'Quà biếu', to: '/qua-bieu' },
  { label: 'Tư vấn AI', to: '/tu-van' },
  { label: 'Cách pha chè', to: '/cach-pha-che' },
  { label: 'Về chúng tôi', to: '/ve-chung-toi' },
  { label: 'Liên hệ', to: '/lien-he' },
  ...(auth.isAdmin ? [{ label: 'Quản trị', to: '/quan-tri' }] : []),
]);
</script>

<template>
  <header class="sticky top-0 z-40 bg-paper/95 backdrop-blur supports-[backdrop-filter]:bg-paper/85">
    <!-- Tầng 1: thông tin nhanh và tài khoản -->
    <div class="bg-tea-900 text-[13px] text-paper/90">
      <div class="container-page flex h-9 items-center justify-between gap-4">
        <div class="flex items-center gap-5">
          <a href="tel:0379386955" class="flex items-center gap-1.5 hover:text-white"><Icon name="phone" :size="14" />0379 386 955</a>
          <span class="hidden items-center gap-1.5 md:flex"><Icon name="truck" :size="14" />Miễn phí giao hàng cho đơn từ 500.000 đ</span>
        </div>
        <div class="flex items-center gap-4">
          <RouterLink to="/tai-khoan/don-hang" class="hidden hover:text-white sm:inline">Tra cứu đơn hàng</RouterLink>
          <template v-if="!auth.user">
            <RouterLink to="/dang-nhap" class="hover:text-white">Đăng nhập</RouterLink>
            <RouterLink to="/dang-ky" class="hover:text-white">Đăng ký</RouterLink>
          </template>
          <span v-else class="hidden sm:inline">Xin chào, {{ auth.user.name }}</span>
        </div>
      </div>
    </div>

    <!-- Tầng 2: logo, tìm kiếm, tài khoản, giỏ hàng -->
    <div class="border-b border-paper-200">
      <div class="container-page flex h-[72px] items-center gap-2 sm:gap-4 lg:gap-8">
        <button class="btn-ghost -ml-2 px-2 lg:hidden" aria-label="Mở menu" @click="mobileOpen = true"><Icon name="menu" :size="24" /></button>
        <BrandLogo class="shrink-0" />
        <form class="relative hidden flex-1 md:block" role="search" data-test="search-form" @submit.prevent="search()">
          <label for="site-search" class="sr-only">Tìm sản phẩm</label>
          <input
            id="site-search"
            v-model="q"
            data-test="search-input"
            type="search"
            class="field rounded-full py-2.5 pr-12 pl-5"
            placeholder="Tìm chè theo tên, loại, khối lượng…"
          />
          <button type="submit" class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded-full bg-tea-900 p-2 text-paper hover:bg-tea-700" aria-label="Tìm kiếm">
            <Icon name="search" :size="18" />
          </button>
          <div class="mt-1.5 hidden gap-3 pl-5 text-xs text-ink-muted xl:flex">
            <span>Gợi ý:</span>
            <button v-for="t in quickTerms" :key="t" type="button" class="hover:text-tea-700 hover:underline" @click="search(t)">{{ t }}</button>
          </div>
        </form>
        <div class="ml-auto flex items-center gap-1 md:ml-0">
          <RouterLink to="/san-pham" class="btn-ghost px-2.5 md:hidden" aria-label="Tìm kiếm"><Icon name="search" :size="22" /></RouterLink>
          <div class="relative">
            <component
              :is="auth.user ? 'button' : 'RouterLink'"
              :to="auth.user ? undefined : '/dang-nhap'"
              class="btn-ghost px-2.5"
              :aria-label="auth.user ? 'Tài khoản của tôi' : 'Đăng nhập'"
              :aria-expanded="auth.user ? accountOpen : undefined"
              @click="auth.user && (accountOpen = !accountOpen)"
            >
              <Icon name="user" :size="22" />
            </component>
            <div v-if="accountOpen && auth.user" class="card absolute right-0 mt-2 w-56 border border-paper-200 p-2 shadow-lg" role="menu">
              <p class="truncate px-3 py-2 text-sm text-ink-muted">{{ auth.user.email }}</p>
              <RouterLink class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-50" to="/tai-khoan/ho-so" role="menuitem">Hồ sơ của tôi</RouterLink>
              <RouterLink class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-50" to="/tai-khoan/don-hang" role="menuitem">Đơn hàng</RouterLink>
              <RouterLink class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-50" to="/tai-khoan/dia-chi" role="menuitem">Sổ địa chỉ</RouterLink>
              <RouterLink v-if="auth.isAdmin" class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-50" to="/quan-tri" role="menuitem">Trang quản trị</RouterLink>
              <button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-danger hover:bg-leaf-50" role="menuitem" @click="logout">Đăng xuất</button>
            </div>
          </div>
          <RouterLink to="/gio-hang" class="btn-ghost relative px-2.5" :aria-label="`Giỏ hàng, ${cart.count} sản phẩm`">
            <Icon name="cart" :size="22" />
            <span v-if="cart.count" class="absolute top-0.5 right-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-bronze-500 px-1 text-[11px] font-bold text-white">{{ cart.count }}</span>
          </RouterLink>
        </div>
      </div>
    </div>

    <!-- Tầng 3: điều hướng chính -->
    <nav class="hidden border-b border-paper-200 lg:block" aria-label="Điều hướng chính">
      <ul class="container-page flex h-12 items-center gap-1" data-test="main-nav">
        <li v-for="item in nav" :key="item.to" class="group relative">
          <RouterLink
            :to="item.to"
            class="flex h-12 items-center gap-1 px-3.5 text-[15px] font-medium text-ink hover:text-tea-700"
            active-class=""
            exact-active-class="text-tea-700 shadow-[inset_0_-2px_0_var(--color-tea-700)]"
          >{{ item.label }}</RouterLink>
          <ul
            v-if="item.children?.length"
            class="card invisible absolute top-full left-0 z-10 w-60 border border-paper-200 p-2 opacity-0 shadow-lg transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
          >
            <li v-for="c in item.children" :key="c.to">
              <RouterLink :to="c.to" class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-50">{{ c.label }}</RouterLink>
            </li>
            <li><RouterLink to="/san-pham" class="block rounded-lg px-3 py-2 text-sm font-semibold text-tea-700 hover:bg-leaf-50">Xem tất cả sản phẩm</RouterLink></li>
          </ul>
        </li>
      </ul>
    </nav>

    <!-- Menu điện thoại -->
    <Transition enter-from-class="-translate-x-full" leave-to-class="-translate-x-full">
      <div v-if="mobileOpen" class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-label="Menu" @keydown.esc="mobileOpen = false">
        <div class="absolute inset-0 bg-ink/40" @click="mobileOpen = false" />
        <div class="relative flex h-full w-[85%] max-w-sm flex-col bg-paper p-5 shadow-xl transition-transform">
          <div class="mb-4 flex items-center justify-between">
            <BrandLogo />
            <button class="btn-ghost px-2" aria-label="Đóng menu" @click="mobileOpen = false"><Icon name="close" :size="22" /></button>
          </div>
          <form class="relative mb-4" role="search" @submit.prevent="search()">
            <input v-model="q" type="search" class="field rounded-full pr-11" placeholder="Tìm chè…" aria-label="Tìm sản phẩm" />
            <button class="absolute top-1/2 right-3 -translate-y-1/2 text-tea-900" aria-label="Tìm kiếm"><Icon name="search" /></button>
          </form>
          <ul class="space-y-1 overflow-y-auto">
            <li v-for="item in nav" :key="item.to">
              <RouterLink :to="item.to" class="block rounded-lg px-3 py-2.5 font-medium hover:bg-leaf-100">{{ item.label }}</RouterLink>
              <ul v-if="item.children?.length" class="ml-3 border-l border-paper-200 pl-3">
                <li v-for="c in item.children" :key="c.to"><RouterLink :to="c.to" class="block py-1.5 text-sm text-ink-muted">{{ c.label }}</RouterLink></li>
              </ul>
            </li>
          </ul>
          <div class="mt-auto border-t border-paper-200 pt-4">
            <button v-if="auth.user" class="btn-secondary w-full" @click="logout">Đăng xuất</button>
            <div v-else class="grid grid-cols-2 gap-2">
              <RouterLink to="/dang-nhap" class="btn-secondary">Đăng nhập</RouterLink>
              <RouterLink to="/dang-ky" class="btn-primary">Đăng ký</RouterLink>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </header>
</template>
