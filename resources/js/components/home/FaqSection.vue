<script setup lang="ts">
import Accordion from '@/components/ui/Accordion.vue';

/** Câu hỏi thường gặp, trả lời khớp với trang chính sách. */
const faqs = [
  { q: 'Phí giao hàng tính thế nào?', a: 'Miễn phí cho đơn từ 500.000 đ. Đơn dưới mức này tính phí theo khu vực, hiện rõ ở bước đặt hàng trước khi bạn xác nhận.' },
  { q: 'Tôi có thể trả tiền bằng cách nào?', a: 'Bạn trả tiền mặt khi nhận hàng, hoặc quét mã QR bằng ứng dụng ngân hàng. Đơn quét mã được xác nhận tự động khi tiền về.' },
  { q: 'Không ưng thì đổi trả ra sao?', a: 'Gửi yêu cầu trong 3 ngày kể từ khi nhận hàng, ngay ở trang chi tiết đơn. Gói chè chưa mở thì trả được cả khi bạn đổi ý; hàng lỗi hoặc sai mô tả thì kèm ảnh chụp.' },
  { q: 'Bảo quản chè thế nào cho lâu thơm?', a: 'Để nơi khô ráo, tránh nắng và mùi lạ. Mở gói rồi thì gấp kín hoặc cho vào hộp kín, nên uống hết trong 1 đến 2 tháng.' },
];
</script>

<template>
  <section class="bg-sun-500" aria-labelledby="faq-title">
    <div class="container-page grid gap-8 py-14 sm:py-20 lg:grid-cols-[1fr_2fr] lg:gap-16">
      <div class="flex items-start justify-between gap-6 lg:flex-col">
        <h2 id="faq-title" class="text-3xl sm:text-[2.6rem]">Câu hỏi thường gặp</h2>
        <img src="/images/cauhoitg.png" alt="" width="660" height="464" loading="lazy" class="h-auto w-28 shrink-0 sm:w-44 lg:w-72" />
      </div>
      <div class="space-y-4">
        <Accordion v-for="(f, i) in faqs" :key="f.q" :title="f.q" :open="i === 0" tone="sun">{{ f.a }}</Accordion>
      </div>
    </div>
  </section>
</template>
