<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>();
</script>

<template>
  <div class="relative overflow-hidden">
    <div class="tea-rows absolute inset-x-0 top-0 h-40" aria-hidden="true" />
    <div class="container-page relative flex justify-center py-14 sm:py-20">
      <div class="card w-full max-w-md p-6 shadow-[0_20px_50px_-30px_rgba(20,42,29,0.5)] sm:p-9">
        <h1 class="text-3xl">{{ title }}</h1>
        <p v-if="subtitle" class="mt-2 text-ink-muted">{{ subtitle }}</p>
        <div class="mt-7"><slot /></div>
      </div>
    </div>
  </div>
</template>
