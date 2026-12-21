import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import RichText from './RichText.vue';

describe('RichText', () => {
  it('dựng đoạn, gạch đầu dòng và chữ đậm', () => {
    const w = mount(RichText, { props: { text: 'Mình gợi ý:\n- **Chè móc câu** 180.000 đ\n- Chè nõn tôm\n\nBạn chọn nhé.' } });
    expect(w.findAll('li')).toHaveLength(2);
    expect(w.find('strong').text()).toBe('Chè móc câu');
    expect(w.findAll('p').map((p) => p.text())).toEqual(['Mình gợi ý:', 'Bạn chọn nhé.']);
  });

  it('không chèn HTML từ nội dung AI', () => {
    const w = mount(RichText, { props: { text: '<img src=x onerror=alert(1)> **<b>x</b>**' } });
    expect(w.find('img').exists()).toBe(false);
    expect(w.find('b').exists()).toBe(false);
    expect(w.text()).toContain('<img src=x onerror=alert(1)>');
  });
});
