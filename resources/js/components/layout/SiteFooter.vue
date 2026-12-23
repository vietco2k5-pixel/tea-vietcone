<script setup lang="ts">
import BrandLogo from './BrandLogo.vue';
import TeaArt from '@/components/art/TeaArt.vue';
import Icon from '@/components/ui/Icon.vue';
</script>

<template>
  <footer class="bg-tea-900 text-white">
    <div class="container-page flex justify-between pt-10 sm:justify-around" aria-hidden="true">
      <TeaArt name="hat" :size="88" /><TeaArt name="pot" :size="88" /><TeaArt name="gift" :size="88" class="hidden sm:block" /><TeaArt name="bud" :size="88" />
    </div>
    <div class="container-page grid grid-cols-2 gap-x-6 gap-y-8 py-10 sm:py-14 lg:grid-cols-4">
      <div class="col-span-2 space-y-4 lg:col-span-1">
        <BrandLogo inverse />
        <p class="max-w-xs text-lg leading-relaxed font-medium">Chè Tân Cương chọn từ những đồi chè quanh hồ Núi Cốc, đóng gói tại Thái Nguyên và giao tận tay bạn.</p>
      </div>
      <div>
        <h2 class="mb-4 text-xl text-white">Mua sắm</h2>
        <ul class="space-y-2 text-sm">
          <li><RouterLink to="/san-pham" class="hover:underline underline-offset-4">Tất cả sản phẩm</RouterLink></li>
          <li><RouterLink to="/qua-bieu" class="hover:underline underline-offset-4">Chè làm quà biếu</RouterLink></li>
          <li><RouterLink to="/tu-van" class="hover:underline underline-offset-4">Nhờ trợ lý AI chọn chè</RouterLink></li>
          <li><RouterLink to="/tai-khoan/don-hang" class="hover:underline underline-offset-4">Tra cứu đơn hàng</RouterLink></li>
          <li><RouterLink to="/cach-pha-che" class="hover:underline underline-offset-4">Hướng dẫn pha và bảo quản</RouterLink></li>
        </ul>
      </div>
      <div>
        <h2 class="mb-4 text-xl text-white">Chính sách</h2>
        <ul class="space-y-2 text-sm">
          <li><RouterLink to="/chinh-sach/doi-tra" class="hover:underline underline-offset-4">Đổi trả và hoàn tiền</RouterLink></li>
          <li><RouterLink to="/chinh-sach/van-chuyen" class="hover:underline underline-offset-4">Giao hàng</RouterLink></li>
          <li><RouterLink to="/chinh-sach/thanh-toan" class="hover:underline underline-offset-4">Thanh toán</RouterLink></li>
          <li><RouterLink to="/chinh-sach/bao-mat" class="hover:underline underline-offset-4">Bảo mật thông tin</RouterLink></li>
        </ul>
      </div>
      <div class="col-span-2 lg:col-span-1">
        <h2 class="mb-4 text-xl text-white">Liên hệ</h2>
        <ul class="space-y-3 text-sm">
          <li class="flex gap-2"><Icon name="map" :size="18" class="mt-0.5 shrink-0" />Xã Tân Cương, Thái Nguyên</li>
          <li class="flex gap-2"><Icon name="phone" :size="18" class="mt-0.5 shrink-0" /><a href="tel:0379386955" class="hover:underline underline-offset-4">0379 386 955</a></li>
          <li class="flex gap-2"><Icon name="mail" :size="18" class="mt-0.5 shrink-0" /><a href="mailto:lienhe@cheviet.example" class="hover:underline underline-offset-4">lienhe@cheviet.example</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/20">
      <div class="container-page flex flex-col gap-2 py-5 text-xs text-white/80 sm:flex-row sm:justify-between">
        <p>© 2026 Chè Việt Tân Cương. Website đồ án tốt nghiệp, dữ liệu sản phẩm và giao dịch là dữ liệu thử nghiệm.</p>
        <p>Thanh toán: COD, chuyển khoản QR (SePay)</p>
      </div>
    </div>
  </footer>
</template>
