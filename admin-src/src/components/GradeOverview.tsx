import { Anchor, Badge, Button, Card, Group, Progress, Stack, Table, Text, ThemeIcon, Title } from "@mantine/core"
import { ScanLine } from "lucide-react"
import { bandHex } from "@/lib/status"

export type ScanResult = { id: number; title: string; score: number; letter: string; edit: string; url?: string; type?: string }
export type ScanSummary = {
  total: number
  scored: number
  average: number | null
  needs_work: number
  worst: { id: number; title: string; score: number } | null
}
export type ScanData = { results: ScanResult[]; summary: ScanSummary }

function LetterBadge({ letter, score }: { letter: string; score: number }) {
  const c = bandHex(score)
  return (
    <Badge radius="sm" styles={{ root: { backgroundColor: c + "1a", color: c, fontWeight: 800 } }}>
      {letter || "?"}
    </Badge>
  )
}

export function GradeOverview({
  scan,
  onScan,
  scanning,
  onOpen,
}: {
  scan: ScanData | null
  onScan: () => void
  scanning: { scanned: number; total: number } | null
  onOpen?: (row: ScanResult) => void
}) {
  const busy = scanning !== null
  const hasResults = !!scan && scan.results.length > 0

  if (!hasResults && !busy) {
    return (
      <Card shadow="sm" p="xl">
        <Stack align="center" gap="md" py={48}>
          <ThemeIcon size={60} radius="xl" variant="light" color="brand">
            <ScanLine size={30} strokeWidth={2} />
          </ThemeIcon>
          <Title order={3} ta="center">
            No site scan yet
          </Title>
          <Text c="dimmed" ta="center" size="sm" style={{ maxWidth: "52ch" }}>
            Run a scan to grade every published page and surface what needs work, worst first. Each post is also graded
            live in the editor as you write it, the way Yoast shows its score.
          </Text>
          <Button variant="filled" radius="sm" onClick={onScan}>
            Run site scan
          </Button>
        </Stack>
      </Card>
    )
  }

  const s = scan ? scan.summary : null

  return (
    <Stack gap="lg">
      <Card shadow="sm" p="lg">
        <Group justify="space-between" align="center" wrap="wrap">
          <Group gap="xl">
            <div>
              <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.04em" }}>
                Site average
              </Text>
              <Text fw={800} fz={26} style={{ color: bandHex(s?.average ?? null) }}>
                {s?.average ?? "?"}
                <Text span fz="sm" c="dimmed" fw={400}>
                  {" "}
                  / 100
                </Text>
              </Text>
            </div>
            <div>
              <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.04em" }}>
                Pages graded
              </Text>
              <Text fw={800} fz={26} style={{ color: "var(--bb-ink)" }}>
                {s?.scored ?? 0}
                <Text span fz="sm" c="dimmed" fw={400}>
                  {" "}
                  / {s?.total ?? 0}
                </Text>
              </Text>
            </div>
            <div>
              <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.04em" }}>
                Need work
              </Text>
              <Text fw={800} fz={26} style={{ color: (s?.needs_work ?? 0) > 0 ? "var(--bb-warn-fg)" : "var(--bb-pass-fg)" }}>
                {s?.needs_work ?? 0}
              </Text>
            </div>
          </Group>
          <Button
            variant="light"
            radius="sm"
            onClick={onScan}
            loading={busy}
            leftSection={<ScanLine size={15} />}
          >
            {busy ? "Scanning…" : "Re-scan"}
          </Button>
        </Group>
        {busy && scanning && (
          <Progress
            mt="md"
            value={scanning.total ? (scanning.scanned / scanning.total) * 100 : 0}
            color="brand"
            size="sm"
            radius="xl"
          />
        )}
      </Card>

      {hasResults && (
        <Card shadow="sm" p="lg">
          <Text fw={700} mb="sm" style={{ color: "var(--bb-ink)" }}>
            Pages, worst first
          </Text>
          <Text size="xs" c="dimmed" mb="md">
            Content-readiness scores. Crawler-access checks fold in on a published, multi-worker host.
          </Text>
          <Table verticalSpacing="sm" horizontalSpacing="sm" highlightOnHover>
            <Table.Thead>
              <Table.Tr>
                <Table.Th w={40}>#</Table.Th>
                <Table.Th>Page</Table.Th>
                <Table.Th w={70} ta="right">
                  Score
                </Table.Th>
                <Table.Th w={70} ta="center">
                  Grade
                </Table.Th>
              </Table.Tr>
            </Table.Thead>
            <Table.Tbody>
              {scan!.results.map((r, i) => (
                <Table.Tr
                  key={r.id}
                  onClick={onOpen ? () => onOpen(r) : undefined}
                  style={onOpen ? { cursor: "pointer" } : undefined}
                >
                  <Table.Td>
                    <Text size="sm" c="dimmed">
                      {i + 1}
                    </Text>
                  </Table.Td>
                  <Table.Td>
                    {onOpen ? (
                      <Text size="sm" fw={500} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                        {r.title || "(untitled)"}
                      </Text>
                    ) : (
                      <Anchor href={r.edit} size="sm" fw={500} lineClamp={1} style={{ color: "var(--bb-ink)" }}>
                        {r.title || "(untitled)"}
                      </Anchor>
                    )}
                  </Table.Td>
                  <Table.Td ta="right">
                    <Text size="sm" fw={800} style={{ color: bandHex(r.score) }}>
                      {r.score}
                    </Text>
                  </Table.Td>
                  <Table.Td ta="center">
                    <LetterBadge letter={r.letter} score={r.score} />
                  </Table.Td>
                </Table.Tr>
              ))}
            </Table.Tbody>
          </Table>
        </Card>
      )}
    </Stack>
  )
}
