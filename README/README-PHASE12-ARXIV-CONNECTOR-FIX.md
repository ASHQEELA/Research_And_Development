# Phase 12 — arXiv connector resilience fix

This patch addresses the Phase 12 diagnostic state where PHP, MySQL, cURL and Crossref are healthy but arXiv reports `error`.

## What changed

- arXiv requests now use an arXiv-specific, non-browser User-Agent.
- Optional contact email can be supplied with `RDI_ARXIV_CONTACT_EMAIL`.
- cURL uses HTTP/1.1 for compatibility with some Windows/XAMPP network stacks.
- Responses support transparent compression.
- If the normal route fails, cURL retries over IPv4 to avoid IPv6/DNS routing failures seen on some Windows networks.
- The normal arXiv search API remains the first source.
- If the search API fails or returns unreadable content, RDI falls back to arXiv's official category Atom feed at `https://rss.arxiv.org/atom/`.
- A valid but empty daily Atom feed is treated as a healthy source instead of a network failure.
- Admin diagnostics now show the actual arXiv/Crossref error detail instead of only `arXiv: error`.
- The CLI Phase 12 diagnostic tests network sources by default. Use `--no-network` when only local/database validation is wanted.

## Optional `.env` values

```env
RDI_ARXIV_CONTACT_EMAIL=research@your-domain.example
RDI_ARXIV_API_URL=https://export.arxiv.org/api/query
RDI_ARXIV_ATOM_FEED_BASE=https://rss.arxiv.org/atom/
```

A contact email is recommended for a clearly identifiable automated research client but is not required for the fallback to work.

## Test

After replacing the source files, run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe tools\phase12-research-news-diagnose.php
```

The diagnostic now prints detailed source errors when a service still cannot be reached.

Then use **Admin → Research News → Run Diagnostics** and **Scan Research Sources**.

No database migration is required for this patch.
