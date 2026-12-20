"""Vẽ sơ đồ BPMN 2.0 đơn giản bằng matplotlib (pool, lane, sự kiện, nhiệm vụ, cổng, luồng).

Ví dụ:
    d = Diagram([('Cửa hàng', ['Khách hàng', 'Hệ thống']), ('MoMo', ['Cổng MoMo'])], cols=8)
    s = d.start(0, 'Khách hàng', 'Bắt đầu')
    t = d.task(1, 'Khách hàng', 'Đặt hàng')
    d.flow(s, t)
    d.save('png/bpmn_vi_du.png')
Vị trí phần tử theo cột (số thực được) và tên lane.
"""
import textwrap

import matplotlib

matplotlib.use('Agg')
import matplotlib.pyplot as plt  # noqa: E402
from matplotlib.patches import Circle, FancyArrowPatch, FancyBboxPatch, Polygon, Rectangle  # noqa: E402

plt.rcParams['font.family'] = ['Arial', 'Liberation Sans', 'DejaVu Sans']

COL_W = 2.3
LANE_H = 1.7
POOL_LABEL_W = 0.45
LANE_LABEL_W = 0.55
TASK_W, TASK_H = 1.8, 1.05
EVENT_R = 0.22
GATE_R = 0.32
POOL_GAP = 0.45
COLORS = {'task': '#FFFFFF', 'lane': '#FBFBF7', 'pool': '#EEF3E8', 'line': '#222222'}


class Node:
    def __init__(self, kind, x, y, w, h, label=''):
        self.kind, self.x, self.y, self.w, self.h, self.label = kind, x, y, w, h, label

    def port(self, side):
        return {'l': (self.x - self.w / 2, self.y), 'r': (self.x + self.w / 2, self.y),
                't': (self.x, self.y + self.h / 2), 'b': (self.x, self.y - self.h / 2)}[side]


class Diagram:
    def __init__(self, pools, cols, title=None):
        """pools: [(tên pool, [tên lane, ...]), ...] xếp từ trên xuống."""
        self.cols = cols
        self.title = title
        self.lanes = {}
        self.pool_boxes = []
        y = 0.0
        width = POOL_LABEL_W + LANE_LABEL_W + cols * COL_W
        for name, lanes in reversed(pools):
            top = y + LANE_H * len(lanes)
            self.pool_boxes.append((name, y, top, lanes))
            for k, lane in enumerate(lanes):
                center = top - LANE_H * (k + 0.5)
                self.lanes[lane] = center
            y = top + POOL_GAP
        self.height = y - POOL_GAP
        self.width = width
        self.fig, self.ax = plt.subplots(figsize=(width * 0.62, self.height * 0.62 + (0.35 if title else 0)))
        self.ax.set_xlim(-0.05, width + 0.05)
        self.ax.set_ylim(-0.05, self.height + 0.05)
        self.ax.set_aspect('equal')
        self.ax.axis('off')
        self._draw_pools()

    def _x(self, col):
        return POOL_LABEL_W + LANE_LABEL_W + (col + 0.5) * COL_W

    def _draw_pools(self):
        ax = self.ax
        for name, bottom, top, lanes in self.pool_boxes:
            ax.add_patch(Rectangle((0, bottom), self.width, top - bottom, fill=True, fc=COLORS['pool'], ec=COLORS['line'], lw=1.2))
            ax.text(POOL_LABEL_W / 2, (bottom + top) / 2, '\n'.join(textwrap.wrap(name, max(10, int((top - bottom) * 5.2)))), rotation=90, ha='center', va='center', fontsize=9, fontweight='bold')
            for k, lane in enumerate(lanes):
                lt = top - LANE_H * k
                ax.add_patch(Rectangle((POOL_LABEL_W, lt - LANE_H), self.width - POOL_LABEL_W, LANE_H,
                                       fc=COLORS['lane'], ec=COLORS['line'], lw=0.8))
                ax.add_patch(Rectangle((POOL_LABEL_W, lt - LANE_H), LANE_LABEL_W, LANE_H, fc=COLORS['pool'], ec=COLORS['line'], lw=0.8))
                ax.text(POOL_LABEL_W + LANE_LABEL_W / 2, lt - LANE_H / 2, '\n'.join(textwrap.wrap(lane, 14)), rotation=90,
                        ha='center', va='center', fontsize=8.5)

    # ---------------------------------------------------------------- phần tử
    def task(self, col, lane, label, kind='task'):
        x, y = self._x(col), self.lanes[lane]
        self.ax.add_patch(FancyBboxPatch((x - TASK_W / 2, y - TASK_H / 2), TASK_W, TASK_H,
                                         boxstyle='round,pad=0,rounding_size=0.14', fc=COLORS['task'], ec=COLORS['line'], lw=1.1, zorder=3))
        self.ax.text(x, y, '\n'.join(textwrap.wrap(label, 15)), ha='center', va='center', fontsize=7.6, zorder=4)
        if False:
            self.ax.text(x - TASK_W / 2 + 0.08, y + TASK_H / 2 - 0.12, '\U0001F464', fontsize=7, ha='left', va='top', zorder=4, fontfamily='Segoe UI Symbol')
        elif False:
            self.ax.text(x - TASK_W / 2 + 0.08, y + TASK_H / 2 - 0.1, '\u2699', fontsize=8, ha='left', va='top', zorder=4, fontfamily='Segoe UI Symbol')
        return Node('task', x, y, TASK_W, TASK_H, label)

    def _event(self, col, lane, label, lw, double=False, symbol=None):
        x, y = self._x(col), self.lanes[lane]
        self.ax.add_patch(Circle((x, y), EVENT_R, fc='white', ec=COLORS['line'], lw=lw, zorder=3))
        if double:
            self.ax.add_patch(Circle((x, y), EVENT_R - 0.05, fc='none', ec=COLORS['line'], lw=0.9, zorder=4))
        if symbol == 'clock':
            self.ax.add_patch(Circle((x, y), EVENT_R - 0.1, fc='white', ec=COLORS['line'], lw=0.8, zorder=5))
            self.ax.plot([x, x], [y, y + 0.08], color=COLORS['line'], lw=0.8, zorder=6)
            self.ax.plot([x, x + 0.06], [y, y], color=COLORS['line'], lw=0.8, zorder=6)
        elif symbol:
            self.ax.text(x, y, symbol, ha='center', va='center', fontsize=8, zorder=5, fontfamily='Segoe UI Symbol')
        if label:
            self.ax.text(x, y - EVENT_R - 0.08, '\n'.join(textwrap.wrap(label, 16)), ha='center', va='top', fontsize=7.2, zorder=4)
        return Node('event', x, y, EVENT_R * 2, EVENT_R * 2, label)

    def start(self, col, lane, label='', symbol=None):
        return self._event(col, lane, label, 1.1, symbol=symbol)

    def end(self, col, lane, label=''):
        return self._event(col, lane, label, 3.0)

    def timer(self, col, lane, label=''):
        return self._event(col, lane, label, 1.1, double=True, symbol='clock')

    def message(self, col, lane, label=''):
        return self._event(col, lane, label, 1.1, double=True, symbol='\u2709')

    def _gateway(self, col, lane, label, mark):
        x, y = self._x(col), self.lanes[lane]
        r = GATE_R
        self.ax.add_patch(Polygon([(x - r, y), (x, y + r), (x + r, y), (x, y - r)], closed=True, fc='white', ec=COLORS['line'], lw=1.1, zorder=3))
        self.ax.text(x, y, mark, ha='center', va='center', fontsize=11, fontweight='bold', zorder=4)
        if label:
            self.ax.text(x - r * 0.55, y + r * 0.55, '\n'.join(textwrap.wrap(label, 16)), ha='right', va='bottom', fontsize=7.2, zorder=4)
        return Node('gateway', x, y, r * 2, r * 2, label)

    def xor(self, col, lane, label=''):
        return self._gateway(col, lane, label, '\u00D7')

    def parallel(self, col, lane, label=''):
        return self._gateway(col, lane, label, '+')

    # ---------------------------------------------------------------- luồng
    def _route(self, a, b, via):
        if isinstance(via, tuple):  # ('pts', cạnh ra, [(x, y), ...], cạnh vào): đường gấp khúc tự chọn
            _, sa, mid, sb = via
            return [a.port(sa), *mid, b.port(sb)]
        if abs(a.y - b.y) < 1e-6:
            if b.x >= a.x:
                return [a.port('r'), b.port('l')]
            # quay lui cùng lane: đi vòng phía dưới
            off = TASK_H / 2 + 0.2
            p1, p2 = a.port('t'), b.port('t')
            return [p1, (p1[0], a.y + off), (p2[0], a.y + off), p2]
        if via == 'hv':
            start = a.port('r') if b.x > a.x else a.port('l')
            end = b.port('t') if b.y < a.y else b.port('b')
            return [start, (end[0], start[1]), end]
        if via == 'vh':
            start = a.port('b') if b.y < a.y else a.port('t')
            end = b.port('l') if b.x > a.x else b.port('r')
            return [start, (start[0], end[1]), end]
        # mặc định: ra phải, gấp ở giữa, vào trái
        start, end = a.port('r'), b.port('l')
        if b.x <= a.x:
            start = a.port('b') if b.y < a.y else a.port('t')
            end = b.port('r')
            return [start, (start[0], end[1]), end]
        xm = (start[0] + end[0]) / 2
        return [start, (xm, start[1]), (xm, end[1]), end]

    def flow(self, a, b, label='', via=None, message=False, label_pos=0.5):
        via = via if via is not None else ('vh' if a.kind == 'gateway' and abs(a.y - b.y) > 1e-6 and not message else None)
        if message:
            start = a.port('b') if b.y < a.y else a.port('t')
            end = b.port('t') if b.y < a.y else b.port('b')
            self._msg = getattr(self, '_msg', -1) + 1
            mid = (start[1] + end[1]) / 2 + (0.12 * (self._msg % 3) - 0.12)
            pts = [start, (start[0], mid), (end[0], mid), end] if abs(start[0] - end[0]) > 1e-6 else [start, end]
        else:
            pts = self._route(a, b, via)
        style = dict(color=COLORS['line'], lw=1.0, zorder=2, ls=(0, (4, 3)) if message else '-')
        for p, q in zip(pts[:-2], pts[1:-1]):
            self.ax.plot([p[0], q[0]], [p[1], q[1]], **style)
        arrow = FancyArrowPatch(pts[-2], pts[-1], arrowstyle='-|>' if not message else '-|>', mutation_scale=9,
                                color=COLORS['line'], lw=1.0, linestyle='--' if message else '-', zorder=2,
                                fc='white' if message else COLORS['line'])
        self.ax.add_patch(arrow)
        if message:
            self.ax.add_patch(Circle(pts[0], 0.05, fc='white', ec=COLORS['line'], lw=0.9, zorder=3))
        if label:
            seg = (pts[0], pts[1]) if len(pts) > 1 else (pts[0], pts[0])
            if a.kind == 'gateway' and len(pts) > 2:
                seg = (pts[1], pts[2])
            lx = seg[0][0] + (seg[1][0] - seg[0][0]) * label_pos
            ly = seg[0][1] + (seg[1][1] - seg[0][1]) * label_pos
            self.ax.text(lx + 0.05, ly + 0.05, label, fontsize=7, ha='left', va='bottom', zorder=5,
                         bbox=dict(fc='white', ec='none', pad=0.5, alpha=0.85))

    def at(self, col, lane, dy=0.0):
        """Tọa độ tuyệt đối của cột và lane, dùng làm điểm gấp cho flow(via=('pts', ...))."""
        return self._x(col), self.lanes[lane] + dy

    def note(self, col, lane, text, dy=0.0):
        x, y = self._x(col), self.lanes[lane] + dy
        self.ax.text(x, y, text, fontsize=7, ha='center', va='center', style='italic', color='#444444', zorder=4)

    def save(self, path):
        if self.title:
            self.fig.suptitle(self.title, fontsize=10, y=0.995)
        self.fig.savefig(path, dpi=220, bbox_inches='tight', facecolor='white')
        plt.close(self.fig)
        return path
