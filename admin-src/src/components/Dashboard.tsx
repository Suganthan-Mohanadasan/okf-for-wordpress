import { Button, Card, Group, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Activity, ArrowRight, Bot, Crown, Gauge, Plug } from "lucide-react"
import { ScoreRing } from "@/components/brand/ScoreRing"
import { StatCard } from "@/components/brand/StatCard"
import { bandHex, bandLetter, GRADE_BLURB } from "@/lib/status"
import type { BotData } from "@/components/BotActivity"
import type { ScanData } from "@/components/GradeOverview"

const CAPABILITIES = ["Markdown endpoints", "MCP server", "llms.txt", "WebMCP (beta)", "Discovery files"]

export function Dashboard({ bots, scan }: { bots: BotData; scan: ScanData | null }) {
  const sum = scan?.summary
  const graded = !!sum && sum.scored > 0
  const letter = graded ? bandLetter(sum!.average) : "?"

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
              <Text size="xs" c="dimmed" mt={4}>
                See every page, worst first, in the Grade tab. Each post is also graded live in the editor.
              </Text>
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
                  Every post and page is graded live in the editor as you write it. Run a site scan from the Grade tab
                  for a worst-first view of the whole site.
                </Text>
              </div>
            </Group>
          </Group>
        )}
      </Card>

      <SimpleGrid cols={{ base: 1, md: 3 }} spacing="md">
        <StatCard icon={Activity} label="Crawler hits" value={bots.total_7} sub="last 7 days" />
        <StatCard icon={Bot} label="AI agents" value={bots.distinct_agents} sub="reading your site" />
        <StatCard icon={Crown} label="Busiest" value={bots.busiest ? bots.busiest.label : "none yet"} sub="most active agent" compact />
      </SimpleGrid>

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
        <SimpleGrid cols={{ base: 1, sm: 2 }} spacing={7} mb="md">
          {CAPABILITIES.map((cap) => (
            <Group key={cap} gap="xs" wrap="nowrap">
              <span style={{ width: 14, height: 14, borderRadius: 4, border: "1.5px solid var(--bb-border-strong)", flexShrink: 0 }} />
              <Text size="sm" c="dimmed">
                {cap}
              </Text>
            </Group>
          ))}
        </SimpleGrid>
        <Button variant="gradient" gradient={{ from: "brand.5", to: "brand.7", deg: 135 }} rightSection={<ArrowRight size={15} />} radius="sm">
          Make your site agent-addressable
        </Button>
      </Card>
    </Stack>
  )
}
