import { StrictMode } from "react"
import { createRoot } from "react-dom/client"
import sheet from "./index.css?inline"
import App from "./App.tsx"

// Mount inside a Shadow DOM so the plugin's Tailwind (including its preflight
// reset) is fully isolated from wp-admin, and wp-admin's styles cannot reach
// in. CSS variables are defined on :root; remap to :host so they resolve
// inside the shadow tree. None of the components used here portal to body, so
// shadow isolation is complete.
const host =
  document.getElementById("botsbrief-admin-root") ||
  document.getElementById("root")

if (host) {
  const shadow = host.shadowRoot ?? host.attachShadow({ mode: "open" })
  const style = document.createElement("style")
  style.textContent = (sheet as string).replace(/:root/g, ":host")
  shadow.appendChild(style)
  const mount = document.createElement("div")
  shadow.appendChild(mount)
  createRoot(mount).render(
    <StrictMode>
      <App />
    </StrictMode>
  )
}
