<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useLogout } from '@/composables/useLogout';
import BrandLogo from '@/components/layout/BrandLogo.vue';
import Icon from '@/components/ui/Icon.vue';
import ToastStack from '@/components/ui/ToastStack.vue';

/**
 * Khung trang quản trị: menu chia nhóm theo công việc (thay cho một danh sách dài 17 mục).
 * Màn hình rộng: thanh bên cố định. Điện thoại: thanh trên cùng có nút mở menu dạng ngăn kéo.
 */
const auth = useAuthStore();
const route = useRoute();
const { loggingOut, logout } = useLogout('/dang-nhap');
const open = ref(false);
watch(() => route.fullPath, () => (open.value = false));

type Item = { label: string; to: string; icon: string; exact?: boolean };
const groups: { title: string; items: Item[] }[] = [
  { title: '', items: [{ label: 'Tổng quan', to: '/quan-tri', icon: 'dashboard', exact: true }] },
  {
    title: 'Bán hàng',
    items: [
      { label: 'Đơn hàng', to: '/quan-tri/don-hang', icon: 'bag' },
      { label: 'Yêu cầu hủy', to: '/quan-tri/yeu-cau-huy', icon: 'ban' },
      { label: 'Đối soát', to: '/quan-tri/doi-soat', icon: 'scale' },
      { label: 'Hoàn tiền', to: '/quan-tri/hoan-tien', icon: 'refund' },
      { label: 'Trả hàng', to: '/quan-tri/tra-hang', icon: 'return' },
      { label: 'Vận chuyển', to: '/quan-tri/van-chuyen', icon: 'truck' },
    ],
  },
  {
    title: 'Hàng hóa',
    items: [
      { label: 'Sản phẩm', to: '/quan-tri/san-pham', icon: 'box' },
      { label: 'Danh mục', to: '/quan-tri/danh-muc', icon: 'tag' },
      { label: 'Tồn kho', to: '/quan-tri/ton-kho', icon: 'list' },
    ],
  },
  {
    title: 'Khách hàng',
    items: [
      { label: 'Khách hàng', to: '/quan-tri/khach-hang', icon: 'users' },
      { label: 'Tin nhắn liên hệ', to: '/quan-tri/lien-he', icon: 'mail' },
    ],
  },
  {
    title: 'Trợ lý AI',
    items: [
      { label: 'Trung tâm AI', to: '/quan-tri/tro-ly-ai', icon: 'shield' },
      { label: 'Hội thoại AI', to: '/quan-tri/hoi-thoai-ai', icon: 'chat' },
      { label: 'Kiến thức chè', to: '/quan-tri/kien-thuc', icon: 'leaf' },
    ],
  },
  {
    title: 'Báo cáo',
    items: [
      { label: 'Thống kê', to: '/quan-tri/thong-ke', icon: 'chart' },
      { label: 'Nhật ký thao tác', to: '/quan-tri/nhat-ky', icon: 'list' },
    ],
  },
];
const current = computed(() => groups.flatMap((g) => g.items).find((i) => (i.exact ? route.path === i.to : route.path.startsWith(i.to)))?.label ?? 'Quản trị');
</script>

<template>
  <div class="min-h-screen bg-paper lg:grid lg:grid-cols-[240px_1fr]">
    <!-- Thanh trên cùng cho điện thoại -->
    <div class="sticky top-0 z-30 flex h-14 items-center gap-3 bg-tea-900 px-3 text-white lg:hidden">
      <button type="button" class="rounded-lg p-2 hover:bg-tea-700" aria-label="Mở menu quản trị" :aria-expanded="open" @click="open = true"><Icon name="menu" :size="22" /></button>
      <p class="truncate font-semibold">{{ current }}</p>
      <RouterLink to="/" class="ml-auto text-sm font-semibold underline underline-offset-4">Cửa hàng</RouterLink>
    </div>

    <div v-if="open" class="fixed inset-0 z-40 bg-ink/40 lg:hidden" aria-hidden="true" @click="open = false" />
    <aside
      class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85%] flex-col bg-tea-900 text-white transition-transform lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:w-auto lg:max-w-none lg:translate-x-0"
      :class="open ? 'translate-x-0' : '-translate-x-full'"
      aria-label="Menu quản trị"
    >
      <div class="flex items-center justify-between px-5 py-4">
        <BrandLogo inverse />
        <button type="button" class="rounded-lg p-2 hover:bg-tea-700 lg:hidden" aria-label="Đóng menu" @click="open = false"><Icon name="close" :size="20" /></button>
      </div>
      <nav class="min-h-0 flex-1 overflow-y-auto px-3 pb-4" aria-label="Quản trị">
        <div v-for="g in groups" :key="g.title" class="mt-3 first:mt-0">
          <p v-if="g.title" class="px-3 pb-1 text-xs font-medium text-sun-300">{{ g.title }}</p>
          <ul class="space-y-0.5">
            <li v-for="m in g.items" :key="m.to">
              <RouterLink
                :to="m.to"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium hover:bg-tea-700"
                :active-class="m.exact ? '' : 'bg-sun-500 !text-tea-950 hover:!bg-sun-500'"
                exact-active-class="bg-sun-500 !text-tea-950 hover:!bg-sun-500"
              >
                <Icon :name="m.icon" :size="18" />{{ m.label }}
              </RouterLink>
            </li>
          </ul>
        </div>
      </nav>
      <div class="border-t border-white/20 px-5 py-3 text-sm">
        <p class="truncate font-medium">{{ auth.user?.name }}</p>
        <RouterLink to="/" class="text-sun-300 hover:underline">Về trang cửa hàng</RouterLink>
        <button
          type="button"
          class="mt-2 -mx-2 flex w-[calc(100%+1rem)] items-center gap-3 rounded-lg px-2 py-2 font-medium hover:bg-tea-700 disabled:opacity-70"
          data-test="admin-logout"
          :disabled="loggingOut"
          @click="logout"
        >
          <Icon name="logout" :size="18" />{{ loggingOut ? 'Đang đăng xuất…' : 'Đăng xuất' }}
        </button>
      </div>
    </aside>

    <main class="min-w-0 p-4 sm:p-6 lg:p-8"><RouterView /></main>
    <ToastStack />
  </div>
</template>
