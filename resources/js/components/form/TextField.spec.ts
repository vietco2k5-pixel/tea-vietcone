import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import TextField from './TextField.vue';

describe('TextField', () => {
  it('ô mật khẩu có nút con mắt đổi giữa ẩn và hiện', async () => {
    const w = mount(TextField, { props: { id: 'password', label: 'Mật khẩu', type: 'password' } });
    const input = w.get('input');
    const toggle = w.get('[data-test="toggle-password"]');
    expect(input.attributes('type')).toBe('password');
    expect(toggle.attributes('aria-label')).toBe('Hiện mật khẩu');

    await toggle.trigger('click');
    expect(input.attributes('type')).toBe('text');
    expect(toggle.attributes('aria-label')).toBe('Ẩn mật khẩu');
    expect(toggle.attributes('aria-pressed')).toBe('true');

    await toggle.trigger('click');
    expect(input.attributes('type')).toBe('password');
  });

  it('ô thường không có nút con mắt', () => {
    const w = mount(TextField, { props: { id: 'email', label: 'Email', type: 'email' } });
    expect(w.find('[data-test="toggle-email"]').exists()).toBe(false);
    expect(w.get('input').attributes('type')).toBe('email');
  });
});
