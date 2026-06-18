import type { ScanData } from "@/components/GradeOverview"

// Dev/preview fixture for the site scan (wp-admin supplies the live results).
export const scanFixture: ScanData = {
  results: [
    { id: 2, title: "Pricing", score: 52, letter: "D", edit: "#" },
    { id: 5, title: "Sample Page", score: 64, letter: "C", edit: "#" },
    { id: 1, title: "Agent-ready guide", score: 75, letter: "B", edit: "#" },
    { id: 6, title: "Children's toys", score: 80, letter: "B", edit: "#" },
    { id: 9, title: "Toy safety", score: 88, letter: "A", edit: "#" },
  ],
  summary: { total: 7, scored: 5, average: 72, needs_work: 2, worst: { id: 2, title: "Pricing", score: 52 } },
}
