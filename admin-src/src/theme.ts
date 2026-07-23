import { createTheme, rem, type MantineColorsTuple } from "@mantine/core"

// Cobalt brand scale from the BotsBrief Design System (shade 6 = #2B50E2).
const brand: MantineColorsTuple = [
  "#eef2ff", // 0  tint (surfaces)
  "#e0e7ff", // 1
  "#c7d3fb", // 2
  "#9db0f5", // 3  logo lines (light)
  "#5b7bff", // 4  bright (on dark)
  "#3e63f2", // 5
  "#2b50e2", // 6  cobalt (primary)
  "#2444c6", // 7  hover
  "#1c37a0", // 8
  "#14286f", // 9
]

// Neutrals from the design system: canvas, borders, muted text, navy ink.
const slate: MantineColorsTuple = [
  "#f5f6f8", // 0  canvas
  "#eff1f5", // 1
  "#e8eaf0", // 2  border
  "#d7dbe4", // 3  input border
  "#cdd2dc", // 4  control border
  "#8a93a6", // 5  muted
  "#5a6478", // 6  text 2 (dimmed)
  "#3a4252", // 7
  "#202a44", // 8
  "#101935", // 9  ink (headings)
]

export const theme = createTheme({
  primaryColor: "brand",
  primaryShade: 6,
  colors: { brand, gray: slate },
  black: "#10172a",
  white: "#ffffff",
  fontFamily:
    "'Hanken Grotesk Variable', system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
  fontFamilyMonospace:
    "'JetBrains Mono Variable', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace",
  defaultRadius: "md",
  // Design system radii: buttons 10, inputs 9, cards 16.
  radius: { xs: rem(7), sm: rem(9), md: rem(10), lg: rem(13), xl: rem(16) },
  headings: {
    // Space Grotesk carries display, numerals, and identity; body stays Hanken.
    fontFamily:
      "'Space Grotesk Variable', 'Hanken Grotesk Variable', system-ui, sans-serif",
    fontWeight: "600",
    sizes: {
      h1: { fontSize: rem(30), lineHeight: "1.12", fontWeight: "600" },
      h2: { fontSize: rem(22), lineHeight: "1.2", fontWeight: "600" },
      h3: { fontSize: rem(17), lineHeight: "1.3", fontWeight: "600" },
      h4: { fontSize: rem(15), lineHeight: "1.4", fontWeight: "600" },
    },
  },
  // Kept only as a fallback token; surfaces are flat per the design system.
  defaultGradient: { from: "brand.5", to: "brand.7", deg: 135 },
  shadows: {
    xs: "0 1px 2px rgba(16,23,42,0.04)",
    sm: "0 1px 3px rgba(16,23,42,0.06)",
    md: "0 6px 16px -8px rgba(16,25,53,0.12)",
    lg: "0 12px 24px -10px rgba(16,25,53,0.16)",
  },
  components: {
    Button: { defaultProps: { radius: "md" } },
    Card: { defaultProps: { radius: "xl", shadow: "xs", withBorder: true } },
    Paper: { defaultProps: { radius: "xl" } },
  },
})
