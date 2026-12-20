// Hàm thuần cho công cụ đo tải: tóm tắt kết quả autocannon và dựng bảng Markdown.
export const MAX_CONNECTIONS = 20;
export const MAX_DURATION = 60;

export function summarize(r) {
  const requests = r.requests.total;
  return {
    requests,
    rps: Math.round(r.requests.average * 10) / 10,
    p50: r.latency.p50,
    p975: r.latency.p97_5,
    p99: r.latency.p99,
    errorRate: requests ? (r.errors + r.non2xx) / requests : 0,
  };
}

export function clampOptions(o, warn) {
  const out = { ...o };
  if (out.connections > MAX_CONNECTIONS) {
    warn(`Giảm số kết nối từ ${out.connections} xuống ${MAX_CONNECTIONS} (đo tải nhẹ).`);
    out.connections = MAX_CONNECTIONS;
  }
  if (out.duration > MAX_DURATION) {
    warn(`Giảm thời gian mỗi endpoint từ ${out.duration} xuống ${MAX_DURATION} giây.`);
    out.duration = MAX_DURATION;
  }
  return out;
}

const pct = (x) => `${(x * 100).toFixed(2).replace('.', ',')} %`;

export function toMarkdown(meta, rows) {
  const lines = [
    '# Đo tải nhẹ',
    '',
    `- Địa chỉ: ${meta.url} (${meta.label})`,
    `- Thời điểm: ${meta.at} (giờ Việt Nam)`,
    `- Tham số: ${meta.connections} kết nối đồng thời, ${meta.duration} giây cho mỗi endpoint, chạy lần lượt bằng autocannon`,
    '',
    '| Endpoint | Đường dẫn | Số request | Request/giây | p50 (ms) | p97,5 (ms) | p99 (ms) | Tỉ lệ lỗi |',
    '| --- | --- | --- | --- | --- | --- | --- | --- |',
    ...rows.map((r) => `| ${r.name} | \`${r.path}\` | ${r.requests} | ${r.rps} | ${r.p50} | ${r.p975} | ${r.p99} | ${pct(r.errorRate)} |`),
    '',
    'Tỉ lệ lỗi gồm lỗi kết nối và phản hồi không phải 2xx. autocannon báo các phân vị p50, p97,5 và p99 (không có p95).',
  ];
  return lines.join('\n') + '\n';
}
