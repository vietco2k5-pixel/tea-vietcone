import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { api } from '@/api/client';
import { useAuthStore } from './auth';

export const GUEST_KEY = 'cv_cart';

export interface CartLine {
  variant_id: number;
  product: { slug: string; name: string; image: string | null };
  label: string;
  sku: string;
  price: number;
  weight_g: number;
  quantity: number;
  available: number;
  max_quantity: number;
  purchasable: boolean;
}
export interface CartSummary {
  lines: CartLine[];
  subtotal: number;
  warnings: string[];
}
interface GuestItem {
  variantId: number;
  quantity: number;
}

function readGuest(): GuestItem[] {
  try {
    const raw = JSON.parse(localStorage.getItem(GUEST_KEY) ?? '[]');
    return Array.isArray(raw) ? raw.filter((i) => Number.isInteger(i?.variantId) && i.quantity > 0) : [];
  } catch {
    return [];
  }
}
function writeGuest(items: GuestItem[]) {
  if (items.length) localStorage.setItem(GUEST_KEY, JSON.stringify(items));
  else localStorage.removeItem(GUEST_KEY);
}
const toApi = (items: GuestItem[]) => items.map((i) => ({ variant_id: i.variantId, quantity: i.quantity }));

/** Giỏ hàng (FR-05): server khi đã đăng nhập, localStorage khi là khách vãng lai. */
export const useCartStore = defineStore('cart', () => {
  const lines = ref<CartLine[]>([]);
  const subtotal = ref(0);
  const warnings = ref<string[]>([]);
  const loaded = ref(false);
  const count = computed(() => lines.value.reduce((n, l) => n + l.quantity, 0));
  const purchasable = computed(() => lines.value.length > 0 && lines.value.every((l) => l.purchasable));

  const loggedIn = () => !!useAuthStore().user;

  function apply(s: CartSummary) {
    lines.value = s.lines;
    subtotal.value = s.subtotal;
    warnings.value = s.warnings;
    loaded.value = true;
  }

  async function load() {
    if (loggedIn()) apply((await api.get<{ data: CartSummary }>('/cart')).data);
    else {
      const items = readGuest();
      if (!items.length) apply({ lines: [], subtotal: 0, warnings: [] });
      else apply((await api.post<{ data: CartSummary }>('/cart/preview', { items: toApi(items) })).data);
    }
  }

  async function setQuantity(variantId: number, quantity: number) {
    if (loggedIn()) {
      apply((await api.put<{ data: CartSummary }>(`/cart/items/${variantId}`, { quantity })).data);
      return;
    }
    const items = readGuest().filter((i) => i.variantId !== variantId);
    if (quantity > 0) items.push({ variantId, quantity });
    writeGuest(items);
    await load();
  }

  async function add(variantId: number, quantity = 1) {
    const current = loggedIn()
      ? (lines.value.find((l) => l.variant_id === variantId)?.quantity ?? 0)
      : (readGuest().find((i) => i.variantId === variantId)?.quantity ?? 0);
    if (!loggedIn()) {
      const items = readGuest();
      const hit = items.find((i) => i.variantId === variantId);
      if (hit) hit.quantity = current + quantity;
      else items.push({ variantId, quantity });
      writeGuest(items);
      await load();
      return;
    }
    await setQuantity(variantId, current + quantity);
  }

  async function remove(variantId: number) {
    if (loggedIn()) apply((await api.delete<{ data: CartSummary }>(`/cart/items/${variantId}`)).data);
    else await setQuantity(variantId, 0);
  }

  /** Gọi ngay sau khi đăng nhập/đăng ký: gộp giỏ trình duyệt vào giỏ tài khoản. */
  async function mergeGuest() {
    const items = readGuest();
    if (!items.length) return load();
    apply((await api.post<{ data: CartSummary }>('/cart/merge', { items: toApi(items) })).data);
    writeGuest([]);
  }

  function reset() {
    apply({ lines: [], subtotal: 0, warnings: [] });
  }

  return { lines, subtotal, warnings, loaded, count, purchasable, load, add, setQuantity, remove, mergeGuest, reset };
});
