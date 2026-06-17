import {
  Card,
  CardHeader,
  CardTitle,
  CardDescription,
  CardContent,
} from "@/components/ui/card"
import { Badge } from "@/components/ui/badge"
import {
  Accordion,
  AccordionItem,
  AccordionTrigger,
  AccordionContent,
} from "@/components/ui/accordion"
import { Progress } from "@/components/ui/progress"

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

const STATUS: Record<Status, { label: string; variant: "secondary" | "outline" | "destructive" }> = {
  pass: { label: "Pass", variant: "secondary" },
  warn: { label: "Needs work", variant: "outline" },
  fail: { label: "Fix", variant: "destructive" },
  na: { label: "N/A", variant: "outline" },
}

const GRADE_BLURB: Record<string, string> = {
  A: "Excellent. AI agents can read this cleanly.",
  B: "Good, with a few things worth fixing.",
  C: "Readable, but leaving value on the table.",
  D: "Hard for AI agents to read. Worth attention.",
  F: "AI agents struggle to read this page.",
}

export function GradeReport({ data }: { data: Grade }) {
  const letter = data.letter ?? "?"
  return (
    <div className="flex flex-col gap-6">
      <Card>
        <CardHeader>
          <CardTitle>AI agent readiness</CardTitle>
          <CardDescription className="truncate">{data.url}</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="flex items-center gap-6">
            <div className="flex size-24 flex-col items-center justify-center rounded-full border-4 border-primary">
              <span className="text-3xl font-bold leading-none">{data.score ?? "?"}</span>
              <span className="text-xs text-muted-foreground">/ 100</span>
            </div>
            <div className="flex flex-col gap-1">
              <span className="text-2xl font-semibold">Grade {letter}</span>
              <span className="text-sm text-muted-foreground">{GRADE_BLURB[letter] ?? ""}</span>
            </div>
          </div>
        </CardContent>
      </Card>

      {data.categories.map((cat) => (
        <Card key={cat.key}>
          <CardHeader>
            <CardTitle className="flex items-center justify-between gap-4">
              <span>{cat.label}</span>
              <span className="text-muted-foreground">
                {cat.pending ? "soon" : `${cat.score ?? 0}`}
              </span>
            </CardTitle>
            {!cat.pending && <Progress value={cat.score ?? 0} />}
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
                        <Badge variant={STATUS[ch.status].variant}>{STATUS[ch.status].label}</Badge>
                        <span className="flex-1">{ch.label}</span>
                      </span>
                    </AccordionTrigger>
                    <AccordionContent>
                      <div className="flex flex-col gap-3">
                        <p className="text-sm text-muted-foreground">{ch.detail}</p>
                        {ch.suggestion && (
                          <div className="flex flex-col gap-2 rounded-md bg-muted p-3">
                            <div>
                              <p className="text-xs font-semibold uppercase text-muted-foreground">What this means</p>
                              <p className="text-sm">{ch.suggestion.what}</p>
                            </div>
                            <div>
                              <p className="text-xs font-semibold uppercase text-muted-foreground">Why it matters</p>
                              <p className="text-sm">{ch.suggestion.why}</p>
                            </div>
                            <div>
                              <p className="text-xs font-semibold uppercase text-muted-foreground">How to fix it</p>
                              <p className="text-sm">{ch.suggestion.how}</p>
                            </div>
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
