/**
 * BotsBrief WebMCP bridge (beta). Registers this site's read-only tools on
 * document.modelContext so an in-browser agent can call them. Feature-detects
 * both the current and the deprecated entry points, and wraps the return in the
 * spec's { content: [...] } shape. Secure context only; only Gemini in Chrome
 * consumes this today.
 */
(function () {
  "use strict";
  var mc = document.modelContext || navigator.modelContext;
  if (!mc || typeof mc.registerTool !== "function") {
    return;
  }

  mc.registerTool({
    name: "searchPosts",
    description: "Search this site's published posts and pages by keyword.",
    inputSchema: {
      type: "object",
      properties: { query: { type: "string" } },
      required: ["query"],
    },
    execute: function (args) {
      var query = (args && args.query) || "";
      return fetch("/wp-json/wp/v2/search?per_page=5&search=" + encodeURIComponent(query))
        .then(function (r) {
          return r.ok ? r.json() : [];
        })
        .then(function (items) {
          var text =
            items && items.length
              ? items
                  .map(function (i) {
                    return i.title + " — " + i.url;
                  })
                  .join("\n")
              : 'No results for "' + query + '".';
          return { content: [{ type: "text", text: text }] };
        })
        .catch(function () {
          return { content: [{ type: "text", text: "Search failed." }] };
        });
    },
  });
})();
