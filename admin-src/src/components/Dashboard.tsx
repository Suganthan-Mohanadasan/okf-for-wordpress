import { Box, Button, Card, Group, Progress, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Activity, ArrowRight, Bot, Gauge, Plug, Wrench, Zap } from "lucide-react"
import { ScoreRing } from "@/components/brand/ScoreRing"
import { StatCard } from "@/components/brand/StatCard"
import { StatusPill } from "@/components/brand/StatusPill"
import { bandHex, GRADE_BLURB } from "@/lib/status"
import type { Check, Grade } from "@/components/GradeReport"
import type { BotData } from "@/components/BotActivity"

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
      <SimpleGrid cols={{ base: 2, md: 4 }} spacing="md">
        <StatCard icon={Gauge} label="AI readiness" value={`Grade ${letter}`} sub={`${grade.score ?? "?"} / 100`} accent={color} />
        <StatCard icon={Activity} label="Crawler hits" value={bots.total_7} sub="last 7 days" />
        <StatCard icon={Bot} label="AI agents" value={bots.distinct_agents} sub="reading your site" />
        <StatCard icon={Zap} label="Agent ready" value={`0 / ${CAPABILITIES.length}`} sub="capabilities on" />
      </SimpleGrid>

      <Card className="bb-wash" shadow="sm" p="xl">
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
                <span style={{ width: 8, height: 8, borderRadius: 999, background: bandHex(c.score), flexShrink: 0 }} />
                <Text size="xs" fw={500} style={{ width: 142, flexShrink: 0, color: "var(--bb-ink)" }}>
                  {c.label}
                </Text>
                <Progress value={c.score ?? 0} color={bandHex(c.score)} size="md" radius="xl" style={{ flex: 1 }} />
                <Text size="xs" fw={700} style={{ width: 26, textAlign: "right", color: bandHex(c.score) }}>
                  {c.score}
                </Text>
              </Group>
            ))}
          </Stack>
        </SimpleGrid>
      </Card>

      <SimpleGrid cols={{ base: 1, md: 2 }} spacing="lg">
        <Card shadow="sm" p="lg">
          <Group gap="xs" mb="md">
            <ThemeIcon size={32} radius="md" variant="gradient" gradient={{ from: "brand.4", to: "brand.7", deg: 135 }}>
              <Wrench size={17} strokeWidth={2} />
            </ThemeIcon>
            <Text fw={700} style={{ color: "var(--bb-ink)" }}>
              Top fixes
            </Text>
          </Group>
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

        <Card shadow="sm" p="lg">
          <Group gap="xs" mb="md">
            <ThemeIcon size={32} radius="md" variant="gradient" gradient={{ from: "brand.4", to: "brand.7", deg: 135 }}>
              <Plug size={17} strokeWidth={2} />
            </ThemeIcon>
            <Text fw={700} style={{ color: "var(--bb-ink)" }}>
              Agent capabilities
            </Text>
          </Group>
          <Text size="sm" mb="sm">
            <Text span fw={800} fz="lg" style={{ color: "var(--bb-ink)" }}>
              0
            </Text>{" "}
            <Text span c="dimmed">
              of {CAPABILITIES.length} enabled
            </Text>
          </Text>
          <Stack gap={7} mb="md">
            {CAPABILITIES.map((cap) => (
              <Group key={cap} gap="xs" wrap="nowrap">
                <span
                  style={{ width: 14, height: 14, borderRadius: 4, border: "1.5px solid var(--bb-border-strong)", flexShrink: 0 }}
                />
                <Text size="sm" c="dimmed">
                  {cap}
                </Text>
              </Group>
            ))}
          </Stack>
          <Button
            variant="gradient"
            gradient={{ from: "brand.5", to: "brand.7", deg: 135 }}
            rightSection={<ArrowRight size={15} />}
            radius="sm"
            fullWidth
          >
            Make your site agent-addressable
          </Button>
        </Card>
      </SimpleGrid>
    </Stack>
  )
}
