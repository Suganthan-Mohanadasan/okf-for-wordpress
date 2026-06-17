import type { ReactNode } from "react"
import { Box } from "@mantine/core"

// The signature dark command panel: traffic-light bar, a mono filename, and
// syntax-coloured content. The one floating surface in the system.
export function Terminal({ filename, children }: { filename?: string; children: ReactNode }) {
  return (
    <Box
      style={{
        overflow: "hidden",
        borderRadius: 14,
        border: "1px solid var(--bb-term-line)",
        background: "var(--bb-term-bg)",
        boxShadow: "0 24px 60px -28px rgba(15,17,21,.55)",
      }}
    >
      <Box
        style={{
          display: "flex",
          alignItems: "center",
          gap: 8,
          padding: "10px 16px",
          borderBottom: "1px solid var(--bb-term-line)",
          background: "var(--bb-term-bar)",
        }}
      >
        {["--bb-traffic-red", "--bb-traffic-yellow", "--bb-traffic-green"].map((c) => (
          <span key={c} style={{ width: 12, height: 12, borderRadius: 999, background: `var(${c})` }} />
        ))}
        {filename && (
          <span
            style={{
              marginLeft: 8,
              fontFamily: "var(--mantine-font-family-monospace)",
              fontSize: 12,
              color: "var(--bb-term-dim)",
            }}
          >
            {filename}
          </span>
        )}
      </Box>
      <Box
        component="pre"
        style={{
          margin: 0,
          overflow: "auto",
          padding: 16,
          fontFamily: "var(--mantine-font-family-monospace)",
          fontSize: 13,
          lineHeight: 1.7,
          color: "var(--bb-term-text)",
        }}
      >
        {children}
      </Box>
    </Box>
  )
}
