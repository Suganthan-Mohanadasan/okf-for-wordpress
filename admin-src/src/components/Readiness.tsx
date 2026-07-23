import { useCallback, useEffect, useState } from "react"
import { Anchor, Badge, Button, Card, Group, Loader, Stack, Tabs, Text, Title } from "@mantine/core"
import { ArrowLeft, ArrowUpRight, RefreshCw } from "lucide-react"
import { GradeOverview, type ScanData, type ScanResult } from "@/components/GradeOverview"
import { LinkGraph, type GraphData } from "@/components/LinkGraph"
import { STATUS, bandHex, type Status } from "@/lib/status"

export type Api = {
  get: (path: string) => Promise<unknown>
  post: (path: string, body: unknown) => Promise<unknown>
}

type Check = { id: string; label: string; status: Status; detail?: string }
type Category = { key: string; label: string; score: number | null; pending?: boolean; checks?: Check[] }
type Grade = { score: number | null; letter: string; categories: Category[] }

const ORDER: Status[] = ["fail", "warn", "pass", "na"]
const GROUP_TITLES: Record<Status, string> = {
  fail: "Fix first",
  warn: "Worth a look",
  pass: "Passing",
  na: "Not applicable here",
}

function StatusChip({ status }: { status: Status }) {
  const s = STATUS[status] ?? STATUS.na
  return (
    <Badge radius="xl" size="sm" styles={{ root: { backgroundColor: s.bg, color: s.fg, textTransform: "none", fontWeight: 600 } }}>
      {s.label}
    </Badge>
  )
}

function PageDetail({ row, api, onBack }: { row: ScanResult; api: Api; onBack: () => void }) {
  const [grade, setGrade] = useState<Grade | null>(null)
  const [busy, setBusy] = useState(true)
  const [error, setError] = useState<string | null>(null)

  // No synchronous setState here: busy starts true and rescan() flips it
  // before calling load, so the effect only touches state asynchronously.
  const load = useCallback(
    () =>
      api
        .post("/grade-post", { post_id: row.id })
        .then((g) => setGrade(g as Grade))
        .catch((e) => setError(String((e as Error)?.message ?? e)))
        .finally(() => setBusy(false)),
    [api, row.id]
  )

  const rescan = () => {
    setBusy(true)
    setError(null)
    void load()
  }

  useEffect(() => {
    void load()
  }, [load])

  const path = row.url ? new URL(row.url).pathname : ""
  const checks: Check[] = (grade?.categories ?? []).flatMap((c) => (c.pending ? [] : (c.checks ?? [])))
  const nFix = checks.filter((c) => c.status === "fail").length
  const nLook = checks.filter((c) => c.status === "warn").length
  const score = grade?.score ?? row.score
  const letter = grade?.letter ?? row.letter

  return (
    <Stack gap="lg">
      <Anchor size="sm" fw={600} onClick={onBack} style={{ color: "var(--bb-accent)", cursor: "pointer" }}>
        <Group gap={6} display="inline-flex">
          <ArrowLeft size={14} /> Back to all pages
        </Group>
      </Anchor>

      <Card p="lg">
        <Group justify="space-between" align="flex-start" wrap="wrap">
          <div>
            <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
              {row.type === "page" ? "Page" : "Post"}
            </Text>
            <Title order={2} mt={2}>
              {row.title || "(untitled)"}
            </Title>
            {path && (
              <Text size="sm" c="dimmed" ff="monospace" mt={2}>
                {path}
              </Text>
            )}
          </div>
          <Group gap="lg" align="center">
            <div style={{ textAlign: "right" }}>
              <Text fz={40} lh={1} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: bandHex(score) }}>
                {score}
              </Text>
              <Text size="xs" c="dimmed">
                / 100 · Grade {letter || "?"}
              </Text>
            </div>
          </Group>
        </Group>
        <Group gap="sm" mt="md">
          <Button component="a" href={row.edit} variant="filled" rightSection={<ArrowUpRight size={14} />}>
            Edit this page
          </Button>
          <Button variant="default" onClick={rescan} loading={busy} leftSection={<RefreshCw size={14} />}>
            Re-scan page
          </Button>
          <Text size="sm" c="dimmed">
            {nFix > 0 || nLook > 0
              ? `${nFix} ${nFix === 1 ? "thing" : "things"} to fix, ${nLook} worth a look`
              : grade
                ? "Everything we check is passing."
                : ""}
          </Text>
        </Group>
      </Card>

      <Card p="lg">
        <Text fw={600} style={{ color: "var(--bb-ink)" }}>
          What we checked
        </Text>
        <Text size="xs" c="dimmed" mb="md">
          Grouped by what matters most for AI readers. Fix the red ones first.
        </Text>
        {error && (
          <Text size="sm" c="red">
            Could not grade: {error}
          </Text>
        )}
        {!grade && !error ? (
          <Group gap="xs">
            <Loader size="sm" />
            <Text size="sm" c="dimmed">
              Grading…
            </Text>
          </Group>
        ) : (
          <Stack gap="lg">
            {ORDER.filter((st) => checks.some((c) => c.status === st)).map((st) => (
              <div key={st}>
                <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }} mb={8}>
                  {GROUP_TITLES[st]}
                </Text>
                <Stack gap="sm">
                  {checks
                    .filter((c) => c.status === st)
                    .map((c) => (
                      <Group key={c.id} gap="sm" align="flex-start" wrap="nowrap">
                        <StatusChip status={c.status} />
                        <div style={{ minWidth: 0 }}>
                          <Text size="sm" fw={600} style={{ color: "var(--bb-ink)" }}>
                            {c.label}
                          </Text>
                          {c.detail && (
                            <Text size="xs" c="dimmed" mt={2} style={{ lineHeight: 1.55 }}>
                              {c.detail}
                            </Text>
                          )}
                        </div>
                      </Group>
                    ))}
                </Stack>
              </div>
            ))}
          </Stack>
        )}
      </Card>
    </Stack>
  )
}

export function Readiness({
  scan,
  onScan,
  scanning,
  api,
  agentUrl,
  initialPostId = null,
}: {
  scan: ScanData | null
  onScan: () => void
  scanning: { scanned: number; total: number } | null
  api: Api
  agentUrl: string
  initialPostId?: number | null
}) {
  const [tab, setTab] = useState<string | null>("pages")
  const [detail, setDetail] = useState<ScanResult | null>(null)
  const [graph, setGraph] = useState<GraphData | null>(null)
  const [dismissedDeepLink, setDismissedDeepLink] = useState(false)

  // The Dashboard's "Fix <page>" button arrives with ?bb_post=<id>. Derive
  // that page's detail row at render (no effect): it applies as soon as the
  // scan rows exist and stops once the user backs out or picks another row.
  const deepLinkRow =
    initialPostId && !dismissedDeepLink && scan ? (scan.results.find((r) => r.id === initialPostId) ?? null) : null
  const active = detail ?? deepLinkRow

  useEffect(() => {
    if (tab !== "graph" || graph) return
    api
      .get("/graph")
      .then((g) => setGraph(g as GraphData))
      .catch(() => setGraph({ graph: { nodes: [], edges: [] }, concepts: 0, edges: 0, orphans: [], opps: [], orphans_csv: "", built: false }))
  }, [tab, graph, api])

  if (active)
    return (
      <PageDetail
        row={active}
        api={api}
        onBack={() => {
          setDetail(null)
          setDismissedDeepLink(true)
        }}
      />
    )

  return (
    <Tabs value={tab} onChange={setTab} keepMounted={false}>
      <Tabs.List mb="lg">
        <Tabs.Tab value="pages" fw={600}>
          Pages
        </Tabs.Tab>
        <Tabs.Tab value="graph" fw={600}>
          Graph
        </Tabs.Tab>
      </Tabs.List>
      <Tabs.Panel value="pages">
        <GradeOverview scan={scan} onScan={onScan} scanning={scanning} onOpen={setDetail} />
      </Tabs.Panel>
      <Tabs.Panel value="graph">
        <LinkGraph data={graph} agentUrl={agentUrl} />
      </Tabs.Panel>
    </Tabs>
  )
}
