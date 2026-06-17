// The BotsBrief hub-and-spoke knowledge-graph mark, in its soft-2 badge.
// Colours from brand tokens.
export function Logomark({ size = 48 }: { size?: number }) {
  return (
    <svg
      viewBox="0 0 52 52"
      width={size}
      height={size}
      style={{ flexShrink: 0 }}
      xmlns="http://www.w3.org/2000/svg"
      aria-hidden="true"
    >
      <rect width="52" height="52" rx="13" fill="var(--bb-soft-2)" />
      <path
        d="M16 18 L26 26 M37 15 L26 26 M26 26 L19 37 M26 26 L35 36"
        stroke="var(--bb-accent)"
        strokeWidth="2.2"
        strokeLinecap="round"
      />
      <circle cx="16" cy="18" r="4.2" fill="var(--bb-accent)" />
      <circle cx="37" cy="15" r="4.2" fill="var(--bb-accent-2)" />
      <circle cx="26" cy="26" r="5.4" fill="var(--bb-accent)" />
      <circle cx="19" cy="37" r="3.6" fill="var(--bb-accent-2)" />
      <circle cx="35" cy="36" r="3.6" fill="var(--bb-accent)" />
    </svg>
  )
}
