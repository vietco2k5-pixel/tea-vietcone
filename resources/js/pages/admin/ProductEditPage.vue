<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api, ApiError } from '@/api/client';
import { money, PACKAGING, PRODUCT_STATUS, PURPOSE, TASTE, TEA_TYPES } from '@/format';
import { useUiStore } from '@/stores/ui';
import { useForm } from '@/composables/useForm';
import TextField from '@/components/form/TextField.vue';
import Icon from '@/components/ui/Icon.vue';

interface AdminVariant { id: number; sku: string; weight_g: number; packaging: string; price: number; compare_at_price: number | null; status: string; on_hand: number; reserved: number; available: number }
interface AdminProduct {
  id: number; category_id: number; name: string; slug: string; tea_type: string; origin: string; short_description: string | null; description: string | null;
  taste: string; astringency: number | null; purposes: string[]; brewing_guide: string | null; storage_guide: string | null; status: string; is_featured: boolean;
  images?: { id: number; url: string; alt: string | null; is_primary: boolean }[]; variants?: AdminVariant[];
}

const route = useRoute();
const router = useRouter();
const ui = useUiStore();
const id = computed(() => (route.params.id === 'moi' ? null : Number(route.params.id)));
const product = ref<AdminProduct | null>(null);
const categories = ref<{ id: number; name: string }[]>([]);

const blank = {
  category_id: '' as number | '', name: '', slug: '', tea_type: 'moc_cau', origin: 'Tân Cương, Thái Nguyên', short_description: '', description: '',
  taste: 'dam', astringency: 3 as number | null, purposes: ['uong_hang_ngay'] as string[], brewing_guide: '', storage_guide: '', status: 'draft', is_featured: false,
};
const { data, errors, message, busy, submit } = useForm({ ...blank });

async function load() {
  if (!id.value) {
    // Đặt giá trị mặc định trước khi tải danh mục để không ghi đè những gì người dùng đã gõ.
    Object.assign(data, blank);
    product.value = null;
  }
  categories.value = (await api.get<{ data: { id: number; name: string }[] }>('/admin/categories')).data;
  if (!id.value) {
    if (data.category_id === '') data.category_id = categories.value[0]?.id ?? '';
    return;
  }
  product.value = (await api.get<{ data: AdminProduct }>(`/admin/products/${id.value}`)).data;
  const p = product.value;
  Object.assign(data, {
    category_id: p.category_id, name: p.name, slug: p.slug, tea_type: p.tea_type, origin: p.origin, short_description: p.short_description ?? '',
    description: p.description ?? '', taste: p.taste, astringency: p.astringency, purposes: [...p.purposes], brewing_guide: p.brewing_guide ?? '',
    storage_guide: p.storage_guide ?? '', status: p.status, is_featured: p.is_featured,
  });
}
onMounted(load);
watch(id, load);

async function save() {
  const payload = { ...data, slug: data.slug || undefined };
  const r = await submit(() =>
    id.value ? api.patch<{ data: AdminProduct }>(`/admin/products/${id.value}`, payload) : api.post<{ data: AdminProduct }>('/admin/products', payload),
  );
  if (!r) return;
  ui.toast('Đã lưu sản phẩm.');
  if (!id.value) router.replace(`/quan-tri/san-pham/${r.data.id}`);
  else load();
}

/* Biến thể */
const variantForm = useForm({ sku: '', weight_g: 100, packaging: 'goi', price: 100000, compare_at_price: null as number | null, status: 'active' });
const editingVariant = ref<number | 'new' | null>(null);
function editVariant(v?: AdminVariant) {
  Object.assign(variantForm.data, v
    ? { sku: v.sku, weight_g: v.weight_g, packaging: v.packaging, price: v.price, compare_at_price: v.compare_at_price, status: v.status }
    : { sku: '', weight_g: 100, packaging: 'goi', price: 100000, compare_at_price: null, status: 'active' });
  variantForm.errors.value = {};
  editingVariant.value = v ? v.id : 'new';
}
async function saveVariant() {
  const vid = editingVariant.value;
  const payload = { ...variantForm.data, sku: variantForm.data.sku.toUpperCase(), compare_at_price: variantForm.data.compare_at_price || null };
  const ok = await variantForm.submit(async () => {
    if (vid === 'new') await api.post(`/admin/products/${id.value}/variants`, payload);
    else await api.patch(`/admin/variants/${vid}`, payload);
    return true;
  });
  if (ok) {
    editingVariant.value = null;
    ui.toast('Đã lưu biến thể.');
    load();
  }
}

/* Ảnh */
const uploading = ref(false);
async function upload(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0];
  if (!file || !id.value) return;
  const fd = new FormData();
  fd.append('image', file);
  fd.append('alt', data.name);
  uploading.value = true;
  try {
    await api.post(`/admin/products/${id.value}/images`, fd);
    ui.toast('Đã tải ảnh lên.');
    load();
  } catch (err) {
    ui.toast(err instanceof ApiError ? err.message : 'Không tải được ảnh.', 'error');
  } finally {
    uploading.value = false;
    (e.target as HTMLInputElement).value = '';
  }
}
/* Ảnh có sẵn trong repo (public/images/products) */
interface LibraryImage { path: string; name: string; url: string; used: number }
const library = ref<LibraryImage[] | null>(null);
const libraryOpen = ref(false);
const libraryQuery = ref('');
const libraryRows = computed(() => (library.value ?? []).filter((i) => i.name.toLowerCase().includes(libraryQuery.value.trim().toLowerCase())).sort((a, b) => Math.min(a.used, 1) - Math.min(b.used, 1)));
async function toggleLibrary() {
  libraryOpen.value = !libraryOpen.value;
  if (libraryOpen.value) library.value = (await api.get<{ data: LibraryImage[] }>('/admin/product-image-library')).data;
}
async function addFromLibrary(img: LibraryImage) {
  try {
    await api.post(`/admin/products/${id.value}/images`, { library: img.path, alt: data.name });
    img.used++;
    ui.toast('Đã thêm ảnh.');
    load();
  } catch (err) {
    ui.toast(err instanceof ApiError ? err.message : 'Không thêm được ảnh.', 'error');
  }
}
async function makePrimary(imageId: number) {
  await api.post(`/admin/images/${imageId}/primary`);
  load();
}
async function removeImage(imageId: number) {
  if (!window.confirm('Xóa ảnh này?')) return;
  await api.delete(`/admin/images/${imageId}`);
  load();
}
</script>

<template>
  <RouterLink to="/quan-tri/san-pham" class="text-sm text-tea-700 hover:underline">Danh sách sản phẩm</RouterLink>
  <h1 class="mt-1 text-3xl">{{ id ? data.name || 'Sản phẩm' : 'Thêm sản phẩm' }}</h1>

  <form class="card mt-6 grid gap-4 p-5 ring-1 ring-paper-200 sm:grid-cols-2 sm:p-6" novalidate @submit.prevent="save">
    <TextField id="name" v-model="data.name" label="Tên sản phẩm" :error="errors.name" required />
    <div>
      <label class="label" for="category_id">Danh mục</label>
      <select id="category_id" v-model="data.category_id" class="field" data-test="field-category_id">
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <p v-if="errors.category_id" class="field-error">{{ errors.category_id }}</p>
    </div>
    <div>
      <label class="label" for="tea_type">Loại chè</label>
      <select id="tea_type" v-model="data.tea_type" class="field"><option v-for="(l, k) in TEA_TYPES" :key="k" :value="k">{{ l }}</option></select>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div>
        <label class="label" for="taste">Vị</label>
        <select id="taste" v-model="data.taste" class="field"><option v-for="(l, k) in TASTE" :key="k" :value="k">{{ l }}</option></select>
      </div>
      <div>
        <label class="label" for="astringency">Độ chát (1–5)</label>
        <input id="astringency" v-model.number="data.astringency" type="number" min="1" max="5" class="field" />
      </div>
    </div>
    <TextField id="origin" v-model="data.origin" label="Xuất xứ" :error="errors.origin" />
    <TextField id="slug" v-model="data.slug" label="Đường dẫn (để trống để tự tạo)" :error="errors.slug" />
    <div class="sm:col-span-2">
      <TextField id="short_description" v-model="data.short_description" label="Mô tả ngắn" :error="errors.short_description" />
    </div>
    <div class="sm:col-span-2">
      <label class="label" for="description">Mô tả chi tiết</label>
      <textarea id="description" v-model="data.description" rows="4" class="field" />
    </div>
    <div>
      <label class="label" for="brewing_guide">Cách pha</label>
      <textarea id="brewing_guide" v-model="data.brewing_guide" rows="3" class="field" />
    </div>
    <div>
      <label class="label" for="storage_guide">Bảo quản</label>
      <textarea id="storage_guide" v-model="data.storage_guide" rows="3" class="field" />
    </div>
    <fieldset>
      <legend class="label">Mục đích</legend>
      <label v-for="(l, k) in PURPOSE" :key="k" class="mr-5 inline-flex items-center gap-2 text-sm">
        <input v-model="data.purposes" type="checkbox" :value="k" class="size-4 accent-tea-700" />{{ l }}
      </label>
    </fieldset>
    <div class="grid grid-cols-2 items-end gap-3">
      <div>
        <label class="label" for="status">Trạng thái</label>
        <select id="status" v-model="data.status" class="field" data-test="field-status"><option v-for="(l, k) in PRODUCT_STATUS" :key="k" :value="k">{{ l }}</option></select>
      </div>
      <label class="flex items-center gap-2 pb-3 text-sm"><input v-model="data.is_featured" type="checkbox" class="size-4 accent-tea-700" />Nổi bật</label>
    </div>
    <p v-if="message" class="field-error sm:col-span-2" role="alert">{{ message }}</p>
    <div class="sm:col-span-2"><button type="submit" class="btn-primary" :disabled="busy" data-test="product-save">Lưu sản phẩm</button></div>
  </form>

  <template v-if="product">
    <section class="mt-10" aria-labelledby="variants-title">
      <div class="flex items-center justify-between">
        <h2 id="variants-title" class="text-2xl">Biến thể</h2>
        <button class="btn-secondary" data-test="variant-new" @click="editVariant()"><Icon name="plus" :size="18" />Thêm biến thể</button>
      </div>
      <p v-if="!product.variants?.length" class="mt-2 text-sm text-sun-600">Sản phẩm cần ít nhất một biến thể đang bán để hiện trên cửa hàng.</p>
      <form v-if="editingVariant !== null" class="card mt-4 grid gap-3 p-5 ring-1 ring-paper-200 sm:grid-cols-3" novalidate @submit.prevent="saveVariant">
        <TextField id="sku" v-model="variantForm.data.sku" label="SKU" :error="variantForm.errors.value.sku" required />
        <div>
          <label class="label" for="weight_g">Khối lượng (g)</label>
          <input id="weight_g" v-model.number="variantForm.data.weight_g" type="number" min="1" class="field" data-test="field-weight_g" />
          <p v-if="variantForm.errors.value.weight_g" class="field-error">{{ variantForm.errors.value.weight_g }}</p>
        </div>
        <div>
          <label class="label" for="packaging">Đóng gói</label>
          <select id="packaging" v-model="variantForm.data.packaging" class="field"><option v-for="(l, k) in PACKAGING" :key="k" :value="k">{{ l }}</option></select>
        </div>
        <div>
          <label class="label" for="price">Giá bán (đ)</label>
          <input id="price" v-model.number="variantForm.data.price" type="number" min="1000" step="1000" class="field" data-test="field-price" />
          <p v-if="variantForm.errors.value.price" class="field-error">{{ variantForm.errors.value.price }}</p>
        </div>
        <div>
          <label class="label" for="compare_at_price">Giá gốc (không bắt buộc)</label>
          <input id="compare_at_price" v-model.number="variantForm.data.compare_at_price" type="number" min="0" step="1000" class="field" />
          <p v-if="variantForm.errors.value.compare_at_price" class="field-error">{{ variantForm.errors.value.compare_at_price }}</p>
        </div>
        <div>
          <label class="label" for="vstatus">Trạng thái</label>
          <select id="vstatus" v-model="variantForm.data.status" class="field"><option value="active">Đang bán</option><option value="inactive">Ngừng bán</option></select>
        </div>
        <p v-if="variantForm.message.value" class="field-error sm:col-span-3">{{ variantForm.message.value }}</p>
        <div class="flex gap-2 sm:col-span-3">
          <button type="submit" class="btn-primary" :disabled="variantForm.busy.value" data-test="variant-save">Lưu biến thể</button>
          <button type="button" class="btn-ghost" @click="editingVariant = null">Hủy</button>
        </div>
      </form>
      <div class="card mt-4 overflow-x-auto ring-1 ring-paper-200">
        <table class="w-full min-w-[560px] text-sm">
          <thead class="bg-leaf-50 text-left text-ink-muted"><tr><th class="px-4 py-3">SKU</th><th class="px-4 py-3">Quy cách</th><th class="px-4 py-3 text-right">Giá</th><th class="px-4 py-3 text-right">Tồn / Khả dụng</th><th class="px-4 py-3">Trạng thái</th><th /></tr></thead>
          <tbody class="divide-y divide-paper-200">
            <tr v-for="v in product.variants" :key="v.id">
              <td class="px-4 py-3 font-mono text-xs">{{ v.sku }}</td>
              <td class="px-4 py-3">{{ PACKAGING[v.packaging] }} {{ v.weight_g }}g</td>
              <td class="px-4 py-3 text-right tabular-nums">{{ money(v.price) }}</td>
              <td class="px-4 py-3 text-right tabular-nums">{{ v.on_hand }} / {{ v.available }}</td>
              <td class="px-4 py-3">{{ v.status === 'active' ? 'Đang bán' : 'Ngừng bán' }}</td>
              <td class="px-4 py-3 text-right">
                <button class="btn-ghost px-3 py-1" @click="editVariant(v)">Sửa</button>
                <RouterLink :to="`/quan-tri/ton-kho/${v.id}`" class="btn-ghost px-3 py-1">Kho</RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="mt-10" aria-labelledby="images-title">
      <h2 id="images-title" class="text-2xl">Ảnh sản phẩm</h2>
      <div class="mt-4 flex flex-wrap gap-4">
        <figure v-for="img in product.images" :key="img.id" class="w-36">
          <img :src="img.url" :alt="img.alt ?? ''" class="aspect-square w-full rounded-[10px] object-cover ring-1 ring-paper-200" :class="{ 'ring-2 ring-tea-700': img.is_primary }" />
          <figcaption class="mt-1 flex justify-between text-xs">
            <span v-if="img.is_primary" class="font-semibold text-tea-700">Ảnh chính</span>
            <button v-else class="text-tea-700 hover:underline" @click="makePrimary(img.id)">Đặt làm ảnh chính</button>
            <button class="text-danger hover:underline" @click="removeImage(img.id)">Xóa</button>
          </figcaption>
        </figure>
        <label class="flex aspect-square w-36 cursor-pointer flex-col items-center justify-center gap-1 rounded-[10px] border-2 border-dashed border-paper-200 text-sm text-ink-muted hover:border-tea-500">
          <Icon name="plus" :size="22" />{{ uploading ? 'Đang tải…' : 'Thêm ảnh' }}
          <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="uploading" @change="upload" />
        </label>
      </div>
      <p class="mt-2 text-xs text-ink-muted">JPG, PNG hoặc WEBP, tối đa 2 MB.</p>
      <button type="button" class="btn-secondary mt-4" :aria-expanded="libraryOpen" data-test="library-toggle" @click="toggleLibrary">{{ libraryOpen ? 'Đóng danh sách ảnh' : 'Chọn ảnh trong repo' }}</button>
      <div v-if="libraryOpen" class="card mt-4 p-5 ring-1 ring-paper-200" data-test="library">
        <p class="text-sm text-ink-muted">Ảnh trong thư mục public/images/products. Thêm ảnh mới vào đó, đẩy lên GitHub và deploy thì ảnh hiện ở đây.</p>
        <input v-model="libraryQuery" type="search" class="field mt-3 max-w-xs" placeholder="Tìm theo tên file" aria-label="Tìm ảnh theo tên file" />
        <p v-if="library && !libraryRows.length" class="mt-4 text-sm">Không có ảnh nào khớp.</p>
        <ul class="mt-4 grid max-h-[26rem] grid-cols-[repeat(auto-fill,minmax(7rem,1fr))] gap-3 overflow-y-auto p-1">
          <li v-for="img in libraryRows" :key="img.path">
            <button type="button" class="block w-full text-left text-xs" data-test="library-image" @click="addFromLibrary(img)">
              <img :src="img.url" alt="" loading="lazy" class="aspect-square w-full rounded-[10px] object-cover ring-1 ring-paper-200 hover:ring-2 hover:ring-tea-700" />
              <span class="mt-1 block truncate font-medium">{{ img.name }}</span>
              <span class="text-ink-muted">{{ img.used ? `${img.used} sản phẩm đang dùng` : 'Chưa dùng' }}</span>
            </button>
          </li>
        </ul>
      </div>
    </section>
  </template>
</template>
