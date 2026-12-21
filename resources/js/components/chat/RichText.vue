<script setup lang="ts">
import { computed } from 'vue';

/**
 * Hiển thị lời trợ lý với Markdown tối giản (đoạn, gạch đầu dòng "- " hoặc "• ", **đậm**).
 * Dựng bằng phần tử Vue (không chèn chuỗi HTML), nên nội dung từ AI không thể chèn HTML/script.
 */
const props = defineProps<{ text: string }>();

type Inline = { bold: boolean; text: string };
type Block = { kind: 'p'; parts: Inline[] } | { kind: 'ul'; items: Inline[][] };

function inline(s: string): Inline[] {
  const out: Inline[] = [];
  const re = /\*\*([^*]+)\*\*/g;
  let last = 0;
  let m: RegExpExecArray | null;
  while ((m = re.exec(s))) {
    if (m.index > last) out.push({ bold: false, text: s.slice(last, m.index) });
    out.push({ bold: true, text: m[1] });
    last = m.index + m[0].length;
  }
  if (last < s.length) out.push({ bold: false, text: s.slice(last) });
  return out;
}

const blocks = computed<Block[]>(() => {
  const res: Block[] = [];
  for (const raw of props.text.replace(/\r/g, '').split('\n')) {
    const line = raw.trim().replace(/^#{1,6}\s+/, '');
    const bullet = line.match(/^(?:[-*•]|\d+[.)])\s+(.*)$/);
    const prev = res[res.length - 1];
    if (bullet) {
      if (prev?.kind === 'ul') prev.items.push(inline(bullet[1]));
      else res.push({ kind: 'ul', items: [inline(bullet[1])] });
    } else if (line === '') {
      res.push({ kind: 'p', parts: [] });
    } else if (prev?.kind === 'p' && prev.parts.length) {
      prev.parts.push({ bold: false, text: '\n' }, ...inline(line));
    } else {
      res.push({ kind: 'p', parts: inline(line) });
    }
  }
  return res.filter((b) => (b.kind === 'p' ? b.parts.length > 0 : b.items.length > 0));
});
</script>

<template>
  <div class="space-y-2">
    <template v-for="(b, i) in blocks" :key="i">
      <p v-if="b.kind === 'p'" class="whitespace-pre-line">
        <template v-for="(p, j) in b.parts" :key="j"><strong v-if="p.bold" class="font-semibold">{{ p.text }}</strong><template v-else>{{ p.text }}</template></template>
      </p>
      <ul v-else class="list-disc space-y-1 pl-5">
        <li v-for="(it, j) in b.items" :key="j">
          <template v-for="(p, k) in it" :key="k"><strong v-if="p.bold" class="font-semibold">{{ p.text }}</strong><template v-else>{{ p.text }}</template></template>
        </li>
      </ul>
    </template>
  </div>
</template>
