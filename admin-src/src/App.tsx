import { useEffect, useState } from "react"
import { Group, Loader, Text } from "@mantine/core"
import { PageShell } from "@/components/brand/PageShell"
import { BotActivity, type BotData } from "@/components/BotActivity"
import { Dashboard } from "@/components/Dashboard"
import { GradeOverview } from "@/components/GradeOverview"
import { Agent, type AgentData } from "@/components/Agent"
import { botsFixture } from "@/lib/fixture-bots"
import { agentFixture } from "@/lib/fixture-agent"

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

  const needBots = view === "dashboard" || view === "bots"
  const needAgent = view === "agent"

  const [bots, setBots] = useState<BotData | null>(cfg ? null : botsFixture)
  const [agent, setAgent] = useState<AgentData | null>(cfg ? null : agentFixture)
  const [busy, setBusy] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (!cfg) return
    const headers = { "X-WP-Nonce": cfg.nonce }
    const get = (url: string) =>
      fetch(url, { headers }).then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
    if (needBots) get(`${cfg.rest}/bots?days=30`).then(setBots).catch((e) => setError(String(e?.message ?? e)))
    if (needAgent) get(`${cfg.rest}/agent`).then(setAgent).catch((e) => setError(String(e?.message ?? e)))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  function toggle(key: string, enabled: boolean) {
    if (!cfg) {
      setAgent((a) => (a ? { ...a, capabilities: a.capabilities.map((c) => (c.key === key ? { ...c, enabled } : c)) } : a))
      return
    }
    setBusy(key)
    fetch(`${cfg.rest}/agent`, {
      method: "POST",
      headers: { "X-WP-Nonce": cfg.nonce, "Content-Type": "application/json" },
      body: JSON.stringify({ key, enabled }),
    })
      .then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
      .then(setAgent)
      .catch((e) => setError(String(e?.message ?? e)))
      .finally(() => setBusy(null))
  }

  const meta = META[view]

  function body() {
    if (view === "grade") return <GradeOverview />
    if (error)
      return (
        <Text size="sm" c="red">
          Could not load: {error}
        </Text>
      )
    if ((needBots && !bots) || (needAgent && !agent))
      return (
        <Group gap="xs">
          <Loader size="sm" />
          <Text size="sm" c="dimmed">
            Loading…
          </Text>
        </Group>
      )
    if (view === "agent") return <Agent data={agent!} onToggle={toggle} busy={busy} />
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
