<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import NotFoundPage from './NotFoundPage.vue';

/** Nội dung chính sách mẫu của cửa hàng (đồ án), khớp với quy trình nghiệp vụ trong tài liệu v2.0. */
const POLICIES: Record<string, { title: string; sections: { h: string; p: string }[] }> = {
  'doi-tra': {
    title: 'Chính sách đổi trả và hoàn tiền',
    sections: [
      { h: 'Thời hạn', p: 'Bạn có thể yêu cầu trả hàng trong vòng 3 ngày kể từ khi nhận hàng, ngay trong trang chi tiết đơn hàng.' },
      { h: 'Điều kiện', p: 'Sản phẩm lỗi, hư hỏng khi vận chuyển, giao sai loại hoặc sai khối lượng. Gói chè chưa mở hoặc kèm ảnh chụp tình trạng khi nhận.' },
      { h: 'Hoàn tiền', p: 'Đơn đã thanh toán MoMo hoặc VietQR được hoàn về đúng phương thức sau khi cửa hàng nhận lại hàng. Đơn COD được hoàn qua chuyển khoản.' },
    ],
  },
  'van-chuyen': {
    title: 'Chính sách giao hàng',
    sections: [
      { h: 'Phạm vi', p: 'Giao hàng toàn quốc qua đơn vị vận chuyển đối tác.' },
      { h: 'Phí giao hàng', p: 'Miễn phí cho đơn từ 500.000 đ. Đơn dưới mức này tính phí theo khu vực, hiển thị rõ ở bước thanh toán.' },
      { h: 'Giao không thành công', p: 'Nếu không liên lạc được người nhận, đơn được giao lại; sau lần thứ hai không thành công, đơn được hoàn về cửa hàng.' },
    ],
  },
  'thanh-toan': {
    title: 'Phương thức thanh toán',
    sections: [
      { h: 'Thanh toán khi nhận hàng (COD)', p: 'Bạn trả tiền mặt cho nhân viên giao hàng khi nhận.' },
      { h: 'Ví MoMo', p: 'Thanh toán trực tuyến qua ví MoMo; đơn được xác nhận ngay khi giao dịch thành công.' },
      { h: 'Chuyển khoản VietQR', p: 'Quét mã QR bằng ứng dụng ngân hàng; nội dung chuyển khoản có sẵn mã đơn để đối soát.' },
    ],
  },
  'bao-mat': {
    title: 'Chính sách bảo mật thông tin',
    sections: [
      { h: 'Thông tin thu thập', p: 'Họ tên, email, số điện thoại và địa chỉ giao hàng, chỉ dùng để xử lý đơn và chăm sóc khách hàng.' },
      { h: 'Bảo vệ dữ liệu', p: 'Mật khẩu được mã hóa một chiều. Cửa hàng không lưu thông tin thẻ hoặc tài khoản ngân hàng của bạn.' },
      { h: 'Trò chuyện với trợ lý', p: 'Nội dung trò chuyện được lưu để cải thiện tư vấn và bạn có thể xem lại trong tài khoản.' },
    ],
  },
};

const route = useRoute();
const policy = computed(() => POLICIES[route.params.slug as string]);
</script>

<template>
  <NotFoundPage v-if="!policy" />
  <article v-else class="container-page max-w-3xl py-14">
    <h1 class="text-4xl">{{ policy.title }}</h1>
    <section v-for="s in policy.sections" :key="s.h" class="mt-8">
      <h2 class="text-xl">{{ s.h }}</h2>
      <p class="mt-2 text-ink/80">{{ s.p }}</p>
    </section>
  </article>
</template>
