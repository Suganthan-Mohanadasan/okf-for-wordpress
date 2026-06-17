import { Alert, Badge, Card, Group, Paper, SimpleGrid, Stack, Table, Text } from "@mantine/core"
import { TriangleAlert } from "lucide-react"

const PURPOSE: Record<string, { label: string; fg: string; bg: string }> = {
  training: { label: "training", fg: "var(--bb-accent)", bg: "var(--bb-soft-2)" },
  search: { label: "search", fg: "var(--bb-pass-fg)", bg: "var(--bb-pass-bg)" },
  agent: { label: "agent", fg: "var(--bb-warn-fg)", bg: "var(--bb-warn-bg)" },
  unknown: { label: "other", fg: "var(--bb-na-fg)", bg: "var(--bb-na-bg)" },
}

export type Agent = {
  slug: string
  label: string
  purpose: string
  hits: number
  first_seen: string | null
  last_seen: string | null
}
export type BotData = {
  range: number
  total_7: number
  total_30: number
  distinct_agents: number
  busiest: Agent | null
  caching: boolean
  agents: Agent[]
  timeseries: { date: string; total: number }[]
  top_pages: { uri: string; hits: number }[]
}

function fmt(s: string | null): string {
  if (!s) return "not yet"
  return s.replace("T", " ").slice(0, 16) + " UTC"
}

function PurposePill({ purpose }: { purpose: string }) {
  const p = PURPOSE[purpose] ?? PURPOSE.unknown
  return (
    <Badge radius="xl" styles={{ root: { backgroundColor: p.bg, color: p.fg, fontWeight: 500 } }}>
      {p.label}
    </Badge>
  )
}

function Stat({ label, value }: { label: string; value: string | number }) {
  return (
    <Paper withBorder radius="md" p="md">
      <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.04em" }}>
        {label}
      </Text>
      <Text fw={800} fz={24} mt={4} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
        {value}
      </Text>
    </Paper>
  )
}

function Sparkbars({ series }: { series: { date: string; total: number }[] }) {
  const n = Math.max(1, series.length)
  const max = Math.max(1, ...series.map((p) => p.total))
  const W = 600
  const H = 80
  const gap = 2
  const bw = W / n - gap
  return (
    <svg viewBox={`0 0 ${W} ${H}`} style={{ height: 80, width: "100%" }} preserveAspectRatio="none">
      {series.map((p, i) => {
        const h = Math.round((p.total / max) * (H - 4))
        return (
          <rect
            key={i}
            x={i * (W / n)}
            y={H - h}
            width={bw > 0 ? bw : 1}
            height={h}
            rx="1"
            fill={p.total ? "var(--bb-accent)" : "var(--bb-track)"}
          />
        )
      })}
    </svg>
  )
}

export function BotActivity({ data }: { data: BotData }) {
  return (
    <Stack gap="lg">
      <SimpleGrid cols={{ base: 2, sm: 4 }} spacing="md">
        <Stat label="Last 7 days" value={data.total_7} />
        <Stat label="Last 30 days" value={data.total_30} />
        <Stat label="AI agents" value={data.distinct_agents} />
        <Stat label="Busiest" value={data.busiest ? data.busiest.label : "none yet"} />
      </SimpleGrid>

      {data.caching && (
        <Alert
          variant="light"
          color="yellow"
          icon={<TriangleAlert size={16} />}
          styles={{ root: { background: "var(--bb-warn-bg)" }, message: { color: "var(--bb-warn-fg)" } }}
        >
          A caching layer looks active. Cached pages are served before WordPress runs, so these counts undercount real
          crawler traffic.
        </Alert>
      )}

      <Card withBorder radius="md" p="lg">
        <Text fw={700} mb="md" style={{ color: "var(--bb-ink)" }}>
          Daily AI crawler hits
        </Text>
        <Sparkbars series={data.timeseries} />
        <Text size="xs" c="dimmed" mt="xs">
          Last {data.range} days. Only requests that reach WordPress are counted.
        </Text>
      </Card>

      <Card withBorder radius="md" p="lg">
        <Text fw={700} mb="sm" style={{ color: "var(--bb-ink)" }}>
          Agents
        </Text>
        {data.agents.length === 0 ? (
          <Text c="dimmed" size="sm">
            No AI crawler hits recorded yet.
          </Text>
        ) : (
          <Table verticalSpacing="sm" horizontalSpacing={0}>
            <Table.Tbody>
              {data.agents.map((a) => (
                <Table.Tr key={a.slug}>
                  <Table.Td>
                    <Text size="sm" fw={500} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                      {a.label}
                    </Text>
                  </Table.Td>
                  <Table.Td width={90}>
                    <PurposePill purpose={a.purpose} />
                  </Table.Td>
                  <Table.Td width={170}>
                    <Text size="xs" c="dimmed" ta="right">
                      last {fmt(a.last_seen)}
                    </Text>
                  </Table.Td>
                  <Table.Td width={50}>
                    <Text size="sm" fw={700} ta="right" style={{ color: "var(--bb-accent)" }}>
                      {a.hits}
                    </Text>
                  </Table.Td>
                </Table.Tr>
              ))}
            </Table.Tbody>
          </Table>
        )}
      </Card>

      {data.top_pages.length > 0 && (
        <Card withBorder radius="md" p="lg">
          <Text fw={700} mb="sm" style={{ color: "var(--bb-ink)" }}>
            Most crawled pages
          </Text>
          <Table verticalSpacing="xs" horizontalSpacing={0}>
            <Table.Tbody>
              {data.top_pages.map((p, i) => (
                <Table.Tr key={p.uri + i}>
                  <Table.Td>
                    <Text size="sm" lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                      {p.uri}
                    </Text>
                  </Table.Td>
                  <Table.Td width={50}>
                    <Text size="sm" fw={700} ta="right" style={{ color: "var(--bb-accent)" }}>
                      {p.hits}
                    </Text>
                  </Table.Td>
                </Table.Tr>
              ))}
            </Table.Tbody>
          </Table>
        </Card>
      )}
    </Stack>
  )
}
