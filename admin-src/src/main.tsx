import { StrictMode } from "react"
import { createRoot } from "react-dom/client"
import { MantineProvider } from "@mantine/core"
import mantineStyles from "@mantine/core/styles.css?inline"
import brandStyles from "./brand.css?inline"
import "@fontsource-variable/space-grotesk"
import "@fontsource-variable/hanken-grotesk"
import "@fontsource-variable/jetbrains-mono"
import { theme } from "./theme"
import App from "./App"

// Mantine renders inside a Shadow DOM so wp-admin's global styles cannot reach
// the app and the app's styles cannot leak into wp-admin. Mantine's CSS uses
// :root for its variable blocks and a [data-mantine-color-scheme] ancestor for
// component styles, so: (1) remap :root → :host when injecting, and (2) put the
// colour-scheme attribute on a node *inside* the shadow tree. The brand pins in
// brand.css guarantee the theme even though the provider injects its own
// variables outside the shadow.
const host =
  document.getElementById("botsbrief-admin-root") ||
  document.getElementById("root")

if (host) {
  const shadow = host.shadowRoot ?? host.attachShadow({ mode: "open" })
  const style = document.createElement("style")
  style.textContent = (mantineStyles + "\n" + brandStyles).replace(/:root/g, ":host")
  shadow.appendChild(style)

  const mount = document.createElement("div")
  mount.setAttribute("data-mantine-color-scheme", "light")
  shadow.appendChild(mount)

  createRoot(mount).render(
    <StrictMode>
      <MantineProvider
        theme={theme}
        forceColorScheme="light"
        cssVariablesSelector=":host"
        getRootElement={() => mount}
      >
        <App />
      </MantineProvider>
    </StrictMode>
  )
}
