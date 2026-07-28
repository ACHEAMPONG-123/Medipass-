import re, pathlib
path = pathlib.Path('database/medipass_ghana.sql')
text = path.read_text(encoding='utf-8')
schema = {}
for m in re.finditer(r"CREATE TABLE `(?P<table>[a-z_]+)` \((?P<body>.*?)\)\s*ENGINE=InnoDB", text, re.S):
    table = m.group('table')
    body = m.group('body')
    columns = []
    for line in body.splitlines():
        line = line.strip()
        if not line or line.startswith('PRIMARY KEY') or line.startswith('UNIQUE KEY') or line.startswith('KEY') or line.startswith('CONSTRAINT') or line.startswith(')'):
            continue
        col = re.match(r'`(?P<col>[^`]+)`\s+(?P<type>[^,]+)', line)
        if col:
            columns.append((col.group('col'), col.group('type').strip()))
    schema[table] = columns
print(f'Tables: {len(schema)}')
for t in sorted(schema):
    print(t, len(schema[t]))
php_text = ''
for p in pathlib.Path('.').rglob('*.php'):
    php_text += p.read_text(errors='ignore') + '\n'
refs = set(re.findall(r'(?:FROM|JOIN|UPDATE|INTO|DELETE FROM)\s+`?([a-z_]+)`?', php_text, re.I))
print('\nReferenced tables from PHP (.php files):')
print(sorted(refs))
print('Missing in schema:', [t for t in sorted(refs) if t not in schema])
