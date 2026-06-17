import path from "path"
import react from "@vitejs/plugin-react"
import { defineConfig } from "vite"

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "./src"),
    },
  },
  build: {
    // Build one self-contained IIFE bundle the WordPress plugin enqueues. The
    // CSS (Mantine + brand) is imported with ?inline and injected into the
    // Shadow DOM by main.tsx, so no separate stylesheet is emitted.
    outDir: path.resolve(__dirname, "../build"),
    emptyOutDir: true,
    // Inline fonts as data URIs so the single bundle is self-contained and has
    // no asset paths that would 404 from a wp-admin URL.
    assetsInlineLimit: 1024 * 1024,
    rollupOptions: {
      input: path.resolve(__dirname, "src/main.tsx"),
      output: {
        format: "iife",
        entryFileNames: "botsbrief-admin.js",
        assetFileNames: "botsbrief-admin.[ext]",
        inlineDynamicImports: true,
      },
    },
  },
})
