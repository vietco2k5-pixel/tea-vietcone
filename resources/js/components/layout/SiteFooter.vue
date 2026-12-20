<script setup lang="ts">
import BrandLogo from './BrandLogo.vue';
import Icon from '@/components/ui/Icon.vue';
</script>

<template>
  <footer class="mt-24 bg-tea-950 text-paper/80">
    <div class="tea-rows h-4 opacity-30" aria-hidden="true" />
    <div class="container-page grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-4">
      <div class="space-y-4">
        <div class="inline-block rounded-2xl bg-paper px-3 py-2"><BrandLogo /></div>
        <p class="max-w-xs text-sm leading-relaxed">Chè Tân Cương chọn từ những đồi chè quanh hồ Núi Cốc, đóng gói tại Thái Nguyên và giao tận tay bạn.</p>
      </div>
      <div>
        <h2 class="mb-4 font-sans text-base font-semibold text-paper">Mua sắm</h2>
        <ul class="space-y-2 text-sm">
          <li><RouterLink to="/san-pham" class="hover:text-white">Tất cả sản phẩm</RouterLink></li>
          <li><RouterLink to="/qua-bieu" class="hover:text-white">Chè làm quà biếu</RouterLink></li>
          <li><RouterLink to="/tu-van" class="hover:text-white">Nhờ trợ lý AI chọn chè</RouterLink></li>
          <li><RouterLink to="/cach-pha-che" class="hover:text-white">Hướng dẫn pha và bảo quản</RouterLink></li>
        </ul>
      </div>
      <div>
        <h2 class="mb-4 font-sans text-base font-semibold text-paper">Chính sách</h2>
        <ul class="space-y-2 text-sm">
          <li><RouterLink to="/chinh-sach/doi-tra" class="hover:text-white">Đổi trả và hoàn tiền</RouterLink></li>
          <li><RouterLink to="/chinh-sach/van-chuyen" class="hover:text-white">Giao hàng</RouterLink></li>
          <li><RouterLink to="/chinh-sach/thanh-toan" class="hover:text-white">Thanh toán</RouterLink></li>
          <li><RouterLink to="/chinh-sach/bao-mat" class="hover:text-white">Bảo mật thông tin</RouterLink></li>
        </ul>
      </div>
      <div>
        <h2 class="mb-4 font-sans text-base font-semibold text-paper">Liên hệ</h2>
        <ul class="space-y-3 text-sm">
          <li class="flex gap-2"><Icon name="map" :size="18" class="mt-0.5 shrink-0" />Xã Tân Cương, Thái Nguyên</li>
          <li class="flex gap-2"><Icon name="phone" :size="18" class="mt-0.5 shrink-0" /><a href="tel:0379386955" class="hover:text-white">0379 386 955</a></li>
          <li class="flex gap-2"><Icon name="mail" :size="18" class="mt-0.5 shrink-0" /><a href="mailto:lienhe@cheviet.example" class="hover:text-white">lienhe@cheviet.example</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/10">
      <div class="container-page flex flex-col gap-2 py-5 text-xs text-paper/60 sm:flex-row sm:justify-between">
        <p>© 2026 Chè Việt Tân Cương. Website đồ án tốt nghiệp, dữ liệu sản phẩm và giao dịch là dữ liệu thử nghiệm.</p>
        <p>Thanh toán: COD, chuyển khoản QR (SePay)</p>
      </div>
    </div>
  </footer>
</template>
