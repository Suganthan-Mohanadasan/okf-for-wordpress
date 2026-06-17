import type { ReactNode } from "react"
import { Badge, Box, Container, Group, Text, Title } from "@mantine/core"
import { Logomark } from "./Logomark"

// The branded chrome every admin view sits inside: the hub-and-spoke mark, a
// display title, an optional subtitle, and a right slot for a version pill or a
// primary action. No shell-command kicker; the tool stands on its own.
export function PageShell({
  title,
  subtitle,
  version,
  action,
  children,
}: {
  title: string
  subtitle?: string
  version?: string
  action?: ReactNode
  children: ReactNode
}) {
  return (
    <Container size="md" py="xl">
      <Box
        mb="lg"
        style={{
          position: "relative",
          overflow: "hidden",
          border: "1px solid var(--bb-border)",
          borderRadius: "var(--mantine-radius-md)",
          background: "var(--mantine-color-body)",
          padding: "20px 24px 20px 26px",
        }}
      >
        <span
          aria-hidden="true"
          style={{ position: "absolute", insetBlock: 0, left: 0, width: 5, background: "var(--bb-accent)" }}
        />
        <Group align="flex-start" wrap="nowrap" gap="md">
          <Logomark size={48} />
          <Box style={{ flex: 1, minWidth: 0 }}>
            <Title order={1}>{title}</Title>
            {subtitle && (
              <Text c="dimmed" size="sm" mt={6} style={{ maxWidth: "64ch" }}>
                {subtitle}
              </Text>
            )}
          </Box>
          {action ? (
            action
          ) : version ? (
            <Badge
              variant="light"
              radius="xl"
              styles={{ root: { fontFamily: "var(--mantine-font-family-monospace)", fontWeight: 700 } }}
            >
              {version}
            </Badge>
          ) : null}
        </Group>
      </Box>
      {children}
    </Container>
  )
}
