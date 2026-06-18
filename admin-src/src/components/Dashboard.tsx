import { Anchor, Button, Card, Group, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Activity, ArrowRight, Bot, Check, Crown, Gauge, Plug } from "lucide-react"
import { ScoreRing } from "@/components/brand/ScoreRing"
import { StatCard } from "@/components/brand/StatCard"
import { bandHex, bandLetter, GRADE_BLURB } from "@/lib/status"
import type { BotData } from "@/components/BotActivity"
import type { ScanData } from "@/components/GradeOverview"
import type { AgentData } from "@/components/Agent"

export function Dashboard({
  bots,
  scan,
  agent,
  gradeUrl,
  agentUrl,
}: {
  bots: BotData
  scan: ScanData | null
  agent: AgentData | null
  gradeUrl: string
  agentUrl: string
}) {
  const sum = scan?.summary
  const graded = !!sum && sum.scored > 0
  const letter = graded ? bandLetter(sum!.average) : "?"

  const caps = agent?.capabilities ?? []
  const enabledCount = caps.filter((c) => c.enabled).length

  return (
    <Stack gap="lg">
      <Card className="bb-wash" shadow="sm" p="xl">
        {graded ? (
          <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="xl" verticalSpacing="lg">
            <Group gap="lg" wrap="nowrap">
              <ScoreRing score={sum!.average} />
              <Stack gap={2}>
                <Title order={2} style={{ color: bandHex(sum!.average) }}>
                  Grade {letter}
                </Title>
                <Text c="dimmed" size="sm">
                  {GRADE_BLURB[letter] ?? "Your site's average AI readiness."}
                </Text>
                <Text c="dimmed" size="xs" mt={4}>
                  Average across {sum!.scored} of {sum!.total} pages
                </Text>
              </Stack>
            </Group>
            <Stack gap="sm" justify="center">
              <Group justify="space-between">
                <Text size="sm" c="dimmed">
                  Pages that need work
                </Text>
                <Text fw={800} style={{ color: sum!.needs_work > 0 ? "var(--bb-warn-fg)" : "var(--bb-pass-fg)" }}>
                  {sum!.needs_work}
                </Text>
              </Group>
              {sum!.worst && (
                <Group justify="space-between" wrap="nowrap">
                  <Text size="sm" c="dimmed">
                    Lowest scoring
                  </Text>
                  <Text size="sm" fw={500} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                    {sum!.worst.title} ({sum!.worst.score})
                  </Text>
                </Group>
              )}
              <Anchor href={gradeUrl} size="sm" fw={600} mt={4} style={{ color: "var(--bb-accent)" }}>
                See all {sum!.total} pages, worst first, in Grade →
              </Anchor>
            </Stack>
          </SimpleGrid>
        ) : (
          <Group justify="space-between" align="center" wrap="nowrap">
            <Group gap="md" wrap="nowrap">
              <ThemeIcon size={48} radius="md" variant="gradient" gradient={{ from: "brand.4", to: "brand.7", deg: 135 }}>
                <Gauge size={24} strokeWidth={2} />
              </ThemeIcon>
              <div>
                <Title order={3} style={{ color: "var(--bb-ink)" }}>
                  Your site's AI readiness
                </Title>
                <Text c="dimmed" size="sm" mt={4} style={{ maxWidth: "56ch" }}>
                  Every post and page is graded live in the editor as you write it. Run a site scan from Grade for a
                  worst-first view of the whole site.
                </Text>
              </div>
            </Group>
            <Button component="a" href={gradeUrl} variant="light" radius="sm" visibleFrom="sm">
              Go to Grade
            </Button>
          </Group>
        )}
      </Card>

      <SimpleGrid cols={{ base: 1, md: 3 }} spacing="md">
        <StatCard icon={Activity} label="Crawler hits" value={bots.total_7} sub="last 7 days" />
        <StatCard icon={Bot} label="AI agents" value={bots.distinct_agents} sub="reading your site" />
        <StatCard icon={Crown} label="Busiest" value={bots.busiest ? bots.busiest.label : "none yet"} sub="most active agent" compact />
      </SimpleGrid>

      <Card shadow="sm" p="lg">
        <Group justify="space-between" align="center" mb="md" wrap="nowrap">
          <Group gap="xs">
            <ThemeIcon size={32} radius="md" variant="gradient" gradient={{ from: "brand.4", to: "brand.7", deg: 135 }}>
              <Plug size={17} strokeWidth={2} />
            </ThemeIcon>
            <Text fw={700} style={{ color: "var(--bb-ink)" }}>
              Agent capabilities
            </Text>
          </Group>
          <Text size="sm">
            <Text span fw={800} style={{ color: enabledCount > 0 ? "var(--bb-accent)" : "var(--bb-ink)" }}>
              {enabledCount}
            </Text>{" "}
            <Text span c="dimmed">
              of {caps.length} enabled
            </Text>
          </Text>
        </Group>
        <SimpleGrid cols={{ base: 1, sm: 2 }} spacing={8} mb="md">
          {caps.map((cap) => (
            <Group key={cap.key} gap="xs" wrap="nowrap">
              {cap.enabled ? (
                <ThemeIcon size={18} radius="xl" variant="light" color="green">
                  <Check size={12} strokeWidth={3} />
                </ThemeIcon>
              ) : (
                <span style={{ width: 18, height: 18, borderRadius: "50%", border: "1.5px solid var(--bb-border-strong)", flexShrink: 0 }} />
              )}
              <Text size="sm" style={{ color: cap.enabled ? "var(--bb-ink)" : "var(--bb-muted)" }}>
                {cap.label}
              </Text>
            </Group>
          ))}
        </SimpleGrid>
        <Button
          component="a"
          href={agentUrl}
          variant={enabledCount > 0 ? "light" : "gradient"}
          gradient={{ from: "brand.5", to: "brand.7", deg: 135 }}
          rightSection={<ArrowRight size={15} />}
          radius="sm"
        >
          {enabledCount > 0 ? "Manage agent capabilities" : "Make your site agent-addressable"}
        </Button>
      </Card>
    </Stack>
  )
}
