import { useState } from "react"
import { Alert, Badge, Card, Group, Pagination, SimpleGrid, Stack, Table, Text, ThemeIcon } from "@mantine/core"
import { Activity, Bot, CalendarDays, Crown, TriangleAlert } from "lucide-react"
import { StatCard } from "@/components/brand/StatCard"

const PURPOSE: Record<string, { label: string; color: string }> = {
  training: { label: "training", color: "brand" },
  search: { label: "search", color: "green" },
  agent: { label: "agent", color: "orange" },
  unknown: { label: "other", color: "gray" },
}

export type Agent = {
  slug: string
  label: string
  purpose: string
  hits: number
  first_seen: string | null
  last_seen: string | null
}
export type Hit = { slug: string; label: string; purpose: string; uri: string; at: string }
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
  recent: Hit[]
}

// "2026-06-18 07:45:00" -> "2026-06-18 07:45" (single line, UTC).
function fmt(s: string | null): string {
  if (!s) return "—"
  return s.replace("T", " ").slice(0, 16)
}

function PurposePill({ purpose }: { purpose: string }) {
  const p = PURPOSE[purpose] ?? PURPOSE.unknown
  return (
    <Badge variant="light" color={p.color} radius="sm" size="sm">
      {p.label}
    </Badge>
  )
}

// A gradient area chart of daily crawler hits. Hand-rolled SVG, no chart dep.
function ActivityChart({ series }: { series: { date: string; total: number }[] }) {
  const n = series.length
  const max = Math.max(1, ...series.map((p) => p.total))
  const W = 600
  const H = 130
  const pad = 6
  const pts = series.map((p, i) => {
    const x = n > 1 ? (i / (n - 1)) * W : W / 2
    const y = H - pad - (p.total / max) * (H - pad * 2)
    return [x, y] as const
  })
  const line = pts.map(([x, y], i) => `${i ? "L" : "M"}${x.toFixed(1)} ${y.toFixed(1)}`).join(" ")
  const area = `${line} L ${W} ${H} L 0 ${H} Z`
  return (
    <svg viewBox={`0 0 ${W} ${H}`} style={{ width: "100%", height: 130, display: "block" }} preserveAspectRatio="none">
      <defs>
        <linearGradient id="bb-area" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stopColor="#2c5e9c" stopOpacity="0.26" />
          <stop offset="100%" stopColor="#2c5e9c" stopOpacity="0" />
        </linearGradient>
      </defs>
      <path d={area} fill="url(#bb-area)" />
      <path
        d={line}
        fill="none"
        stroke="#2c5e9c"
        strokeWidth="2"
        strokeLinejoin="round"
        strokeLinecap="round"
        vectorEffect="non-scaling-stroke"
      />
    </svg>
  )
}

const PER_PAGE = 10

export function BotActivity({ data }: { data: BotData }) {
  const [page, setPage] = useState(1)
  const recent = data.recent ?? []
  const pageCount = Math.max(1, Math.ceil(recent.length / PER_PAGE))
  const shown = recent.slice((page - 1) * PER_PAGE, page * PER_PAGE)

  return (
    <Stack gap="lg">
      <SimpleGrid cols={{ base: 2, md: 4 }} spacing="md">
        <StatCard icon={Activity} label="Last 7 days" value={data.total_7} sub="crawler hits" />
        <StatCard icon={CalendarDays} label="Last 30 days" value={data.total_30} sub="crawler hits" />
        <StatCard icon={Bot} label="AI agents" value={data.distinct_agents} sub="reading your site" />
        <StatCard icon={Crown} label="Busiest" value={data.busiest ? data.busiest.label : "none yet"} sub="most active agent" compact />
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

      <Card shadow="sm" p="lg">
        <Text fw={700} mb="md" style={{ color: "var(--bb-ink)" }}>
          Daily AI crawler hits
        </Text>
        <ActivityChart series={data.timeseries} />
        <Text size="xs" c="dimmed" mt="xs">
          Last {data.range} days. Only requests that reach WordPress are counted.
        </Text>
      </Card>

      <Card shadow="sm" p="lg">
        <Text fw={700} mb="sm" style={{ color: "var(--bb-ink)" }}>
          Agents
        </Text>
        {data.agents.length === 0 ? (
          <Text c="dimmed" size="sm">
            No AI crawler hits recorded yet.
          </Text>
        ) : (
          <Table.ScrollContainer minWidth={460}>
            <Table verticalSpacing="sm" horizontalSpacing="md" highlightOnHover>
              <Table.Thead>
                <Table.Tr>
                  <Table.Th>Agent</Table.Th>
                  <Table.Th w={110}>Type</Table.Th>
                  <Table.Th w={150}>Last seen (UTC)</Table.Th>
                  <Table.Th w={70} ta="right">
                    Hits
                  </Table.Th>
                </Table.Tr>
              </Table.Thead>
              <Table.Tbody>
                {data.agents.map((a) => (
                  <Table.Tr key={a.slug}>
                    <Table.Td>
                      <Group gap="sm" wrap="nowrap">
                        <ThemeIcon size={30} radius="md" variant="light" color={(PURPOSE[a.purpose] ?? PURPOSE.unknown).color}>
                          <Bot size={15} strokeWidth={2} />
                        </ThemeIcon>
                        <Text size="sm" fw={500} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                          {a.label}
                        </Text>
                      </Group>
                    </Table.Td>
                    <Table.Td>
                      <PurposePill purpose={a.purpose} />
                    </Table.Td>
                    <Table.Td>
                      <Text size="sm" c="dimmed" style={{ whiteSpace: "nowrap" }}>
                        {fmt(a.last_seen)}
                      </Text>
                    </Table.Td>
                    <Table.Td ta="right">
                      <Text size="sm" fw={800} style={{ color: "var(--bb-accent)" }}>
                        {a.hits}
                      </Text>
                    </Table.Td>
                  </Table.Tr>
                ))}
              </Table.Tbody>
            </Table>
          </Table.ScrollContainer>
        )}
      </Card>

      {recent.length > 0 && (
        <Card shadow="sm" p="lg">
          <Text fw={700} mb="sm" style={{ color: "var(--bb-ink)" }}>
            Recent activity
          </Text>
          <Table.ScrollContainer minWidth={520}>
            <Table verticalSpacing="xs" horizontalSpacing="md" highlightOnHover>
              <Table.Thead>
                <Table.Tr>
                  <Table.Th w={150}>Time (UTC)</Table.Th>
                  <Table.Th>Agent</Table.Th>
                  <Table.Th w={116}>Type</Table.Th>
                  <Table.Th>Page</Table.Th>
                </Table.Tr>
              </Table.Thead>
              <Table.Tbody>
                {shown.map((h, i) => (
                  <Table.Tr key={h.at + h.uri + i}>
                    <Table.Td>
                      <Text size="xs" c="dimmed" ff="monospace" style={{ whiteSpace: "nowrap" }}>
                        {fmt(h.at)}
                      </Text>
                    </Table.Td>
                    <Table.Td>
                      <Text size="sm" fw={500} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                        {h.label}
                      </Text>
                    </Table.Td>
                    <Table.Td>
                      <PurposePill purpose={h.purpose} />
                    </Table.Td>
                    <Table.Td>
                      <Text size="sm" c="dimmed" lineClamp={1}>
                        {h.uri}
                      </Text>
                    </Table.Td>
                  </Table.Tr>
                ))}
              </Table.Tbody>
            </Table>
          </Table.ScrollContainer>
          {pageCount > 1 && (
            <Group justify="space-between" mt="md">
              <Text size="xs" c="dimmed">
                {recent.length} most recent hits
              </Text>
              <Pagination total={pageCount} value={page} onChange={setPage} size="sm" radius="sm" color="brand" />
            </Group>
          )}
        </Card>
      )}

      {data.top_pages.length > 0 && (
        <Card shadow="sm" p="lg">
          <Text fw={700} mb="sm" style={{ color: "var(--bb-ink)" }}>
            Most crawled pages
          </Text>
          <Table verticalSpacing="xs" horizontalSpacing="md" highlightOnHover>
            <Table.Thead>
              <Table.Tr>
                <Table.Th>Page</Table.Th>
                <Table.Th w={70} ta="right">
                  Hits
                </Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              {data.top_pages.slice(0, 10).map((p, i) => (
                <Table.Tr key={p.uri + i}>
                  <Table.Td>
                    <Text size="sm" lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                      {p.uri}
                    </Text>
                  </Table.Td>
                  <Table.Td ta="right">
                    <Text size="sm" fw={800} style={{ color: "var(--bb-accent)" }}>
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
