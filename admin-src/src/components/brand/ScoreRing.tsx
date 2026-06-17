import { RingProgress, Stack, Text } from "@mantine/core"
import { bandHex } from "@/lib/status"

// The 0–100 grade dial, coloured by band. Shared by the Grade report and the
// Dashboard hero.
export function ScoreRing({ score, size = 124 }: { score: number | null; size?: number }) {
  const pct = Math.max(0, Math.min(100, score ?? 0))
  const color = bandHex(score)
  return (
    <RingProgress
      size={size}
      thickness={11}
      roundCaps
      sections={[{ value: pct, color }]}
      rootColor="var(--bb-track)"
      label={
        <Stack gap={0} align="center">
          <Text fw={800} fz={30} lh={1} style={{ color }}>
            {score ?? "?"}
          </Text>
          <Text size="xs" c="dimmed">
            / 100
          </Text>
        </Stack>
      }
    />
  )
}
