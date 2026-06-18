import { Button, Card, Stack, Text, ThemeIcon, Title } from "@mantine/core"
import { ScanLine } from "lucide-react"

// The Grade page is a site-wide overview. The per-page grade itself lives in
// the post editor (like Yoast). Until a site scan exists, this is the empty
// state; it becomes a worst-first table of every page once scanning ships.
export function GradeOverview() {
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
        <Button variant="gradient" gradient={{ from: "brand.5", to: "brand.7", deg: 135 }} radius="sm" disabled>
          Run site scan (coming soon)
        </Button>
      </Stack>
    </Card>
  )
}
