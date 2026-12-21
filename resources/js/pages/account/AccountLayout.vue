<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import Icon from '@/components/ui/Icon.vue';

const auth = useAuthStore();
const router = useRouter();
const links = [
  { to: '/tai-khoan/ho-so', label: 'Hồ sơ', icon: 'user' },
  { to: '/tai-khoan/don-hang', label: 'Đơn hàng', icon: 'box' },
  { to: '/tai-khoan/dia-chi', label: 'Sổ địa chỉ', icon: 'map' },
  { to: '/tai-khoan/mat-khau', label: 'Đổi mật khẩu', icon: 'shield' },
];

async function logout() {
  await auth.logout();
  router.push('/');
}
</script>

<template>
  <div class="container-page py-6 sm:py-10">
    <h1 class="text-2xl sm:text-4xl">Tài khoản của tôi</h1>
    <div v-if="auth.user && !auth.isVerified" class="mt-5 rounded-xl bg-bronze-200/60 p-4 text-sm">
      Email của bạn chưa được xác minh. <RouterLink to="/xac-minh-email" class="font-semibold underline">Xác minh ngay</RouterLink> để có thể đặt hàng.
    </div>
    <div class="mt-5 grid gap-5 sm:mt-8 lg:grid-cols-[220px_1fr] lg:gap-8">
      <nav aria-label="Mục tài khoản" class="-mx-4 min-w-0 px-4 sm:mx-0 sm:px-0">
        <ul class="flex gap-1.5 overflow-x-auto pb-1 lg:flex-col">
          <li v-for="l in links" :key="l.to">
            <RouterLink
              :to="l.to"
              class="flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium whitespace-nowrap ring-1 ring-paper-200 hover:bg-leaf-100 lg:ring-0"
              active-class="bg-tea-900 text-paper hover:bg-tea-900"
            >
              <Icon :name="l.icon" :size="18" />{{ l.label }}
            </RouterLink>
          </li>
          <li>
            <button type="button" class="flex items-center gap-2.5 rounded-full px-4 py-2.5 text-sm font-medium whitespace-nowrap hover:bg-leaf-100" @click="logout">
              <Icon name="logout" :size="18" />Đăng xuất
            </button>
          </li>
        </ul>
      </nav>
      <div class="card min-w-0 p-4 sm:p-8"><RouterView /></div>
    </div>
  </div>
</template>
