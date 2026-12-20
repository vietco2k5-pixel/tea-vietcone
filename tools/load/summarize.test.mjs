import { test } from 'node:test';
import assert from 'node:assert/strict';
import { summarize, clampOptions, toMarkdown } from './lib.mjs';

const sample = {
  requests: { total: 1200, average: 40 },
  latency: { p50: 21, p97_5: 80, p99: 120, average: 25 },
  errors: 3,
  timeouts: 1,
  non2xx: 9,
  '2xx': 1188,
  duration: 30.02,
};

test('summarize lấy p50, p97,5, p99 và tỉ lệ lỗi', () => {
  const s = summarize(sample);
  assert.equal(s.requests, 1200);
  assert.equal(s.rps, 40);
  assert.equal(s.p50, 21);
  assert.equal(s.p975, 80);
  assert.equal(s.p99, 120);
  assert.equal(s.errorRate, (3 + 9) / 1200);
});

test('clampOptions giới hạn 20 kết nối và 60 giây', () => {
  const warnings = [];
  const o = clampOptions({ connections: 50, duration: 300 }, (w) => warnings.push(w));
  assert.equal(o.connections, 20);
  assert.equal(o.duration, 60);
  assert.equal(warnings.length, 2);
  assert.deepEqual(clampOptions({ connections: 10, duration: 30 }, () => {}), { connections: 10, duration: 30 });
});

test('toMarkdown ghi URL, tham số và một dòng cho mỗi endpoint', () => {
  const md = toMarkdown({ url: 'http://x', at: '20/12/2026 08:00', connections: 10, duration: 30, label: 'máy phát triển' },
    [{ name: 'Trang chủ', path: '/', ...summarize(sample) }]);
  assert.match(md, /http:\/\/x/);
  assert.match(md, /máy phát triển/);
  assert.match(md, /\| Trang chủ \| `\/` \| 1200 \| 40/);
  assert.match(md, /1,00 %/);
});
