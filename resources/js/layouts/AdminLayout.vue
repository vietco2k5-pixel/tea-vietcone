<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';
import BrandLogo from '@/components/layout/BrandLogo.vue';
import Icon from '@/components/ui/Icon.vue';
import ToastStack from '@/components/ui/ToastStack.vue';

const auth = useAuthStore();
const menu = [
  { label: 'Tổng quan', to: '/quan-tri', icon: 'dashboard', exact: true },
  { label: 'Thống kê', to: '/quan-tri/thong-ke', icon: 'chart' },
  { label: 'Đơn hàng', to: '/quan-tri/don-hang', icon: 'bag' },
  { label: 'Yêu cầu hủy', to: '/quan-tri/yeu-cau-huy', icon: 'ban' },
  { label: 'Đối soát', to: '/quan-tri/doi-soat', icon: 'scale' },
  { label: 'Hoàn tiền', to: '/quan-tri/hoan-tien', icon: 'refund' },
  { label: 'Trả hàng', to: '/quan-tri/tra-hang', icon: 'return' },
  { label: 'Vận chuyển', to: '/quan-tri/van-chuyen', icon: 'truck' },
  { label: 'Danh mục', to: '/quan-tri/danh-muc', icon: 'tag' },
  { label: 'Sản phẩm', to: '/quan-tri/san-pham', icon: 'box' },
  { label: 'Tồn kho', to: '/quan-tri/ton-kho', icon: 'list' },
  { label: 'Kiến thức chè', to: '/quan-tri/kien-thuc', icon: 'leaf' },
  { label: 'Trung tâm AI', to: '/quan-tri/tro-ly-ai', icon: 'shield' },
  { label: 'Hội thoại AI', to: '/quan-tri/hoi-thoai-ai', icon: 'chat' },
  { label: 'Khách hàng', to: '/quan-tri/khach-hang', icon: 'users' },
  { label: 'Tin nhắn liên hệ', to: '/quan-tri/lien-he', icon: 'mail' },
  { label: 'Nhật ký thao tác', to: '/quan-tri/nhat-ky', icon: 'shield' },
];
</script>

<template>
  <div class="min-h-screen bg-paper lg:grid lg:grid-cols-[248px_1fr]">
    <aside class="border-b border-paper-200 bg-white lg:sticky lg:top-0 lg:h-screen lg:border-r lg:border-b-0">
      <div class="flex items-center justify-between p-5"><BrandLogo /></div>
      <nav aria-label="Quản trị" class="overflow-x-auto px-3 pb-3 lg:pb-0">
        <ul class="flex gap-1 lg:flex-col">
          <li v-for="m in menu" :key="m.to">
            <RouterLink
              :to="m.to"
              class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium whitespace-nowrap text-ink-muted hover:bg-leaf-50 hover:text-tea-900"
              :active-class="m.exact ? '' : 'bg-leaf-100 text-tea-900'"
              :exact-active-class="'bg-leaf-100 text-tea-900'"
            >
              <Icon :name="m.icon" :size="18" />{{ m.label }}
            </RouterLink>
          </li>
        </ul>
      </nav>
      <div class="hidden border-t border-paper-200 p-4 text-sm lg:absolute lg:bottom-0 lg:block lg:w-full">
        <p class="truncate font-medium">{{ auth.user?.name }}</p>
        <RouterLink to="/" class="text-tea-700 hover:underline">Về trang cửa hàng</RouterLink>
      </div>
    </aside>
    <main class="min-w-0 p-4 sm:p-8"><RouterView /></main>
    <ToastStack />
  </div>
</template>
