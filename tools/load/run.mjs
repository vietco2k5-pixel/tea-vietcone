// Đo tải nhẹ các trang công khai. Dùng: npm run load -- --url <gốc> [--duration 30] [--connections 10] [--slug che-moc-cau-gia-dinh] [--label "..."] [--out file.md]
import autocannon from 'autocannon';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname } from 'node:path';
import { parseArgs } from 'node:util';
import { summarize, clampOptions, toMarkdown } from './lib.mjs';

const { values } = parseArgs({
  options: {
    url: { type: 'string' },
    duration: { type: 'string', default: '30' },
    connections: { type: 'string', default: '10' },
    label: { type: 'string', default: '' },
    slug: { type: 'string', default: '' },
    out: { type: 'string', default: 'bao-cao/so-lieu/tai.md' },
  },
});
if (!values.url) {
  console.error('Thiếu --url');
  process.exit(1);
}
const base = values.url.replace(/\/$/, '');
const opts = clampOptions({ connections: Number(values.connections), duration: Number(values.duration) }, (w) => console.warn(w));

const first = values.slug ? null : await fetch(`${base}/api/v1/products?q=moc+cau&per_page=1`).then((r) => r.json());
const slug = values.slug || first?.data?.[0]?.slug;
if (!slug) {
  console.error('Không lấy được sản phẩm đầu tiên từ /api/v1/products');
  process.exit(1);
}

const scenarios = JSON.parse(readFileSync(new URL('./scenarios.json', import.meta.url), 'utf8'));
const rows = [];
for (const s of scenarios) {
  const path = s.path.replace('{slug}', slug);
  process.stdout.write(`${s.name} ${path} ... `);
  const r = await autocannon({ url: base + path, connections: opts.connections, duration: opts.duration, headers: { Accept: s.path === '/' ? 'text/html' : 'application/json' } });
  const sum = summarize(r);
  console.log(`${sum.rps} req/s, p97,5 ${sum.p975} ms, lỗi ${(sum.errorRate * 100).toFixed(2)} %`);
  rows.push({ name: s.name, path, ...sum });
}

const at = new Date().toLocaleString('vi-VN', { timeZone: 'Asia/Ho_Chi_Minh' });
mkdirSync(dirname(values.out), { recursive: true });
writeFileSync(values.out, toMarkdown({ url: base, at, label: values.label || 'không ghi', ...opts }, rows));
console.log(`Đã ghi ${values.out}`);
