<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/api/client';
import StatCard from '@/components/admin/StatCard.vue';

interface Stats { products_active: number; variants_low_stock: number; customers_total: number; customers_new_7d: number; contact_messages_new: number }
const stats = ref<Stats | null>(null);
onMounted(async () => (stats.value = (await api.get<{ data: Stats }>('/admin/dashboard')).data));
</script>

<template>
  <h1 class="text-3xl">Tổng quan</h1>
  <p class="mt-1 text-ink-muted">Số liệu đơn hàng và doanh thu sẽ xuất hiện khi chức năng đặt hàng mở.</p>
  <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" data-test="dashboard-stats">
    <StatCard label="Sản phẩm đang bán" :value="stats?.products_active ?? null" icon="box" to="/quan-tri/san-pham?status=active" />
    <StatCard label="Biến thể sắp hết hàng" :value="stats?.variants_low_stock ?? null" icon="list" tone="warn" to="/quan-tri/ton-kho?low_stock=1" />
    <StatCard label="Khách hàng" :value="stats?.customers_total ?? null" icon="users" to="/quan-tri/khach-hang" />
    <StatCard label="Khách mới 7 ngày" :value="stats?.customers_new_7d ?? null" icon="user" />
    <StatCard label="Tin nhắn liên hệ mới" :value="stats?.contact_messages_new ?? null" icon="mail" tone="warn" to="/quan-tri/lien-he" />
  </div>
</template>
