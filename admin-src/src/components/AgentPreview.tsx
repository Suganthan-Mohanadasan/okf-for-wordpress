import { Badge, Card, Group, Paper, Stack, Text } from "@mantine/core"
import { Terminal } from "@/components/brand/Terminal"

// The "Act" layer. Not built yet, so this page sets the framing honestly:
// BotsBrief will GENERATE the agent surface, not grade sites against protocols
// almost nobody has adopted.
const CAPABILITIES: Array<{ name: string; maturity: string; note: string }> = [
  { name: "Markdown endpoints", maturity: "Stable", note: "Serve any page as clean markdown for agents to fetch." },
  { name: "MCP server", maturity: "Real, pre-1.0", note: "Expose your content as tools on the WordPress core Abilities API." },
  { name: "llms.txt", maturity: "Stable, unproven effect", note: "An optional content map at your site root." },
  { name: "WebMCP", maturity: "Experimental beta", note: "In-browser agents can call your site's tools." },
  { name: "Discovery files", maturity: "Mixed", note: "Advertise the agent surface where it genuinely applies." },
]

export function AgentPreview() {
  return (
    <Stack gap="lg">
      <Paper withBorder radius="md" p="lg">
        <Text size="sm" style={{ color: "var(--bb-ink)", lineHeight: 1.6 }}>
          Most sites have zero agent capabilities, so grading against them would just hand everyone an F. BotsBrief does
          the opposite: one click turns an ordinary WordPress site into something AI agents can act on, built on
          WordPress core's own rails. This layer is in build now.
        </Text>
      </Paper>

      <Card withBorder radius="md" p="lg">
        <Group justify="space-between" mb="md">
          <Text fw={700} style={{ color: "var(--bb-ink)" }}>
            Agent capabilities
          </Text>
          <Text size="sm" c="dimmed">
            0 of {CAPABILITIES.length} enabled
          </Text>
        </Group>
        <Stack gap={0}>
          {CAPABILITIES.map((cap, i) => (
            <Group
              key={cap.name}
              gap="sm"
              wrap="nowrap"
              align="flex-start"
              py="sm"
              style={i ? { borderTop: "1px solid var(--bb-track)" } : undefined}
            >
              <span
                style={{
                  width: 16,
                  height: 16,
                  borderRadius: 5,
                  border: "1px solid var(--bb-border-strong)",
                  flexShrink: 0,
                  marginTop: 2,
                }}
              />
              <div style={{ flex: 1, minWidth: 0 }}>
                <Group gap="xs">
                  <Text size="sm" fw={500} style={{ color: "var(--bb-ink)" }}>
                    {cap.name}
                  </Text>
                  <Badge
                    variant="default"
                    radius="sm"
                    styles={{ root: { fontFamily: "var(--mantine-font-family-monospace)", fontWeight: 500, textTransform: "none" } }}
                  >
                    {cap.maturity}
                  </Badge>
                </Group>
                <Text size="xs" c="dimmed">
                  {cap.note}
                </Text>
              </div>
            </Group>
          ))}
        </Stack>
      </Card>

      <Stack gap="xs">
        <Terminal filename="GET /wp-json/botsbrief/mcp · preview">
          {`{
  "server": "botsbrief-server",
  "tools": [
    { "name": "search-posts",       "access": "read-only" },
    { "name": "get-post-markdown",  "access": "read-only" }
  ]
}`}
        </Terminal>
        <Text size="xs" c="dimmed">
          A preview of the MCP server BotsBrief will stand up for your site. Read-only by default.
        </Text>
      </Stack>
    </Stack>
  )
}
