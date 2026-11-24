from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
css = (ROOT / "css/style.css").read_text(encoding="utf-8")
index = (ROOT / "index.php").read_text(encoding="utf-8")

assert "Phase 12.5 — Public Research News filter styling" in css
assert '.app-view[data-view="research-news"] .public-news-filters select' in css
assert "appearance:none" in css
assert "var(--radius-pill)" in css
assert "var(--color-brand)" in css
assert "publicNewsTopicFilter" in index and 'aria-label="Filter research news by topic"' in index
assert "publicNewsSourceFilter" in index and 'aria-label="Filter research news by source"' in index
assert "css/style.css?v=" in index
assert "phase12-7-logo-active-icon-fix" in index
# Ensure the new styling is public-route scoped rather than a global portal select override.
assert 'body.admin-body .public-news-filters select' not in css
print("Phase 12.5 public Research News filter style checks passed")
