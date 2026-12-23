<script setup lang="ts">
import HillScene from '@/components/art/HillScene.vue';

defineProps<{ title: string; subtitle?: string }>();
</script>

<template>
  <div class="relative overflow-hidden">
    <HillScene class="hidden lg:absolute lg:inset-y-0 lg:right-0 lg:block lg:h-full lg:w-1/2" />
    <div class="container-page relative py-10 sm:py-14 lg:min-h-[720px]">
      <div class="mx-auto w-full max-w-md lg:mx-0">
        <h1 class="text-4xl sm:text-5xl">{{ title }}</h1>
        <p v-if="subtitle" class="mt-2 text-ink-muted">{{ subtitle }}</p>
        <div class="mt-7"><slot /></div>
      </div>
    </div>
  </div>
</template>
