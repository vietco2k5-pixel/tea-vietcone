"""Vẽ sơ đồ Use Case UML bằng matplotlib: tác nhân hình người, ca sử dụng hình elip trong khung hệ thống."""
import textwrap

import matplotlib

matplotlib.use('Agg')
import matplotlib.pyplot as plt  # noqa: E402
from matplotlib.patches import Ellipse, FancyArrowPatch, Rectangle  # noqa: E402

plt.rcParams['font.family'] = ['Arial', 'Liberation Sans', 'DejaVu Sans']
EW, EH = 2.6, 0.78


class UseCaseDiagram:
    def __init__(self, title, width, height):
        self.w, self.h = width, height
        self.fig, self.ax = plt.subplots(figsize=(width * 0.55, height * 0.55))
        self.ax.set_xlim(0, width)
        self.ax.set_ylim(0, height)
        self.ax.set_aspect('equal')
        self.ax.axis('off')
        self.title = title
        self.pos = {}

    def boundary(self, x0, y0, x1, y1, name):
        self.ax.add_patch(Rectangle((x0, y0), x1 - x0, y1 - y0, fill=False, lw=1.2))
        self.ax.text((x0 + x1) / 2, y1 - 0.25, name, ha='center', va='top', fontsize=10, fontweight='bold')

    def actor(self, key, x, y, name):
        ax = self.ax
        ax.add_patch(plt.Circle((x, y + 0.55), 0.16, fill=False, lw=1.2))
        ax.plot([x, x], [y + 0.39, y - 0.05], color='black', lw=1.2)
        ax.plot([x - 0.28, x + 0.28], [y + 0.25, y + 0.25], color='black', lw=1.2)
        ax.plot([x, x - 0.22], [y - 0.05, y - 0.38], color='black', lw=1.2)
        ax.plot([x, x + 0.22], [y - 0.05, y - 0.38], color='black', lw=1.2)
        ax.text(x, y - 0.5, '\n'.join(textwrap.wrap(name, 14)), ha='center', va='top', fontsize=8.5)
        self.pos[key] = ('actor', x, y)

    def uc(self, key, x, y, name, w=EW):
        self.ax.add_patch(Ellipse((x, y), w, EH, fill=True, fc='white', ec='black', lw=1.0, zorder=3))
        self.ax.text(x, y, '\n'.join(textwrap.wrap(name, int(w * 7))), ha='center', va='center', fontsize=7.6, zorder=4)
        self.pos[key] = ('uc', x, y, w)

    def _edge(self, key, toward):
        p = self.pos[key]
        if p[0] == 'actor':
            return (p[1] + (0.3 if toward[0] > p[1] else -0.3), p[2] + 0.15)
        x, y, w = p[1], p[2], p[3]
        dx, dy = toward[0] - x, toward[1] - y
        # giao điểm tia với elip
        import math
        a, b = w / 2, EH / 2
        t = 1 / math.sqrt((dx / a) ** 2 + (dy / b) ** 2) if (dx or dy) else 0
        return (x + dx * t, y + dy * t)

    def _center(self, key):
        p = self.pos[key]
        return (p[1], p[2] + (0.15 if p[0] == 'actor' else 0))

    def link(self, a, b):
        pa, pb = self._edge(a, self._center(b)), self._edge(b, self._center(a))
        self.ax.plot([pa[0], pb[0]], [pa[1], pb[1]], color='black', lw=0.8, zorder=2)

    def dep(self, a, b, kind='include'):
        """a <<include>> b  hoặc  a <<extend>> b (mũi tên nét đứt từ a tới b)."""
        pa, pb = self._edge(a, self._center(b)), self._edge(b, self._center(a))
        self.ax.add_patch(FancyArrowPatch(pa, pb, arrowstyle='-|>', mutation_scale=8, lw=0.8, linestyle='--',
                                          color='black', fc='white', zorder=2))
        self.ax.text((pa[0] + pb[0]) / 2, (pa[1] + pb[1]) / 2 + 0.08, f'«{kind}»', fontsize=6.8, ha='center',
                     va='bottom', zorder=5, bbox=dict(fc='white', ec='none', pad=0.2))

    def generalize(self, child, parent):
        pa, pb = self._edge(child, self._center(parent)), self._edge(parent, self._center(child))
        self.ax.add_patch(FancyArrowPatch(pa, pb, arrowstyle='-|>', mutation_scale=12, lw=0.9, color='black', fc='white', zorder=2))

    def save(self, path):
        self.fig.savefig(path, dpi=220, bbox_inches='tight', facecolor='white')
        plt.close(self.fig)
