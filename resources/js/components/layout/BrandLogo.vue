<script setup lang="ts">
/** Dấu hiệu một tôm hai lá và tên cửa hàng. `inverse` dùng trên nền xanh đậm. */
defineProps<{ inverse?: boolean }>();
</script>

<template>
  <RouterLink to="/" class="flex items-center gap-2.5" :class="inverse ? 'text-white' : 'text-tea-900'" aria-label="Chè Việt Tân Cương – Trang chủ">
    <svg width="38" height="38" viewBox="0 0 40 40" aria-hidden="true">
      <circle cx="20" cy="20" r="20" fill="#ffcf1f" />
      <path d="M20 34c-.4-6-.4-10 0-15" stroke="#0a5a36" stroke-width="2.200" stroke-linecap="round" fill="none" />
      <path d="M19.600 25C12 25 7 20.500 5.600 13.500c8 0 13.600 4 14 11.500Z" fill="#0a5a36" />
      <path d="M20.400 24C27.500 23.600 32.800 19 34.400 11.800c-8 0-14 4.200-14 12.200Z" fill="#11734a" />
      <path d="M20 21.500c-4-4.500-4-11.500 0-17 4 5.500 4 12.500 0 17Z" fill="#c8341a" />
    </svg>
    <span class="font-display leading-none font-bold">
      <span class="block text-[1.45rem] tracking-tight">Chè Việt</span>
      <span class="mt-0.5 hidden font-sans text-xs font-medium min-[400px]:block" :class="inverse ? 'text-sun-300' : 'text-ink-muted'">Tân Cương, Thái Nguyên</span>
    </span>
  </RouterLink>
</template>
