import { Box, Card, Group, Paper, Progress, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Activity, ArrowRight, Bot } from "lucide-react"
import { ScoreRing } from "@/components/brand/ScoreRing"
import { StatusPill } from "@/components/brand/StatusPill"
import { bandHex, GRADE_BLURB } from "@/lib/status"
import type { Check, Grade } from "@/components/GradeReport"
import type { BotData } from "@/components/BotActivity"

// The five Layer-3 capabilities (the "Act" track). None are built yet, so the
// Dashboard shows the wedge as a teaser, not a grade.
const CAPABILITIES = ["Markdown endpoints", "MCP server", "llms.txt", "WebMCP (beta)", "Discovery files"]

function topFixes(grade: Grade): Array<Check & { category: string }> {
  const rank = { fail: 0, warn: 1, pass: 2, na: 3 } as const
  return grade.categories
    .flatMap((c) => c.checks.map((ch) => ({ ...ch, category: c.label })))
    .filter((ch) => ch.status === "fail" || ch.status === "warn")
    .sort((a, b) => rank[a.status] - rank[b.status] || b.weight - a.weight)
    .slice(0, 3)
}

export function Dashboard({ grade, bots }: { grade: Grade; bots: BotData }) {
  const letter = grade.letter ?? "?"
  const color = bandHex(grade.score)
  const fixes = topFixes(grade)
  const scored = grade.categories.filter((c) => !c.pending)

  return (
    <Stack gap="lg">
      <Paper withBorder radius="md" p="xl" style={{ background: "var(--bb-hero-wash), var(--mantine-color-body)" }}>
        <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="xl" verticalSpacing="lg">
          <Group gap="lg" wrap="nowrap">
            <ScoreRing score={grade.score} />
            <Stack gap={2}>
              <Title order={2} style={{ color }}>
                Grade {letter}
              </Title>
              <Text c="dimmed" size="sm">
                {GRADE_BLURB[letter] ?? ""}
              </Text>
              <Text c="dimmed" size="xs" mt={4} lineClamp={1}>
                {grade.url}
              </Text>
            </Stack>
          </Group>
          <Stack gap="sm" justify="center">
            {scored.map((c) => (
              <Group key={c.key} gap="sm" wrap="nowrap">
                <Text size="xs" fw={500} style={{ width: 150, flexShrink: 0, color: "var(--bb-ink)" }}>
                  {c.label}
                </Text>
                <Progress value={c.score ?? 0} color={bandHex(c.score)} size="sm" radius="xl" style={{ flex: 1 }} />
                <Text size="xs" fw={700} style={{ width: 26, textAlign: "right", color: bandHex(c.score) }}>
                  {c.score}
                </Text>
              </Group>
            ))}
          </Stack>
        </SimpleGrid>
      </Paper>

      <Card withBorder radius="md" p="lg">
        <Text fw={700} mb="md" style={{ color: "var(--bb-ink)" }}>
          Top fixes
        </Text>
        {fixes.length === 0 ? (
          <Text c="dimmed" size="sm">
            Nothing failing. This page reads cleanly for AI agents.
          </Text>
        ) : (
          <Stack gap="md">
            {fixes.map((ch) => (
              <Group key={ch.id} gap="sm" wrap="nowrap" align="flex-start">
                <StatusPill status={ch.status} />
                <Box style={{ flex: 1, minWidth: 0 }}>
                  <Text size="sm" fw={500} style={{ color: "var(--bb-ink)" }}>
                    {ch.label}
                  </Text>
                  <Text size="xs" c="dimmed">
                    {ch.category}
                    {ch.suggestion ? ` — ${ch.suggestion.how}` : ""}
                  </Text>
                </Box>
              </Group>
            ))}
            <Text size="xs" c="dimmed">
              Open the Grade tab for every check and how to fix it.
            </Text>
          </Stack>
        )}
      </Card>

      <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="lg">
        <Card withBorder radius="md" p="lg">
          <Group gap="xs" mb="md">
            <ThemeIcon variant="light" radius="md" size="md">
              <Bot size={16} strokeWidth={2} />
            </ThemeIcon>
            <Text fw={700} style={{ color: "var(--bb-ink)" }}>
              Agent capabilities
            </Text>
          </Group>
          <Text size="sm" mb="sm">
            <Text span fw={700} style={{ color: "var(--bb-ink)" }}>
              0 of {CAPABILITIES.length}
            </Text>{" "}
            <Text span c="dimmed">
              enabled
            </Text>
          </Text>
          <Stack gap={6} mb="sm">
            {CAPABILITIES.map((cap) => (
              <Group key={cap} gap="xs" wrap="nowrap">
                <span
                  style={{ width: 14, height: 14, borderRadius: 4, border: "1px solid var(--bb-border-strong)", flexShrink: 0 }}
                />
                <Text size="sm" c="dimmed">
                  {cap}
                </Text>
              </Group>
            ))}
          </Stack>
          <Group gap={4} style={{ color: "var(--bb-accent)" }}>
            <Text size="xs" fw={500}>
              Make your site agent-addressable in the Agent tab
            </Text>
            <ArrowRight size={13} />
          </Group>
        </Card>

        <Card withBorder radius="md" p="lg">
          <Group gap="xs" mb="md">
            <ThemeIcon variant="light" radius="md" size="md">
              <Activity size={16} strokeWidth={2} />
            </ThemeIcon>
            <Text fw={700} style={{ color: "var(--bb-ink)" }}>
              AI activity
            </Text>
          </Group>
          <Group align="baseline" gap="xs" mb="sm">
            <Text fw={800} fz={30} lh={1} style={{ color: "var(--bb-ink)" }}>
              {bots.total_7}
            </Text>
            <Text size="sm" c="dimmed">
              crawler hits, last 7 days
            </Text>
          </Group>
          <Group gap="xl" mb="sm">
            <Text size="sm">
              <Text span fw={700} style={{ color: "var(--bb-ink)" }}>
                {bots.distinct_agents}
              </Text>{" "}
              <Text span c="dimmed">
                AI agents
              </Text>
            </Text>
            <Text size="sm">
              <Text span fw={700} style={{ color: "var(--bb-ink)" }}>
                {bots.busiest ? bots.busiest.label : "none yet"}
              </Text>{" "}
              <Text span c="dimmed">
                busiest
              </Text>
            </Text>
          </Group>
          <Text size="xs" c="dimmed">
            See who is reading your site, and when, in the AI Activity tab.
          </Text>
        </Card>
      </SimpleGrid>
    </Stack>
  )
}
