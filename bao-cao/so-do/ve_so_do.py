"""Vẽ sơ đồ Use Case và BPMN cho chương 2–3 theo hệ thống mới.

Chạy: python3 -I bao-cao/so-do/ve_so_do.py   (ghi PNG vào bao-cao/hinh/so-do/)
Tên UC lấy từ bao-cao/so-lieu/uc.csv để sơ đồ và bảng danh mục luôn khớp nhau.
"""
import csv
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from bpmn_ve import Diagram  # noqa: E402
import uc_ve  # noqa: E402
from uc_ve import UseCaseDiagram  # noqa: E402

uc_ve.EH = 0.86

OUT = HERE.parent / 'hinh' / 'so-do'
UC = {r['uc']: r['ten'] for r in csv.DictReader((HERE.parent / 'so-lieu' / 'uc.csv').open(encoding='utf-8-sig'))}


def uc_grid(title, path, left, right, ucs, links, cols=1, deps=(), gens=()):
    """left/right: [(khóa, tên)]; ucs: [mã UC]; links: [(khóa tác nhân, mã UC)]."""
    rows = (len(ucs) + cols - 1) // cols
    colw = 5.0
    width = 2.6 + cols * colw + (2.6 if right else 0.6)
    height = max(rows * 1.0 + 1.4, 4.5)
    d = UseCaseDiagram(title, width, height)
    x0 = 2.0
    d.boundary(x0, 0.3, x0 + cols * colw + 0.6, height - 0.2, 'Website chè Tân Cương')
    for k, uc in enumerate(ucs):
        c, r = k % cols, k // cols
        d.uc(uc, x0 + 0.3 + colw * (c + 0.5), height - 1.2 - r * 1.0, f'{uc} {UC[uc]}', w=4.7)
    for i, (key, name) in enumerate(left):
        d.actor(key, 0.9, height * (len(left) - i) / (len(left) + 1), name)
    for i, (key, name) in enumerate(right):
        ys = [d.pos[u][2] for a, u in links if a == key]
        y = sum(ys) / len(ys) - 0.15 if ys else height * (len(right) - i) / (len(right) + 1)
        d.actor(key, x0 + cols * colw + 1.6, y, name)
    for a, u in links:
        d.link(a, u)
    for a, b, kind in deps:
        d.dep(a, b, kind)
    for c, p in gens:
        d.generalize(c, p)
    d.save(OUT / path)


def ve_uc():
    khach = ['UC-01', 'UC-02', 'UC-29', 'UC-04', 'UC-05', 'UC-34', 'UC-35', 'UC-03', 'UC-30', 'UC-28']
    uc_grid('', 'uc_khach_hang.png', [('vl', 'Khách vãng lai'), ('kh', 'Khách hàng')], [], khach,
            [('vl', u) for u in ['UC-01', 'UC-02', 'UC-29', 'UC-04', 'UC-05']] +
            [('kh', u) for u in ['UC-34', 'UC-35', 'UC-03', 'UC-30', 'UC-28']], gens=[('kh', 'vl')])
    dh = ['UC-06', 'UC-07', 'UC-08', 'UC-09', 'UC-10', 'UC-26', 'UC-11', 'UC-12', 'UC-24']
    uc_grid('', 'uc_dat_hang.png', [('kh', 'Khách hàng')], [('momo', 'MoMo (sandbox)')], dh,
            [('kh', u) for u in dh] + [('momo', 'UC-09')],
            deps=[('UC-07', 'UC-06', 'include')])
    tv = ['UC-13', 'UC-23', 'UC-14', 'UC-36']
    uc_grid('', 'uc_tu_van.png', [('vl', 'Khách vãng lai'), ('kh', 'Khách hàng')], [('llm', 'OrcaRouter (LLM)')], tv,
            [('vl', 'UC-13'), ('vl', 'UC-14'), ('vl', 'UC-23'), ('kh', 'UC-36'), ('llm', 'UC-13'), ('llm', 'UC-14')],
            deps=[('UC-23', 'UC-13', 'extend')], gens=[('kh', 'vl')])
    ch = ['UC-15', 'UC-16', 'UC-17', 'UC-21', 'UC-31', 'UC-22']
    uc_grid('', 'uc_quan_tri_cua_hang.png', [('qt', 'Quản trị viên')], [], ch, [('qt', u) for u in ch])
    dh = ['UC-18', 'UC-19', 'UC-20', 'UC-37', 'UC-27', 'UC-33', 'UC-25', 'UC-32']
    uc_grid('', 'uc_quan_tri_don_hang.png', [('qt', 'Quản trị viên')], [('vtp', 'Viettel Post'), ('ht', 'Hệ thống hẹn giờ')], dh,
            [('qt', u) for u in dh] + [('vtp', 'UC-25'), ('ht', 'UC-32')])


def ve_tong_quat():
    groups = [('UC-04', 'Xem, tìm và lọc sản phẩm'), ('UC-01', 'Tài khoản và địa chỉ'), ('UC-13', 'Tư vấn AI, cách pha chè'),
              ('UC-07', 'Giỏ hàng và đặt hàng'), ('UC-09', 'Thanh toán COD, MoMo, VietQR'), ('UC-11', 'Theo dõi, hủy, trả đơn'),
              ('UC-15', 'Quản lý sản phẩm, tồn kho'), ('UC-18', 'Xử lý đơn, giao hàng'), ('UC-20', 'Đối soát, hoàn tiền'),
              ('UC-22', 'Thống kê, nhật ký')]
    d = UseCaseDiagram('', 13.5, 7.6)
    d.boundary(2.4, 0.3, 10.6, 7.4, 'Website chè Tân Cương')
    for k, (key, name) in enumerate(groups):
        c, r = k % 2, k // 2
        d.uc(key, 4.4 + c * 4.0, 6.5 - r * 1.35, name, w=3.4)
    d.actor('vl', 1.0, 5.6, 'Khách vãng lai')
    d.actor('kh', 1.0, 2.8, 'Khách hàng')
    d.actor('qt', 12.3, 1.6, 'Quản trị viên')
    d.actor('llm', 12.3, 6.4, 'OrcaRouter')
    d.actor('momo', 12.3, 4.6, 'MoMo')
    d.actor('vtp', 12.3, 3.1, 'Viettel Post')
    for u in ['UC-04', 'UC-01', 'UC-13']:
        d.link('vl', u)
    for u in ['UC-07', 'UC-09', 'UC-11']:
        d.link('kh', u)
    for u in ['UC-15', 'UC-18', 'UC-20', 'UC-22']:
        d.link('qt', u)
    d.link('llm', 'UC-13')
    d.link('momo', 'UC-09')
    d.link('vtp', 'UC-18')
    d.generalize('kh', 'vl')
    d.save(OUT / 'uc_tong_quat.png')


def ve_bpmn():
    # Đặt hàng và thanh toán
    d = Diagram([('Website chè Tân Cương', ['Khách hàng', 'Hệ thống', 'Quản trị viên']), ('MoMo', ['Cổng MoMo sandbox'])], cols=10)
    s = d.start(0, 'Khách hàng', 'Chọn sản phẩm')
    t1 = d.task(1, 'Khách hàng', 'Đặt hàng: địa chỉ, phương thức')
    t2 = d.task(2, 'Hệ thống', 'Kiểm giá, tồn; giữ tồn; tính phí khu vực')
    g = d.xor(3, 'Hệ thống', 'Phương thức?')
    qr = d.task(4.2, 'Khách hàng', 'Quét VietQR, chuyển khoản')
    momo = d.task(4.2, 'Cổng MoMo sandbox', 'Khách xác nhận trên MoMo')
    ipn = d.task(4.2, 'Hệ thống', 'Nhận IPN, kiểm chữ ký HMAC')
    ds = d.task(5.6, 'Quản trị viên', 'Đối soát chuyển khoản')
    g2 = d.xor(6.8, 'Hệ thống', 'Đã thanh toán?')
    hh = d.timer(8, 'Hệ thống', 'Quá hạn thanh toán (30 phút)')
    xn = d.task(8, 'Quản trị viên', 'Xác nhận đơn, bàn giao vận chuyển')
    e = d.end(9.3, 'Quản trị viên', 'Chờ giao hàng')
    e2 = d.end(9.3, 'Hệ thống', 'Hủy hoặc chờ đối soát')
    d.flow(s, t1)
    d.flow(t1, t2, via='vh')
    d.flow(t2, g)
    d.flow(g, qr, 'VietQR')
    d.flow(g, momo, 'MoMo', via=('pts', 'b', [d.at(3, 'Cổng MoMo sandbox')], 'l'))
    d.flow(momo, ipn, message=True)
    d.flow(qr, ds, via='hv')
    d.flow(ipn, g2)
    d.flow(ds, xn)
    d.flow(g2, xn, 'Có')
    d.flow(g2, hh, 'Chưa')
    d.flow(hh, e2)
    y = d.lanes['Quản trị viên'] - 0.69
    d.flow(g, xn, 'COD', via=('pts', 'b', [(d.at(3, 'Hệ thống')[0], y), (d.at(8, 'Hệ thống')[0], y)], 'b'), label_pos=0.15)
    d.flow(xn, e)
    d.save(OUT / 'bpmn_dat_hang.png')

    # Tư vấn AI
    d = Diagram([('Website chè Tân Cương', ['Khách', 'Trợ lý tư vấn']), ('OrcaRouter', ['Mô hình ngôn ngữ'])], cols=10)
    s = d.start(0, 'Khách', 'Hỏi bằng chữ hoặc giọng nói')
    a = d.task(1, 'Trợ lý tư vấn', 'Kiểm tra an toàn, che dữ liệu cá nhân')
    g = d.xor(2.2, 'Trợ lý tư vấn', 'Câu hỏi hợp lệ?')
    tc = d.task(3.4, 'Khách', 'Nhận lời từ chối lịch sự')
    x = d.task(3.4, 'Mô hình ngôn ngữ', 'Trích tiêu chí dạng JSON')
    r = d.task(3.4, 'Trợ lý tư vấn', 'Luật trích tiêu chí (dự phòng)')
    m = d.task(4.8, 'Trợ lý tư vấn', 'Chọn tối đa 3 sản phẩm còn hàng trong ngân sách')
    w = d.task(6.2, 'Mô hình ngôn ngữ', 'Viết lời tư vấn từ danh sách đã chọn')
    og = d.task(7.4, 'Trợ lý tư vấn', 'Kiểm tra đầu ra: SKU, giá phải có trong danh sách')
    e = d.end(8.8, 'Khách', 'Xem lời tư vấn và thẻ sản phẩm')
    d.flow(s, a, via='vh')
    d.flow(a, g)
    d.flow(g, tc, 'Không')
    d.flow(g, x, 'Có', message=True)
    d.flow(x, r, 'LLM lỗi', message=True)
    xm = d.at(4.1, 'Trợ lý tư vấn')[0]
    d.flow(x, m, via=('pts', 'r', [(xm, d.lanes['Mô hình ngôn ngữ']), (xm, d.lanes['Trợ lý tư vấn'])], 'l'))
    d.flow(r, m)
    d.flow(m, w, message=True)
    d.flow(w, og, via='hv')
    xk = d.at(8.25, 'Khách')[0]
    d.flow(og, e, via=('pts', 'r', [(xk, d.lanes['Trợ lý tư vấn']), (xk, d.lanes['Khách'])], 'l'))
    d.save(OUT / 'bpmn_tu_van.png')

    # Giao hàng, giao thất bại, trả hàng
    d = Diagram([('Website chè Tân Cương', ['Quản trị viên', 'Hệ thống', 'Khách hàng']), ('Viettel Post', ['Đơn vị vận chuyển'])], cols=10)
    s = d.start(0, 'Quản trị viên', 'Đơn đã xác nhận')
    b = d.task(1, 'Quản trị viên', 'Bàn giao vận chuyển')
    v = d.task(2.2, 'Đơn vị vận chuyển', 'Tạo vận đơn (Dev/Test hoặc mô phỏng)')
    wh = d.task(3.4, 'Hệ thống', 'Nhận webhook trạng thái, ghi hành trình')
    g = d.xor(4.6, 'Hệ thống', 'Kết quả giao?')
    ok = d.task(5.8, 'Khách hàng', 'Nhận hàng; trả hàng trong 3 ngày nếu lỗi')
    ft = d.task(5.8, 'Quản trị viên', 'Giao thất bại: giao lại hoặc nhận hoàn')
    nk = d.task(7.2, 'Hệ thống', 'Nhập lại kho, tạo yêu cầu hoàn tiền nếu đã thu')
    e = d.end(8.6, 'Khách hàng', 'Hoàn thành')
    e2 = d.end(8.6, 'Hệ thống', 'Đơn hoàn')
    d.flow(s, b)
    d.flow(b, v, message=True)
    d.flow(v, wh, message=True)
    d.flow(wh, g)
    d.flow(g, ok, 'Thành công')
    d.flow(g, ft, 'Thất bại')
    d.flow(ft, nk, via='hv')
    d.flow(ok, e)
    d.flow(nk, e2)
    d.save(OUT / 'bpmn_giao_hang.png')


def ve_gantt():
    """Biểu đồ Gantt 10 tuần theo bảng kế hoạch trong phần Mở đầu (một màu, nhãn trực tiếp)."""
    import datetime as dt

    import matplotlib.dates as md
    import matplotlib.pyplot as plt
    tasks = ['Khảo sát và phân tích yêu cầu', 'Phân tích và đặc tả yêu cầu', 'Thiết kế hệ thống', 'Thiết kế CSDL và giao diện',
             'Xây dựng CSDL và cấu trúc hệ thống', 'Quản lý sản phẩm và mua hàng', 'Quản lý đơn hàng và thanh toán',
             'Tích hợp AI Chatbot', 'Kiểm thử và hoàn thiện', 'Triển khai và hoàn thiện đồ án']
    start = dt.date(2026, 11, 12)
    fig, ax = plt.subplots(figsize=(9.5, 4.2))
    for i, name in enumerate(tasks):
        a = start + dt.timedelta(days=7 * i)
        days = 8 if i == 9 else 7
        ax.barh(i, days - 0.4, left=md.date2num(a), height=0.55, color='#2F6B4F', edgecolor='white', linewidth=2)
        ax.text(md.date2num(a) - 0.6, i, f'Tuần {i + 1}', ha='right', va='center', fontsize=8, color='#333333')
    ax.set_yticks(range(len(tasks)), tasks, fontsize=8.5)
    ax.invert_yaxis()
    ax.xaxis.set_major_locator(md.WeekdayLocator(byweekday=md.TH))
    ax.xaxis.set_major_formatter(md.DateFormatter('%d/%m'))
    ax.tick_params(axis='x', labelsize=8)
    ax.grid(axis='x', color='#DDDDDD', linewidth=0.6)
    ax.set_axisbelow(True)
    for side in ('top', 'right', 'left'):
        ax.spines[side].set_visible(False)
    ax.set_xlim(md.date2num(start) - 9, md.date2num(dt.date(2027, 1, 22)))
    fig.tight_layout()
    fig.savefig(OUT / 'gantt.png', dpi=220, facecolor='white')
    plt.close(fig)


if __name__ == '__main__':
    OUT.mkdir(parents=True, exist_ok=True)
    ve_uc()
    ve_tong_quat()
    ve_bpmn()
    ve_gantt()
    print('xong:', ', '.join(sorted(p.name for p in OUT.glob('*.png'))))
