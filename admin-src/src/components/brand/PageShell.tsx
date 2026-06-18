import type { ReactNode } from "react"
import { Anchor, Badge, Box, Group, rem, Text, Title } from "@mantine/core"
import { Logomark } from "./Logomark"

// A compact developer credit shown on every admin page (universal footer).
function DevFooter({ version }: { version?: string }) {
  return (
    <Box mt={44} pt="md" style={{ borderTop: "1px solid var(--bb-border)" }}>
      <Group justify="space-between" wrap="wrap" gap="sm">
        <Text size="xs" c="dimmed">
          BotsBrief{version ? ` ${version}` : ""} · Built by Suganthan Mohanadasan · GPL v2 or later
        </Text>
        <Group gap="md" align="center">
          <Anchor href="https://suganthan.com/" target="_blank" rel="noopener" size="xs" c="dimmed">
            suganthan.com
          </Anchor>
          <Anchor href="https://x.com/suganthan" target="_blank" rel="noopener" c="dimmed" aria-label="Suganthan on X" style={{ display: "inline-flex" }}>
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true">
              <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
            </svg>
          </Anchor>
          <Anchor href="https://www.linkedin.com/in/suganthan-mohanadasan/" target="_blank" rel="noopener" c="dimmed" aria-label="Suganthan on LinkedIn" style={{ display: "inline-flex" }}>
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true">
              <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z" />
            </svg>
          </Anchor>
        </Group>
      </Group>
    </Box>
  )
}

// The branded chrome every admin view sits inside: the hub-and-spoke mark, a
// display title, an optional subtitle, and a right slot for a version pill or a
// primary action. Left-aligned (not centered) so the React pages line up with
// the legacy PHP pages. A universal developer footer sits at the bottom.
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
    <Box style={{ maxWidth: rem(1080), paddingBlock: rem(22), paddingRight: rem(12) }}>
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
      <DevFooter version={version} />
    </Box>
  )
}
