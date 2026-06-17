// Illustrative grade payload, the exact shape the botsbrief/v1/grade REST route
// returns. Used to develop and verify the UI before wiring it to WordPress.
import type { Grade } from "@/components/GradeReport"

export const fixture: Grade = {
  url: "https://example.com/blog/agent-ready-guide/",
  score: 75,
  letter: "B",
  categories: [
    {
      key: "machine_readability",
      label: "Machine Readability",
      weight: 30,
      score: 84,
      checks: [
        { id: "content_in_html", label: "Content is in the server HTML (no JavaScript needed)", weight: 12, status: "pass", detail: "96% of this page's text is in the server HTML, so crawlers can read it without running JavaScript.", suggestion: null },
        { id: "single_h1", label: "Exactly one H1 heading", weight: 4, status: "pass", detail: "Exactly one H1 heading, the clear title signal machines expect.", suggestion: null },
        { id: "heading_order", label: "Headings do not skip levels", weight: 4, status: "warn", detail: "One place skips a heading level (for example H2 straight to H4), which muddles the outline.", suggestion: { what: "The headings skip levels (for example an H2 followed straight by an H4).", why: "AI systems use the heading order to build an outline of your page. Skipped levels make that outline harder to follow.", how: "Use headings in order: H2 for sections, H3 for sub-points, and so on." } },
        { id: "link_density", label: "Body is content, not mostly links", weight: 5, status: "pass", detail: "Link text is 12% of the body, so extractors will keep this as real content.", suggestion: null },
        { id: "boilerplate_ratio", label: "Content outweighs navigation and chrome", weight: 5, status: "pass", detail: "Main content is 71% of the visible text.", suggestion: null },
        { id: "semantic_main", label: "Content sits in a main or article region", weight: 4, status: "pass", detail: "The content sits in a <main> element.", suggestion: null },
        { id: "content_depth", label: "Enough content to understand and quote", weight: 4, status: "pass", detail: "Around 1,180 words of main content.", suggestion: null },
      ],
    },
    {
      key: "crawler_access",
      label: "Crawler Access",
      weight: 22,
      score: 88,
      checks: [
        { id: "robots_allows_ai", label: "robots.txt allows AI crawlers", weight: 10, status: "pass", detail: "robots.txt lets the major AI crawlers in.", suggestion: null },
        { id: "not_noindex", label: "Page is indexable (not noindex)", weight: 7, status: "pass", detail: "The page is indexable.", suggestion: null },
        { id: "content_reachable_anon", label: "Content is visible without login or cookie wall", weight: 6, status: "pass", detail: "A logged-out crawler sees the full content.", suggestion: null },
        { id: "http_ok", label: "Returns a clean 200 OK", weight: 4, status: "warn", detail: "The page redirects (HTTP 301), which adds a hop crawlers may not always follow.", suggestion: { what: "This URL does not return a clean 200 OK to crawlers.", why: "Redirect hops mean a crawler may never reach the real content.", how: "Link to and publish the final URL directly, and fix any redirect chains." } },
      ],
    },
    {
      key: "grounding_readiness",
      label: "Grounding Readiness",
      weight: 23,
      score: 64,
      checks: [
        { id: "answer_first_150", label: "Answer in the first 150 words", weight: 6, status: "warn", detail: "There is content in the first 150 words, but the opener is long, so the direct answer is buried.", suggestion: { what: "The direct answer is not in the first 150 words.", why: "Research by Dan Petrovic (Dejan.ai) on AI grounding shows models extract heavily from the opening of a page and pull the lead almost wholesale.", how: "Put a clear, direct answer to the page's main question immediately after the H1, then expand on it below." } },
        { id: "clean_lead", label: "Lead is free of structural noise", weight: 5, status: "pass", detail: "The lead is 9% link text, so it reads as content.", suggestion: null },
        { id: "modular_headers", label: "Subheadings followed by a direct answer", weight: 4, status: "warn", detail: "Some subheadings are not followed by a direct answer.", suggestion: { what: "Some subheadings are not followed by a direct answer.", why: "AI models split a page into sections to answer specific sub-queries (Petrovic, Dejan.ai).", how: "Phrase each H2 or H3 as the question, then answer it directly in the first sentence underneath." } },
        { id: "front_loaded", label: "Key content is front-loaded", weight: 3, status: "pass", detail: "The key content is near the top.", suggestion: null },
        { id: "concrete_details", label: "Concrete details over promotional claims", weight: 3, status: "fail", detail: "The page is heavy on promotional language and short on specifics.", suggestion: { what: "The page leans on promotional language rather than concrete detail.", why: "Research shows AI models filter out promotional claims and keep verifiable specifics like prices, numbers, and steps.", how: "Add concrete data: specific figures, specifications, steps, and dates. Trim superlatives." } },
        { id: "self_contained", label: "Sentences make sense on their own", weight: 2, status: "pass", detail: "Sentences mostly stand on their own.", suggestion: null },
      ],
    },
    {
      key: "answer_readiness",
      label: "Answer Readiness",
      weight: 12,
      score: 70,
      checks: [
        { id: "qa_structure", label: "Uses question or FAQ structure", weight: 4, status: "warn", detail: "No question-style headings or FAQ found.", suggestion: { what: "The page has no question-style headings or FAQ section.", why: "People ask AI systems in questions, so content phrased as those questions maps onto what they answer.", how: "Turn key sections into the questions your readers actually ask, or add a short FAQ block." } },
        { id: "scannable", label: "Scannable with lists, tables, or short paragraphs", weight: 3, status: "pass", detail: "The page uses lists.", suggestion: null },
        { id: "descriptive_headings", label: "Headings describe their sections", weight: 3, status: "pass", detail: "Headings describe their sections.", suggestion: null },
        { id: "lang_clear", label: "Plain, parseable prose", weight: 2, status: "pass", detail: "Paragraphs are a parseable length.", suggestion: null },
      ],
    },
    {
      key: "identity",
      label: "Identity and Freshness",
      weight: 13,
      score: 58,
      checks: [
        { id: "title_meta", label: "Has a title and meta description", weight: 4, status: "pass", detail: "The page has a sensible title and a meta description.", suggestion: null },
        { id: "author_visible", label: "Author is visible", weight: 4, status: "fail", detail: "No visible author.", suggestion: { what: "There is no visible author on the page.", why: "A clear author is a trust and attribution signal that AI systems weigh.", how: "Show a byline on your posts. Most themes have an author setting." } },
        { id: "dates_visible", label: "Published or updated date is visible", weight: 4, status: "warn", detail: "No visible date.", suggestion: { what: "There is no visible published or updated date.", why: "AI systems use dates to judge how current a page is.", how: "Show the published or last updated date on your content." } },
        { id: "html_lang", label: "Declares the page language", weight: 3, status: "pass", detail: "The page declares its language.", suggestion: null },
      ],
    },
  ],
}
