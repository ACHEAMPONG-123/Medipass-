import pathlib
import re

base = pathlib.Path('.')
files = sorted(base.rglob('*.php'))
queries = []
regex = re.compile(r"(['\"])(?:(?!\1).)*\b(SELECT|INSERT INTO|UPDATE|DELETE FROM|REPLACE INTO|WITH)\b(?:(?!\1).)*\1", re.I | re.S)
for f in files:
    text = f.read_text(errors='ignore')
    for m in regex.finditer(text):
        sql = m.group(0)[1:-1]
        queries.append((str(f), sql.strip()))

for f, sql in queries:
    print(f'{f}\nSQL: {sql}\n---')
print(f'Total query-like strings found: {len(queries)}')
