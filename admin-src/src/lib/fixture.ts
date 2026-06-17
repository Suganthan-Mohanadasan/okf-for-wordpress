// Illustrative grade payload, the exact shape the botsbrief/v1/grade REST route
// returns. Used to develop and verify the UI before wiring it to WordPress.
import type { Grade } from "@/components/GradeReport"

export const fixture: Grade = {
  url: "https://example.com/blog/agent-ready-guide/",
  score: 74,
  letter: "B",
  categories: [
    {
      key: "machine_readability",
      label: "Machine Readability",
      weight: 38,
      score: 82,
      checks: [
        { id: "content_in_html", label: "Content is in the server HTML (no JavaScript needed)", weight: 12, status: "pass", detail: "96% of this page's text is in the server HTML, so crawlers can read it without running JavaScript.", suggestion: null },
        { id: "single_h1", label: "Exactly one H1 heading", weight: 4, status: "pass", detail: "Exactly one H1 heading, the clear title signal machines expect.", suggestion: null },
        { id: "heading_order", label: "Headings do not skip levels", weight: 4, status: "warn", detail: "One place skips a heading level (for example H2 straight to H4), which muddles the outline.", suggestion: { what: "The headings skip levels (for example an H2 followed straight by an H4).", why: "AI systems use the heading order to build an outline of your page. Skipped levels make that outline harder to follow.", how: "Use headings in order: H2 for sections, H3 for sub-points, and so on. In the editor, pick the heading level from the block toolbar." } },
        { id: "link_density", label: "Body is content, not mostly links", weight: 5, status: "pass", detail: "Link text is 12% of the body, so extractors will keep this as real content.", suggestion: null },
        { id: "boilerplate_ratio", label: "Content outweighs navigation and chrome", weight: 5, status: "pass", detail: "Main content is 71% of the visible text, so the page is mostly substance.", suggestion: null },
        { id: "semantic_main", label: "Content sits in a main or article region", weight: 4, status: "pass", detail: "The content sits in a <main> element, so the main region is easy to identify.", suggestion: null },
        { id: "content_depth", label: "Enough content to understand and quote", weight: 4, status: "pass", detail: "Around 1,180 words of main content, enough for an AI system to understand and quote.", suggestion: null },
      ],
    },
    {
      key: "crawler_access",
      label: "Crawler Access",
      weight: 27,
      score: 88,
      checks: [
        { id: "robots_allows_ai", label: "robots.txt allows AI crawlers", weight: 10, status: "pass", detail: "robots.txt lets the major AI crawlers in.", suggestion: null },
        { id: "not_noindex", label: "Page is indexable (not noindex)", weight: 7, status: "pass", detail: "The page is indexable, so search-based AI systems can include it.", suggestion: null },
        { id: "content_reachable_anon", label: "Content is visible without login or cookie wall", weight: 6, status: "pass", detail: "A logged-out crawler sees the full content.", suggestion: null },
        { id: "http_ok", label: "Returns a clean 200 OK", weight: 4, status: "warn", detail: "The page redirects (HTTP 301), which adds a hop crawlers may not always follow.", suggestion: { what: "This URL does not return a clean 200 OK to crawlers.", why: "Redirect hops mean a crawler may never reach the real content.", how: "Link to and publish the final URL directly, and fix any redirect chains." } },
      ],
    },
    {
      key: "answer_readiness",
      label: "Answer Readiness",
      weight: 20,
      score: 55,
      checks: [
        { id: "answer_first", label: "Opens with a direct answer", weight: 5, status: "warn", detail: "The opening paragraph is long, so the direct answer is buried.", suggestion: { what: "This page does not open with a short, direct answer.", why: "AI systems lift concise opening statements as direct answers. A buried lead gives them nothing clean to quote.", how: "Start the page with a one or two sentence answer to the main question, then expand on it below." } },
        { id: "qa_structure", label: "Uses question or FAQ structure", weight: 5, status: "warn", detail: "No question-style headings or FAQ found.", suggestion: { what: "The page has no question-style headings or FAQ section.", why: "People ask AI systems in questions, so content phrased as those questions maps directly onto what they answer.", how: "Turn key sections into the questions your readers actually ask, or add a short FAQ block near the end." } },
        { id: "scannable", label: "Scannable with lists, tables, or short paragraphs", weight: 4, status: "pass", detail: "The page uses lists, which break information into extractable chunks.", suggestion: null },
        { id: "descriptive_headings", label: "Headings describe their sections", weight: 3, status: "pass", detail: "Headings describe their sections.", suggestion: null },
        { id: "lang_clear", label: "Plain, parseable prose", weight: 3, status: "pass", detail: "Sentences and paragraphs are a parseable length.", suggestion: null },
      ],
    },
    {
      key: "identity",
      label: "Identity and Freshness",
      weight: 15,
      score: 53,
      checks: [
        { id: "title_meta", label: "Has a title and meta description", weight: 4, status: "pass", detail: "The page has a sensible title and a meta description.", suggestion: null },
        { id: "author_visible", label: "Author is visible", weight: 4, status: "fail", detail: "No visible author.", suggestion: { what: "There is no visible author on the page.", why: "A clear author is a trust and attribution signal that AI systems weigh.", how: "Show a byline on your posts. Most themes have an author setting, or your developer can add one." } },
        { id: "dates_visible", label: "Published or updated date is visible", weight: 4, status: "warn", detail: "No visible date.", suggestion: { what: "There is no visible published or updated date.", why: "AI systems use dates to judge how current and reliable a page is.", how: "Show the published or last updated date on your content. Most themes and SEO plugins can enable this." } },
        { id: "html_lang", label: "Declares the page language", weight: 3, status: "pass", detail: "The page declares its language.", suggestion: null },
      ],
    },
  ],
}
