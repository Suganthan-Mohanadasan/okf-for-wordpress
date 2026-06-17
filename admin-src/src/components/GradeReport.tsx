import {
  Card,
  CardHeader,
  CardTitle,
  CardContent,
} from "@/components/ui/card"
import {
  Accordion,
  AccordionItem,
  AccordionTrigger,
  AccordionContent,
} from "@/components/ui/accordion"

export type Status = "pass" | "warn" | "fail" | "na"
export type Suggestion = { what: string; why: string; how: string } | null
export type Check = {
  id: string
  label: string
  weight: number
  status: Status
  detail: string
  suggestion: Suggestion
}
export type Category = {
  key: string
  label: string
  weight: number
  score: number | null
  pending?: boolean
  checks: Check[]
}
export type Grade = {
  url: string
  score: number | null
  letter: string | null
  categories: Category[]
}

// One source of truth for colour. Brand slate-blue accent, traffic-light status.
const C = {
  ink: "#18242c",
  accent: "#2c5e9c",
  track: "#e8ebee",
  pass: { fg: "#16a34a", bg: "#dcfce7" },
  warn: { fg: "#b45309", bg: "#fef3c7" },
  fail: { fg: "#dc2626", bg: "#fee2e2" },
  na: { fg: "#64748b", bg: "#f1f5f9" },
}

const STATUS: Record<Status, { label: string; tone: keyof typeof C & ("pass" | "warn" | "fail" | "na") }> = {
  pass: { label: "Pass", tone: "pass" },
  warn: { label: "Needs work", tone: "warn" },
  fail: { label: "Fix", tone: "fail" },
  na: { label: "N/A", tone: "na" },
}

const GRADE_BLURB: Record<string, string> = {
  A: "Excellent. AI agents can read this cleanly.",
  B: "Good, with a few things worth fixing.",
  C: "Readable, but leaving value on the table.",
  D: "Hard for AI agents to read. Worth attention.",
  F: "AI agents struggle to read this page.",
}

function bandColor(score: number | null): string {
  if (score === null) return C.na.fg
  if (score >= 75) return C.pass.fg
  if (score >= 60) return C.warn.fg
  if (score >= 40) return "#ea580c"
  return C.fail.fg
}

function ScoreRing({ score }: { score: number | null }) {
  const r = 52
  const circ = 2 * Math.PI * r
  const pct = Math.max(0, Math.min(100, score ?? 0))
  const color = bandColor(score)
  return (
    <svg viewBox="0 0 120 120" className="size-28 shrink-0">
      <circle cx="60" cy="60" r={r} fill="none" stroke={C.track} strokeWidth="11" />
      <circle
        cx="60"
        cy="60"
        r={r}
        fill="none"
        stroke={color}
        strokeWidth="11"
        strokeLinecap="round"
        strokeDasharray={circ}
        strokeDashoffset={circ * (1 - pct / 100)}
        transform="rotate(-90 60 60)"
      />
      <text x="60" y="63" textAnchor="middle" fontSize="32" fontWeight="700" fill={color}>
        {score ?? "?"}
      </text>
      <text x="60" y="82" textAnchor="middle" fontSize="11" fill={C.na.fg}>
        / 100
      </text>
    </svg>
  )
}

function StatusPill({ status }: { status: Status }) {
  const tone = C[STATUS[status].tone]
  return (
    <span
      className="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
      style={{ backgroundColor: tone.bg, color: tone.fg }}
    >
      <span className="size-1.5 rounded-full" style={{ backgroundColor: tone.fg }} />
      {STATUS[status].label}
    </span>
  )
}

function Bar({ score }: { score: number | null }) {
  return (
    <div className="h-2 w-full overflow-hidden rounded-full" style={{ backgroundColor: C.track }}>
      <div
        className="h-full rounded-full transition-all"
        style={{ width: `${score ?? 0}%`, backgroundColor: bandColor(score) }}
      />
    </div>
  )
}

export function GradeReport({ data }: { data: Grade }) {
  const letter = data.letter ?? "?"
  const color = bandColor(data.score)
  return (
    <div className="flex flex-col gap-5">
      <div className="flex items-baseline gap-2">
        <span className="text-base font-bold tracking-tight" style={{ color: C.accent }}>
          BotsBrief
        </span>
        <span className="text-sm text-muted-foreground">AI agent readiness</span>
      </div>

      <Card className="overflow-hidden border-0 shadow-sm" style={{ background: "linear-gradient(180deg,#ffffff,#f7f9fb)" }}>
        <CardContent className="pt-6">
          <div className="flex items-center gap-6">
            <ScoreRing score={data.score} />
            <div className="flex flex-col gap-1">
              <span className="text-3xl font-bold" style={{ color }}>
                Grade {letter}
              </span>
              <span className="text-sm text-muted-foreground">{GRADE_BLURB[letter] ?? ""}</span>
              <span className="mt-1 max-w-md truncate text-xs text-muted-foreground">{data.url}</span>
            </div>
          </div>
        </CardContent>
      </Card>

      {data.categories.map((cat) => (
        <Card key={cat.key} className="shadow-sm">
          <CardHeader>
            <CardTitle className="flex items-center justify-between gap-4 text-base">
              <span style={{ color: C.ink }}>{cat.label}</span>
              <span
                className="text-lg font-bold tabular-nums"
                style={{ color: cat.pending ? C.na.fg : bandColor(cat.score) }}
              >
                {cat.pending ? "soon" : cat.score}
              </span>
            </CardTitle>
            {!cat.pending && <Bar score={cat.score} />}
          </CardHeader>
          <CardContent>
            {cat.pending ? (
              <p className="text-sm text-muted-foreground">Coming soon.</p>
            ) : (
              <Accordion type="multiple" className="w-full">
                {cat.checks.map((ch) => (
                  <AccordionItem key={ch.id} value={ch.id}>
                    <AccordionTrigger>
                      <span className="flex flex-1 items-center gap-3 text-left">
                        <StatusPill status={ch.status} />
                        <span className="flex-1 text-sm">{ch.label}</span>
                      </span>
                    </AccordionTrigger>
                    <AccordionContent>
                      <div className="flex flex-col gap-3">
                        <p className="text-sm text-muted-foreground">{ch.detail}</p>
                        {ch.suggestion && (
                          <div
                            className="flex flex-col gap-3 rounded-lg border p-4"
                            style={{ borderColor: C.track, backgroundColor: "#fafbfc" }}
                          >
                            {[
                              { h: "What this means", t: ch.suggestion.what },
                              { h: "Why it matters", t: ch.suggestion.why },
                              { h: "How to fix it", t: ch.suggestion.how },
                            ].map((b) => (
                              <div key={b.h} className="flex flex-col gap-0.5">
                                <span
                                  className="text-[11px] font-semibold uppercase tracking-wide"
                                  style={{ color: C.accent }}
                                >
                                  {b.h}
                                </span>
                                <span className="text-sm" style={{ color: C.ink }}>
                                  {b.t}
                                </span>
                              </div>
                            ))}
                          </div>
                        )}
                      </div>
                    </AccordionContent>
                  </AccordionItem>
                ))}
              </Accordion>
            )}
          </CardContent>
        </Card>
      ))}
    </div>
  )
}
