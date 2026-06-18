// One source of truth for grade status + score-band colour, read from the
// brand theme tokens (--bb-*) so nothing hardcodes hex. Shared by the Grade
// report, the Dashboard, and any view that shows a check or a score.

export type Status = "pass" | "warn" | "fail" | "na"

export const STATUS: Record<Status, { label: string; fg: string; bg: string }> = {
  pass: { label: "Pass", fg: "var(--bb-pass-fg)", bg: "var(--bb-pass-bg)" },
  warn: { label: "Needs work", fg: "var(--bb-warn-fg)", bg: "var(--bb-warn-bg)" },
  fail: { label: "Fix", fg: "var(--bb-fail-fg)", bg: "var(--bb-fail-bg)" },
  na: { label: "N/A", fg: "var(--bb-na-fg)", bg: "var(--bb-na-bg)" },
}

// Score (0–100) → band colour, mirroring the letter bands A/B/C/D/F.
// bandColor returns a CSS var (for inline styles); bandHex returns a concrete
// hex for Mantine component props (RingProgress, Progress) that resolve colour
// outside the shadow tree.
export function bandColor(score: number | null): string {
  if (score === null) return "var(--bb-na-fg)"
  if (score >= 75) return "var(--bb-pass-fg)"
  if (score >= 60) return "var(--bb-warn-fg)"
  if (score >= 40) return "var(--bb-orange)"
  return "var(--bb-fail-fg)"
}

export function bandHex(score: number | null): string {
  if (score === null) return "#5b6573"
  if (score >= 75) return "#16a34a"
  if (score >= 60) return "#b45309"
  if (score >= 40) return "#ea580c"
  return "#dc2626"
}

export function bandLetter(score: number | null): string {
  if (score === null) return "?"
  if (score >= 90) return "A"
  if (score >= 75) return "B"
  if (score >= 60) return "C"
  if (score >= 40) return "D"
  return "F"
}

export const GRADE_BLURB: Record<string, string> = {
  A: "Excellent. AI agents can read this cleanly.",
  B: "Good, with a few things worth fixing.",
  C: "Readable, but leaving value on the table.",
  D: "Hard for AI agents to read. Worth attention.",
  F: "AI agents struggle to read this page.",
}
