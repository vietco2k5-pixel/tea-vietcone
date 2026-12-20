"""Sinh sơ đồ ERD (Mermaid erDiagram) từ CSDL đang chạy của website, chỉ đọc cấu trúc.

Đọc qua Laravel (Schema builder) nên dùng đúng kết nối trong .env của dự án, không cần mật khẩu ở đây.
Dùng: python -I erd_tu_csdl.py --project D:/Projects/DA_TEA_viet --dump csdl.json
      python -I erd_tu_csdl.py --from csdl.json --group tai_khoan users,sessions,... --out erd_tai_khoan.mmd
"""
import argparse
import json
import subprocess
from pathlib import Path

PHP = r'''
$out = [];
foreach (Illuminate\Support\Facades\Schema::getTables() as $t) {
    $name = $t['name'];
    $cols = Illuminate\Support\Facades\Schema::getColumns($name);
    $pk = collect(Illuminate\Support\Facades\Schema::getIndexes($name))->firstWhere('primary', true)['columns'] ?? [];
    $uniq = collect(Illuminate\Support\Facades\Schema::getIndexes($name))->where('unique', true)->where('primary', false)
        ->filter(fn ($i) => count($i['columns']) === 1)->pluck('columns.0')->all();
    $fks = Illuminate\Support\Facades\Schema::getForeignKeys($name);
    $out[$name] = [
        'comment' => $t['comment'] ?? null,
        'columns' => array_map(fn ($c) => ['name' => $c['name'], 'type' => $c['type'], 'nullable' => $c['nullable'],
            'default' => $c['default'], 'comment' => $c['comment'] ?? null], $cols),
        'primary' => $pk, 'unique' => array_values($uniq),
        'foreign' => array_map(fn ($f) => ['columns' => $f['columns'], 'table' => $f['foreign_table'],
            'references' => $f['foreign_columns'], 'on_delete' => $f['on_delete']], $fks),
    ];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
'''


def dump(project, path):
    res = subprocess.run(['php', 'artisan', 'tinker', '--execute', PHP], cwd=project, capture_output=True, text=True,
                         encoding='utf-8', check=True)
    text = res.stdout[res.stdout.index('{'):]
    data = json.loads(text)
    Path(path).write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding='utf-8')
    print(f'Đã lưu cấu trúc {len(data)} bảng vào {path}')


def mermaid_type(sql_type):
    base = sql_type.split('(')[0].split(' ')[0].lower()
    return {'bigint': 'bigint', 'int': 'int', 'tinyint': 'tinyint', 'smallint': 'smallint', 'varchar': 'varchar', 'char': 'char',
            'text': 'text', 'longtext': 'text', 'mediumtext': 'text', 'json': 'json', 'timestamp': 'timestamp',
            'datetime': 'datetime', 'date': 'date', 'decimal': 'decimal', 'enum': 'enum', 'boolean': 'bool'}.get(base, base)


def erd(data, tables, out, compact=False):
    lines = ['erDiagram']
    wanted = [t for t in tables if t in data]
    for t in wanted:
        info = data[t]
        fk_cols = {c for f in info['foreign'] for c in f['columns']}
        lines.append(f'  {t} {{')
        for c in info['columns']:
            keys = []
            if c['name'] in info['primary']:
                keys.append('PK')
            if c['name'] in fk_cols:
                keys.append('FK')
            if c['name'] in info['unique']:
                keys.append('UK')
            if compact and not keys and c['name'] in ('created_at', 'updated_at'):
                continue
            lines.append(f"    {mermaid_type(c['type'])} {c['name']}{' ' + ','.join(keys) if keys else ''}")
        lines.append('  }')
    for t in wanted:
        for f in data[t]['foreign']:
            if f['table'] in wanted:
                nullable = any(c['nullable'] for c in data[t]['columns'] if c['name'] in f['columns'])
                left = '|o' if nullable else '||'
                lines.append(f"  {f['table']} {left}--o{{ {t} : \"{','.join(f['columns'])}\"")
    Path(out).write_text('\n'.join(lines) + '\n', encoding='utf-8')
    print(f'Đã sinh {out}: {len(wanted)} bảng')
    return wanted


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--project')
    ap.add_argument('--dump')
    ap.add_argument('--from', dest='src')
    ap.add_argument('--group', nargs=2, action='append', metavar=('TEN', 'BANG,...'))
    ap.add_argument('--compact', action='store_true')
    args = ap.parse_args()
    if args.project and args.dump:
        dump(args.project, args.dump)
    if args.src and args.group:
        data = json.loads(Path(args.src).read_text(encoding='utf-8'))
        for name, tables in args.group:
            erd(data, tables.split(','), Path(args.src).parent / f'erd_{name}.mmd', args.compact)


if __name__ == '__main__':
    main()
