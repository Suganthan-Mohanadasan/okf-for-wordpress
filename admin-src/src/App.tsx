import { useEffect, useState } from "react"
import { Group, Loader, Text } from "@mantine/core"
import { PageShell } from "@/components/brand/PageShell"
import { BotActivity, type BotData } from "@/components/BotActivity"
import { Dashboard } from "@/components/Dashboard"
import { type ScanData } from "@/components/GradeOverview"
import { Readiness, type Api } from "@/components/Readiness"
import { Agent, type AgentData } from "@/components/Agent"
import { Onboarding } from "@/components/Onboarding"
import { botsFixture } from "@/lib/fixture-bots"
import { agentFixture } from "@/lib/fixture-agent"
import { scanFixture } from "@/lib/fixture-scan"

declare global {
  interface Window {
    BotsBriefData?: { view: string; rest: string; nonce: string; target: string; version?: string }
  }
}

type View = "dashboard" | "readiness" | "bots" | "agent" | "onboarding"

const VIEWS: View[] = ["dashboard", "readiness", "bots", "agent", "onboarding"]

const META: Record<View, { title: string; subtitle: string }> = {
  dashboard: {
    title: "Dashboard",
    subtitle: "Your site's AI readiness at a glance, the agent layer, and which bots are reading you.",
  },
  readiness: {
    title: "Readiness",
    subtitle: "How well AI crawlers and agents can find, reach, and read each of your pages.",
  },
  bots: {
    title: "Activity",
    subtitle: "Which AI crawlers and agents are reading your site, how often, and which pages.",
  },
  agent: {
    title: "Agent",
    subtitle: "Turn your site into something AI agents can act on, not just read.",
  },
  onboarding: {
    title: "Welcome to BotsBrief",
    subtitle: "",
  },
}

export function App() {
  const cfg = typeof window !== "undefined" ? window.BotsBriefData : undefined
  const devView =
    !cfg && typeof window !== "undefined" ? new URLSearchParams(window.location.search).get("view") : null
  const raw0 = cfg?.view ?? devView ?? "dashboard"
  const raw = raw0 === "grade" ? "readiness" : raw0
  const view: View = (VIEWS as string[]).includes(raw) ? (raw as View) : "dashboard"
  const pageUrl = (slug: string) =>
    typeof window !== "undefined" ? `${window.location.pathname}?page=${slug}` : "#"
  // Deep link from the Dashboard's next-best-action button straight into a
  // page's Readiness detail view: ?page=botsbrief-readiness&bb_post=<id>.
  const initialPostId =
    typeof window !== "undefined" ? Number(new URLSearchParams(window.location.search).get("bb_post")) || null : null

  const onboarding = view === "onboarding"
  const needBots = !onboarding && (view === "dashboard" || view === "bots")
  const needAgent = !onboarding && (view === "agent" || view === "dashboard")
  const needScan = !onboarding && (view === "dashboard" || view === "readiness")

  const [bots, setBots] = useState<BotData | null>(cfg ? null : botsFixture)
  const [agent, setAgent] = useState<AgentData | null>(cfg ? null : agentFixture)
  const [scan, setScan] = useState<ScanData | null>(cfg ? null : scanFixture)
  const [scanning, setScanning] = useState<{ scanned: number; total: number } | null>(null)
  const [busy, setBusy] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)

  const headers = cfg ? { "X-WP-Nonce": cfg.nonce } : undefined

  // Small REST helper handed to views that fetch on their own (Readiness
  // detail + graph, the Agent Bundle tab). Falls back to rejecting in the
  // fixture-driven dev preview, where those views show their empty states.
  const api: Api = {
    get: (path: string) =>
      cfg
        ? fetch(`${cfg.rest}${path}`, { headers }).then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
        : Promise.reject(new Error("preview")),
    post: (path: string, body: unknown) =>
      cfg
        ? fetch(`${cfg.rest}${path}`, {
            method: "POST",
            headers: { "X-WP-Nonce": cfg.nonce, "Content-Type": "application/json" },
            body: JSON.stringify(body),
          }).then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
        : Promise.reject(new Error("preview")),
  }

  useEffect(() => {
    if (!cfg) return
    const get = (url: string) =>
      fetch(url, { headers }).then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
    if (needBots) get(`${cfg.rest}/bots?days=30`).then(setBots).catch((e) => setError(String(e?.message ?? e)))
    if (needAgent) get(`${cfg.rest}/agent`).then(setAgent).catch((e) => setError(String(e?.message ?? e)))
    if (needScan) get(`${cfg.rest}/scan-results`).then(setScan).catch((e) => setError(String(e?.message ?? e)))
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

  async function runScan() {
    if (!cfg) return
    setScanning({ scanned: 0, total: 0 })
    try {
      let offset = 0
      let done = false
      do {
        const r = await fetch(`${cfg.rest}/scan`, {
          method: "POST",
          headers: { "X-WP-Nonce": cfg.nonce, "Content-Type": "application/json" },
          body: JSON.stringify({ offset, size: 10 }),
        }).then((res) => (res.ok ? res.json() : Promise.reject(new Error(`HTTP ${res.status}`))))
        setScanning({ scanned: r.scanned, total: r.total })
        offset = r.scanned
        done = r.done || r.total === 0
      } while (!done)
      const res = await fetch(`${cfg.rest}/scan-results`, { headers }).then((r) => r.json())
      setScan(res)
    } catch (e: unknown) {
      setError(String((e as Error)?.message ?? e))
    } finally {
      setScanning(null)
    }
  }

  // The setup wizard owns the whole viewport: no PageShell chrome around it.
  if (view === "onboarding")
    return <Onboarding api={api} readinessUrl={pageUrl("botsbrief-readiness")} dashboardUrl={pageUrl("botsbrief")} />

  const meta = META[view]
  const loading = (needBots && !bots) || (needAgent && !agent) || (needScan && !scan)

  function body() {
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
    if (view === "readiness")
      return (
        <Readiness
          scan={scan}
          onScan={runScan}
          scanning={scanning}
          api={api}
          agentUrl={pageUrl("botsbrief-agent")}
          initialPostId={initialPostId}
        />
      )
    if (view === "agent") return <Agent data={agent!} onToggle={toggle} busy={busy} home={cfg?.target ?? "/"} api={api} />
    if (view === "bots") return <BotActivity data={bots!} />
    return (
      <Dashboard
        bots={bots!}
        scan={scan}
        agent={agent}
        gradeUrl={pageUrl("botsbrief-readiness")}
        agentUrl={pageUrl("botsbrief-agent")}
      />
    )
  }

  return (
    <PageShell title={meta.title} subtitle={meta.subtitle} version={cfg?.version}>
      {body()}
    </PageShell>
  )
}

export default App
