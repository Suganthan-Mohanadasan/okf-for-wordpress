import { Accordion, Card, Group, Paper, Progress, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { CircleDot, Fingerprint, FileCode2, MessageSquareText, ShieldCheck, Target, type LucideIcon } from "lucide-react"
import { ScoreRing } from "@/components/brand/ScoreRing"
import { StatusPill } from "@/components/brand/StatusPill"
import { bandHex, GRADE_BLURB, type Status } from "@/lib/status"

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

function categoryIcon(key: string, label: string): LucideIcon {
  const k = (key + " " + label).toLowerCase()
  if (k.includes("machine") || k.includes("readab")) return FileCode2
  if (k.includes("crawler") || k.includes("access")) return ShieldCheck
  if (k.includes("ground")) return Target
  if (k.includes("answer")) return MessageSquareText
  if (k.includes("identity") || k.includes("fresh")) return Fingerprint
  return CircleDot
}

function SuggestionBox({ s }: { s: NonNullable<Suggestion> }) {
  const rows = [
    { h: "What this means", t: s.what },
    { h: "Why it matters", t: s.why },
    { h: "How to fix it", t: s.how },
  ]
  return (
    <Paper radius="sm" p="md" style={{ background: "var(--bb-soft)", borderLeft: "3px solid var(--bb-accent)" }}>
      <Stack gap="sm">
        {rows.map((r) => (
          <div key={r.h}>
            <Text fz={11} fw={600} tt="uppercase" style={{ letterSpacing: "0.04em", color: "var(--bb-accent)" }}>
              {r.h}
            </Text>
            <Text size="sm" style={{ color: "var(--bb-ink)" }}>
              {r.t}
            </Text>
          </div>
        ))}
      </Stack>
    </Paper>
  )
}

export function GradeReport({ data }: { data: Grade }) {
  const letter = data.letter ?? "?"
  const color = bandHex(data.score)
  return (
    <Stack gap="lg">
      <Card className="bb-wash" shadow="sm" p="xl">
        <Group gap="xl" wrap="nowrap">
          <ScoreRing score={data.score} size={132} />
          <Stack gap={2}>
            <Title order={1} style={{ color }}>
              Grade {letter}
            </Title>
            <Text c="dimmed" size="sm">
              {GRADE_BLURB[letter] ?? ""}
            </Text>
            <Text c="dimmed" size="xs" mt={4} lineClamp={1}>
              {data.url}
            </Text>
          </Stack>
        </Group>
      </Card>

      {data.categories.map((cat) => {
        const Icon = categoryIcon(cat.key, cat.label)
        return (
          <Card key={cat.key} shadow="sm" p="lg">
            <Group justify="space-between" align="center" mb={cat.pending ? 0 : "sm"} wrap="nowrap">
              <Group gap="sm" wrap="nowrap">
                <ThemeIcon size={34} radius="md" variant="light" color="brand">
                  <Icon size={18} strokeWidth={2} />
                </ThemeIcon>
                <Text fw={700} size="md" style={{ color: "var(--bb-ink)" }}>
                  {cat.label}
                </Text>
              </Group>
              <Text fw={800} fz={22} style={{ color: cat.pending ? "var(--bb-na-fg)" : bandHex(cat.score) }}>
                {cat.pending ? "soon" : cat.score}
              </Text>
            </Group>
            {!cat.pending && <Progress value={cat.score ?? 0} color={bandHex(cat.score)} size="md" radius="xl" mb="md" />}
            {cat.pending ? (
              <Text c="dimmed" size="sm">
                Coming soon.
              </Text>
            ) : (
              <Accordion multiple chevronPosition="right" variant="separated" radius="sm">
                {cat.checks.map((ch) => (
                  <Accordion.Item key={ch.id} value={ch.id}>
                    <Accordion.Control>
                      <Group gap="sm" wrap="nowrap">
                        <StatusPill status={ch.status} />
                        <Text size="sm">{ch.label}</Text>
                      </Group>
                    </Accordion.Control>
                    <Accordion.Panel>
                      <Stack gap="sm">
                        <Text size="sm" c="dimmed">
                          {ch.detail}
                        </Text>
                        {ch.suggestion && <SuggestionBox s={ch.suggestion} />}
                      </Stack>
                    </Accordion.Panel>
                  </Accordion.Item>
                ))}
              </Accordion>
            )}
          </Card>
        )
      })}
    </Stack>
  )
}
