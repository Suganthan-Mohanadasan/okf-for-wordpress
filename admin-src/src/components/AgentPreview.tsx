import { Badge, Box, Card, Group, SimpleGrid, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { Compass, FileCode2, FileText, Globe, Server, Sparkles, type LucideIcon } from "lucide-react"
import { Terminal } from "@/components/brand/Terminal"

// The "Act" layer. Not built yet, so the page sets the framing honestly:
// BotsBrief will GENERATE the agent surface, not grade against protocols
// almost nobody has adopted.
const CAPABILITIES: Array<{ name: string; maturity: string; note: string; icon: LucideIcon }> = [
  { name: "Markdown endpoints", maturity: "Stable", note: "Serve any page as clean markdown for agents to fetch.", icon: FileText },
  { name: "MCP server", maturity: "Real, pre-1.0", note: "Expose your content as tools on the WordPress core Abilities API.", icon: Server },
  { name: "llms.txt", maturity: "Unproven", note: "An optional content map at your site root.", icon: FileCode2 },
  { name: "WebMCP", maturity: "Beta", note: "In-browser agents can call your site's tools.", icon: Globe },
  { name: "Discovery files", maturity: "Mixed", note: "Advertise the agent surface where it genuinely applies.", icon: Compass },
]

export function AgentPreview() {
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
              Most sites have zero agent capabilities, so grading against them would just hand everyone an F. BotsBrief
              does the opposite: one click turns an ordinary WordPress site into something AI agents can act on, built on
              WordPress core's own rails. This layer is in build now.
            </Text>
          </div>
        </Group>
      </Box>

      <Group justify="space-between" align="center">
        <Text fw={700} style={{ color: "var(--bb-ink)" }}>
          Agent capabilities
        </Text>
        <Text size="sm" c="dimmed">
          0 of {CAPABILITIES.length} enabled
        </Text>
      </Group>

      <SimpleGrid cols={{ base: 1, sm: 2 }} spacing="md">
        {CAPABILITIES.map((cap) => (
          <Card key={cap.name} className="bb-lift" shadow="sm" p="lg">
            <Group gap="sm" wrap="nowrap" align="flex-start">
              <ThemeIcon size={38} radius="md" variant="light" color="brand">
                <cap.icon size={19} strokeWidth={2} />
              </ThemeIcon>
              <div style={{ flex: 1, minWidth: 0 }}>
                <Group gap="xs" justify="space-between" wrap="nowrap">
                  <Text size="sm" fw={700} style={{ color: "var(--bb-ink)" }}>
                    {cap.name}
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
                <Group gap={6} mt="sm">
                  <span style={{ width: 7, height: 7, borderRadius: 999, background: "var(--bb-na-fg)" }} />
                  <Text size="xs" c="dimmed">
                    Not enabled
                  </Text>
                </Group>
              </div>
            </Group>
          </Card>
        ))}
      </SimpleGrid>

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
