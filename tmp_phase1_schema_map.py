import pathlib
import re
from collections import defaultdict

sql_path = pathlib.Path('database/medipass_ghana.sql')
sql_text = sql_path.read_text(encoding='utf-8')

schema = {}
for m in re.finditer(r"CREATE TABLE `(.*?)` \((.*?)\)\s*ENGINE=InnoDB", sql_text, re.S):
    table = m.group(1)
    body = m.group(2)
    columns = []
    for line in body.splitlines():
        line = line.strip()
        if not line or line.startswith(('PRIMARY KEY', 'UNIQUE KEY', 'KEY', 'CONSTRAINT', ')')):
            continue
        col_m = re.match(r'`([^`]+)`\s+([^,]+)', line)
        if col_m:
            name, rest = col_m.group(1), col_m.group(2).strip()
            columns.append((name, rest))
    schema[table] = columns

php_tables = set()
for php_file in pathlib.Path('.').rglob('*.php'):
    text = php_file.read_text(errors='ignore')
    # find SQL strings within Database calls and prepare
    for q in re.findall(r"(['\"])(?:(?!\1).)*\b(SELECT|INSERT INTO|UPDATE|DELETE FROM|REPLACE INTO|WITH)\b(?:(?!\1).)*\1", text, re.I | re.S):
        sql = q[0]
        # broken due to capturing group; fallback: use full text from regex on each string literal containing keywords
    for literal in re.findall(r"(['\"])(?:(?!\1).)*\1", text, re.S):
        val = literal[1:-1]
        if re.search(r"\b(SELECT|INSERT INTO|UPDATE|DELETE FROM|REPLACE INTO|WITH)\b", val, re.I):
            for t in re.findall(r"\bFROM\s+`?([a-z_]+)`?|\bJOIN\s+`?([a-z_]+)`?|\bINSERT INTO\s+`?([a-z_]+)`?|\bUPDATE\s+`?([a-z_]+)`?|\bDELETE FROM\s+`?([a-z_]+)`?", val, re.I):
                for tbl in t:
                    if tbl:
                        php_tables.add(tbl.lower())
    # also handle raw SQL without quotes in prepare statements (rare)
    for stmt in re.findall(r"\bprepare\s*\(\s*(['\"])(.*?)\1", text, re.S):
        val = stmt[1]
        for t in re.findall(r"\bFROM\s+`?([a-z_]+)`?|\bJOIN\s+`?([a-z_]+)`?|\bINSERT INTO\s+`?([a-z_]+)`?|\bUPDATE\s+`?([a-z_]+)`?|\bDELETE FROM\s+`?([a-z_]+)`?", val, re.I):
            for tbl in t:
                if tbl:
                    php_tables.add(tbl.lower())

real_tables = set(schema.keys())
missing_tables = sorted([t for t in php_tables if t not in real_tables])

print('Schema Tables and Column Counts:')
for t, cols in sorted(schema.items()):
    print(f'- {t} ({len(cols)} columns)')
print('\nReferenced tables in PHP:')
print(sorted(php_tables))
print('\nTables referenced in PHP but missing from SQL schema:')
print(missing_tables)

# print schema details for missing tables context
if missing_tables:
    print('\nMissing table references detected.\n')
    for t in missing_tables:
        print(f'- {t}')
