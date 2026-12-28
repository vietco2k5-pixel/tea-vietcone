<script setup lang="ts">
/**
 * Logo và tên cửa hàng. `inverse` dùng trên nền xanh đậm.
 * Có file public/images/logo.(svg|png|webp|jpg) thì dùng ảnh đó (xem StaticImage::logo), chưa có thì vẽ một tôm hai lá.
 */
defineProps<{ inverse?: boolean }>();
const logo = document.querySelector<HTMLMetaElement>('meta[name="brand-logo"]')?.content;
</script>

<template>
  <RouterLink to="/" class="flex items-center gap-2 min-[400px]:gap-2.5" :class="inverse ? 'text-white' : 'text-tea-900'" aria-label="Chè Thái Nguyên – Trang chủ">
    <img v-if="logo" :src="logo" alt="" class="h-10 w-auto max-w-24 shrink-0 object-contain" />
    <svg v-else width="38" height="38" viewBox="0 0 40 40" class="size-8 shrink-0 min-[400px]:size-[38px]" aria-hidden="true">
      <circle cx="20" cy="20" r="20" fill="#ffcf1f" />
      <path d="M20 34c-.4-6-.4-10 0-15" stroke="#0a5a36" stroke-width="2.200" stroke-linecap="round" fill="none" />
      <path d="M19.600 25C12 25 7 20.500 5.600 13.500c8 0 13.600 4 14 11.500Z" fill="#0a5a36" />
      <path d="M20.400 24C27.500 23.600 32.800 19 34.400 11.800c-8 0-14 4.200-14 12.200Z" fill="#11734a" />
      <path d="M20 21.500c-4-4.500-4-11.500 0-17 4 5.500 4 12.500 0 17Z" fill="#c8341a" />
    </svg>
    <span class="font-display leading-none font-bold whitespace-nowrap" :class="logo ? 'max-[479px]:hidden' : 'max-[349px]:hidden'">
      <span class="block text-[1.05rem] tracking-tight min-[400px]:text-[1.3rem]">Chè Thái Nguyên</span>
      <span class="mt-0.5 hidden font-sans text-xs font-medium min-[400px]:block" :class="inverse ? 'text-sun-300' : 'text-ink-muted'">Thái Nguyên, Việt Nam</span>
    </span>
  </RouterLink>
</template>
