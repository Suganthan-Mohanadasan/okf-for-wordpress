// Illustrative AI-activity payload (the shape botsbrief/v1/bots returns), for
// developing and previewing the AI Activity view without WordPress.
import type { Agent, BotData } from "@/components/BotActivity"

const start = new Date("2026-05-19T00:00:00Z")
const totals = [4, 7, 5, 9, 12, 8, 6, 11, 14, 10, 7, 13, 18, 15, 9, 12, 20, 17, 11, 14, 22, 19, 13, 16, 24, 21, 15, 18, 26, 23]

const agents: Agent[] = [
  { slug: "gptbot", label: "OpenAI GPTBot", purpose: "training", hits: 201, first_seen: "2026-05-20 08:12:00", last_seen: "2026-06-17 19:40:00" },
  { slug: "claudebot", label: "Anthropic ClaudeBot", purpose: "training", hits: 143, first_seen: "2026-05-21 03:44:00", last_seen: "2026-06-17 16:05:00" },
  { slug: "perplexitybot", label: "PerplexityBot", purpose: "search", hits: 98, first_seen: "2026-05-22 11:20:00", last_seen: "2026-06-17 09:51:00" },
  { slug: "oai-searchbot", label: "OpenAI SearchBot", purpose: "search", hits: 71, first_seen: "2026-05-25 14:02:00", last_seen: "2026-06-16 22:18:00" },
  { slug: "google-extended", label: "Google-Extended", purpose: "training", hits: 42, first_seen: "2026-05-28 06:30:00", last_seen: "2026-06-15 04:12:00" },
  { slug: "chatgpt-user", label: "ChatGPT-User", purpose: "agent", hits: 28, first_seen: "2026-06-01 19:09:00", last_seen: "2026-06-17 18:33:00" },
]

const pages = ["/", "/blog/agent-ready-guide/", "/pricing/", "/about/", "/blog/llms-txt-is-a-dud/"]

export const botsFixture: BotData = {
  range: 30,
  total_7: 142,
  total_30: 583,
  distinct_agents: 6,
  busiest: agents[0],
  caching: false,
  agents,
  timeseries: totals.map((t, i) => {
    const d = new Date(start)
    d.setUTCDate(start.getUTCDate() + i)
    return { date: d.toISOString().slice(0, 10), total: t }
  }),
  top_pages: [
    { uri: "/", hits: 64 },
    { uri: "/blog/agent-ready-guide/", hits: 51 },
    { uri: "/pricing/", hits: 39 },
    { uri: "/blog/llms-txt-is-a-dud/", hits: 33 },
    { uri: "/about/", hits: 21 },
  ],
  recent: Array.from({ length: 24 }, (_, i) => {
    const a = agents[i % agents.length]
    const d = new Date("2026-06-17T19:40:00Z")
    d.setUTCMinutes(d.getUTCMinutes() - i * 37)
    return { slug: a.slug, label: a.label, purpose: a.purpose, uri: pages[i % pages.length], at: d.toISOString().slice(0, 19).replace("T", " ") }
  }),
}
