"""Kiểm thử công cụ dựng báo cáo: python -I -m unittest test_dung_bao_cao (chạy trong thư mục build)."""
import subprocess
import sys
import unicodedata
import unittest
from pathlib import Path

from docx import Document
from docx.shared import Cm

HERE = Path(__file__).resolve().parent
OUT = HERE / 'thu' / 'ket_qua.docx'
W = '{http://schemas.openxmlformats.org/wordprocessingml/2006/main}'


class DungBaoCaoTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        subprocess.run([sys.executable, '-I', str(HERE / 'dung_bao_cao.py'), '--src', str(HERE / 'thu'),
                        '--out', str(OUT)], check=True)
        cls.doc = Document(str(OUT))
        cls.texts = [p.text for p in cls.doc.paragraphs]

    def para(self, start):
        return next(p for p in self.doc.paragraphs if p.text.startswith(start))

    def test_normal_style_and_margins(self):
        normal = self.doc.styles['Normal']
        self.assertEqual(normal.font.name, 'Times New Roman')
        self.assertEqual(normal.font.size.pt, 13)
        self.assertAlmostEqual(normal.paragraph_format.line_spacing, 1.3)
        sec = self.doc.sections[-1]
        for value, cm in [(sec.left_margin, 3), (sec.right_margin, 2), (sec.top_margin, 2.5), (sec.bottom_margin, 2)]:
            self.assertAlmostEqual(value.cm, cm, places=1)

    def test_table_grid_columns_follow_widths(self):
        # LibreOffice đọc độ rộng cột từ tblGrid, không từ ô: lưới phải theo tỷ lệ widths=2,6,8 trên 16 cm.
        from docx.oxml.ns import qn
        table = next(t for t in self.doc.tables if len(t.columns) == 3)
        grid = [int(g.get(qn('w:w'))) for g in table._tbl.tblGrid.findall(qn('w:gridCol'))]
        self.assertEqual(len(grid), 3)
        for got, want in zip(grid, [2, 6, 8]):
            self.assertAlmostEqual(got / sum(grid), want / 16, places=2)

    def test_headings_are_numbered(self):
        self.assertIn('CHƯƠNG 1. MỞ ĐẦU THỬ', self.texts)
        self.assertIn('1.1. Mục thứ nhất', self.texts)
        self.assertIn('1.1.1. Mục con', self.texts)
        self.assertIn('2.1. Hình', self.texts)
        self.assertEqual(self.para('CHƯƠNG 1').style.name, 'Heading 1')

    def test_captions_and_cross_references(self):
        self.assertIn('Bảng 1.1. Bảng rất dài', self.texts)
        self.assertIn('Hình 2.1. Hình rất rộng phải co lại', self.texts)
        self.assertIn('Hình 2.2. Hình nhỏ', self.texts)
        body = self.para('Đoạn văn có').text
        self.assertIn('Xem Bảng 1.1 và Hình 2.1.', body)
        self.assertNotIn('[@', '\n'.join(self.texts))
        self.assertEqual(self.para('Bảng 1.1.').style.name, 'Chú thích bảng')
        self.assertEqual(self.para('Hình 2.1.').style.name, 'Chú thích hình')

    def test_long_table_repeats_header(self):
        table = self.doc.tables[-1]
        self.assertEqual(len(table.rows), 41)
        tr_pr = table.rows[0]._tr.find(W + 'trPr')
        self.assertIsNotNone(tr_pr.find(W + 'tblHeader'))
        self.assertTrue(self.para('Bảng 1.1.').paragraph_format.keep_with_next)

    def test_images_fit_page_and_stay_with_caption(self):
        widths = [s.width for s in self.doc.inline_shapes]
        self.assertTrue(all(w <= Cm(15.5) + 1 for w in widths))
        self.assertAlmostEqual(widths[-1], Cm(6), delta=Cm(0.01))
        caption = self.para('Hình 2.1.')
        image_para = self.doc.paragraphs[self.doc.paragraphs.index(caption) - 1] if False else None
        idx = [p.text for p in self.doc.paragraphs].index(caption.text)
        self.assertTrue(self.doc.paragraphs[idx - 1].paragraph_format.keep_with_next)

    def test_text_is_nfc_and_inline_formatting(self):
        body = self.para('Đoạn văn có')
        self.assertEqual(body.text, unicodedata.normalize('NFC', body.text))
        self.assertIn('Tiếng Việt có dấu', body.text)
        self.assertTrue(any(r.bold and r.text == 'chữ đậm' for r in body.runs))
        self.assertTrue(any(r.italic and r.text == 'chữ nghiêng' for r in body.runs))

    def test_toc_fields_and_page_numbering(self):
        xml = self.doc.element.xml
        self.assertIn('TOC \\o "1-3"', xml)
        self.assertIn('TOC \\h \\z \\t "Chú thích bảng,1"', xml)
        fmts = [s._sectPr.find(W + 'pgNumType') for s in self.doc.sections]
        self.assertEqual(fmts[1].get(W + 'fmt'), 'lowerRoman')
        self.assertEqual(fmts[-1].get(W + 'fmt'), 'decimal')
        self.assertEqual(fmts[-1].get(W + 'start'), '1')


class DuongDanMacDinhTest(unittest.TestCase):
    def test_default_paths_follow_repo_layout(self):
        sys.path.insert(0, str(HERE))
        import dung_bao_cao
        self.assertEqual(dung_bao_cao.DEFAULT_SRC, HERE.parent / 'noi-dung')
        self.assertEqual(dung_bao_cao.DEFAULT_OUT, HERE.parent / 'dist' / 'bao-cao-nhap.docx')

    def test_creates_output_folder(self):
        out = HERE / 'thu' / 'moi' / 'ket_qua.docx'
        if out.exists():
            out.unlink()
            out.parent.rmdir()
        subprocess.run([sys.executable, '-I', str(HERE / 'dung_bao_cao.py'), '--src', str(HERE / 'thu'), '--out', str(out)], check=True)
        self.assertTrue(out.exists())
        out.unlink()
        out.parent.rmdir()

    def test_only_limits_source_files(self):
        out = HERE / 'thu' / 'ket_qua.only.docx'
        r = subprocess.run([sys.executable, '-I', str(HERE / 'dung_bao_cao.py'), '--src', str(HERE / 'thu'), '--out', str(out),
                            '--only', 'khong_co_file_nao_*.md'], capture_output=True, text=True)
        self.assertNotEqual(r.returncode, 0)
        self.assertIn('Không có file Markdown', r.stderr + r.stdout)
        r = subprocess.run([sys.executable, '-I', str(HERE / 'dung_bao_cao.py'), '--src', str(HERE / 'thu'), '--out', str(out),
                            '--only', '_mau_thu.md'], capture_output=True, text=True)
        self.assertEqual(r.returncode, 0, r.stderr)
        self.assertIn('1 file', r.stdout)
        out.unlink()


if __name__ == '__main__':
    unittest.main()
