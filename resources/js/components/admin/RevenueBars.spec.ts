import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import RevenueBars from './RevenueBars.vue';

const data = Array.from({ length: 14 }, (_, i) => ({ date: `2026-12-${String(i + 6).padStart(2, '0')}`, revenue: i === 3 ? 0 : (i + 1) * 100000 }));

describe('RevenueBars', () => {
  it('vẽ một cột cho mỗi ngày có doanh thu và bỏ qua ngày 0 đ', () => {
    const w = mount(RevenueBars, { props: { data } });
    expect(w.findAll('path')).toHaveLength(13);
  });

  it('có bảng số liệu cho trình đọc màn hình', () => {
    const w = mount(RevenueBars, { props: { data } });
    expect(w.findAll('table tr')).toHaveLength(15);
    expect(w.find('table').text()).toContain('09/12');
  });

  it('hiện chú thích khi focus vào một ngày', async () => {
    const w = mount(RevenueBars, { props: { data } });
    expect(w.find('[data-test="bar-tip"]').exists()).toBe(false);
    await w.findAll('rect[tabindex="0"]')[1].trigger('focus');
    expect(w.find('[data-test="bar-tip"]').text()).toContain('200.000 đ');
  });

  it('không lỗi khi mọi ngày đều 0 đ', () => {
    const w = mount(RevenueBars, { props: { data: data.map((d) => ({ ...d, revenue: 0 })) } });
    expect(w.findAll('path')).toHaveLength(0);
  });
});
