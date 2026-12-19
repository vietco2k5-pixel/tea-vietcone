import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import OrderTimeline from './OrderTimeline.vue';

describe('OrderTimeline', () => {
  it('hiển thị nhãn tiếng Việt theo thứ tự thời gian', () => {
    const w = mount(OrderTimeline, {
      props: {
        history: [
          { from_status: 'pending_confirmation', to_status: 'confirmed', to_label: 'Đã xác nhận', note: null, created_at: '2026-12-24T11:00:00+07:00' },
          { from_status: null, to_status: 'pending_confirmation', to_label: 'Chờ xác nhận', note: 'Khách đặt hàng', created_at: '2026-12-24T10:00:00+07:00' },
        ],
      },
    });
    const items = w.findAll('li').map((li) => li.text());
    expect(items[0]).toContain('Chờ xác nhận');
    expect(items[1]).toContain('Đã xác nhận');
    expect(items[0]).toContain('Khách đặt hàng');
  });
});
