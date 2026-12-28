<script setup lang="ts">
/**
 * Cảnh đồi chè Thái Nguyên lúc sáng sớm: núi Tam Đảo, mặt trời, các luống chè và người hái chè đội nón lá.
 * Luống chè là nét đứt đầu tròn chạy theo sườn đồi nên phóng to không vỡ hình.
 */
withDefaults(defineProps<{ align?: string }>(), { align: 'xMaxYMax slice' });

const rows = (n: number, gap: number) => Array.from({ length: n }, (_, i) => i * gap);
</script>

<template>
  <svg viewBox="0 0 1600 900" :preserveAspectRatio="align" aria-hidden="true">
    <rect width="1600" height="900" fill="#ffd83d" />
    <circle cx="1090" cy="285" r="92" fill="#f0582b" />
    <path d="M0 420 170 300l120 60 190-150 210 170 150-80 190 130 190-150 180 110 200-90v600H0Z" fill="#7cc4a8" />
    <path d="M0 470 240 380l230 90 260-110 280 110 250-80 340 80v430H0Z" fill="#46a183" />

    <path d="M0 560C260 440 520 470 800 540s520 40 800-60v420H0Z" fill="#63b04b" />
    <g fill="none" stroke="#4a9a3c" stroke-width="17" stroke-linecap="round" stroke-dasharray="0 21">
      <path v-for="r in rows(5, 26)" :key="r" :transform="`translate(0 ${r + 20})`" d="M0 560C260 440 520 470 800 540s520 40 800-60" />
    </g>

    <path d="M0 610c240 60 520-60 820 10s520 50 780-40v320H0Z" fill="#2c8c48" />
    <g fill="none" stroke="#1f773b" stroke-width="25" stroke-linecap="round" stroke-dasharray="0 30">
      <path v-for="r in rows(5, 38)" :key="r" :transform="`translate(0 ${r + 28})`" d="M0 610c240 60 520-60 820 10s520 50 780-40" />
    </g>

    <!-- Người hái chè ở lưng đồi -->
    <g transform="translate(1395 520) scale(.72)">
      <path d="M-58 210c-4-70 10-120 58-120s66 50 62 120Z" fill="#1f2456" />
      <path d="M-40 116c-26 24-44 40-66 46l8 18c30-6 60-24 78-44Z" fill="#2b3372" />
      <circle cx="0" cy="66" r="26" fill="#e9ad7c" />
      <path d="M0-4 76 62c-44 18-108 18-152 0Z" fill="#f3c978" />
      <path d="M0-4 76 62C54 71 28 75 0 75Z" fill="#dfa94e" />
      <path d="M34 120h64l-10 78H44Z" fill="#c98a3a" />
      <path d="M36 122c4-22 16-26 30-26s28 4 30 26Z" fill="#8cc63f" />
    </g>

    <path d="M0 440c230-62 480-24 720 90s500 160 880 82v288H0Z" fill="#0a5a36" />
    <g fill="none" stroke="#0e6b41" stroke-width="40" stroke-linecap="round" stroke-dasharray="0 48">
      <path v-for="r in rows(7, 58)" :key="r" :transform="`translate(0 ${r + 44})`" d="M0 440c230-62 480-24 720 90s500 160 880 82" />
    </g>

    <!-- Người hái chè gần nhất -->
    <g transform="translate(1180 520)">
      <path d="M-78 290c-10-110 14-184 74-184s92 70 84 184Z" fill="#c8341a" />
      <path d="M-6 106c60 0 94 70 86 184H20Z" fill="#a82913" />
      <path d="M-52 150c-34 26-62 40-98 46l8 28c48-4 92-26 118-54Z" fill="#dd4a2b" />
      <path d="M-150 196c-14-2-22 2-26 10s6 20 34 18Z" fill="#e9ad7c" />
      <path d="M-176 204c-22-20-24-38-14-54 14 12 20 32 14 54Zm0 0c-26 0-40-8-46-24 20-4 38 6 46 24Z" fill="#8cc63f" />
      <path d="M-34 82h52v32c-14 12-38 12-52 0Z" fill="#d99a68" />
      <circle cx="-10" cy="70" r="36" fill="#e9ad7c" />
      <path d="M-46 62c0-26 14-38 36-38s38 14 38 40l-8 26c-6-24-22-34-66-28Z" fill="#1b201c" />
      <path d="M-10-38 96 56C36 82-56 82-116 56Z" fill="#f3c978" />
      <path d="M-10-38 96 56C66 69 28 76-10 76Z" fill="#dfa94e" />
      <path d="M-40-11c18 9 42 9 60 0M-66 12c34 16 78 16 112 0M-92 35c50 23 114 23 164 0" fill="none" stroke="#a86e1d" stroke-width="3" stroke-linecap="round" />
      <path d="M44 150h104l-14 128H60Z" fill="#c98a3a" />
      <path d="M52 176h88M55 204h82M58 232h76" stroke="#a86e1d" stroke-width="5" />
      <path d="M46 152c6-38 26-46 50-46s46 10 50 46Z" fill="#8cc63f" />
      <path d="M66 140c4-14 10-20 18-22M96 142c0-14 4-22 12-26M120 144c0-10 4-16 8-20" stroke="#3b9a5f" stroke-width="5" stroke-linecap="round" />
      <path d="M6 112c14 40 30 60 62 70" fill="none" stroke="#ffcf1f" stroke-width="9" stroke-linecap="round" />
    </g>

    <!-- Luống chè gần nhất, che chân người hái -->
    <path d="M0 780c300-60 620-40 900 10s480 30 700-20v130H0Z" fill="#06341f" />
    <g fill="none" stroke="#0a4a2c" stroke-width="58" stroke-linecap="round" stroke-dasharray="0 68">
      <path d="M-20 796c300-60 620-40 920 8s480 30 720-20" />
      <path d="M-50 868c300-60 620-40 950 8s480 30 720-20" />
    </g>
  </svg>
</template>
