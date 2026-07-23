import { Badge, Box, Button, Card, CopyButton, Group, SimpleGrid, Stack, Switch, Tabs, Text, ThemeIcon, Title } from "@mantine/core"
import { Check, Compass, Copy, FileCode2, FileText, Globe, Server, Sparkles, type LucideIcon } from "lucide-react"
import { Terminal } from "@/components/brand/Terminal"
import { BundleTab } from "@/components/BundleTab"
import type { Api } from "@/components/Readiness"

export type AgentCapability = { key: string; label: string; maturity: string; note: string; enabled: boolean }
export type AgentData = { capabilities: AgentCapability[]; mcp_url: string }

const ICONS: Record<string, LucideIcon> = {
  markdown: FileText,
  mcp: Server,
  llms_txt: FileCode2,
  webmcp: Globe,
}

// What each capability actually exposes once it is turned on, so the user can
// see (and copy) the live endpoint instead of wondering what changed.
function liveArtifact(key: string, home: string, mcpUrl: string): { label: string; url?: string; desc: string } {
  const base = home.endsWith("/") ? home : home + "/"
  switch (key) {
    case "markdown":
      return {
        label: "Markdown endpoints",
        url: `${base}?botsbrief_md=1`,
        desc: "Append ?botsbrief_md=1 to any post or page URL (or send an Accept: text/markdown header) to get clean Markdown.",
      }
    case "llms_txt":
      return { label: "llms.txt", url: `${base}llms.txt`, desc: "A content map for AI agents, served at your site root." }
    case "mcp":
      return {
        label: "MCP server",
        url: mcpUrl,
        desc: "Agents query your content through MCP tools. Read-only, and it needs an application password.",
      }
    case "webmcp":
      return {
        label: "WebMCP (beta)",
        desc: "In-browser agents (Gemini in Chrome) can call your site's tools on the front-end. Nothing to copy or share.",
      }
    default:
      return { label: key, desc: "" }
  }
}

export function Agent({
  data,
  onToggle,
  busy,
  home,
  api,
}: {
  data: AgentData
  onToggle: (key: string, enabled: boolean) => void
  busy: string | null
  home: string
  api: Api
}) {
  return (
    <Tabs defaultValue="capabilities" keepMounted={false}>
      <Tabs.List mb="lg">
        <Tabs.Tab value="capabilities" fw={600}>
          Capabilities
        </Tabs.Tab>
        <Tabs.Tab value="bundle" fw={600}>
          Bundle
        </Tabs.Tab>
      </Tabs.List>
      <Tabs.Panel value="capabilities">
        <Capabilities data={data} onToggle={onToggle} busy={busy} home={home} />
      </Tabs.Panel>
      <Tabs.Panel value="bundle">
        <BundleTab api={api} />
      </Tabs.Panel>
    </Tabs>
  )
}

function Capabilities({
  data,
  onToggle,
  busy,
  home,
}: {
  data: AgentData
  onToggle: (key: string, enabled: boolean) => void
  busy: string | null
  home: string
}) {
  const live = data.capabilities.filter((c) => c.enabled)

  return (
    <Stack gap="lg">
      <Box className="bb-band" p="xl" style={{ borderRadius: "var(--mantine-radius-md)" }}>
        <Group gap="md" wrap="nowrap" align="flex-start">
          <ThemeIcon size={48} radius="md" variant="white" color="brand">
            <Sparkles size={24} strokeWidth={2} />
          </ThemeIcon>
          <div>
            <Title order={3} style={{ color: "#fff" }}>
              Make your site agent-addressable
            </Title>
            <Text size="sm" mt={6} style={{ color: "#fff", opacity: 0.92, maxWidth: "60ch", lineHeight: 1.6 }}>
              Most sites have zero agent capabilities. Flip one on and BotsBrief turns your ordinary WordPress site into
              something AI agents can act on, built on WordPress core's own rails. Read-only by default.
            </Text>
          </div>
        </Group>
      </Box>

      <Group justify="space-between" align="center">
        <Text fw={700} style={{ color: "var(--bb-ink)" }}>
          Agent capabilities
        </Text>
        <Text size="sm" c="dimmed">
          {live.length} of {data.capabilities.length} enabled
        </Text>
      </Group>

      <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
        {data.capabilities.map((cap) => {
          const Icon = ICONS[cap.key] ?? Compass
          return (
            <Card key={cap.key} shadow="sm" p="lg" style={cap.enabled ? { borderColor: "var(--bb-accent)" } : undefined}>
              <Group justify="space-between" wrap="nowrap" align="flex-start">
                <Group gap="sm" wrap="nowrap" align="flex-start">
                  <ThemeIcon size={38} radius="md" variant="light" color="brand">
                    <Icon size={19} strokeWidth={2} />
                  </ThemeIcon>
                  <div style={{ minWidth: 0 }}>
                    <Group gap="xs">
                      <Text fw={700} size="sm" style={{ color: "var(--bb-ink)" }}>
                        {cap.label}
                      </Text>
                      <Badge
                        variant="default"
                        radius="sm"
                        size="sm"
                        styles={{ root: { fontFamily: "var(--mantine-font-family-monospace)", fontWeight: 500, textTransform: "none" } }}
                      >
                        {cap.maturity}
                      </Badge>
                    </Group>
                    <Text size="xs" c="dimmed" mt={4}>
                      {cap.note}
                    </Text>
                  </div>
                </Group>
                <Switch
                  checked={cap.enabled}
                  disabled={busy === cap.key}
                  onChange={(e) => onToggle(cap.key, e.currentTarget.checked)}
                  aria-label={`Toggle ${cap.label}`}
                />
              </Group>
            </Card>
          )
        })}
      </SimpleGrid>

      {live.length > 0 ? (
        <Card shadow="sm" p="lg">
          <Text fw={700} mb={2} style={{ color: "var(--bb-ink)" }}>
            What's live
          </Text>
          <Text size="xs" c="dimmed" mb="md">
            The endpoints BotsBrief is now exposing to agents.
          </Text>
          <Stack gap="md">
            {live.map((cap) => {
              const a = liveArtifact(cap.key, home, data.mcp_url)
              return (
                <Box key={cap.key} p="sm" style={{ background: "var(--bb-soft)", borderRadius: "var(--mantine-radius-sm)" }}>
                  <Group gap={6} mb={2}>
                    <ThemeIcon size={16} radius="xl" variant="light" color="green">
                      <Check size={11} strokeWidth={3} />
                    </ThemeIcon>
                    <Text fw={600} size="sm" style={{ color: "var(--bb-ink)" }}>
                      {a.label}
                    </Text>
                  </Group>
                  <Text size="xs" c="dimmed" mb={a.url ? 6 : 0}>
                    {a.desc}
                  </Text>
                  {a.url && (
                    <Group gap="xs" wrap="nowrap">
                      <Text ff="monospace" size="xs" style={{ flex: 1, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap", color: "var(--bb-accent)" }}>
                        {a.url}
                      </Text>
                      <CopyButton value={a.url}>
                        {({ copied, copy }) => (
                          <Button size="compact-sm" variant="light" onClick={copy} leftSection={copied ? <Check size={13} /> : <Copy size={13} />}>
                            {copied ? "Copied" : "Copy"}
                          </Button>
                        )}
                      </CopyButton>
                    </Group>
                  )}
                </Box>
              )
            })}
          </Stack>
        </Card>
      ) : (
        <Card shadow="sm" p="lg" style={{ background: "var(--bb-soft)" }}>
          <Text size="sm" c="dimmed">
            Turn on a capability above and its live endpoint will appear here, ready to share with an agent.
          </Text>
        </Card>
      )}

      <Stack gap="xs">
        <Terminal filename="POST /wp-json/botsbrief/mcp · tools/list">
          {`{
  "server": "botsbrief-server",
  "tools": [
    { "name": "search-posts",       "access": "read-only" },
    { "name": "get-post-markdown",  "access": "read-only" }
  ]
}`}
        </Terminal>
        <Text size="xs" c="dimmed">
          The tools your MCP server exposes today. Built on WordPress core's Abilities API.
        </Text>
      </Stack>
    </Stack>
  )
}
