"""Mở bản .docx bằng LibreOffice (không giao diện), cập nhật mục lục, danh mục bảng/hình, trường số trang,
rồi xuất .pdf. Mặc định không ghi đè .docx (bản .docx giữ nguyên định dạng của python-docx; Word tự cập nhật
mục lục khi mở). Thêm --luu-docx để lưu lại cả .docx đã cập nhật bằng LibreOffice.

Chạy: python3 bao-cao/build/cap_nhat_lo.py bao-cao/dist/bao-cao-nhap.docx [--luu-docx]
"""
import subprocess
import sys
import time
from pathlib import Path

import uno
from com.sun.star.beans import PropertyValue


def prop(name, value):
    p = PropertyValue()
    p.Name, p.Value = name, value
    return p


def main(path: str, save_docx: bool = False) -> int:
    src = Path(path).resolve()
    port = 2083
    office = subprocess.Popen(['soffice', '--headless', '--invisible', '--norestore', '--nologo',
                               f'--accept=socket,host=127.0.0.1,port={port};urp;'],
                              stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        resolver = uno.getComponentContext().ServiceManager.createInstanceWithContext(
            'com.sun.star.bridge.UnoUrlResolver', uno.getComponentContext())
        for _ in range(60):
            try:
                ctx = resolver.resolve(f'uno:socket,host=127.0.0.1,port={port};urp;StarOffice.ComponentContext')
                break
            except Exception:
                time.sleep(0.5)
        else:
            raise SystemExit('Không kết nối được LibreOffice')
        desktop = ctx.ServiceManager.createInstanceWithContext('com.sun.star.frame.Desktop', ctx)
        doc = desktop.loadComponentFromURL(src.as_uri(), '_blank', 0, (prop('Hidden', True),))
        for _ in range(2):  # lần hai để số trang trong mục lục đúng sau khi mục lục chiếm chỗ
            idx = doc.getDocumentIndexes()
            for i in range(idx.getCount()):
                idx.getByIndex(i).update()
            doc.getTextFields().refresh()
            doc.refresh()
        if save_docx:
            doc.storeToURL(src.as_uri(), (prop('FilterName', 'MS Word 2007 XML'),))
        pdf = src.with_suffix('.pdf')
        doc.storeToURL(pdf.as_uri(), (prop('FilterName', 'writer_pdf_Export'),))
        n = doc.getDocumentIndexes().getCount()
        doc.close(True)
        print(f'Đã cập nhật {n} mục lục/danh mục; xuất {pdf}')
        return 0
    finally:
        office.terminate()
        office.wait(timeout=30)


if __name__ == '__main__':
    sys.exit(main(sys.argv[1], '--luu-docx' in sys.argv[2:]))
