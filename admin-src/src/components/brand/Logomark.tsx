// The BotsBrief molecule: four outer nodes wired to a core — content
// connected for agents. Geometry from the Design System; keep it, never
// redraw it. Ships in two lockups: light (tint badge) and dark (navy badge).
export function Logomark({
  size = 48,
  variant = "light",
}: {
  size?: number
  variant?: "light" | "dark"
}) {
  const dark = variant === "dark"
  const line = dark ? "#5870c4" : "#9db0f5"
  const node = dark ? "#ffffff" : "#2b50e2"
  const core = dark ? "#5b7bff" : "#101935"
  return (
    <svg
      viewBox="0 0 52 52"
      width={size}
      height={size}
      style={{ flexShrink: 0 }}
      xmlns="http://www.w3.org/2000/svg"
      aria-hidden="true"
    >
      <defs>
        <linearGradient id="bb-badge" x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#eef2ff" />
          <stop offset="1" stopColor="#e0e7ff" />
        </linearGradient>
      </defs>
      <rect
        width="52"
        height="52"
        rx="14"
        fill={dark ? "#101935" : "url(#bb-badge)"}
        stroke={dark ? "none" : "#d7defc"}
        strokeWidth={dark ? 0 : 1}
      />
      {/* molecule on the 32-grid, centred in the 52 badge (offset 10) */}
      <g transform="translate(10 10)">
        <line x1="16" y1="16" x2="7" y2="7" stroke={line} strokeWidth="1.8" />
        <line x1="16" y1="16" x2="25" y2="7" stroke={line} strokeWidth="1.8" />
        <line x1="16" y1="16" x2="7" y2="25" stroke={line} strokeWidth="1.8" />
        <line x1="16" y1="16" x2="25" y2="25" stroke={line} strokeWidth="1.8" />
        <circle cx="7" cy="7" r="3" fill={node} />
        <circle cx="25" cy="7" r="3" fill={node} />
        <circle cx="7" cy="25" r="3" fill={node} />
        <circle cx="25" cy="25" r="3" fill={node} />
        <circle cx="16" cy="16" r="4" fill={core} />
      </g>
    </svg>
  )
}
