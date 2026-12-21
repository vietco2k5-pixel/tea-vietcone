import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';
import ActionCard from './ActionCard.vue';
import { useAdvisorStore, type ActionCard as Card } from '@/stores/advisor';

const base: Card = {
  type: 'action',
  id: 7,
  kind: 'place_order',
  kind_label: 'Đặt hàng',
  status: 'awaiting_confirmation',
  status_label: 'Chờ bạn xác nhận',
  expires_at: null,
  preview: {
    lines: [{ variant_id: 1, name: 'Chè móc câu', label: 'Gói 200g', quantity: 2, price: 100000, line_total: 200000 }],
    subtotal: 200000, shipping_fee: 15000, total: 215000, payment_method: 'vietqr', payment_method_label: 'Chuyển khoản QR', recipient: 'An', province: 'Thái Nguyên',
  },
  review_reasons: [],
  message: null,
  order: null,
};
const executed: Card = {
  ...base,
  status: 'executed',
  status_label: 'Đã thực hiện',
  order: {
    code: 'CV261221ABCD', status: 'pending_payment', status_label: 'Chờ thanh toán', payment_method: 'vietqr', payment_method_label: 'Chuyển khoản QR',
    payment_status: 'pending', payment_status_label: 'Đang chờ', total: 215000, url: '/tai-khoan/don-hang/CV261221ABCD',
    qr: { image_url: 'https://qr.sepay.vn/img?acc=1&des=CV261221ABCD', amount: 215000, content: 'CV261221ABCD', expires_at: null, pay_url: '/thanh-toan/CV261221ABCD' },
  },
};
const json = (body: unknown) => new Response(JSON.stringify(body), { status: 200, headers: { 'Content-Type': 'application/json' } });
const stubs = { global: { stubs: { RouterLink: RouterLinkStub } } };

describe('ActionCard', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    vi.restoreAllMocks();
  });

  it('hiện đơn dự kiến với tổng tiền và nút xác nhận', () => {
    const w = mount(ActionCard, { props: { card: base }, ...stubs });
    expect(w.find('[data-test="action-total"]').text()).toContain('215.000');
    expect(w.find('[data-test="action-confirm"]').text()).toContain('Xác nhận đặt hàng');
    expect(w.find('[data-test="action-qr"]').exists()).toBe(false);
  });

  it('bấm xác nhận gọi API và cập nhật thẻ trong hội thoại, hiện mã QR SePay', async () => {
    const f = vi.spyOn(globalThis, 'fetch').mockImplementation((u) =>
      Promise.resolve(String(u).includes('csrf') ? new Response(null, { status: 204 }) : json({ data: executed })),
    );
    const s = useAdvisorStore();
    s.messages.push({ id: 'a', role: 'assistant', content: 'x', products: [], cards: [base] });
    const w = mount(ActionCard, { props: { card: base }, ...stubs });
    await w.find('[data-test="action-confirm"]').trigger('click');
    await flushPromises();
    expect(f.mock.calls.some(([u, init]) => String(u).endsWith('/advisor/actions/7/confirm') && init?.method === 'POST')).toBe(true);
    const updated = s.messages[0].cards?.[0] as Card;
    expect(updated.status).toBe('executed');

    const done = mount(ActionCard, { props: { card: updated }, ...stubs });
    expect(done.find('[data-test="action-qr"] img').attributes('src')).toContain('des=CV261221ABCD');
    expect(done.find('[data-test="action-confirm"]').exists()).toBe(false);
    done.unmount();
  });

  it('đơn cần duyệt hiện lý do', () => {
    const w = mount(ActionCard, { props: { card: { ...base, status: 'awaiting_admin_approval', status_label: 'Chờ cửa hàng duyệt', review_reasons: ['Giá trị đơn lớn'] } }, ...stubs });
    expect(w.text()).toContain('Giá trị đơn lớn');
    expect(w.find('[data-test="action-confirm"]').exists()).toBe(false);
    w.unmount();
  });
});
