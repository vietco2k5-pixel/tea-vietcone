<script setup lang="ts">
import { ref } from 'vue';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';

const ui = useUiStore();
const question = ref('');
const samples = ['Chè biếu bố mẹ khoảng 500 nghìn', 'Chè uống hằng ngày, vị đậm', 'Móc câu và nõn tôm khác gì nhau?'];

function ask(text = question.value) {
  ui.openChat(text.trim());
  question.value = '';
}
</script>

<template>
  <section class="relative isolate overflow-hidden bg-[#f6efdc]" data-test="hero">
    <img
      src="/images/hero.jpg"
      alt=""
      class="absolute inset-0 -z-10 size-full object-cover object-[center_30%]"
      fetchpriority="high"
    />
    <div class="absolute inset-x-0 top-0 -z-10 h-3/4 bg-gradient-to-b from-[#f6efdc] via-[#f6efdc]/85 to-transparent lg:hidden" aria-hidden="true" />
    <div class="absolute inset-y-0 left-0 -z-10 hidden w-3/5 bg-gradient-to-r from-[#f6efdc]/75 via-[#f6efdc]/35 to-transparent lg:block" aria-hidden="true" />

    <div class="container-page flex min-h-[640px] flex-col pt-14 pb-12 lg:min-h-[700px] lg:pt-20">
      <div class="max-w-2xl">
        <h1 class="text-4xl font-semibold sm:text-5xl lg:text-[3.6rem] lg:leading-[1.08]">Chè búp Tân Cương, hái sớm và sao tay trong ngày</h1>
        <p class="mt-5 max-w-xl text-lg text-ink/80">
          Móc câu, nõn tôm, chè đinh từ các đồi chè quanh hồ Núi Cốc. Có loại để uống mỗi sáng, có hộp để mang đi biếu.
        </p>
        <div class="mt-7 flex flex-wrap gap-3">
          <RouterLink to="/san-pham" class="btn-primary px-7 py-3" data-test="hero-shop">Mua ngay</RouterLink>
          <RouterLink to="/qua-bieu" class="btn border border-tea-900 bg-paper/70 px-7 py-3 text-tea-900 hover:bg-paper">Xem chè làm quà</RouterLink>
        </div>
      </div>

      <form
        class="mt-10 w-full max-w-xl rounded-[20px] lg:mt-auto bg-paper p-5 shadow-[0_20px_50px_-20px_rgba(20,42,29,0.55)] sm:p-6"
        data-test="hero-ask"
        @submit.prevent="ask()"
      >
        <label for="hero-question" class="flex items-center gap-2 font-display text-lg text-tea-900">
          <Icon name="leaf" :size="20" class="text-tea-500" />
          Chưa biết chọn loại nào? Hỏi trợ lý chè
        </label>
        <div class="mt-3 flex gap-2">
          <input
            id="hero-question"
            v-model="question"
            class="field flex-1 rounded-full"
            placeholder="Ví dụ: chè biếu thầy cô, vị dịu, dưới 300 nghìn"
            autocomplete="off"
          />
          <button type="submit" class="btn-primary shrink-0 px-4 sm:px-5" data-test="hero-ask-submit">
            <Icon name="chat" :size="18" /><span class="hidden sm:inline">Hỏi trợ lý AI</span><span class="sr-only sm:hidden">Hỏi trợ lý AI</span>
          </button>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
          <button
            v-for="s in samples"
            :key="s"
            type="button"
            class="rounded-full bg-leaf-100 px-3 py-1.5 text-sm text-tea-900 hover:bg-tea-300/60"
            @click="ask(s)"
          >
            {{ s }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>
