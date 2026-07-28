from pathlib import Path
path = Path('tmp_query_audit_output.txt')
text = path.read_text(encoding='utf-16')
print(text[:12000])
