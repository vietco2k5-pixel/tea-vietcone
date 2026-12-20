"""Kiểm tra sinh ERD Mermaid từ cấu trúc CSDL."""
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import erd_tu_csdl  # noqa: E402

DATA = {
    'users': {'columns': [{'name': 'id', 'type': 'integer', 'nullable': False}, {'name': 'email', 'type': 'varchar', 'nullable': False},
                          {'name': 'created_at', 'type': 'datetime', 'nullable': True}],
              'primary': ['id'], 'unique': ['email'], 'foreign': []},
    'orders': {'columns': [{'name': 'id', 'type': 'integer', 'nullable': False}, {'name': 'user_id', 'type': 'integer', 'nullable': True},
                           {'name': 'total_amount', 'type': 'integer', 'nullable': False}],
               'primary': ['id'], 'unique': [], 'foreign': [{'columns': ['user_id'], 'table': 'users', 'references': ['id'], 'on_delete': 'set null'}]},
}


def test_erd_marks_keys_and_relations(tmp_path):
    out = tmp_path / 'erd.mmd'
    erd_tu_csdl.erd(DATA, ['users', 'orders', 'khong_co'], out, compact=True)
    text = out.read_text(encoding='utf-8')
    assert text.startswith('erDiagram')
    assert 'varchar email UK' in text
    assert 'integer user_id FK' in text
    assert 'created_at' not in text
    assert 'users |o--o{ orders : "user_id"' in text
    assert 'khong_co' not in text
