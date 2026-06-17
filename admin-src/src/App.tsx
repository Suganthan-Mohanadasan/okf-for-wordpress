import { useEffect, useState } from "react"
import { Group, Loader, Text } from "@mantine/core"
import { PageShell } from "@/components/brand/PageShell"
import { GradeReport, type Grade } from "@/components/GradeReport"
import { BotActivity, type BotData } from "@/components/BotActivity"
import { Dashboard } from "@/components/Dashboard"
import { AgentPreview } from "@/components/AgentPreview"
import { fixture } from "@/lib/fixture"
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
    subtitle: "How readable your site is to AI agents, the fixes that matter most, and which bots are reading it.",
  },
  grade: {
    title: "AI Readiness Grade",
    subtitle: "An honest, real-time grade of how well AI crawlers and agents can read this page.",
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

  const needGrade = view === "dashboard" || view === "grade"
  const needBots = view === "dashboard" || view === "bots"

  const [grade, setGrade] = useState<Grade | null>(cfg ? null : fixture)
  const [bots, setBots] = useState<BotData | null>(cfg ? null : botsFixture)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (!cfg) return
    const headers = { "X-WP-Nonce": cfg.nonce }
    const get = (url: string) =>
      fetch(url, { headers }).then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
    if (needGrade)
      get(`${cfg.rest}/grade?url=${encodeURIComponent(cfg.target)}`)
        .then(setGrade)
        .catch((e) => setError(String(e?.message ?? e)))
    if (needBots)
      get(`${cfg.rest}/bots?days=30`)
        .then(setBots)
        .catch((e) => setError(String(e?.message ?? e)))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const meta = META[view]
  const loading = (needGrade && !grade) || (needBots && !bots)

  function body() {
    if (view === "agent") return <AgentPreview />
    if (error)
      return (
        <Text size="sm" c="red">
          Could not load: {error}
        </Text>
      )
    if (loading)
      return (
        <Group gap="xs">
          <Loader size="sm" />
          <Text size="sm" c="dimmed">
            Loading…
          </Text>
        </Group>
      )
    if (view === "dashboard") return <Dashboard grade={grade!} bots={bots!} />
    if (view === "bots") return <BotActivity data={bots!} />
    return <GradeReport data={grade!} />
  }

  return (
    <PageShell title={meta.title} subtitle={meta.subtitle} version={cfg?.version}>
      {body()}
    </PageShell>
  )
}

export default App
