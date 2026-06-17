import { Badge } from "@mantine/core"
import { STATUS, type Status } from "@/lib/status"

// A pass / needs-work / fix / N-A chip, coloured from the status tokens.
export function StatusPill({ status }: { status: Status }) {
  const s = STATUS[status]
  return (
    <Badge
      radius="xl"
      styles={{ root: { backgroundColor: s.bg, color: s.fg, fontWeight: 600 } }}
      leftSection={
        <span style={{ display: "block", width: 6, height: 6, borderRadius: 999, background: s.fg }} />
      }
    >
      {s.label}
    </Badge>
  )
}
