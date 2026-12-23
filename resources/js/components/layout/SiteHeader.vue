<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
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

/** Trang chủ: thanh đầu trang nổi trên cảnh đồi chè, cuộn xuống thì trải hết bề ngang. */
const scrolled = ref(false);
const floating = computed(() => route.path === '/' && !scrolled.value);
const onScroll = () => (scrolled.value = window.scrollY > 40);
onMounted(() => {
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));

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
  { label: 'Sản phẩm', to: '/san-pham', children: catalog.categories.map((c) => ({ label: c.name, to: `/san-pham?category=${c.slug}`, image: c.image })) },
  { label: 'Quà biếu', to: '/qua-bieu' },
  { label: 'Tư vấn AI', to: '/tu-van' },
  { label: 'Cách pha chè', to: '/cach-pha-che' },
  { label: 'Về chúng tôi', to: '/ve-chung-toi' },
  { label: 'Liên hệ', to: '/lien-he' },
  ...(auth.isAdmin ? [{ label: 'Quản trị', to: '/quan-tri' }] : []),
]);
</script>

<template>
  <!-- Dải thông báo, cuộn đi theo trang -->
  <p class="bg-son-600 px-4 py-2 text-center text-[13px] font-semibold text-white">
    Miễn phí giao hàng cho đơn từ 500.000 đ<span class="hidden sm:inline">. Cần tư vấn, gọi <a href="tel:0379386955" class="underline underline-offset-2">0379 386 955</a></span>
  </p>

  <!-- Trang chủ: giữ khung cao 88px (nổi hay không) để nội dung không giật khi cuộn. -->
  <header class="sticky top-0 z-40" :class="{ 'xl:pointer-events-none xl:-mb-[88px] xl:h-[88px]': route.path === '/' }">
    <div class="pointer-events-auto transition-[padding] duration-200" :class="{ 'xl:px-8 xl:pt-4': floating }">
      <div class="mx-auto bg-tea-900 text-white transition-[max-width,border-radius] duration-200" :class="floating ? 'max-w-full xl:max-w-[86rem] xl:rounded-xl' : 'max-w-full'">
        <div class="mx-auto flex h-16 w-full max-w-[86rem] items-center gap-2 px-4 sm:px-6 xl:h-[72px] xl:gap-5">
          <button type="button" class="-ml-2 rounded-lg p-2 hover:bg-tea-700 xl:hidden" aria-label="Mở menu" @click="mobileOpen = true"><Icon name="menu" :size="24" /></button>
          <BrandLogo inverse class="shrink-0" />

          <nav class="hidden shrink-0 xl:block" aria-label="Điều hướng chính">
            <ul class="flex items-center" data-test="main-nav">
              <li v-for="item in nav" :key="item.to" class="group relative">
                <RouterLink
                  :to="item.to"
                  class="flex items-center gap-1 rounded-lg px-2.5 py-2 font-display text-[17px] font-bold whitespace-nowrap hover:bg-tea-700"
                  active-class=""
                  exact-active-class="text-sun-500"
                >{{ item.label }}<Icon v-if="item.children?.length" name="chevron" :size="14" /></RouterLink>
                <div
                  v-if="item.children?.length"
                  class="invisible absolute top-full left-0 z-10 pt-4 opacity-0 transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
                >
                  <ul class="w-72 rounded-b-[var(--radius-card)] bg-paper p-3 text-tea-900 shadow-xl">
                    <li v-for="c in item.children" :key="c.to">
                      <RouterLink :to="c.to" class="flex items-center gap-4 rounded-lg p-2 font-display text-lg font-semibold hover:bg-leaf-100">
                        <img v-if="c.image" :src="c.image" alt="" class="size-12 rounded-lg object-cover" />{{ c.label }}
                      </RouterLink>
                    </li>
                    <li class="mt-1 border-t border-paper-200 pt-1"><RouterLink to="/san-pham" class="block rounded-lg px-2 py-2.5 text-sm font-semibold hover:bg-leaf-100">Xem tất cả sản phẩm</RouterLink></li>
                  </ul>
                </div>
              </li>
            </ul>
          </nav>

          <form class="relative ml-auto hidden w-full max-w-xs min-w-0 md:block xl:hidden min-[87.5rem]:block" role="search" data-test="search-form" @submit.prevent="search()">
            <label for="site-search" class="sr-only">Tìm sản phẩm</label>
            <input
              id="site-search"
              v-model="q"
              data-test="search-input"
              type="search"
              class="block w-full rounded-[10px] bg-paper py-2.5 pr-11 pl-4 text-[15px] text-ink placeholder:text-ink-muted focus:outline-3 focus:outline-sun-500"
              placeholder="Tìm chè…"
            />
            <button type="submit" class="absolute inset-y-0 right-0 grid w-11 place-items-center text-ink" aria-label="Tìm kiếm"><Icon name="search" :size="20" /></button>
          </form>

          <div class="ml-auto flex shrink-0 items-center md:ml-0 xl:ml-auto min-[87.5rem]:ml-0">
            <RouterLink to="/san-pham" class="rounded-lg p-2.5 hover:bg-tea-700 md:hidden xl:block min-[87.5rem]:hidden" aria-label="Tìm kiếm"><Icon name="search" :size="22" /></RouterLink>
            <div class="relative">
              <component
                :is="auth.user ? 'button' : 'RouterLink'"
                :to="auth.user ? undefined : '/dang-nhap'"
                class="block rounded-lg p-2.5 hover:bg-tea-700"
                :aria-label="auth.user ? 'Tài khoản của tôi' : 'Đăng nhập'"
                :aria-expanded="auth.user ? accountOpen : undefined"
                @click="auth.user && (accountOpen = !accountOpen)"
              >
                <Icon name="user" :size="22" />
              </component>
              <div v-if="accountOpen && auth.user" class="absolute right-0 mt-3 w-60 rounded-[var(--radius-card)] bg-paper p-2 text-ink shadow-xl" role="menu">
                <p class="px-3 pt-2 font-semibold">{{ auth.user.name }}</p>
                <p class="truncate px-3 pb-2 text-sm text-ink-muted">{{ auth.user.email }}</p>
                <RouterLink class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-100" to="/tai-khoan/ho-so" role="menuitem">Hồ sơ của tôi</RouterLink>
                <RouterLink class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-100" to="/tai-khoan/don-hang" role="menuitem">Đơn hàng</RouterLink>
                <RouterLink class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-100" to="/tai-khoan/dia-chi" role="menuitem">Sổ địa chỉ</RouterLink>
                <RouterLink v-if="auth.isAdmin" class="block rounded-lg px-3 py-2 text-sm hover:bg-leaf-100" to="/quan-tri" role="menuitem">Trang quản trị</RouterLink>
                <button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-danger hover:bg-leaf-100" role="menuitem" @click="logout">Đăng xuất</button>
              </div>
            </div>
            <RouterLink to="/gio-hang" class="relative -mr-2 rounded-lg p-2.5 hover:bg-tea-700" :aria-label="`Giỏ hàng, ${cart.count} sản phẩm`">
              <Icon name="cart" :size="22" />
              <span v-if="cart.count" class="absolute top-0 right-0 grid h-5 min-w-5 place-items-center rounded-full bg-sun-500 px-1 text-[11px] font-bold text-tea-950">{{ cart.count }}</span>
            </RouterLink>
          </div>
        </div>
      </div>
    </div>

    <!-- Menu điện thoại -->
    <Transition enter-from-class="-translate-x-full" leave-to-class="-translate-x-full">
      <div v-if="mobileOpen" class="fixed inset-0 z-50 xl:hidden" role="dialog" aria-label="Menu" @keydown.esc="mobileOpen = false">
        <div class="absolute inset-0 bg-ink/40" @click="mobileOpen = false" />
        <div class="relative flex h-full w-[85%] max-w-sm flex-col bg-paper p-5 shadow-xl transition-transform">
          <div class="mb-4 flex items-center justify-between">
            <BrandLogo />
            <button class="btn-ghost px-2" aria-label="Đóng menu" @click="mobileOpen = false"><Icon name="close" :size="22" /></button>
          </div>
          <form class="relative mb-4" role="search" @submit.prevent="search()">
            <input v-model="q" type="search" class="field pr-11" placeholder="Tìm chè…" aria-label="Tìm sản phẩm" />
            <button class="absolute top-1/2 right-3 -translate-y-1/2 text-tea-900" aria-label="Tìm kiếm"><Icon name="search" /></button>
          </form>
          <ul class="space-y-1 overflow-y-auto">
            <li v-for="item in nav" :key="item.to">
              <RouterLink :to="item.to" class="block rounded-lg px-3 py-2 font-display text-xl font-bold text-tea-900 hover:bg-leaf-100">{{ item.label }}</RouterLink>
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
