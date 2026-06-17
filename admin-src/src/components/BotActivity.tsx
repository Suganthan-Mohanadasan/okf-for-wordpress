import { Card, CardHeader, CardTitle, CardContent } from "@/components/ui/card"

const C = {
  ink: "#18242c",
  accent: "#2c5e9c",
  track: "#e8ebee",
}

const PURPOSE: Record<string, { label: string; fg: string; bg: string }> = {
  training: { label: "training", fg: "#2c5e9c", bg: "#e7eef7" },
  search: { label: "search", fg: "#16a34a", bg: "#dcfce7" },
  agent: { label: "agent", fg: "#b45309", bg: "#fef3c7" },
  unknown: { label: "other", fg: "#64748b", bg: "#f1f5f9" },
}

export type Agent = {
  slug: string
  label: string
  purpose: string
  hits: number
  first_seen: string | null
  last_seen: string | null
}
export type BotData = {
  range: number
  total_7: number
  total_30: number
  distinct_agents: number
  busiest: Agent | null
  caching: boolean
  agents: Agent[]
  timeseries: { date: string; total: number }[]
  top_pages: { uri: string; hits: number }[]
}

function fmt(s: string | null): string {
  if (!s) return "not yet"
  return s.replace("T", " ").slice(0, 16) + " UTC"
}

function PurposePill({ purpose }: { purpose: string }) {
  const p = PURPOSE[purpose] ?? PURPOSE.unknown
  return (
    <span className="rounded-full px-2 py-0.5 text-xs font-medium" style={{ backgroundColor: p.bg, color: p.fg }}>
      {p.label}
    </span>
  )
}

function Stat({ label, value }: { label: string; value: string | number }) {
  return (
    <Card className="shadow-sm">
      <CardContent className="pt-5">
        <div className="flex flex-col gap-1">
          <span className="text-xs uppercase tracking-wide text-muted-foreground">{label}</span>
          <span className="truncate text-2xl font-bold tabular-nums" style={{ color: C.ink }}>
            {value}
          </span>
        </div>
      </CardContent>
    </Card>
  )
}

function Sparkbars({ series }: { series: { date: string; total: number }[] }) {
  const n = Math.max(1, series.length)
  const max = Math.max(1, ...series.map((p) => p.total))
  const W = 600
  const H = 80
  const gap = 2
  const bw = W / n - gap
  return (
    <svg viewBox={`0 0 ${W} ${H}`} className="h-20 w-full" preserveAspectRatio="none">
      {series.map((p, i) => {
        const h = Math.round((p.total / max) * (H - 4))
        return (
          <rect
            key={i}
            x={i * (W / n)}
            y={H - h}
            width={bw > 0 ? bw : 1}
            height={h}
            rx="1"
            fill={p.total ? C.accent : C.track}
          />
        )
      })}
    </svg>
  )
}

export function BotActivity({ data }: { data: BotData }) {
  return (
    <div className="flex flex-col gap-5">
      <div className="flex items-baseline gap-2">
        <span className="text-base font-bold tracking-tight" style={{ color: C.accent }}>
          BotsBrief
        </span>
        <span className="text-sm text-muted-foreground">AI activity</span>
      </div>

      <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <Stat label="Last 7 days" value={data.total_7} />
        <Stat label="Last 30 days" value={data.total_30} />
        <Stat label="AI agents" value={data.distinct_agents} />
        <Stat label="Busiest" value={data.busiest ? data.busiest.label : "none yet"} />
      </div>

      {data.caching && (
        <div className="rounded-lg border p-3 text-sm" style={{ borderColor: "#f5d9a8", backgroundColor: "#fef3c7", color: "#7c4a02" }}>
          A caching layer looks active. Cached pages are served before WordPress runs, so these counts undercount real crawler traffic.
        </div>
      )}

      <Card className="shadow-sm">
        <CardHeader>
          <CardTitle className="text-base" style={{ color: C.ink }}>
            Daily AI crawler hits
          </CardTitle>
        </CardHeader>
        <CardContent>
          <Sparkbars series={data.timeseries} />
          <p className="mt-2 text-xs text-muted-foreground">
            Last {data.range} days. Only requests that reach WordPress are counted.
          </p>
        </CardContent>
      </Card>

      <Card className="shadow-sm">
        <CardHeader>
          <CardTitle className="text-base" style={{ color: C.ink }}>
            Agents
          </CardTitle>
        </CardHeader>
        <CardContent>
          {data.agents.length === 0 ? (
            <p className="text-sm text-muted-foreground">No AI crawler hits recorded yet.</p>
          ) : (
            <div className="flex flex-col">
              {data.agents.map((a, i) => (
                <div
                  key={a.slug}
                  className="flex items-center gap-3 py-2.5"
                  style={i ? { borderTop: `1px solid ${C.track}` } : undefined}
                >
                  <span className="flex-1 truncate text-sm font-medium" style={{ color: C.ink }}>
                    {a.label}
                  </span>
                  <PurposePill purpose={a.purpose} />
                  <span className="w-24 text-right text-xs text-muted-foreground">last {fmt(a.last_seen)}</span>
                  <span className="w-12 text-right text-sm font-bold tabular-nums" style={{ color: C.accent }}>
                    {a.hits}
                  </span>
                </div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>

      {data.top_pages.length > 0 && (
        <Card className="shadow-sm">
          <CardHeader>
            <CardTitle className="text-base" style={{ color: C.ink }}>
              Most crawled pages
            </CardTitle>
          </CardHeader>
          <CardContent>
            <div className="flex flex-col">
              {data.top_pages.map((p, i) => (
                <div
                  key={p.uri + i}
                  className="flex items-center gap-3 py-2"
                  style={i ? { borderTop: `1px solid ${C.track}` } : undefined}
                >
                  <span className="flex-1 truncate text-sm" style={{ color: C.ink }}>
                    {p.uri}
                  </span>
                  <span className="text-sm font-bold tabular-nums" style={{ color: C.accent }}>
                    {p.hits}
                  </span>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      )}
    </div>
  )
}
