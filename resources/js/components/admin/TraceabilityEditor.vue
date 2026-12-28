<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import { filledCount, TRACE_SCHEMA, toTraceForm, type TraceData, type TraceForm } from '@/traceability';
import Icon from '@/components/ui/Icon.vue';
import ImageAdder, { type LibraryImage } from './ImageAdder.vue';

/** Form truy xuất nguồn gốc của sản phẩm. Ô để trống thì không hiện ở cửa hàng. */
const form = defineModel<TraceForm>({ required: true });
const urls = defineModel<Record<string, string>>('urls', { required: true });
const props = defineProps<{ productId: number | null; errors: Record<string, string> }>();
const ui = useUiStore();

const others = ref<{ id: number; name: string }[]>([]);
onMounted(async () => {
  const rows = (await api.get<{ data: { id: number; name: string }[] }>('/admin/products')).data;
  others.value = rows.filter((p) => p.id !== props.productId);
});
/* Cơ sở và vùng trồng thường giống nhau giữa các sản phẩm nên cho chép lại thay vì gõ lại. */
async function copyFrom(e: Event) {
  const select = e.target as HTMLSelectElement;
  const id = select.value;
  select.value = '';
  if (!id) return;
  const { data } = await api.get<{ data: { name: string; traceability: TraceData | null; traceability_images: Record<string, string> } }>(`/admin/products/${id}`);
  if (!data.traceability) return ui.toast(`${data.name} chưa có thông tin truy xuất.`, 'error');
  if (TRACE_SCHEMA.some((s) => filledCount(form.value.sections[s.key])) && !window.confirm('Thay toàn bộ thông tin truy xuất đang nhập?')) return;
  urls.value = { ...urls.value, ...data.traceability_images };
  form.value = toTraceForm(data.traceability);
  ui.toast(`Đã chép từ ${data.name}. Kiểm tra lại rồi bấm Lưu sản phẩm.`);
}

function addImage(key: string, img: LibraryImage) {
  const list = form.value.sections[key].images;
  if (list.includes(img.ref)) return;
  if (list.length >= 8) return ui.toast('Mỗi mục có tối đa 8 ảnh.', 'error');
  urls.value = { ...urls.value, [img.ref]: img.url };
  list.push(img.ref);
}
const sectionErrors = (key: string) => Object.entries(props.errors).filter(([k]) => k.startsWith(`traceability.${key}.`) || k === `traceability.${key}`).map(([, v]) => v);
</script>

<template>
  <div>
    <div class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h2 class="text-2xl">Truy xuất nguồn gốc</h2>
        <p class="mt-1 max-w-xl text-sm text-ink-muted">Khách xem các mục này ở trang sản phẩm, thay cho phần mô tả. Ô để trống thì không hiện.</p>
      </div>
      <label v-if="others.length" class="text-sm">
        <span class="label">Chép từ sản phẩm khác</span>
        <select class="field" data-test="trace-copy" @change="copyFrom">
          <option value="">Chọn sản phẩm</option>
          <option v-for="p in others" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </label>
    </div>

    <div class="mt-4 space-y-3">
      <details v-for="s in TRACE_SCHEMA" :key="s.key" class="group rounded-[10px] ring-1 ring-paper-200" :open="sectionErrors(s.key).length > 0 || undefined">
        <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3 font-semibold [&::-webkit-details-marker]:hidden" :data-test="`trace-${s.key}`">
          <Icon :name="s.icon" :size="20" class="text-tea-700" />{{ s.title }}
          <span class="ml-auto text-sm font-normal text-ink-muted">{{ filledCount(form.sections[s.key]) ? `Đã điền ${filledCount(form.sections[s.key])} ô` : 'Chưa điền' }}</span>
          <Icon name="chevron" :size="18" class="group-open:rotate-180" />
        </summary>
        <div class="grid gap-4 border-t border-paper-200 p-4 sm:grid-cols-2">
          <ul v-if="sectionErrors(s.key).length" class="field-error sm:col-span-2" role="alert"><li v-for="e in sectionErrors(s.key)" :key="e">{{ e }}</li></ul>
          <div v-for="f in s.fields" :key="f.key" :class="{ 'sm:col-span-2': f.map }">
            <label class="label" :for="`trace-${s.key}-${f.key}`">{{ f.label }}</label>
            <input :id="`trace-${s.key}-${f.key}`" v-model="form.sections[s.key].fields[f.key]" class="field" maxlength="300" :placeholder="f.hint" />
          </div>
          <div v-if="s.steps" class="sm:col-span-2">
            <label class="label" :for="`trace-${s.key}-steps`">{{ s.steps }} (mỗi dòng một bước)</label>
            <textarea :id="`trace-${s.key}-steps`" v-model="form.sections[s.key].steps" rows="5" class="field" />
          </div>
          <div class="sm:col-span-2">
            <label class="label" :for="`trace-${s.key}-note`">Mô tả thêm</label>
            <textarea :id="`trace-${s.key}-note`" v-model="form.sections[s.key].note" rows="3" maxlength="2000" class="field" />
          </div>
          <div class="sm:col-span-2">
            <p class="label">Ảnh</p>
            <ul v-if="form.sections[s.key].images.length" class="mb-3 flex flex-wrap gap-3">
              <li v-for="(r, i) in form.sections[s.key].images" :key="r" class="w-28 text-xs">
                <img :src="urls[r]" alt="" class="aspect-[4/3] w-full rounded-[10px] object-cover ring-1 ring-paper-200" />
                <button type="button" class="mt-1 text-danger hover:underline" @click="form.sections[s.key].images.splice(i, 1)">Gỡ ảnh</button>
              </li>
            </ul>
            <ImageAdder :id="`trace-${s.key}`" :taken="form.sections[s.key].images" @add="addImage(s.key, $event)" />
          </div>
        </div>
      </details>
      <div>
        <label class="label" for="trace-certificates">Chứng nhận (mỗi dòng một chứng nhận)</label>
        <textarea id="trace-certificates" v-model="form.certificates" rows="2" class="field" placeholder="VietGAP" />
        <p v-if="errors['traceability.certificates']" class="field-error">{{ errors['traceability.certificates'] }}</p>
      </div>
    </div>
  </div>
</template>
