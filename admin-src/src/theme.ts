import { createTheme, rem, type MantineColorsTuple } from "@mantine/core"

// Brand blue scale built around the accent #2c5e9c (shade 6 = primary).
const brand: MantineColorsTuple = [
  "#eef3fa", // 0  soft-2
  "#dbe6f4", // 1
  "#b8cce8", // 2
  "#8ab4e8", // 3  accent-3
  "#5291d7", // 4  accent-2
  "#3a76bd", // 5
  "#2c5e9c", // 6  accent (primary)
  "#244e84", // 7  accent-strong
  "#1e406d", // 8
  "#163357", // 9
]

// Neutrals tuned to the spec: borders, muted text (gray.6), ink (gray.9).
const slate: MantineColorsTuple = [
  "#f5f8fc", // 0  soft
  "#eef3fa", // 1  soft-2
  "#e2e8f1", // 2  border
  "#d4dceb", // 3  border-strong
  "#b9c2d0", // 4
  "#8b95a3", // 5
  "#5b6573", // 6  muted (dimmed text)
  "#3a434f", // 7
  "#1b2230", // 8  ink-soft
  "#0f1115", // 9  ink
]

export const theme = createTheme({
  primaryColor: "brand",
  primaryShade: 6,
  colors: { brand, gray: slate },
  black: "#0f1115",
  white: "#ffffff",
  fontFamily:
    "'Inter Variable', system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif",
  fontFamilyMonospace:
    "'JetBrains Mono Variable', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace",
  defaultRadius: "md",
  radius: { xs: rem(8), sm: rem(9), md: rem(13), lg: rem(14), xl: rem(18) },
  headings: {
    fontWeight: "800",
    sizes: {
      h1: { fontSize: rem(30), lineHeight: "1.08", fontWeight: "800" },
      h2: { fontSize: rem(22), lineHeight: "1.2", fontWeight: "800" },
      h3: { fontSize: rem(17), lineHeight: "1.3", fontWeight: "700" },
      h4: { fontSize: rem(15), lineHeight: "1.4", fontWeight: "700" },
    },
  },
  components: {
    // Buttons read tighter in the spec (9px); the rest of the system is 13px.
    Button: { defaultProps: { radius: "sm" } },
  },
})
