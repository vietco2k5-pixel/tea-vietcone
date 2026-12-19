<script setup lang="ts">
import { computed, reactive, watch } from 'vue';
import { useRoute, useRouter, type LocationQueryRaw } from 'vue-router';
import { useCatalogStore } from '@/stores/catalog';
import { useAuthStore } from '@/stores/auth';
import { PACKAGING, TEA_TYPES } from '@/format';

/**
 * Bộ lọc danh sách sản phẩm, đồng bộ hai chiều với query string (FR-03):
 * F5 giữ nguyên bộ lọc, đổi bộ lọc thì về trang 1 và giữ từ khóa tìm kiếm.
 */
const route = useRoute();
const router = useRouter();
const catalog = useCatalogStore();
catalog.loadCategories();

defineProps<{ hideSort?: boolean }>();

const PRICE_PRESETS = [
  { value: '', label: 'Mọi mức giá' },
  { value: '-200000', label: 'Dưới 200.000 đ' },
  { value: '200000-500000', label: '200.000 – 500.000 đ' },
  { value: '500000-', label: 'Trên 500.000 đ' },
];
const WEIGHTS = [100, 200, 250, 500];
const SORTS = [
  { value: 'newest', label: 'Mới nhất' },
  { value: 'popular', label: 'Bán chạy' },
  { value: 'price_asc', label: 'Giá tăng dần' },
  { value: 'price_desc', label: 'Giá giảm dần' },
];
const auth = useAuthStore();
// "Phù hợp với bạn" dựa trên lịch sử xem và mua, nên chỉ hiện khi đã đăng nhập.
const sorts = computed(() => (auth.user ? [...SORTS, { value: 'for_you', label: 'Phù hợp với bạn' }] : SORTS));

const str = (v: unknown) => (typeof v === 'string' ? v : '');
const form = reactive({ category: '', tea_type: '', packaging: '', weight: '', price: '', in_stock: false, sort: 'newest' });

function fromQuery() {
  const q = route.query;
  form.category = str(q.category);
  form.tea_type = str(q.tea_type);
  form.packaging = str(q.packaging);
  form.weight = str(q.weight);
  const min = str(q.min_price);
  const max = str(q.max_price);
  form.price = min || max ? `${min}-${max}` : '';
  form.in_stock = q.in_stock === '1';
  form.sort = str(q.sort) || 'newest';
}
watch(() => route.query, fromQuery, { immediate: true });

function apply() {
  const keep: LocationQueryRaw = {};
  for (const k of ['q', 'purpose']) if (route.query[k]) keep[k] = route.query[k];
  const [min, max] = form.price ? form.price.split('-') : ['', ''];
  const next: Record<string, string> = {
    category: form.category,
    tea_type: form.tea_type,
    packaging: form.packaging,
    weight: form.weight,
    min_price: min ?? '',
    max_price: max ?? '',
    in_stock: form.in_stock ? '1' : '',
    sort: form.sort === 'newest' ? '' : form.sort,
  };
  const query: LocationQueryRaw = { ...keep };
  for (const [k, v] of Object.entries(next)) if (v) query[k] = v;
  router.replace({ query });
}

const active = computed(() => !!(form.category || form.tea_type || form.packaging || form.weight || form.price || form.in_stock));
function clear() {
  Object.assign(form, { category: '', tea_type: '', packaging: '', weight: '', price: '', in_stock: false });
  apply();
}
</script>

<template>
  <form class="space-y-4" aria-label="Bộ lọc sản phẩm" @submit.prevent @change="apply">
    <div>
      <label class="label" for="f-category">Danh mục</label>
      <select id="f-category" v-model="form.category" class="field" data-test="filter-category">
        <option value="">Tất cả danh mục</option>
        <option v-for="c in catalog.categories" :key="c.slug" :value="c.slug">{{ c.name }}</option>
      </select>
    </div>
    <div>
      <label class="label" for="f-type">Loại chè</label>
      <select id="f-type" v-model="form.tea_type" class="field" data-test="filter-tea_type">
        <option value="">Tất cả loại chè</option>
        <option v-for="(name, key) in TEA_TYPES" :key="key" :value="key">{{ name }}</option>
      </select>
    </div>
    <div>
      <label class="label" for="f-price">Khoảng giá</label>
      <select id="f-price" v-model="form.price" class="field" data-test="filter-price">
        <option v-for="p in PRICE_PRESETS" :key="p.value" :value="p.value">{{ p.label }}</option>
      </select>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label" for="f-weight">Khối lượng</label>
        <select id="f-weight" v-model="form.weight" class="field" data-test="filter-weight">
          <option value="">Tất cả</option>
          <option v-for="w in WEIGHTS" :key="w" :value="String(w)">{{ w }} g</option>
        </select>
      </div>
      <div>
        <label class="label" for="f-pack">Đóng gói</label>
        <select id="f-pack" v-model="form.packaging" class="field" data-test="filter-packaging">
          <option value="">Tất cả</option>
          <option v-for="(name, key) in PACKAGING" :key="key" :value="key">{{ name }}</option>
        </select>
      </div>
    </div>
    <label class="flex items-center gap-2 text-sm">
      <input v-model="form.in_stock" type="checkbox" class="size-4 accent-tea-700" data-test="filter-in_stock" />
      Chỉ hiện sản phẩm còn hàng
    </label>
    <div v-if="!hideSort">
      <label class="label" for="f-sort">Sắp xếp</label>
      <select id="f-sort" v-model="form.sort" class="field" data-test="filter-sort">
        <option v-for="s in sorts" :key="s.value" :value="s.value">{{ s.label }}</option>
      </select>
    </div>
    <button v-if="active" type="button" class="btn-ghost -ml-3 text-sm" @click="clear">Xóa bộ lọc</button>
  </form>
</template>
