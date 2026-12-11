# SEO authority sources and mandatory checks
Read official documentation directly and re-check changes before decisions:
- Google Search Essentials: https://developers.google.com/search/docs/essentials
- Google SEO starter guide: https://developers.google.com/search/docs/fundamentals/seo-starter-guide
- Google crawling/indexing: https://developers.google.com/search/docs/crawling-indexing
- Google robots meta: https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag
- Google canonical consolidation: https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls
- Google sitemaps: https://developers.google.com/search/docs/crawling-indexing/sitemaps/overview
- Google multilingual/hreflang: https://developers.google.com/search/docs/specialty/international/localized-versions
- Google multilingual site management: https://developers.google.com/search/docs/specialty/international/managing-multi-regional-sites
- Google LocalBusiness: https://developers.google.com/search/docs/appearance/structured-data/local-business
- Google structured data policies: https://developers.google.com/search/docs/appearance/structured-data/sd-policies
- Google site moves/URL changes: https://developers.google.com/search/docs/crawling-indexing/site-move-with-url-changes
- Google Search Console help: https://support.google.com/webmasters/
- Google Business Profile guidelines: https://support.google.com/business/
- Google PageSpeed Insights / web.dev CWV: https://web.dev/articles/vitals
- Google link best practices: https://developers.google.com/search/docs/crawling-indexing/links-crawlable
- Google spam policies (incl. link spam): https://developers.google.com/search/docs/essentials/spam-policies
- Google JavaScript SEO basics: https://developers.google.com/search/docs/crawling-indexing/javascript/javascript-seo-basics
- Google redirects: https://developers.google.com/search/docs/crawling-indexing/301-redirects
- Google page experience: https://developers.google.com/search/docs/appearance/page-experience
- Google intrusive interstitials: https://developers.google.com/search/docs/appearance/avoid-intrusive-interstitials
- Google title links: https://developers.google.com/search/docs/appearance/title-link
- Google snippets / meta description: https://developers.google.com/search/docs/appearance/snippet
- Google site names (WebSite markup): https://developers.google.com/search/docs/appearance/site-names
- Google Organization markup: https://developers.google.com/search/docs/appearance/structured-data/organization
- Google Article markup (news posts): https://developers.google.com/search/docs/appearance/structured-data/article
- Google image SEO: https://developers.google.com/search/docs/appearance/google-images
- Google favicon: https://developers.google.com/search/docs/appearance/favicon-in-search
- Google HTTP status codes and soft 404: https://developers.google.com/search/docs/crawling-indexing/http-network-errors
- Google local ranking (Business Profile help): https://support.google.com/business/answer/7091
- Schema.org (vocabulary only, as Google's markup guides point to it): https://schema.org/

The owner asked for Google's official guides only (22.11.2026). Bing guidelines are not used.

## What is indexed (owner, 11.12.2026)
Indexed: home (target "teretana Pančevo", "Fit Sport", "Fit Sport Pančevo"), Fit Sport Big Fashion, Fit Sport Centar (formerly Octagon), the price list (added 12.12.2026, "cene teretana Pančevo"), One Pass, contact and every news post. Everything else is `noindex` (links still followed) and out of the sitemap; Misa stays noindex until the owner opens it for search. The English versions of the same pages are indexed too (owner, 12.12.2026), with reciprocal hreflang. Set `'indexable' => false` in resources/content/pages.php or clubs.php to change it.

## Local landing strategy
Create independent, useful location pages with unique genuine offerings/equipment/schedule, not thin keyword variations. Big Fashion indexable when validated; demo location pages should be drafts/noindex excluded from sitemap until verified. Titles like 'Teretana Pančevo — Fit Sport Big Fashion' are hypotheses, not keyword ranking guarantees. Include useful original copy, headings, internal links, accurate NAP and Google Business Profile information only after confirmation. Generate bidirectional SR/EN hreflang and canonical for each locale. Prefer semantic HTML, SSR, optimized media, breadcrumbs. Avoid doorway pages, fake schema, inflated claims, bought links and SEO myths. Implement SEO QA integration checks for canonical, hreflang, robots and sitemap.
