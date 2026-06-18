import { Card, Group, Text, ThemeIcon } from "@mantine/core"
import type { LucideIcon } from "lucide-react"

// A premium stat tile: uppercase label, a big value, an optional sub line, and
// a gradient icon well. The richness signature of the dashboard.
export function StatCard({
  icon: Icon,
  label,
  value,
  sub,
  accent,
}: {
  icon: LucideIcon
  label: string
  value: string | number
  sub?: string
  accent?: string
}) {
  return (
    <Card className="bb-lift" shadow="sm" p="lg">
      <Group justify="space-between" align="flex-start" wrap="nowrap">
        <div style={{ minWidth: 0 }}>
          <Text size="xs" tt="uppercase" fw={600} c="dimmed" style={{ letterSpacing: "0.04em" }}>
            {label}
          </Text>
          <Text fw={800} fz={28} lh={1.1} mt={8} lineClamp={1} style={{ color: accent ?? "var(--bb-ink)" }}>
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
