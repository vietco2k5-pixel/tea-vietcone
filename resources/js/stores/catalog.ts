import { defineStore } from 'pinia';
import { ref } from 'vue';
import { api } from '@/api/client';
import type { Category } from '@/types';

export const useCatalogStore = defineStore('catalog', () => {
  const categories = ref<Category[]>([]);
  let loading: Promise<void> | null = null;

  function loadCategories() {
    loading ??= api
      .get<{ data: Category[] }>('/categories')
      .then((r) => {
        categories.value = r.data;
      })
      .catch(() => {
        loading = null;
      });
    return loading;
  }

  return { categories, loadCategories };
});
