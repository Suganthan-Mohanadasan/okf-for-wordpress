import { Card, Group, Text, ThemeIcon } from "@mantine/core"
import type { LucideIcon } from "lucide-react"

// A premium stat tile: uppercase label, a big value, an optional sub line, and
// a gradient icon well. The richness signature of the dashboard. Pass `compact`
// when the value is a text label (e.g. an agent name) rather than a number, so
// long values render smaller and wrap to two lines instead of truncating.
export function StatCard({
  icon: Icon,
  label,
  value,
  sub,
  accent,
  compact,
}: {
  icon: LucideIcon
  label: string
  value: string | number
  sub?: string
  accent?: string
  compact?: boolean
}) {
  return (
    <Card className="bb-lift" shadow="sm" p="lg">
      <Group justify="space-between" align="flex-start" wrap="nowrap">
        <div style={{ minWidth: 0 }}>
          <Text size="xs" tt="uppercase" fw={600} c="dimmed" style={{ letterSpacing: "0.04em" }}>
            {label}
          </Text>
          <Text
            fw={800}
            fz={compact ? 18 : 28}
            lh={compact ? 1.25 : 1.1}
            mt={8}
            lineClamp={compact ? 2 : 1}
            style={{ color: accent ?? "var(--bb-ink)", wordBreak: "break-word" }}
          >
            {value}
          </Text>
          {sub && (
            <Text size="xs" c="dimmed" mt={4} lineClamp={1}>
              {sub}
            </Text>
          )}
        </div>
        <ThemeIcon size={44} radius="md" variant="gradient" gradient={{ from: "brand.4", to: "brand.7", deg: 135 }}>
          <Icon size={21} strokeWidth={2} />
        </ThemeIcon>
      </Group>
    </Card>
  )
}
