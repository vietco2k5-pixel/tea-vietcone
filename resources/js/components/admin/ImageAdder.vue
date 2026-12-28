<script setup lang="ts">
import { computed, ref } from 'vue';
import { api, firstError } from '@/api/client';
import { useUiStore } from '@/stores/ui';
import Icon from '@/components/ui/Icon.vue';
import { shrinkImage } from './shrinkImage';

/** Thêm ảnh từ máy (nhiều ảnh, kéo thả) hoặc từ kho ảnh. Ảnh từ máy được lưu vào kho rồi mới báo `add`. */
export interface LibraryImage { ref: string; name: string; url: string; used: number; deletable: boolean }
const props = defineProps<{ id: string; taken: string[] }>();
const emit = defineEmits<{ add: [LibraryImage] }>();

const ui = useUiStore();
const progress = ref<{ done: number; total: number } | null>(null);
const dragging = ref(false);
const failed = ref<string[]>([]);

async function upload(files: File[]) {
  if (!files.length || progress.value) return;
  failed.value = [];
  progress.value = { done: 0, total: files.length };
  for (const file of files) {
    try {
      const fd = new FormData();
      fd.append('image', await shrinkImage(file));
      const { data } = await api.post<{ data: LibraryImage }>('/admin/product-image-library', fd);
      emit('add', data);
    } catch (e) {
      failed.value.push(`${file.name}: ${firstError(e, 'image') ?? (e as Error).message}`);
    }
    progress.value.done++;
  }
  progress.value = null;
  if (open.value) loadLibrary();
}
function onPick(e: Event) {
  const input = e.target as HTMLInputElement;
  const files = [...(input.files ?? [])];
  input.value = '';
  upload(files);
}
function onDrop(e: DragEvent) {
  dragging.value = false;
  upload([...(e.dataTransfer?.files ?? [])]);
}

const open = ref(false);
const library = ref<LibraryImage[] | null>(null);
const query = ref('');
const rows = computed(() => (library.value ?? []).filter((i) => i.name.toLowerCase().includes(query.value.trim().toLowerCase())));
async function loadLibrary() {
  library.value = (await api.get<{ data: LibraryImage[] }>('/admin/product-image-library')).data;
}
function toggle() {
  open.value = !open.value;
  if (open.value) loadLibrary();
}
async function destroy(img: LibraryImage) {
  if (!window.confirm(`Xóa hẳn ảnh "${img.name}" khỏi kho? Không khôi phục được.`)) return;
  try {
    await api.delete(`/admin/product-image-library/${img.ref.replace('media:', '')}`);
    ui.toast('Đã xóa ảnh khỏi kho.');
  } catch (e) {
    ui.toast(firstError(e, 'image') ?? (e as Error).message, 'error');
  }
  loadLibrary();
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center gap-3 rounded-[10px] border-2 border-dashed p-4 transition-colors" :class="dragging ? 'border-tea-700 bg-leaf-50' : 'border-paper-200'"
      @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false" @drop.prevent="onDrop">
      <label class="btn-secondary cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-tea-700" :class="{ 'pointer-events-none opacity-60': progress }">
        <Icon name="plus" :size="18" />{{ progress ? `Đang tải ${progress.done + 1}/${progress.total}…` : 'Chọn ảnh từ máy' }}
        <input :id="`${props.id}-file`" type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" :disabled="!!progress" :data-test="`${props.id}-file`" @change="onPick" />
      </label>
      <button type="button" class="btn-ghost" :aria-expanded="open" :data-test="`${props.id}-library-toggle`" @click="toggle">{{ open ? 'Đóng kho ảnh' : 'Chọn từ kho ảnh' }}</button>
      <p class="text-xs text-ink-muted">Chọn nhiều ảnh cùng lúc hoặc kéo thả vào đây. JPG, PNG, WEBP; ảnh lớn được tự thu nhỏ.</p>
    </div>
    <ul v-if="failed.length" class="mt-2 text-sm text-danger" role="alert"><li v-for="f in failed" :key="f">{{ f }}</li></ul>

    <div v-if="open" class="mt-3 rounded-[10px] bg-leaf-50 p-4" :data-test="`${props.id}-library`">
      <input v-model="query" type="search" class="field max-w-xs" placeholder="Tìm theo tên ảnh" aria-label="Tìm ảnh theo tên" />
      <p v-if="library && !rows.length" class="mt-3 text-sm">Không có ảnh nào khớp.</p>
      <ul class="mt-3 grid max-h-96 grid-cols-[repeat(auto-fill,minmax(6.5rem,1fr))] gap-3 overflow-y-auto p-1">
        <li v-for="img in rows" :key="img.ref" class="text-xs">
          <button type="button" class="block w-full text-left disabled:opacity-50" :disabled="taken.includes(img.ref)" data-test="library-image" @click="emit('add', img)">
            <img :src="img.url" alt="" loading="lazy" class="aspect-square w-full rounded-[10px] bg-white object-cover ring-1 ring-paper-200 hover:ring-2 hover:ring-tea-700" />
            <span class="mt-1 block truncate font-medium">{{ img.name }}</span>
          </button>
          <span class="flex justify-between gap-1 text-ink-muted">
            {{ taken.includes(img.ref) ? 'Đã chọn' : img.used ? `${img.used} nơi dùng` : 'Chưa dùng' }}
            <button v-if="img.deletable && !taken.includes(img.ref)" type="button" class="text-danger hover:underline" :aria-label="`Xóa ảnh ${img.name} khỏi kho`" @click="destroy(img)">Xóa</button>
          </span>
        </li>
      </ul>
    </div>
  </div>
</template>
