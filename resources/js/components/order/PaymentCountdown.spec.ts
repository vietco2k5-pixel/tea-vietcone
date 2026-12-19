import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import PaymentCountdown from './PaymentCountdown.vue';

describe('PaymentCountdown', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-24T10:00:00+07:00'));
  });
  afterEach(() => vi.useRealTimers());

  it('hiển thị 29:59 rồi phát expired đúng một lần', async () => {
    const w = mount(PaymentCountdown, { props: { expiresAt: '2026-12-24T10:30:00+07:00' } });
    await vi.advanceTimersByTimeAsync(1000);
    expect(w.text()).toContain('29:59');
    await vi.advanceTimersByTimeAsync(30 * 60 * 1000);
    expect(w.text()).toContain('00:00');
    await vi.advanceTimersByTimeAsync(5000);
    expect(w.emitted('expired')).toHaveLength(1);
  });
});
