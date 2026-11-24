from pathlib import Path
import re, sys
js=Path(__file__).resolve().parents[1]/'js'/'script.js'
s=js.read_text(encoding='utf-8')
start=s.find("/* ===== Phase 2: Project Management ===== */")
end=s.find("/* ===== Phase 9: Permission-aware global search ===== */", start)
assert start >= 0 and end > start, 'Project module boundaries missing'
block=s[start:end]
assert 'function mentionHint()' in block, 'Project module does not define mentionHint()'
assert 'discussionHtml' in block and 'mentionHint()' in block[block.find('function discussionHtml'):], 'Project discussion does not use mentionHint()'
print('PASS: project mentionHint scope is local and available')
