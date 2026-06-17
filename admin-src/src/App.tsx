import { useEffect, useState } from "react"
import { GradeReport, type Grade } from "@/components/GradeReport"
import { BotActivity, type BotData } from "@/components/BotActivity"
import { fixture } from "@/lib/fixture"
import { botsFixture } from "@/lib/fixture-bots"

declare global {
  interface Window {
    BotsBriefData?: { view: string; rest: string; nonce: string; target: string }
  }
}

export function App() {
  const cfg = typeof window !== "undefined" ? window.BotsBriefData : undefined
  // Standalone dev/preview can pick a view with ?view=bots; wp-admin sets it in BotsBriefData.
  const devView =
    !cfg && typeof window !== "undefined" ? new URLSearchParams(window.location.search).get("view") : null
  const view: "grade" | "bots" = cfg?.view === "bots" || devView === "bots" ? "bots" : "grade"

  const [data, setData] = useState<Grade | BotData | null>(
    cfg ? null : view === "bots" ? botsFixture : fixture
  )
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (!cfg) return
    const url =
      view === "bots"
        ? `${cfg.rest}/bots?days=30`
        : `${cfg.rest}/grade?url=${encodeURIComponent(cfg.target)}`
    fetch(url, { headers: { "X-WP-Nonce": cfg.nonce } })
      .then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
      .then(setData)
      .catch((e) => setError(String(e?.message ?? e)))
  }, [])

  return (
    <div className="mx-auto w-full max-w-3xl p-6">
      {error ? (
        <p className="text-sm text-destructive">Could not load: {error}</p>
      ) : !data ? (
        <p className="text-sm text-muted-foreground">Loading…</p>
      ) : view === "bots" ? (
        <BotActivity data={data as BotData} />
      ) : (
        <GradeReport data={data as Grade} />
      )}
    </div>
  )
}

export default App
