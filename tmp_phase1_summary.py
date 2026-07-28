import pathlib
import re
from collections import OrderedDict

sql_path = pathlib.Path('database/medipass_ghana.sql')
text = sql_path.read_text(encoding='utf-8')

# Parse create table definitions
schema = OrderedDict()
for m in re.finditer(r"CREATE TABLE `(?P<table>[a-z_]+)` \((?P<body>.*?)\)\s*ENGINE=InnoDB", text, re.S):
    table = m.group('table')
    body = m.group('body')
    columns = []
    for line in body.splitlines():
        line = line.strip()
        if not line or line.startswith(('PRIMARY KEY', 'UNIQUE KEY', 'KEY', 'CONSTRAINT', ')')):
            continue
        col_m = re.match(r'`(?P<name>[^`]+)`\s+(?P<type>[^,]+)', line)
        if col_m:
            name = col_m.group('name')
            typ = col_m.group('type').strip()
            columns.append((name, typ))
    schema[table] = columns

# Scan PHP for table references in SQL strings
php_tables = set()
php_queries = []
for php_file in sorted(pathlib.Path('.').rglob('*.php')):
    content = php_file.read_text(errors='ignore')
    # capture SQL-like strings
    for literal in re.finditer(r"(['\"])(?:(?!\1).)*\1", content, re.S):
        sql = literal.group(0)[1:-1]
        if re.search(r"\b(SELECT|INSERT INTO|UPDATE|DELETE FROM|REPLACE INTO|WITH)\b", sql, re.I):
            php_queries.append((str(php_file), sql))
            for tbl in re.findall(r"\bFROM\s+`?([a-z_]+)`?|\bJOIN\s+`?([a-z_]+)`?|\bINSERT INTO\s+`?([a-z_]+)`?|\bUPDATE\s+`?([a-z_]+)`?|\bDELETE FROM\s+`?([a-z_]+)`?", sql, re.I):
                for val in tbl:
                    if val:
                        php_tables.add(val.lower())

print('SCHEMA TABLES:')
for table, cols in schema.items():
    print(table)
    for name, typ in cols:
        print(f'  - {name}: {typ}')
    print()

print('PHP-REFERENCED TABLES:')
for t in sorted(php_tables):
    print('-', t)
print()
print('MISSING TABLES IN SQL SCHEMA:')
for t in sorted(t for t in php_tables if t not in schema):
    print('-', t)
print()
print('TOTAL SCHEMA TABLES:', len(schema))
print('TOTAL PHP-REFERENCED TABLES:', len(php_tables))
print('TOTAL MISSING TABLES:', len([t for t in php_tables if t not in schema]))
