from pathlib import Path

root=Path(__file__).resolve().parents[1]
repo=(root/'app/Database/ResearchNewsRepository.php').read_text(encoding='utf-8')
mig=(root/'database/migrations/012a_phase12_research_news_queue_collation_repair.php').read_text(encoding='utf-8')
diag=(root/'includes/research_news.php').read_text(encoding='utf-8')
ctrl=(root/'app/Controllers/ResearchNewsController.php').read_text(encoding='utf-8')

assert 'CONVERT(u.id USING utf8mb4) COLLATE utf8mb4_unicode_ci' in repo
assert 'CONVERT(n.reviewed_by USING utf8mb4) COLLATE utf8mb4_unicode_ci' in repo
assert 'ALTER TABLE research_news CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' in mig
assert "'queueQuery'=>'unknown'" in diag
assert "Review News database" not in ctrl
assert 'database/migrate.php' in ctrl
print('Phase 12 review-queue upgrade repair checks passed.')
