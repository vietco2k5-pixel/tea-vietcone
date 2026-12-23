<script setup lang="ts">
/**
 * Hình minh họa phẳng nhiều màu, tự vẽ cho cửa hàng (búp chè, nón lá, ấm chén, xe giao, hộp quà, gói trả).
 * Chỉ để trang trí nên ẩn với trình đọc màn hình.
 */
defineProps<{ name: 'bud' | 'hat' | 'pot' | 'truck' | 'gift' | 'return'; size?: number }>();
</script>

<template>
  <svg :width="size ?? 72" :height="size ?? 72" viewBox="0 0 96 96" fill="none" aria-hidden="true">
    <g v-if="name === 'bud'">
      <path d="M48 92C47 74 47 60 48 44" stroke="#3b9a5f" stroke-width="5" stroke-linecap="round" />
      <path d="M47 62C28 62 12 50 8 30c20 0 36 10 39 32Z" fill="#11734a" />
      <path d="M49 58c18-1 34-13 39-34-20 0-37 11-39 34Z" fill="#3b9a5f" />
      <path d="M48 50C37 38 37 18 48 4c11 14 11 34 0 46Z" fill="#8cc63f" />
      <path d="M47 60C38 50 28 42 18 36M50 56c8-10 17-18 28-26M48 46V18" stroke="#fdfde9" stroke-width="2" stroke-linecap="round" opacity=".7" />
    </g>
    <g v-else-if="name === 'hat'">
      <path d="M48 14 90 60c-26 13-58 13-84 0L48 14Z" fill="#f3c978" />
      <path d="M48 14 90 60c-13 6-27 9-42 9.700V14Z" fill="#dfa94e" />
      <path d="M36 27.500c8 4 16 4 24 0M25 39.500c15 7 31 7 46 0M14 51.500c22 11 46 11 68 0" stroke="#a86e1d" stroke-width="2" stroke-linecap="round" />
      <path d="M26 66c2 14 10 22 22 22s20-8 22-22" stroke="#c8341a" stroke-width="4" stroke-linecap="round" />
    </g>
    <g v-else-if="name === 'pot'">
      <path d="M70 44c14-4 20 4 16 14-3 8-11 12-20 12" stroke="#c8341a" stroke-width="7" stroke-linecap="round" />
      <path d="M20 58C12 56 9 46 4 42l9-3c5 2 7 8 12 10" fill="#c8341a" />
      <path d="M18 48c0-8 12-14 28-14s28 6 28 14c0 20-10 32-28 32S18 68 18 48Z" fill="#c8341a" />
      <path d="M46 34c16 0 28 6 28 14 0 20-10 32-28 32V34Z" fill="#a82913" />
      <path d="M28 36c2-7 9-11 18-11s16 4 18 11c-10 4-26 4-36 0Z" fill="#ffcf1f" />
      <circle cx="46" cy="21" r="5" fill="#ffcf1f" />
      <path d="M34 58c6-10 18-10 24 0-6 8-18 8-24 0Z" fill="#fdfde9" />
      <path d="M36 58h20" stroke="#3b9a5f" stroke-width="2.500" />
      <path d="M22 86h48" stroke="#1f2456" stroke-width="5" stroke-linecap="round" />
    </g>
    <g v-else-if="name === 'truck'">
      <path d="M4 26h52v44H4z" fill="#11734a" />
      <path d="M56 38h18l16 18v14H56V38Z" fill="#ffcf1f" />
      <path d="M62 44h10l10 12H62V44Z" fill="#1f2456" />
      <path d="M30 60c-8-6-8-18 0-26 8 8 8 20 0 26Z" fill="#8cc63f" />
      <path d="M30 60V40" stroke="#fdfde9" stroke-width="2" stroke-linecap="round" />
      <path d="M4 70h86" stroke="#1f2456" stroke-width="5" stroke-linecap="round" />
      <g fill="#1f2456"><circle cx="24" cy="74" r="10" /><circle cx="72" cy="74" r="10" /></g>
      <g fill="#fdfde9"><circle cx="24" cy="74" r="4" /><circle cx="72" cy="74" r="4" /></g>
    </g>
    <g v-else-if="name === 'gift'">
      <path d="M12 44h72v42H12z" fill="#c8341a" />
      <path d="M48 44h36v42H48z" fill="#a82913" />
      <path d="M6 30h84v16H6z" fill="#e2502f" />
      <path d="M41 30h14v56H41z" fill="#ffcf1f" />
      <path d="M48 30C40 12 20 8 20 20c0 9 16 10 28 10Zm0 0c8-18 28-22 28-10 0 9-16 10-28 10Z" stroke="#ffcf1f" stroke-width="6" stroke-linejoin="round" />
    </g>
    <g v-else>
      <path d="M26 30h44v52a6 6 0 0 1-6 6H32a6 6 0 0 1-6-6V30Z" fill="#11734a" />
      <path d="M28 20h40v14H28z" fill="#ffcf1f" />
      <path d="M34 46h28v28H34z" fill="#fdfde9" />
      <path d="M48 70c-7-5-7-14 0-20 7 6 7 15 0 20Z" fill="#3b9a5f" />
      <path d="M12 58C4 34 18 10 44 8" stroke="#c8341a" stroke-width="6" stroke-linecap="round" />
      <path d="m38 0 10 8-9 9" stroke="#c8341a" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" />
    </g>
  </svg>
</template>
