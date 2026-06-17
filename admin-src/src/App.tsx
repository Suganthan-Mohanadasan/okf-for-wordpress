import { useEffect, useState } from "react"
import { GradeReport, type Grade } from "@/components/GradeReport"
import { fixture } from "@/lib/fixture"

declare global {
  interface Window {
    BotsBriefData?: { restUrl: string; nonce: string; target: string }
  }
}

export function App() {
  const cfg = typeof window !== "undefined" ? window.BotsBriefData : undefined
  // In wp-admin we fetch the live grade; standalone (dev/preview) shows the fixture.
  const [data, setData] = useState<Grade | null>(cfg ? null : fixture)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (!cfg) return
    fetch(`${cfg.restUrl}?url=${encodeURIComponent(cfg.target)}`, {
      headers: { "X-WP-Nonce": cfg.nonce },
    })
      .then((r) => (r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`))))
      .then((d: Grade) => setData(d))
      .catch((e) => setError(String(e?.message ?? e)))
  }, [])

  return (
    <div className="mx-auto w-full max-w-2xl p-6">
      {error ? (
        <p className="text-sm text-destructive">Could not load the grade: {error}</p>
      ) : data ? (
        <GradeReport data={data} />
      ) : (
        <p className="text-sm text-muted-foreground">Grading the page…</p>
      )}
    </div>
  )
}

export default App
