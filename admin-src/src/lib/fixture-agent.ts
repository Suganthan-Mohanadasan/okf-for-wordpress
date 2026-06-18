import type { AgentData } from "@/components/Agent"

// Dev/preview fixture for the Agent view (wp-admin supplies the live state).
export const agentFixture: AgentData = {
  mcp_url: "https://example.com/wp-json/botsbrief/mcp",
  capabilities: [
    { key: "markdown", label: "Markdown endpoints", maturity: "Stable", note: "Serve any page as clean Markdown for agents to fetch.", enabled: true },
    { key: "mcp", label: "MCP server", maturity: "Read-only", note: "Expose your content as MCP tools agents can call.", enabled: true },
    { key: "llms_txt", label: "llms.txt", maturity: "Optional", note: "An optional content map at your site root.", enabled: false },
    { key: "webmcp", label: "WebMCP", maturity: "Experimental beta", note: "In-browser agents can call your site's tools.", enabled: false },
  ],
}
