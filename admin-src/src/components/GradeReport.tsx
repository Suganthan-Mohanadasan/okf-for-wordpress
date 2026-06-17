import { Accordion, Card, Group, Paper, Progress, Stack, Text, Title } from "@mantine/core"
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

function SuggestionBox({ s }: { s: NonNullable<Suggestion> }) {
  const rows = [
    { h: "What this means", t: s.what },
    { h: "Why it matters", t: s.why },
    { h: "How to fix it", t: s.how },
  ]
  return (
    <Paper radius="sm" p="md" style={{ background: "var(--bb-soft)", border: "1px solid var(--bb-border)" }}>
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
      <Paper withBorder radius="md" p="lg" style={{ background: "var(--bb-hero-wash), var(--mantine-color-body)" }}>
        <Group gap="xl" wrap="nowrap">
          <ScoreRing score={data.score} />
          <Stack gap={2}>
            <Title order={2} style={{ color }}>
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
      </Paper>

      {data.categories.map((cat) => (
        <Card key={cat.key} withBorder radius="md" p="lg">
          <Group justify="space-between" align="center" mb={cat.pending ? 0 : "xs"}>
            <Text fw={700} size="md" style={{ color: "var(--bb-ink)" }}>
              {cat.label}
            </Text>
            <Text fw={800} fz="lg" style={{ color: cat.pending ? "var(--bb-na-fg)" : bandHex(cat.score) }}>
              {cat.pending ? "soon" : cat.score}
            </Text>
          </Group>
          {!cat.pending && <Progress value={cat.score ?? 0} color={bandHex(cat.score)} size="sm" radius="xl" mb="md" />}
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
      ))}
    </Stack>
  )
}
