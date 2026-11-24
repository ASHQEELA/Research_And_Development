# RDI Phase 12 — Smarter Research News

Phase 12 upgrades the existing arXiv/Crossref research monitor into a controlled research-news workflow:

**discover → score → deduplicate → AI summarize → admin review → approve/edit/reject → schedule/publish**

It is built on the Phase 11 single-column portal with the refresh-route and first-paint theme fixes preserved.

## Features implemented

### Topic filters
- `newsTopics` stores comma-separated relevance topics.
- Topics influence the server-side relevance score.
- Admin review queue supports a topic/category filter.
- Public Research News has a topic filter for published items.

### Source filters
- Admin can scan `arxiv`, `crossref`, or both.
- Queue and public views support source filtering.
- The source type is stored separately from the human-readable journal/author source label.

### Duplicate detection
Phase 12 checks, in order:
1. exact normalized DOI
2. exact normalized arXiv ID (version suffix removed)
3. exact normalized title
4. title similarity against recent records

The title similarity threshold is configurable (default `88%`). Cross-source duplicates are retained as `duplicate` review records and linked to the original item instead of being silently published.

### Relevance scoring
Each discovered item receives a `0–100` relevance score based on configured topic matches, category/title/abstract matches, metadata quality, identifiers, and source recency. A configurable minimum score can prevent low-relevance records from entering the queue.

### Admin review queue
New items enter **Pending review** by default. Nothing imported by Phase 12 is auto-published.

Review actions:
- **Approve** — publish immediately
- **Schedule** — publish at a future local date/time
- **Edit** — change title, summary, category, source, source URL, DOI, or arXiv ID
- **Reject** — retain the decision in the queue with an optional reason

Queue filters include status, source, topic and free-text search.

### AI summaries
The existing server-side Gemini/DeepSeek integration is preserved. AI is asked to generate a short factual summary from supplied paper metadata/abstracts without rewriting the source title. If the provider is disabled or fails, the source abstract/metadata remains the fallback.

Keys remain server-side in `.env`.

### Scheduled publishing
Scheduled items remain non-public until their due time. They are published by:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\research-news.php
```

The normal state bootstrap also checks due scheduled records, so due items are not permanently stuck if the cron was temporarily unavailable.

## Database migration

Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected migration:

```text
Applied: 012_phase12_smarter_research_news.php
```

The migration extends `research_news` with source identifiers, relevance/review state, duplicate metadata, AI metadata and scheduling fields. Existing approved records are migrated to `published`; existing unapproved records become `pending`.

## New configuration

System Settings now includes:
- Research sources
- arXiv category filters
- Topic/relevance keywords
- Title duplicate threshold
- Minimum relevance score
- Automation interval
- Maximum items per run
- Default scheduling delay

AI provider configuration remains in `.env`:

```env
RDI_NEWS_AI_PROVIDER=none
RDI_GEMINI_API_KEY=
RDI_GEMINI_MODEL=gemini-2.5-flash
RDI_DEEPSEEK_API_KEY=
RDI_DEEPSEEK_MODEL=deepseek-v4-flash
RDI_NEWS_HTTP_TIMEOUT=25
```

## Diagnostic

After migration:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase12-research-news-diagnose.php
```

The diagnostic verifies the database, Phase 12 columns and current filtering/deduplication settings without printing API keys.

## Main files added

- `database/migrations/012_phase12_smarter_research_news.php`
- `app/Database/ResearchNewsRepository.php`
- `app/Services/ResearchNewsService.php`
- `app/Controllers/ResearchNewsController.php`
- `api/v1/research-news.php`
- `tools/phase12-research-news-diagnose.php`
- `tests/phase12_research_news_service_test.php`
- `tests/phase12_static_checks.py`

## Main files updated

- `includes/research_news.php`
- `includes/state.php`
- `api/state.php`
- `cron/research-news.php`
- `app/Services/SystemConfigService.php`
- `database/schema.sql`
- `database/install.php`
- `index.php`
- `js/script.js`
- `css/style.css`

## Recommended scheduler

Run `cron/research-news.php` every 5–15 minutes. The configured research scan interval still controls how often external sources are fetched, while scheduled publishing can be released promptly on every cron invocation.

## Security / data rules

- Review actions require `manage_research_news`.
- State API can no longer rewrite research-news rows, preventing review/dedup/scheduling metadata from being bypassed.
- Public state only contains approved `published` records.
- API keys are never sent to JavaScript.
- AI failure never auto-approves a record.
- SQL operations use prepared statements.
