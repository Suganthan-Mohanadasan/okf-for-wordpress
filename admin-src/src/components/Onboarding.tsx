import { useEffect, useState } from "react"
import { Badge, Box, Button, Card, Checkbox, Group, Loader, Progress, Stack, Switch, Text, Title } from "@mantine/core"
import { ArrowRight, Bot, Check, FileCode2, FileText, Gauge, Server } from "lucide-react"
import { Logomark } from "@/components/brand/Logomark"
import type { Api } from "@/components/Readiness"

type OnboardingData = {
  post_types: { key: string; label: string; published: number }[]
  bots: { slug: string; label: string; purpose: string }[]
  settings: { grade_post_types: string[]; grade_ua: string }
}

const BOT_DESC: Record<string, string> = {
  gptbot: "Powers ChatGPT's training and browsing",
  "oai-searchbot": "Fetches sources for ChatGPT search answers",
  claudebot: "Reads sites for Claude",
  perplexitybot: "Cites sources in Perplexity answers",
}

const PURPOSE_DESC: Record<string, string> = {
  training: "A training-data crawler",
  search: "A search crawler",
  agent: "An on-demand agent fetcher",
}

const STEPS = [
  { dot: "1", title: "Welcome", sub: "What BotsBrief does" },
  { dot: "2", title: "What to grade", sub: "Pick your content" },
  { dot: "3", title: "The crawler's view", sub: "Pick a bot to simulate" },
  { dot: "4", title: "Agent layer", sub: "Turn on capabilities" },
  { dot: "5", title: "First scan", sub: "See where you stand" },
]

// The wizard runs the same batched scan the Readiness page uses, so the user
// leaves onboarding with real scores already on the board.
async function runScan(api: Api, onProgress: (p: { scanned: number; total: number }) => void) {
  let offset = 0
  for (;;) {
    const r = (await api.post("/scan", { offset, size: 10 })) as { scanned: number; total: number; done: boolean }
    onProgress({ scanned: r.scanned, total: r.total })
    offset = r.scanned
    if (r.done || r.total === 0) break
  }
}

export function Onboarding({ api, readinessUrl, dashboardUrl }: { api: Api; readinessUrl: string; dashboardUrl: string }) {
  const [step, setStep] = useState(0)
  const [data, setData] = useState<OnboardingData | null>(null)
  const [types, setTypes] = useState<Set<string>>(new Set(["post", "page"]))
  const [ua, setUa] = useState("gptbot")
  const [caps, setCaps] = useState<Record<string, boolean>>({ markdown: true, mcp: true, llms_txt: true })
  const [saving, setSaving] = useState(false)
  const [scanState, setScanState] = useState<"idle" | "running" | "done">("idle")
  const [progress, setProgress] = useState<{ scanned: number; total: number } | null>(null)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    api
      .get("/onboarding")
      .then((d) => {
        const od = d as OnboardingData
        setData(od)
        setTypes(new Set(od.settings.grade_post_types))
        setUa(od.settings.grade_ua)
      })
      .catch((e) => setError(String((e as Error)?.message ?? e)))
  }, [api])

  const pagesToScan = data ? data.post_types.filter((t) => types.has(t.key)).reduce((n, t) => n + t.published, 0) : 0
  const capsOn = Object.values(caps).filter(Boolean).length

  function save(markDone: boolean) {
    return api.post("/onboarding", {
      grade_post_types: [...types],
      grade_ua: ua,
      capabilities: caps,
      done: markDone,
    })
  }

  function next() {
    if (step < 4) {
      setStep(step + 1)
      return
    }
  }

  function enterFinal() {
    // Persist everything as we land on the final step, so "Skip" from here
    // (or a closed tab) still leaves a configured plugin behind.
    setSaving(true)
    setError(null)
    save(true)
      .catch((e) => setError(String((e as Error)?.message ?? e)))
      .finally(() => setSaving(false))
  }

  function startScan() {
    setScanState("running")
    setError(null)
    runScan(api, setProgress)
      .then(() => setScanState("done"))
      .catch((e) => {
        setError(String((e as Error)?.message ?? e))
        setScanState("idle")
      })
  }

  function skip() {
    save(true).finally(() => {
      window.location.href = dashboardUrl
    })
  }

  const nextLabel = step === 0 ? "Get started" : step < 4 ? "Continue" : ""

  function body() {
    if (!data && !error)
      return (
        <Group gap="xs">
          <Loader size="sm" />
          <Text size="sm" c="dimmed">
            Loading…
          </Text>
        </Group>
      )
    if (error && !data)
      return (
        <Text size="sm" c="red">
          Could not load setup: {error}
        </Text>
      )

    if (step === 0)
      return (
        <Stack gap="lg">
          <div>
            <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
              Welcome
            </Text>
            <Title order={1} mt={4} style={{ lineHeight: 1.15 }}>
              Get your site ready
              <br />
              for AI agents
            </Title>
            <Text c="dimmed" mt="sm" style={{ maxWidth: "54ch", lineHeight: 1.6 }}>
              AI crawlers already read your site. BotsBrief shows you how well, who's visiting, and turns your content
              into something agents can actually use. Three minutes to set up.
            </Text>
          </div>
          <Stack gap="sm">
            {[
              { icon: Gauge, t: "Grade every page", s: "See exactly what AI can and can't read." },
              { icon: Bot, t: "Track the bots", s: "Know which AI crawlers visit, and how often." },
              { icon: Server, t: "Go agent-ready", s: "Serve clean Markdown, MCP tools, llms.txt." },
            ].map(({ icon: Icon, t, s }) => (
              <Group key={t} gap="sm" wrap="nowrap">
                <Box
                  style={{
                    width: 38,
                    height: 38,
                    borderRadius: 10,
                    background: "var(--bb-soft-2)",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    color: "var(--bb-accent)",
                    flexShrink: 0,
                  }}
                >
                  <Icon size={19} strokeWidth={2} />
                </Box>
                <div>
                  <Text fw={600} size="sm" style={{ color: "var(--bb-ink)" }}>
                    {t}
                  </Text>
                  <Text size="xs" c="dimmed">
                    {s}
                  </Text>
                </div>
              </Group>
            ))}
          </Stack>
        </Stack>
      )

    if (step === 1)
      return (
        <Stack gap="lg">
          <div>
            <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
              Step 1 · What to grade
            </Text>
            <Title order={2} mt={4}>
              Which content should we check?
            </Title>
            <Text c="dimmed" size="sm" mt={6} style={{ maxWidth: "54ch", lineHeight: 1.6 }}>
              BotsBrief grades your published content for AI readiness. Pick the types to include; you can change this
              any time in Settings.
            </Text>
          </div>
          <Stack gap="sm">
            {data!.post_types.map((t) => (
              <Card
                key={t.key}
                p="md"
                onClick={() => {
                  const nextSet = new Set(types)
                  if (nextSet.has(t.key)) nextSet.delete(t.key)
                  else nextSet.add(t.key)
                  setTypes(nextSet)
                }}
                style={{ cursor: "pointer", borderColor: types.has(t.key) ? "var(--bb-accent)" : undefined }}
              >
                <Group justify="space-between" wrap="nowrap">
                  <Group gap="sm" wrap="nowrap">
                    <Checkbox checked={types.has(t.key)} readOnly tabIndex={-1} />
                    <div>
                      <Group gap={8}>
                        <Text fw={600} size="sm" style={{ color: "var(--bb-ink)" }}>
                          {t.label}
                        </Text>
                        <Text size="xs" ff="monospace" c="dimmed">
                          {t.key}
                        </Text>
                      </Group>
                      <Text size="xs" c="dimmed">
                        {t.published} published
                      </Text>
                    </div>
                  </Group>
                </Group>
              </Card>
            ))}
          </Stack>
        </Stack>
      )

    if (step === 2)
      return (
        <Stack gap="lg">
          <div>
            <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
              Step 2 · The crawler's view
            </Text>
            <Title order={2} mt={4}>
              See your site as a bot sees it
            </Title>
            <Text c="dimmed" size="sm" mt={6} style={{ maxWidth: "54ch", lineHeight: 1.6 }}>
              When BotsBrief grades a page, it fetches it pretending to be one of these crawlers. Pick the one you care
              about most.
            </Text>
          </div>
          <Stack gap="sm">
            {data!.bots.map((b) => (
              <Card
                key={b.slug}
                p="md"
                onClick={() => setUa(b.slug)}
                style={{ cursor: "pointer", borderColor: ua === b.slug ? "var(--bb-accent)" : undefined }}
              >
                <Group justify="space-between" wrap="nowrap">
                  <div>
                    <Text fw={600} size="sm" style={{ color: "var(--bb-ink)" }}>
                      {b.label}
                    </Text>
                    <Text size="xs" c="dimmed">
                      {BOT_DESC[b.slug] ?? PURPOSE_DESC[b.purpose] ?? "An AI crawler"}
                    </Text>
                  </div>
                  <Badge
                    radius="xl"
                    size="sm"
                    styles={{
                      root: {
                        backgroundColor: b.purpose === "search" ? "var(--bb-pass-bg)" : "var(--bb-bot-bg)",
                        color: b.purpose === "search" ? "var(--bb-pass-fg)" : "var(--bb-bot-fg)",
                        textTransform: "capitalize",
                        fontWeight: 600,
                      },
                    }}
                  >
                    {b.purpose}
                  </Badge>
                </Group>
              </Card>
            ))}
          </Stack>
        </Stack>
      )

    if (step === 3)
      return (
        <Stack gap="lg">
          <div>
            <Text size="xs" tt="uppercase" c="dimmed" style={{ letterSpacing: "0.1em", fontWeight: 600 }}>
              Step 3 · Agent layer
            </Text>
            <Title order={2} mt={4}>
              Turn on the agent layer
            </Title>
            <Text c="dimmed" size="sm" mt={6} style={{ maxWidth: "54ch", lineHeight: 1.6 }}>
              These make your site something agents can act on, not just read. All read-only and safe to leave on.
            </Text>
          </div>
          <Stack gap="sm">
            {[
              { key: "markdown", icon: FileText, t: "Markdown endpoints", s: "Serve any page as clean Markdown" },
              { key: "mcp", icon: Server, t: "MCP server", s: "Expose content as MCP tools" },
              { key: "llms_txt", icon: FileCode2, t: "llms.txt", s: "A content map at your site root" },
            ].map(({ key, icon: Icon, t, s }) => (
              <Card key={key} p="md">
                <Group justify="space-between" wrap="nowrap">
                  <Group gap="sm" wrap="nowrap">
                    <Box
                      style={{
                        width: 38,
                        height: 38,
                        borderRadius: 10,
                        background: "var(--bb-soft-2)",
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        color: "var(--bb-accent)",
                        flexShrink: 0,
                      }}
                    >
                      <Icon size={19} strokeWidth={2} />
                    </Box>
                    <div>
                      <Text fw={600} size="sm" style={{ color: "var(--bb-ink)" }}>
                        {t}
                      </Text>
                      <Text size="xs" c="dimmed">
                        {s}
                      </Text>
                    </div>
                  </Group>
                  <Switch checked={!!caps[key]} onChange={(e) => setCaps({ ...caps, [key]: e.currentTarget.checked })} />
                </Group>
              </Card>
            ))}
          </Stack>
        </Stack>
      )

    return (
      <Stack gap="lg">
        <div>
          <Box
            style={{
              width: 52,
              height: 52,
              borderRadius: 52,
              background: "var(--bb-pass-bg)",
              color: "var(--bb-pass-fg)",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              marginBottom: 12,
            }}
          >
            <Check size={26} strokeWidth={2.5} />
          </Box>
          <Title order={2}>You're all set</Title>
          <Text c="dimmed" size="sm" mt={6} style={{ maxWidth: "54ch", lineHeight: 1.6 }}>
            BotsBrief is configured. Run your first scan to see how AI-ready your site is right now.
          </Text>
        </div>
        <Group gap="xl">
          <div>
            <Text fz={30} lh={1} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: "var(--bb-ink)" }}>
              {pagesToScan}
            </Text>
            <Text size="xs" c="dimmed" mt={4}>
              pages to scan
            </Text>
          </div>
          <div>
            <Text fz={30} lh={1} style={{ fontFamily: "var(--mantine-font-family-headings)", fontWeight: 600, color: "var(--bb-ink)" }}>
              {capsOn}
            </Text>
            <Text size="xs" c="dimmed" mt={4}>
              capabilities on
            </Text>
          </div>
        </Group>
        {scanState === "running" && (
          <div>
            <Progress
              value={progress && progress.total ? (progress.scanned / progress.total) * 100 : 5}
              color="brand"
              size="sm"
              radius="xl"
            />
            <Text size="xs" c="dimmed" mt={6}>
              Scanning {progress?.scanned ?? 0} of {progress?.total ?? "…"} pages
            </Text>
          </div>
        )}
        {scanState !== "done" ? (
          <div>
            <Button onClick={startScan} loading={scanState === "running"} disabled={saving} rightSection={<ArrowRight size={15} />}>
              Run your first scan
            </Button>
          </div>
        ) : (
          <div>
            <Button component="a" href={readinessUrl} rightSection={<ArrowRight size={15} />}>
              See your results
            </Button>
          </div>
        )}
        {error && (
          <Text size="sm" c="red">
            {error}
          </Text>
        )}
      </Stack>
    )
  }

  return (
    <Box style={{ minHeight: "100vh", background: "var(--bb-soft)", display: "flex" }}>
      {/* left rail */}
      <Box
        visibleFrom="md"
        style={{ width: 300, flexShrink: 0, background: "#fff", borderRight: "1px solid var(--bb-border)", padding: "36px 28px" }}
      >
        <Group gap={10} mb={40}>
          <Logomark size={34} />
          <Text fw={600} fz={19} style={{ fontFamily: "var(--mantine-font-family-headings)", color: "var(--bb-ink)" }}>
            BotsBrief
          </Text>
        </Group>
        <Stack gap={4}>
          {STEPS.map((s, i) => (
            <Group key={s.dot} gap="sm" wrap="nowrap" p="sm" style={{ borderRadius: 10, background: i === step ? "var(--bb-soft-2)" : "transparent" }}>
              <Box
                style={{
                  width: 26,
                  height: 26,
                  borderRadius: 26,
                  flexShrink: 0,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  fontSize: 12,
                  fontWeight: 600,
                  fontFamily: "var(--mantine-font-family-headings)",
                  background: i < step ? "var(--bb-pass-bg)" : i === step ? "var(--bb-accent)" : "var(--bb-soft-2)",
                  color: i < step ? "var(--bb-pass-fg)" : i === step ? "#fff" : "var(--bb-muted)",
                }}
              >
                {i < step ? <Check size={13} strokeWidth={3} /> : s.dot}
              </Box>
              <div>
                <Text size="sm" fw={600} style={{ color: i === step ? "var(--bb-ink)" : "var(--bb-text-2)" }}>
                  {s.title}
                </Text>
                <Text size="xs" c="dimmed">
                  {s.sub}
                </Text>
              </div>
            </Group>
          ))}
        </Stack>
      </Box>

      {/* right content */}
      <Box style={{ flex: 1, display: "flex", flexDirection: "column" }}>
        <Box style={{ flex: 1, padding: "48px 44px", maxWidth: 720 }}>{body()}</Box>
        <Group justify="space-between" p="lg" style={{ borderTop: "1px solid var(--bb-border)", background: "#fff" }}>
          <Button variant="default" onClick={() => setStep(Math.max(0, step - 1))} disabled={step === 0 || scanState === "running"}>
            Back
          </Button>
          <Group gap="sm">
            {scanState !== "done" && (
              <Button variant="subtle" color="gray" onClick={skip} disabled={scanState === "running"}>
                Skip setup
              </Button>
            )}
            {step < 4 && (
              <Button
                onClick={() => {
                  next()
                  if (step === 3) enterFinal()
                }}
                disabled={!data || (step === 1 && types.size === 0)}
                rightSection={<ArrowRight size={15} />}
              >
                {nextLabel}
              </Button>
            )}
          </Group>
        </Group>
      </Box>
    </Box>
  )
}
