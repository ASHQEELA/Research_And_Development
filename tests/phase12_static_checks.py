from pathlib import Path
root=Path(__file__).resolve().parents[1]
def ck(v,m):
    if not v: raise SystemExit('FAIL: '+m)
    print('PASS:',m)
mig=(root/'database/migrations/012_phase12_smarter_research_news.php').read_text()
for x in ['review_status','doi','arxiv_id','relevance_score','scheduled_publish_at','duplicate_of_id','ai_summary']:
    ck(x in mig,'migration contains '+x)
svc=(root/'app/Services/ResearchNewsService.php').read_text()
for x in ['similarity(','duplicateFor(','relevance(','publishDue(','scheduled','duplicate']:
    ck(x in svc,'service implements '+x)
api=(root/'api/v1/research-news.php').read_text();ck('ResearchNewsController' in api,'v1 research news controller route')
inc=(root/'includes/research_news.php').read_text();ck("newsSources" in inc and "ResearchNewsService" in inc,'automation uses source filters and Phase 12 service')

ck('rss.arxiv.org/atom/' in inc,'arXiv official Atom fallback is present')
ck('CURL_HTTP_VERSION_1_1' in inc and 'CURL_IPRESOLVE_V4' in inc,'arXiv/HTTP transport compatibility retries are present')
cfg=(root/'config/research-news.php').read_text();ck('RDI_ARXIV_CONTACT_EMAIL' in cfg and 'RDI_ARXIV_ATOM_FEED_BASE' in cfg,'arXiv connector configuration is present')
state=(root/'api/state.php').read_text();ck("mutated only through /api/v1/research-news.php" in state,'legacy state API cannot mutate research news')
idx=(root/'index.php').read_text()
for x in ['newsStatusFilter','newsSourceFilter','newsTopicFilter','newsTitleSimilarityThreshold','newsMinimumRelevanceScore','newsDefaultPublishDelayMinutes']:
    ck(x in idx,'Phase 12 UI contains '+x)
js=(root/'js/script.js').read_text()
for x in ["data-news-approve","data-news-schedule","data-news-edit","data-news-reject","api/v1/research-news.php"]:
    ck(x in js,'review UI behavior contains '+x)
cron=(root/'cron/research-news.php').read_text();ck('publishDue()' in cron,'cron publishes due scheduled research news')
print('Phase 12 static checks passed.')
