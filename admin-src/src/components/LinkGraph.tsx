import { useEffect, useRef, useState } from "react"
import { Anchor, Badge, Box, Button, Card, Group, Loader, Stack, Table, Text } from "@mantine/core"
import { Minus, Plus, Scan } from "lucide-react"
import { initLinkGraph, type GraphHandle, type GraphPayload } from "@/lib/graph-sim"

export type GraphData = {
  graph: GraphPayload
  concepts: number
  edges: number
  orphans: { title: string; url: string; post_id: number; outbound: number }[]
  opps: { a: { title: string; url: string }; b: { title: string; url: string }; shared: string[]; score: number }[]
  orphans_csv: string
  built: boolean
}

function Stat({ label, value, tone }: { label: string; value: number | string; tone?: string }) {
  return (
    <div>
      <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
        {label}
      </Text>
      <Text fz={26} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: tone ?? "var(--bb-ink)" }}>
        {value}
      </Text>
    </div>
  )
}

export function LinkGraph({ data, agentUrl }: { data: GraphData | null; agentUrl: string }) {
  const svgRef = useRef<SVGSVGElement | null>(null)
  const handleRef = useRef<GraphHandle | null>(null)
  const [ready, setReady] = useState(false)

  const hasGraph = !!data && data.built && data.graph.nodes.length > 0

  useEffect(() => {
    if (!hasGraph || !svgRef.current) return
    handleRef.current = initLinkGraph(svgRef.current, data!.graph)
    setReady(true)
    return () => {
      handleRef.current?.destroy()
      handleRef.current = null
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [hasGraph])

  if (!data)
    return (
      <Group gap="xs" py="lg">
        <Loader size="sm" />
        <Text size="sm" c="dimmed">
          Loading the link graph…
        </Text>
      </Group>
    )

  if (!hasGraph)
    return (
      <Card p="xl">
        <Stack align="center" gap="sm" py={32}>
          <Text fw={600} style={{ color: "var(--bb-ink)" }}>
            No link graph yet
          </Text>
          <Text size="sm" c="dimmed" ta="center" style={{ maxWidth: "52ch" }}>
            The graph is built from your content bundle. Generate it once on the Agent page's Bundle tab and it stays
            fresh automatically as you publish.
          </Text>
          <Button component="a" href={agentUrl} variant="light">
            Go to the Bundle tab
          </Button>
        </Stack>
      </Card>
    )

  return (
    <Stack gap="lg">
      <Card p="lg">
        <Group gap="xl">
          <Stat label="Pages in graph" value={data.concepts} />
          <Stat label="Internal links" value={data.edges} />
          <Stat
            label="Orphan pages"
            value={data.orphans.length}
            tone={data.orphans.length > 0 ? "var(--bb-warn-fg)" : "var(--bb-pass-fg)"}
          />
        </Group>
      </Card>

      <Card p="lg">
        <Group justify="space-between" mb="sm">
          <div>
            <Text fw={600} style={{ color: "var(--bb-ink)" }}>
              Your link graph
            </Text>
            <Text size="xs" c="dimmed">
              Every published page and the internal links between them. Drag to arrange, scroll to zoom, click a node to
              open the page.
            </Text>
          </div>
          <Group gap={6}>
            <Button size="compact-sm" variant="default" onClick={() => handleRef.current?.zoomIn()} disabled={!ready} aria-label="Zoom in">
              <Plus size={14} />
            </Button>
            <Button size="compact-sm" variant="default" onClick={() => handleRef.current?.zoomOut()} disabled={!ready} aria-label="Zoom out">
              <Minus size={14} />
            </Button>
            <Button size="compact-sm" variant="default" onClick={() => handleRef.current?.reset()} disabled={!ready} aria-label="Fit view">
              <Scan size={14} />
            </Button>
          </Group>
        </Group>
        <Box style={{ background: "var(--bb-term-bg)", borderRadius: "var(--mantine-radius-lg)", overflow: "hidden" }}>
          <svg ref={svgRef} role="img" aria-label="Internal link graph of your content" style={{ display: "block", width: "100%", height: 460 }} />
        </Box>
        <Group gap="md" mt="sm">
          <Group gap={6}>
            <span style={{ width: 10, height: 10, borderRadius: 10, background: "#5b7bff", display: "inline-block" }} />
            <Text size="xs" c="dimmed">
              Post
            </Text>
          </Group>
          <Group gap={6}>
            <span style={{ width: 10, height: 10, borderRadius: 10, background: "#9db0f5", display: "inline-block" }} />
            <Text size="xs" c="dimmed">
              Page
            </Text>
          </Group>
          <Group gap={6}>
            <span style={{ width: 10, height: 10, borderRadius: 10, background: "#5870c4", display: "inline-block" }} />
            <Text size="xs" c="dimmed">
              Internal link
            </Text>
          </Group>
        </Group>
      </Card>

      <Card p="lg">
        <Group justify="space-between" mb={2}>
          <Text fw={600} style={{ color: "var(--bb-ink)" }}>
            Orphan pages
          </Text>
          {data.orphans.length > 0 && data.orphans_csv && (
            <Button component="a" href={data.orphans_csv} size="compact-sm" variant="light">
              Download CSV
            </Button>
          )}
        </Group>
        <Text size="xs" c="dimmed" mb="sm">
          No internal link points at these, so crawlers and agents struggle to reach them. Link to each one from a
          related post.
        </Text>
        {data.orphans.length === 0 ? (
          <Text size="sm" style={{ color: "var(--bb-pass-fg)", fontWeight: 600 }}>
            None. Every page is reachable through internal links.
          </Text>
        ) : (
          <Table verticalSpacing="xs" highlightOnHover>
            <Table.Tbody>
              {data.orphans.map((o) => (
                <Table.Tr key={o.url || o.title}>
                  <Table.Td>
                    <Anchor href={o.url} target="_blank" rel="noopener" size="sm" fw={500} style={{ color: "var(--bb-ink)" }}>
                      {o.title}
                    </Anchor>
                  </Table.Td>
                  <Table.Td ta="right">
                    <Text size="xs" c="dimmed">
                      {o.outbound} outbound
                    </Text>
                  </Table.Td>
                </Table.Tr>
              ))}
            </Table.Tbody>
          </Table>
        )}
      </Card>

      {data.opps.length > 0 && (
        <Card p="lg">
          <Text fw={600} mb={2} style={{ color: "var(--bb-ink)" }}>
            Linking opportunities
          </Text>
          <Text size="xs" c="dimmed" mb="sm">
            Pairs that share a tag but never link to each other. An easy internal link in either direction.
          </Text>
          <Stack gap="xs">
            {data.opps.map((o, i) => (
              <Group key={i} gap="xs" wrap="wrap">
                <Anchor href={o.a.url} target="_blank" rel="noopener" size="sm" fw={500}>
                  {o.a.title}
                </Anchor>
                <Text size="xs" c="dimmed">
                  ↔
                </Text>
                <Anchor href={o.b.url} target="_blank" rel="noopener" size="sm" fw={500}>
                  {o.b.title}
                </Anchor>
                {o.shared.slice(0, 3).map((t) => (
                  <Badge key={t} size="sm" variant="light" color="brand" radius="xl" styles={{ root: { textTransform: "none" } }}>
                    {t}
                  </Badge>
                ))}
              </Group>
            ))}
          </Stack>
        </Card>
      )}
    </Stack>
  )
}
