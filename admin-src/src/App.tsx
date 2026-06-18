import { useEffect, useState } from "react"
import { Group, Loader, Text } from "@mantine/core"
import { PageShell } from "@/components/brand/PageShell"
import { BotActivity, type BotData } from "@/components/BotActivity"
import { Dashboard } from "@/components/Dashboard"
import { GradeOverview } from "@/components/GradeOverview"
import { AgentPreview } from "@/components/AgentPreview"
import { botsFixture } from "@/lib/fixture-bots"

declare global {
  interface Window {
    BotsBriefData?: { view: string; rest: string; nonce: string; target: string; version?: string }
  }
}

type View = "dashboard" | "grade" | "bots" | "agent"

const VIEWS: View[] = ["dashboard", "grade", "bots", "agent"]

const META: Record<View, { title: string; subtitle: string }> = {
  dashboard: {
    title: "Dashboard",
    subtitle: "Your site's AI readiness at a glance, the agent layer, and which bots are reading you.",
  },
  grade: {
    title: "AI Readiness Grade",
    subtitle: "A site-wide view of how well AI crawlers and agents can read your pages. Each post is graded in the editor.",
  },
  bots: {
    title: "AI Activity",
    subtitle: "Which AI crawlers and agents are reading your site, how often, and which pages.",
  },
  agent: {
    title: "Agent",
    subtitle: "Turn your site into something AI agents can act on, not just read.",
  },
}

export function App() {
  const cfg = typeof window !== "undefined" ? window.BotsBriefData : undefined
  const devView =
    !cfg && typeof window !== "undefined" ? new URLSearchParams(window.location.search).get("view") : null
  const raw = cfg?.view ?? devView ?? "dashboard"
  const view: View = (VIEWS as string[]).includes(raw) ? (raw as View) : "dashboard"

  // Only the bot monitor reads from the network now; it queries the database,
  // so no self-fetch and no loopback. Per-page grading lives in the editor and
  // a site scan (both later), so the grade views need no live fetch.
  const needBots = view === "dashboard" || view === "bots"

  const [bots, setBots] = useState<BotData | null>(cfg ? null : botsFixture)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (!cfg || !needBots) return
    fetch(`${cfg.rest}/bots?days=30`, { headers: { "X-WP-Nonce": cfg.nonce } })
      .then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
      .then(setBots)
      .catch((e) => setError(String(e?.message ?? e)))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const meta = META[view]

  function body() {
    if (view === "agent") return <AgentPreview />
    if (view === "grade") return <GradeOverview />
    if (error)
      return (
        <Text size="sm" c="red">
          Could not load: {error}
        </Text>
      )
    if (needBots && !bots)
      return (
        <Group gap="xs">
          <Loader size="sm" />
          <Text size="sm" c="dimmed">
            Loading…
          </Text>
        </Group>
      )
    if (view === "bots") return <BotActivity data={bots!} />
    return <Dashboard bots={bots!} />
  }

  return (
    <PageShell title={meta.title} subtitle={meta.subtitle} version={cfg?.version}>
      {body()}
    </PageShell>
  )
}

export default App
