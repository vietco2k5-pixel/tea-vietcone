<script setup lang="ts">
import { computed } from 'vue';
import { useCatalogStore } from '@/stores/catalog';
import TasteLeaves from '@/components/product/TasteLeaves.vue';

/** Bảng so sánh bốn dòng chè. Số liệu lấy từ hướng dẫn pha và vị đã ghi trong danh mục của cửa hàng. */
const catalog = useCatalogStore();
catalog.loadCategories();
const teas = [
  { type: 'moc_cau', name: 'Móc câu', bud: 'Cuộn cong như lưỡi câu', taste: 'Đậm, hậu ngọt sâu', astringency: 4, water: '85–90 °C', steep: '30–45 giây' },
  { type: 'dac_san', name: 'Đặc sản', bud: 'Sao suốt truyền thống', taste: 'Đậm vừa, hương cốm', astringency: 3, water: '85–90 °C', steep: '40 giây' },
  { type: 'non_tom', name: 'Nõn tôm', bud: 'Một tôm một lá non', taste: 'Dịu và thơm', astringency: 2, water: '80–85 °C', steep: '30 giây' },
  { type: 'dinh', name: 'Chè đinh', bud: 'Chỉ hái nõn nhỏ như đinh', taste: 'Dịu nhẹ, thanh', astringency: 1, water: '75–80 °C', steep: '40–60 giây' },
];
const cols = computed(() => teas.map((t) => ({ ...t, cat: catalog.categories.find((c) => c.image?.includes(`/${t.type}.`)) })));
const rows = [
  { key: 'bud', label: 'Búp chè' }, { key: 'taste', label: 'Vị' }, { key: 'astringency', label: 'Độ chát' }, { key: 'water', label: 'Nước pha' }, { key: 'steep', label: 'Hãm nước đầu' },
] as const;
</script>

<template>
  <section class="container-page py-14 sm:py-20" aria-labelledby="cmp-title">
    <h2 id="cmp-title" class="text-center text-3xl sm:text-[2.6rem]">Bạn hợp với loại chè nào?</h2>
    <div class="mt-9 overflow-x-auto rounded-[var(--radius-card)] border border-cham-900" tabindex="0" aria-label="Bảng so sánh các loại chè">
      <table class="w-full min-w-[720px] table-fixed text-center">
        <thead>
          <tr>
            <td class="w-32 sm:w-44" />
            <th v-for="(t, i) in cols" :key="t.type" scope="col" class="border-l border-paper-200 px-3 pt-6 pb-4 align-bottom font-normal" :class="{ 'bg-sun-200': i === 0 }">
              <img v-if="t.cat?.image" :src="t.cat.image" alt="" loading="lazy" class="mx-auto size-24 rounded-[var(--radius-card)] object-cover" />
              <component :is="t.cat ? 'RouterLink' : 'span'" :to="t.cat ? `/san-pham?category=${t.cat.slug}` : undefined" class="mt-3 block font-display text-xl font-bold text-tea-900" :class="{ 'hover:underline': t.cat }">{{ t.name }}</component>
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in rows" :key="r.key" class="border-t border-paper-200">
            <th scope="row" class="px-4 py-4 text-left font-semibold sm:px-6">{{ r.label }}</th>
            <td v-for="(t, i) in cols" :key="t.type" class="border-l border-paper-200 px-3 py-4" :class="{ 'bg-sun-200': i === 0 }">
              <TasteLeaves v-if="r.key === 'astringency'" :value="t.astringency" class="justify-center" />
              <template v-else>{{ t[r.key] }}</template>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
