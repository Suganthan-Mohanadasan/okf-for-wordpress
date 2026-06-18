import { Badge, Box, Button, Card, CopyButton, Group, SimpleGrid, Stack, Switch, Text, ThemeIcon, Title } from "@mantine/core"
import { Check, Compass, Copy, FileCode2, FileText, Globe, Server, Sparkles, type LucideIcon } from "lucide-react"
import { Terminal } from "@/components/brand/Terminal"

export type AgentCapability = { key: string; label: string; maturity: string; note: string; enabled: boolean }
export type AgentData = { capabilities: AgentCapability[]; mcp_url: string }

const ICONS: Record<string, LucideIcon> = {
  markdown: FileText,
  mcp: Server,
  llms_txt: FileCode2,
  webmcp: Globe,
}

export function Agent({
  data,
  onToggle,
  busy,
}: {
  data: AgentData
  onToggle: (key: string, enabled: boolean) => void
  busy: string | null
}) {
  const enabled = data.capabilities.filter((c) => c.enabled).length
  const mcpOn = data.capabilities.find((c) => c.key === "mcp")?.enabled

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
          {enabled} of {data.capabilities.length} enabled
        </Text>
      </Group>

      <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
        {data.capabilities.map((cap) => {
          const Icon = ICONS[cap.key] ?? Compass
          return (
            <Card key={cap.key} shadow="sm" p="lg">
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

      {mcpOn && (
        <Card shadow="sm" p="lg">
          <Text fw={700} mb="xs" style={{ color: "var(--bb-ink)" }}>
            Your MCP endpoint
          </Text>
          <Group gap="xs" wrap="nowrap">
            <Text
              ff="monospace"
              size="sm"
              style={{ flex: 1, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap", color: "var(--bb-accent)" }}
            >
              {data.mcp_url}
            </Text>
            <CopyButton value={data.mcp_url}>
              {({ copied, copy }) => (
                <Button
                  size="xs"
                  variant="light"
                  onClick={copy}
                  leftSection={copied ? <Check size={14} /> : <Copy size={14} />}
                >
                  {copied ? "Copied" : "Copy"}
                </Button>
              )}
            </CopyButton>
          </Group>
          <Text size="xs" c="dimmed" mt="xs">
            Connect an MCP client with an application password. The server is read-only.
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
