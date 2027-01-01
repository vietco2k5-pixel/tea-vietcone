<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';
import { useLogout } from '@/composables/useLogout';
import Icon from '@/components/ui/Icon.vue';

const auth = useAuthStore();
const links = [
  { to: '/tai-khoan/ho-so', label: 'Hồ sơ', icon: 'user' },
  { to: '/tai-khoan/don-hang', label: 'Đơn hàng', icon: 'box' },
  { to: '/tai-khoan/dia-chi', label: 'Sổ địa chỉ', icon: 'map' },
  { to: '/tai-khoan/mat-khau', label: 'Đổi mật khẩu', icon: 'shield' },
];

const { loggingOut, logout } = useLogout();
</script>

<template>
  <div class="container-page py-6 sm:py-10">
    <h1 class="text-3xl sm:text-5xl">Tài khoản của tôi</h1>
    <div v-if="auth.user && !auth.isVerified" class="mt-5 rounded-[10px] bg-sun-200/60 p-4 text-sm">
      Email của bạn chưa được xác minh. <RouterLink to="/xac-minh-email" class="font-semibold underline">Xác minh ngay</RouterLink> để có thể đặt hàng.
    </div>
    <div class="mt-5 grid gap-5 sm:mt-8 lg:grid-cols-[220px_1fr] lg:gap-8">
      <nav aria-label="Mục tài khoản" class="-mx-4 min-w-0 px-4 sm:mx-0 sm:px-0">
        <ul class="flex gap-1.5 overflow-x-auto pb-1 lg:flex-col">
          <li v-for="l in links" :key="l.to">
            <RouterLink
              :to="l.to"
              class="flex items-center gap-2 rounded-lg px-3.5 py-2.5 text-sm font-semibold whitespace-nowrap text-tea-900 ring-1 ring-paper-200 hover:bg-leaf-100 lg:ring-0"
              active-class="bg-tea-900 !text-white hover:!bg-tea-900"
            >
              <Icon :name="l.icon" :size="18" />{{ l.label }}
            </RouterLink>
          </li>
          <li>
            <button type="button" class="flex items-center gap-2 rounded-lg px-3.5 py-2.5 text-sm font-semibold whitespace-nowrap text-tea-900 hover:bg-leaf-100" :disabled="loggingOut" @click="logout">
              <Icon name="logout" :size="18" />{{ loggingOut ? 'Đang đăng xuất…' : 'Đăng xuất' }}
            </button>
          </li>
        </ul>
      </nav>
      <div class="card min-w-0 p-4 sm:p-8"><RouterView /></div>
    </div>
  </div>
</template>
