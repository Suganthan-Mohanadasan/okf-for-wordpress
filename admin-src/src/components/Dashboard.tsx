import { Button, Card, Group, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Activity, ArrowRight, Bot, Crown, Gauge, Plug } from "lucide-react"
import { StatCard } from "@/components/brand/StatCard"
import type { BotData } from "@/components/BotActivity"

const CAPABILITIES = ["Markdown endpoints", "MCP server", "llms.txt", "WebMCP (beta)", "Discovery files"]

export function Dashboard({ bots }: { bots: BotData }) {
  return (
    <Stack gap="lg">
      {/* Readiness: per-page grades live in the editor; a scan gives the site view. */}
      <Card className="bb-wash" shadow="sm" p="xl">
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
                Every post and page is graded live in the editor as you write it. Run a site scan for a worst-first view
                of the whole site.
              </Text>
            </div>
          </Group>
          <Button
            variant="gradient"
            gradient={{ from: "brand.5", to: "brand.7", deg: 135 }}
            radius="sm"
            disabled
            visibleFrom="sm"
          >
            Run site scan
          </Button>
        </Group>
      </Card>

      <SimpleGrid cols={{ base: 1, md: 3 }} spacing="md">
        <StatCard icon={Activity} label="Crawler hits" value={bots.total_7} sub="last 7 days" />
        <StatCard icon={Bot} label="AI agents" value={bots.distinct_agents} sub="reading your site" />
        <StatCard icon={Crown} label="Busiest" value={bots.busiest ? bots.busiest.label : "none yet"} sub="most active agent" />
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
              <span
                style={{ width: 14, height: 14, borderRadius: 4, border: "1.5px solid var(--bb-border-strong)", flexShrink: 0 }}
              />
              <Text size="sm" c="dimmed">
                {cap}
              </Text>
            </Group>
          ))}
        </SimpleGrid>
        <Button
          variant="gradient"
          gradient={{ from: "brand.5", to: "brand.7", deg: 135 }}
          rightSection={<ArrowRight size={15} />}
          radius="sm"
        >
          Make your site agent-addressable
        </Button>
      </Card>
    </Stack>
  )
}
