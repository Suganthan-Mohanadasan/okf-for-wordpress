import { Anchor, Badge, Button, Card, Group, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Activity, ArrowRight, Bot, Check, Crown, Gauge, Plug } from "lucide-react"
import { ScoreRing } from "@/components/brand/ScoreRing"
import { StatCard } from "@/components/brand/StatCard"
import { bandHex, bandLetter, GRADE_BLURB } from "@/lib/status"
import type { BotData } from "@/components/BotActivity"
import type { ScanData } from "@/components/GradeOverview"
import type { AgentData } from "@/components/Agent"

// A·B read as Good, C as Look, D·F as Fix — the design system's grade scale.
function gradeChip(letter: string): { label: string; fg: string; bg: string } {
  if (letter === "A" || letter === "B") return { label: "Good", fg: "var(--bb-pass-fg)", bg: "var(--bb-pass-bg)" }
  if (letter === "C") return { label: "Look", fg: "var(--bb-warn-fg)", bg: "var(--bb-warn-bg)" }
  return { label: "Fix", fg: "var(--bb-fail-fg)", bg: "var(--bb-fail-bg)" }
}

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
  const chip = gradeChip(letter)

  const caps = agent?.capabilities ?? []
  const enabledCount = caps.filter((c) => c.enabled).length

  const topAgents = bots.agents.slice(0, 3)

  return (
    <Stack gap="lg">
      {graded ? (
        <SimpleGrid cols={{ base: 1, md: 2 }} spacing="md">
          <Card className="bb-wash" p="xl">
            <Group gap="lg" wrap="nowrap" align="center">
              <ScoreRing score={sum!.average} />
              <Stack gap={4}>
                <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
                  AI Readiness
                </Text>
                <Group gap="xs">
                  <Title order={2} style={{ color: bandHex(sum!.average) }}>
                    Grade {letter}
                  </Title>
                  <Badge radius="xl" size="sm" styles={{ root: { backgroundColor: chip.bg, color: chip.fg, textTransform: "none", fontWeight: 600 } }}>
                    {chip.label}
                  </Badge>
                </Group>
                <Text c="dimmed" size="sm" style={{ lineHeight: 1.55 }}>
                  {GRADE_BLURB[letter] ?? "Your site's average AI readiness."} Averaged across {sum!.scored} of{" "}
                  {sum!.total} published pages.
                </Text>
                <Anchor href={gradeUrl} size="sm" fw={600} mt={2} style={{ color: "var(--bb-accent)" }}>
                  See all pages, worst first →
                </Anchor>
              </Stack>
            </Group>
          </Card>

          <Card p="xl">
            <Stack gap={4} justify="center" h="100%">
              <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
                Next best action
              </Text>
              {sum!.needs_work > 0 && sum!.worst ? (
                <>
                  <Group gap={8} align="baseline">
                    <Text fz={30} lh={1} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: "var(--bb-warn-fg)" }}>
                      {sum!.needs_work}
                    </Text>
                    <Text fw={600} style={{ color: "var(--bb-ink)" }}>
                      {sum!.needs_work === 1 ? "page needs work" : "pages need work"}
                    </Text>
                  </Group>
                  <Text size="sm" c="dimmed" style={{ lineHeight: 1.55 }}>
                    Your lowest score is <strong style={{ color: "var(--bb-ink)" }}>{sum!.worst.title}</strong> at{" "}
                    {sum!.worst.score}. Fixing it lifts your whole site grade.
                  </Text>
                  <div>
                    <Button
                      component="a"
                      href={`${gradeUrl}&bb_post=${sum!.worst.id}`}
                      mt={6}
                      rightSection={<ArrowRight size={15} />}
                    >
                      Fix {sum!.worst.title.length > 22 ? sum!.worst.title.slice(0, 20) + "…" : sum!.worst.title}
                    </Button>
                  </div>
                </>
              ) : (
                <>
                  <Group gap={8} align="baseline">
                    <Text fz={30} lh={1} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: "var(--bb-pass-fg)" }}>
                      0
                    </Text>
                    <Text fw={600} style={{ color: "var(--bb-ink)" }}>
                      pages need work
                    </Text>
                  </Group>
                  <Text size="sm" c="dimmed" style={{ lineHeight: 1.55 }}>
                    Every graded page scores B or better. Keep publishing; new posts are graded in the editor as you
                    write.
                  </Text>
                </>
              )}
            </Stack>
          </Card>
        </SimpleGrid>
      ) : (
        <Card className="bb-wash" p="xl">
          <Group justify="space-between" align="center" wrap="nowrap">
            <Group gap="md" wrap="nowrap">
              <ThemeIcon size={48} radius="md" variant="light" color="brand">
                <Gauge size={24} strokeWidth={2} />
              </ThemeIcon>
              <div>
                <Title order={3} style={{ color: "var(--bb-ink)" }}>
                  Your site's AI readiness
                </Title>
                <Text c="dimmed" size="sm" mt={4} style={{ maxWidth: "56ch" }}>
                  Every post and page is graded live in the editor as you write it. Run a site scan from Readiness for a
                  worst-first view of the whole site.
                </Text>
              </div>
            </Group>
            <Button component="a" href={gradeUrl} variant="light" visibleFrom="sm">
              Go to Readiness
            </Button>
          </Group>
        </Card>
      )}

      <SimpleGrid cols={{ base: 1, md: 3 }} spacing="md">
        <StatCard icon={Activity} label="Crawler hits" value={bots.total_7} sub="last 7 days" />
        <Card p="lg">
          <Group justify="space-between" align="flex-start" wrap="nowrap">
            <div>
              <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
                AI agents
              </Text>
              <Group gap={10} mt={6} align="center">
                <Text fz={30} lh={1} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: "var(--bb-ink)" }}>
                  {bots.distinct_agents}
                </Text>
                <Group gap={4}>
                  {topAgents.map((a) => (
                    <span
                      key={a.slug}
                      title={a.label}
                      style={{
                        width: 24,
                        height: 24,
                        borderRadius: 24,
                        background: "var(--bb-bot-bg)",
                        color: "var(--bb-bot-fg)",
                        display: "inline-flex",
                        alignItems: "center",
                        justifyContent: "center",
                        fontFamily: "var(--mantine-font-family-headings)",
                        fontSize: 12,
                        fontWeight: 600,
                      }}
                    >
                      {(a.label || a.slug).charAt(0).toUpperCase()}
                    </span>
                  ))}
                </Group>
              </Group>
              <Text size="xs" c="dimmed" mt={4}>
                reading your site
              </Text>
            </div>
            <ThemeIcon size={40} radius="md" variant="light" color="brand">
              <Bot size={20} strokeWidth={2} />
            </ThemeIcon>
          </Group>
        </Card>
        <StatCard
          icon={Crown}
          label="Busiest agent"
          value={bots.busiest ? bots.busiest.label : "none yet"}
          sub={bots.busiest ? `${bots.busiest.hits} hits · ${bots.busiest.purpose} crawler` : "most active agent"}
          compact
        />
      </SimpleGrid>

      <Card p="lg">
        <Group justify="space-between" align="center" mb="md" wrap="nowrap">
          <Group gap="xs">
            <ThemeIcon size={32} radius="md" variant="light" color="brand">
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
          variant={enabledCount > 0 ? "light" : "filled"}
          rightSection={<ArrowRight size={15} />}
        >
          {enabledCount > 0 ? "Manage agent capabilities" : "Make your site agent-addressable"}
        </Button>
      </Card>
    </Stack>
  )
}
