"""Dựng quyển báo cáo .docx từ các file Markdown trong noi_dung/.

Quy ước Markdown (xem kế hoạch báo cáo, Task 1):
  # Chương N. Tên            -> Heading 1 "CHƯƠNG N. TÊN", sang trang mới
  # MỞ ĐẦU {-}               -> Heading 1 không đánh số chương
  ## / ### / ####            -> Heading 2-4, tự đánh số x.y. / x.y.z. (thêm {-} để bỏ số)
  Bảng: chú thích {#bang:id widths=2,6,8}   (dòng ngay trước bảng pipe)
  ![chú thích](duong/dan.png){#hinh:id width=15}
  [@bang:id] / [@hinh:id]    -> "Bảng 2.3" / "Hình 3.4"
  ::: trang-bia | muc-luc | ds-bang | ds-hinh | ngat-trang | ngat-phan roman|arabic | ky-ten ... :::
Chạy: python3 -I bao-cao/build/dung_bao_cao.py  (mặc định đọc bao-cao/noi-dung, ghi bao-cao/dist/bao-cao-nhap.docx)
"""
import argparse
import re
import sys
import unicodedata
from pathlib import Path

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor
from PIL import Image

FONT = 'Times New Roman'
MAX_IMAGE_CM = 15.5
TEXT_WIDTH_CM = 16.0
INLINE = re.compile(r'(\*\*[^*]+\*\*|\*[^*\s][^*]*\*|`[^`]+`)')
LABEL = re.compile(r'\{#(bang|hinh):([\w-]+)([^}]*)\}\s*$')
REF = re.compile(r'\[@(bang|hinh):([\w-]+)\]')
IMAGE = re.compile(r'^!\[(.*)\]\((.+?)\)\s*(\{.*\})?\s*$')
LIST_ITEM = re.compile(r'^(\s*)([-*]|\d+[.)])\s+(.*)$')


def nfc(text):
    return unicodedata.normalize('NFC', text)


# ---------------------------------------------------------------- phân tích

def parse(lines, base):
    """Trả về danh sách khối (kind, data). Chú thích và nhãn được gắn số ở bước sau."""
    blocks, i = [], 0
    para = []

    def flush():
        if para:
            blocks.append(('para', ' '.join(s.strip() for s in para)))
            para.clear()

    while i < len(lines):
        line = lines[i].rstrip('\n')
        stripped = line.strip()
        if not stripped:
            flush(); i += 1; continue
        if stripped.startswith(':::'):
            flush()
            name = stripped[3:].strip()
            body = []
            i += 1
            while i < len(lines) and lines[i].strip() != ':::':
                body.append(lines[i].rstrip('\n')); i += 1
            i += 1
            blocks.append(('directive', (name, body)))
            continue
        if stripped.startswith('```'):
            flush()
            code = []
            i += 1
            while i < len(lines) and not lines[i].strip().startswith('```'):
                code.append(lines[i].rstrip('\n')); i += 1
            i += 1
            blocks.append(('code', code))
            continue
        m = re.match(r'^(#{1,4})\s+(.*)$', stripped)
        if m:
            flush()
            text = m.group(2)
            numbered = not text.endswith('{-}')
            blocks.append(('heading', (len(m.group(1)), text.replace('{-}', '').strip(), numbered)))
            i += 1; continue
        m = IMAGE.match(stripped)
        if m:
            flush()
            attrs = m.group(3) or ''
            label = LABEL.search(attrs)
            width = re.search(r'width=([\d.]+)', attrs)
            blocks.append(('image', {'caption': m.group(1).strip(), 'path': (base / m.group(2)).resolve(),
                                     'label': label.group(2) if label else None,
                                     'width': float(width.group(1)) if width else MAX_IMAGE_CM}))
            i += 1; continue
        nxt = next((k for k in range(i + 1, len(lines)) if lines[k].strip()), None)
        if stripped.startswith('Bảng:') and nxt is not None and lines[nxt].strip().startswith('|'):
            flush()
            text = stripped[5:].strip()
            label = LABEL.search(text)
            widths = None
            if label:
                w = re.search(r'widths=([\d.,]+)', label.group(3))
                widths = [float(x) for x in w.group(1).split(',')] if w else None
                text = text[:label.start()].strip()
            pending_caption = {'caption': text, 'label': label.group(2) if label else None, 'widths': widths}
            i = nxt
            rows, i = read_table(lines, i)
            blocks.append(('table', {**pending_caption, 'rows': rows}))
            continue
        if stripped.startswith('|'):
            flush()
            rows, i = read_table(lines, i)
            blocks.append(('table', {'caption': None, 'label': None, 'widths': None, 'rows': rows}))
            continue
        m = LIST_ITEM.match(line)
        if m and not para:
            items = []
            while i < len(lines):
                m = LIST_ITEM.match(lines[i].rstrip('\n'))
                if m:
                    items.append([len(m.group(1)) // 2, m.group(2), m.group(3)])
                elif lines[i].strip() and items and lines[i].startswith('  '):
                    items[-1][2] += ' ' + lines[i].strip()
                else:
                    break
                i += 1
            blocks.append(('list', items))
            continue
        para.append(line)
        i += 1
    flush()
    return blocks


def read_table(lines, i):
    rows = []
    while i < len(lines) and lines[i].strip().startswith('|'):
        cells = [c.strip() for c in lines[i].strip().strip('|').split('|')]
        if not all(re.fullmatch(r':?-{3,}:?', c) for c in cells):
            rows.append([c.replace('<br>', '\n') for c in cells])
        i += 1
    return rows, i


def number(blocks):
    """Đánh số tiêu đề, bảng, hình; trả về bảng tra nhãn."""
    labels, chapter, counters, h = {}, 0, {'bang': 0, 'hinh': 0}, [0, 0, 0]
    chapter_prefix = '0'
    for idx, (kind, data) in enumerate(blocks):
        if kind == 'heading':
            level, text, numbered = data
            if level == 1:
                m = re.match(r'(?i)^chương\s+(\d+)\.?\s*(.*)$', text)
                h = [0, 0, 0]
                counters = {'bang': 0, 'hinh': 0}
                if m:
                    chapter = int(m.group(1))
                    chapter_prefix = str(chapter)
                    text = f'CHƯƠNG {chapter}. {m.group(2).upper()}'
                else:
                    chapter_prefix = '0'
                    text = text.upper()
                blocks[idx] = ('heading', (1, text, False))
                continue
            if numbered:
                h[level - 2] += 1
                for k in range(level - 1, 3):
                    h[k] = 0
                parts = [str(x) for x in h[:level - 1]]
                prefix = '.'.join(([chapter_prefix] if chapter_prefix != '0' else []) + parts) + '.'
                blocks[idx] = ('heading', (level, f'{prefix} {text}', True))
        elif kind in ('table', 'image') and (data.get('caption') if kind == 'table' else True):
            key = 'bang' if kind == 'table' else 'hinh'
            counters[key] += 1
            num = f'{chapter_prefix}.{counters[key]}'
            data['number'] = num
            if data.get('label'):
                labels[(key, data['label'])] = num
    return labels


# ---------------------------------------------------------------- định dạng

def set_fonts(style, size, bold=None, italic=None):
    style.font.name = FONT
    style.font.size = Pt(size)
    style.font.color.rgb = RGBColor(0, 0, 0)
    if bold is not None:
        style.font.bold = bold
    if italic is not None:
        style.font.italic = italic
    rpr = style.element.get_or_add_rPr()
    fonts = rpr.find(qn('w:rFonts'))
    if fonts is None:
        fonts = OxmlElement('w:rFonts'); rpr.append(fonts)
    for attr in ('w:ascii', 'w:hAnsi', 'w:eastAsia', 'w:cs'):
        fonts.set(qn(attr), FONT)
    for attr in ('w:asciiTheme', 'w:hAnsiTheme', 'w:eastAsiaTheme', 'w:cstheme'):
        fonts.attrib.pop(qn(attr), None)


def setup_styles(doc):
    styles = doc.styles
    normal = styles['Normal']
    set_fonts(normal, 13)
    pf = normal.paragraph_format
    pf.line_spacing = 1.3
    pf.first_line_indent = Cm(1)
    pf.space_before = Pt(0)
    pf.space_after = Pt(6)
    pf.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    pf.widow_control = True
    for level, size, bold, italic in [(1, 14, True, False), (2, 13, True, False), (3, 13, True, True), (4, 13, False, True)]:
        st = styles[f'Heading {level}']
        set_fonts(st, size, bold, italic)
        f = st.paragraph_format
        f.first_line_indent = Cm(0)
        f.space_before = Pt(12 if level == 1 else 6)
        f.space_after = Pt(12 if level == 1 else 6)
        f.line_spacing = 1.3
        f.keep_with_next = True
        f.alignment = WD_ALIGN_PARAGRAPH.CENTER if level == 1 else WD_ALIGN_PARAGRAPH.LEFT
        if level == 1:
            f.page_break_before = True
    for name in ('Chú thích bảng', 'Chú thích hình'):
        st = styles.add_style(name, 1)
        st.base_style = normal
        set_fonts(st, 12, False, True)
        f = st.paragraph_format
        f.alignment = WD_ALIGN_PARAGRAPH.CENTER
        f.first_line_indent = Cm(0)
        f.space_before = Pt(3)
        f.space_after = Pt(9)
    for name, size in (('Chữ trong bảng', 12), ('Mã nguồn', 10)):
        st = styles.add_style(name, 1)
        st.base_style = normal
        set_fonts(st, size)
        f = st.paragraph_format
        f.first_line_indent = Cm(0)
        f.line_spacing = 1.1
        f.space_after = Pt(0)
        f.alignment = WD_ALIGN_PARAGRAPH.LEFT
    styles['Mã nguồn'].font.name = 'Consolas'
    title = styles.add_style('Tiêu đề phần đầu', 1)
    title.base_style = normal
    set_fonts(title, 14, True)
    title.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title.paragraph_format.first_line_indent = Cm(0)
    title.paragraph_format.space_after = Pt(12)
    for name in ('TOC 1', 'TOC 2', 'TOC 3', 'Table of Figures'):
        try:
            st = styles[name]
        except KeyError:
            st = styles.add_style(name, 1)
        set_fonts(st, 13)
        st.paragraph_format.first_line_indent = Cm(0)
        st.paragraph_format.space_after = Pt(3)


def set_margins(section):
    section.page_width, section.page_height = Cm(21), Cm(29.7)
    section.left_margin, section.right_margin = Cm(3), Cm(2)
    section.top_margin, section.bottom_margin = Cm(2.5), Cm(2)


def page_numbering(section, fmt, start=None):
    sect = section._sectPr
    pg = sect.find(qn('w:pgNumType'))
    if pg is None:
        pg = OxmlElement('w:pgNumType'); sect.append(pg)
    pg.set(qn('w:fmt'), fmt)
    if start is not None:
        pg.set(qn('w:start'), str(start))
    footer = section.footer
    footer.is_linked_to_previous = False
    p = footer.paragraphs[0]
    p.clear()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.first_line_indent = Cm(0)
    add_field(p, 'PAGE', '1')


def add_field(paragraph, instr, placeholder=''):
    def fld(t):
        r = OxmlElement('w:r'); c = OxmlElement('w:fldChar'); c.set(qn('w:fldCharType'), t); r.append(c); return r
    paragraph._p.append(fld('begin'))
    r = OxmlElement('w:r'); it = OxmlElement('w:instrText'); it.set(qn('xml:space'), 'preserve'); it.text = f' {instr} '
    r.append(it); paragraph._p.append(r)
    paragraph._p.append(fld('separate'))
    run = paragraph.add_run(placeholder)
    paragraph._p.append(fld('end'))
    return run


def add_inline(paragraph, text, labels, bold=False):
    text = nfc(REF.sub(lambda m: ('Bảng ' if m.group(1) == 'bang' else 'Hình ') + labels.get((m.group(1), m.group(2)), '??'), text))
    for part in INLINE.split(text):
        if not part:
            continue
        if part.startswith('**'):
            r = paragraph.add_run(part[2:-2]); r.bold = True
        elif part.startswith('`'):
            r = paragraph.add_run(part[1:-1]); r.font.name = 'Consolas'; r.font.size = Pt(11)
        elif part.startswith('*') and len(part) > 2:
            r = paragraph.add_run(part[1:-1]); r.italic = True; r.bold = bold or None
        else:
            r = paragraph.add_run(part); r.bold = bold or None


def keep_next(paragraph):
    paragraph.paragraph_format.keep_with_next = True


def repeat_header(row):
    tr_pr = row._tr.get_or_add_trPr()
    el = OxmlElement('w:tblHeader'); el.set(qn('w:val'), 'true'); tr_pr.append(el)
    cant = OxmlElement('w:cantSplit'); cant.set(qn('w:val'), 'true'); tr_pr.append(cant)


def shade(cell, color='D9E2F3'):
    tc_pr = cell._tc.get_or_add_tcPr()
    sh = OxmlElement('w:shd'); sh.set(qn('w:val'), 'clear'); sh.set(qn('w:color'), 'auto'); sh.set(qn('w:fill'), color)
    tc_pr.append(sh)


# ---------------------------------------------------------------- dựng

class Builder:
    def __init__(self, labels):
        self.doc = Document()
        self.labels = labels
        setup_styles(self.doc)
        set_margins(self.doc.sections[0])
        self.first_block = True

    def p(self, text='', style=None, align=None):
        para = self.doc.add_paragraph(style=style)
        if text:
            add_inline(para, text, self.labels)
        if align is not None:
            para.alignment = align
        return para

    def heading(self, level, text, numbered):
        para = self.doc.add_paragraph(style=f'Heading {level}')
        para.add_run(nfc(text))
        if self.first_block and level == 1:
            para.paragraph_format.page_break_before = False

    def table(self, data):
        if data.get('caption'):
            cap = self.p(f"Bảng {data['number']}. {data['caption']}", 'Chú thích bảng')
            keep_next(cap)
        rows = data['rows']
        ncols = max(len(r) for r in rows)
        table = self.doc.add_table(rows=len(rows), cols=ncols)
        table.style = 'Table Grid'
        table.alignment = WD_TABLE_ALIGNMENT.CENTER
        widths = data.get('widths')
        if widths:
            scale = TEXT_WIDTH_CM / sum(widths)
            widths = [Cm(w * scale) for w in widths]
            table.autofit = False
            for c, w in enumerate(widths[:ncols]):
                table.columns[c].width = w  # tblGrid, dùng bởi LibreOffice
        for r, row in enumerate(rows):
            for c in range(ncols):
                cell = table.cell(r, c)
                if widths and c < len(widths):
                    cell.width = widths[c]
                value = row[c] if c < len(row) else ''
                cell.paragraphs[0].style = self.doc.styles['Chữ trong bảng']
                for k, line in enumerate(value.split('\n')):
                    para = cell.paragraphs[0] if k == 0 else cell.add_paragraph(style='Chữ trong bảng')
                    add_inline(para, line, self.labels, bold=(r == 0))
                    if r == 0:
                        para.alignment = WD_ALIGN_PARAGRAPH.CENTER
                if r == 0:
                    shade(cell)
        repeat_header(table.rows[0])
        spacer = self.doc.add_paragraph()
        spacer.paragraph_format.space_after = Pt(0)
        spacer.paragraph_format.line_spacing = 1.0

    def image(self, data):
        path = data['path']
        if not path.exists():
            raise SystemExit(f'Không tìm thấy hình: {path}')
        with Image.open(path) as im:
            w_px, h_px = im.size
        width_cm = min(data['width'], MAX_IMAGE_CM)
        # Ảnh dọc quá cao: giới hạn chiều cao 20 cm.
        if width_cm * h_px / w_px > 20:
            width_cm = 20 * w_px / h_px
        para = self.doc.add_paragraph()
        para.alignment = WD_ALIGN_PARAGRAPH.CENTER
        para.paragraph_format.first_line_indent = Cm(0)
        para.paragraph_format.line_spacing = 1.0
        keep_next(para)
        para.add_run().add_picture(str(path), width=Cm(width_cm))
        self.p(f"Hình {data['number']}. {data['caption']}", 'Chú thích hình')

    def items(self, items):
        counters = {}
        for level, marker, text in items:
            para = self.doc.add_paragraph()
            f = para.paragraph_format
            f.left_indent = Cm(1.0 + 0.75 * level + 0.5)
            f.first_line_indent = Cm(-0.5)
            f.space_after = Pt(3)
            if marker in '-*':
                label = '–' if level == 0 else '+'
            else:
                counters[level] = counters.get(level, 0) + 1
                label = f'{counters[level]})' if marker.endswith(')') else f'{counters[level]}.'
            para.add_run(label + '\t')
            f.tab_stops.add_tab_stop(f.left_indent)
            add_inline(para, text, self.labels)

    def code(self, lines):
        for line in lines or ['']:
            para = self.doc.add_paragraph(style='Mã nguồn')
            para.add_run(nfc(line) or ' ')

    def directive(self, name, body):
        parts = name.split()
        kind = parts[0] if parts else ''
        if kind == 'trang-bia':
            self.cover(dict(line.split(':', 1) for line in body if ':' in line))
        elif kind in ('muc-luc', 'ds-bang', 'ds-hinh'):
            title, instr = {
                'muc-luc': ('MỤC LỤC', 'TOC \\o "1-3" \\h \\z \\u'),
                'ds-bang': ('DANH MỤC BẢNG', 'TOC \\h \\z \\t "Chú thích bảng,1"'),
                'ds-hinh': ('DANH MỤC HÌNH', 'TOC \\h \\z \\t "Chú thích hình,1"'),
            }[kind]
            head = self.p(title, 'Tiêu đề phần đầu')
            if not self.first_block:
                head.paragraph_format.page_break_before = True
            para = self.doc.add_paragraph()
            para.paragraph_format.first_line_indent = Cm(0)
            add_field(para, instr, 'Nhấn F9 trong Word để cập nhật.')
        elif kind == 'ngat-trang':
            self.doc.add_paragraph().add_run().add_break(WD_BREAK.PAGE)
        elif kind == 'ngat-phan':
            section = self.doc.add_section(WD_SECTION.NEW_PAGE)
            set_margins(section)
            page_numbering(section, 'lowerRoman' if 'roman' in parts else 'decimal', 1)
            self.first_block = True
            return
        elif kind == 'ky-ten':
            for line in body:
                para = self.p(line.strip(), align=WD_ALIGN_PARAGRAPH.CENTER)
                para.paragraph_format.left_indent = Cm(6.5)
                para.paragraph_format.first_line_indent = Cm(0)
                para.paragraph_format.space_after = Pt(0)
        elif kind == 'giua':
            for line in body:
                para = self.p(line.strip(), align=WD_ALIGN_PARAGRAPH.CENTER)
                para.paragraph_format.first_line_indent = Cm(0)
        else:
            raise SystemExit(f'Chỉ thị không hỗ trợ: ::: {name}')
        self.first_block = False

    def cover(self, info):
        info = {k.strip(): nfc(v.strip()) for k, v in info.items()}
        section = self.doc.sections[0]
        borders = OxmlElement('w:pgBorders'); borders.set(qn('w:offsetFrom'), 'page')
        for side in ('top', 'left', 'bottom', 'right'):
            b = OxmlElement(f'w:{side}')
            b.set(qn('w:val'), 'thinThickSmallGap'); b.set(qn('w:sz'), '24'); b.set(qn('w:space'), '24'); b.set(qn('w:color'), 'auto')
            borders.append(b)
        section._sectPr.append(borders)

        def line(text, size=13, bold=True, before=0, after=0):
            para = self.doc.add_paragraph()
            para.alignment = WD_ALIGN_PARAGRAPH.CENTER
            f = para.paragraph_format
            f.first_line_indent = Cm(0); f.space_before = Pt(before); f.space_after = Pt(after); f.line_spacing = 1.15
            run = para.add_run(text); run.bold = bold; run.font.size = Pt(size)
            return para

        line(info.get('truong', 'TRƯỜNG ĐẠI HỌC CÔNG NGHỆ THÔNG TIN VÀ TRUYỀN THÔNG'), 14)
        line(info.get('khoa', 'KHOA CÔNG NGHỆ THÔNG TIN'), 14, after=6)
        line('─────── ✦ ───────', 13, False, after=24)
        logo = info.get('logo')
        if logo and Path(logo).exists():
            p = line('', after=24); p.add_run().add_picture(logo, width=Cm(3.5))
        else:
            line('', after=60)
        line(info.get('loai', 'BÁO CÁO'), 18, before=24)
        line(info.get('ten_do_an', 'ĐỒ ÁN TỐT NGHIỆP'), 22, after=30)
        line('Đề tài:', 14, False)
        line(info.get('de_tai', '').upper(), 16, after=48)
        for key, label in (('sinh_vien', 'Sinh viên thực hiện'), ('ma_lop', 'Mã sinh viên / Lớp'), ('gvhd', 'Giáo viên hướng dẫn')):
            if key in info:
                para = self.doc.add_paragraph()
                para.paragraph_format.left_indent = Cm(2.5)
                para.paragraph_format.first_line_indent = Cm(0)
                para.paragraph_format.space_after = Pt(4)
                r = para.add_run(f'{label}: '); r.bold = False
                r = para.add_run(info[key]); r.bold = True
        spacer = line('', after=0)
        spacer.paragraph_format.space_before = Pt(110)
        line(info.get('noi_nam', 'THÁI NGUYÊN, NĂM 2027'), 13)
        new = self.doc.add_section(WD_SECTION.NEW_PAGE)
        set_margins(new)
        new._sectPr.remove(new._sectPr.find(qn('w:pgBorders'))) if new._sectPr.find(qn('w:pgBorders')) is not None else None
        page_numbering(new, 'lowerRoman', 1)
        # trang bìa không có số trang
        cover_footer = self.doc.sections[0].footer
        cover_footer.is_linked_to_previous = False
        self.first_block = True

    def build(self, blocks):
        for kind, data in blocks:
            if kind == 'directive':
                self.directive(*data)
                continue
            getattr(self, {'para': 'paragraph', 'heading': 'heading', 'table': 'table', 'image': 'image',
                           'list': 'items', 'code': 'code'}[kind])(*(data if kind == 'heading' else (data,)))
            self.first_block = False
        return self.doc

    def paragraph(self, text):
        self.p(text)


DEFAULT_SRC = Path(__file__).resolve().parent.parent / 'noi-dung'
DEFAULT_OUT = Path(__file__).resolve().parent.parent / 'dist' / 'bao-cao-nhap.docx'


def main(argv=None):
    ap = argparse.ArgumentParser(description='Dựng báo cáo .docx từ Markdown')
    ap.add_argument('--src', default=str(DEFAULT_SRC))
    ap.add_argument('--out', default=str(DEFAULT_OUT))
    ap.add_argument('--only', nargs='*', default=None, help='chỉ dựng các file khớp mẫu glob (vd 0[0-4]*.md)')
    args = ap.parse_args(argv)
    Path(args.out).parent.mkdir(parents=True, exist_ok=True)
    src = Path(args.src)
    files = sorted(f for f in src.glob('*.md') if f.name != 'README.md')
    if args.only is not None:
        files = [f for f in files if any(f.match(pat) for pat in args.only)]
    if not files:
        raise SystemExit(f'Không có file Markdown trong {src}')
    blocks = []
    for f in files:
        lines = nfc(f.read_text(encoding='utf-8')).splitlines()
        blocks += parse(lines, f.parent)
    labels = number(blocks)
    missing = sorted({m for f in files for m in REF.findall(f.read_text(encoding='utf-8')) if m not in labels})
    doc = Builder(labels).build(blocks)
    settings = doc.settings.element
    upd = OxmlElement('w:updateFields'); upd.set(qn('w:val'), 'true'); settings.append(upd)
    doc.core_properties.title = 'Báo cáo đồ án tốt nghiệp'
    doc.core_properties.author = 'Hoàng Quốc Việt'
    doc.save(args.out)
    print(f'Đã dựng {args.out}: {len(files)} file, {sum(1 for k, _ in blocks if k == "table")} bảng, '
          f'{sum(1 for k, _ in blocks if k == "image")} hình.')
    if missing:
        print('CẢNH BÁO tham chiếu không tồn tại: ' + ', '.join(f'{a}:{b}' for a, b in missing), file=sys.stderr)
        return 2
    return 0


if __name__ == '__main__':
    sys.exit(main())
