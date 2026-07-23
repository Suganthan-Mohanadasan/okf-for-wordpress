import { useEffect, useState } from "react"
import { Anchor, Button, Card, Group, Loader, Stack, Text } from "@mantine/core"
import { PackagePlus } from "lucide-react"
import type { Api } from "@/components/Readiness"

export type BundleData = {
  built: boolean
  stats: { concepts: number; posts: number; edges: number } | null
  generated: string | null
  index_url: string
  fallback_url: string
  files: number
}

function Stat({ label, value }: { label: string; value: number | string }) {
  return (
    <div>
      <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
        {label}
      </Text>
      <Text fz={26} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: "var(--bb-ink)" }}>
        {value}
      </Text>
    </div>
  )
}

export function BundleTab({ api }: { api: Api }) {
  const [data, setData] = useState<BundleData | null>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    api
      .get("/bundle")
      .then((d) => setData(d as BundleData))
      .catch((e) => setError(String((e as Error)?.message ?? e)))
  }, [api])

  function generate() {
    setBusy(true)
    setError(null)
    api
      .post("/bundle", {})
      .then((d) => setData(d as BundleData))
      .catch((e) => setError(String((e as Error)?.message ?? e)))
      .finally(() => setBusy(false))
  }

  if (error)
    return (
      <Text size="sm" c="red">
        Could not load the bundle: {error}
      </Text>
    )
  if (!data)
    return (
      <Group gap="xs" py="lg">
        <Loader size="sm" />
        <Text size="sm" c="dimmed">
          Loading…
        </Text>
      </Group>
    )

  return (
    <Stack gap="lg">
      <Card p="lg">
        <Group justify="space-between" align="flex-start" wrap="wrap">
          <div>
            <Text fw={600} style={{ color: "var(--bb-ink)" }}>
              Open Knowledge Format bundle
            </Text>
            <Text size="xs" c="dimmed" mt={2} style={{ maxWidth: "58ch", lineHeight: 1.55 }}>
              A structured Markdown snapshot of your published content, served at a stable URL for agents that want the
              whole site in one fetch. Regenerates automatically whenever you publish, update, or delete a post.
            </Text>
          </div>
          <Button onClick={generate} loading={busy} leftSection={<PackagePlus size={15} />}>
            {data.built ? "Regenerate bundle" : "Generate bundle now"}
          </Button>
        </Group>

        {data.built && data.stats ? (
          <Group gap="xl" mt="lg">
            <Stat label="Concepts" value={data.stats.concepts} />
            <Stat label="Posts and pages" value={data.stats.posts} />
            <Stat label="Internal links" value={data.stats.edges} />
            <Stat label="Files" value={data.files} />
          </Group>
        ) : (
          <Text size="sm" c="dimmed" mt="lg">
            No bundle generated yet. Click the button to build your first one.
          </Text>
        )}
        {data.built && data.generated && (
          <Text size="xs" c="dimmed" mt="sm">
            Last generated <strong>{data.generated} UTC</strong>.
          </Text>
        )}
      </Card>

      <Card p="lg">
        <Text fw={600} mb={2} style={{ color: "var(--bb-ink)" }}>
          Serving
        </Text>
        <Text size="xs" c="dimmed" mb="sm">
          Your bundle is served live here:
        </Text>
        <Stack gap={6}>
          <Anchor href={data.index_url} target="_blank" rel="noopener" ff="monospace" size="sm" style={{ color: "var(--bb-accent)" }}>
            {data.index_url}
          </Anchor>
          <Text size="xs" c="dimmed">
            On sites without pretty permalinks, use this address instead:
          </Text>
          <Anchor href={data.fallback_url} target="_blank" rel="noopener" ff="monospace" size="sm" style={{ color: "var(--bb-accent)" }}>
            {data.fallback_url}
          </Anchor>
        </Stack>
      </Card>
    </Stack>
  )
}
