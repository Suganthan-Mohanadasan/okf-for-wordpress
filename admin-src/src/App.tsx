import { GradeReport } from "@/components/GradeReport"
import { fixture } from "@/lib/fixture"

export function App() {
  return (
    <div className="bb-admin flex min-h-svh justify-center bg-background p-6">
      <div className="w-full max-w-2xl">
        <GradeReport data={fixture} />
      </div>
    </div>
  )
}

export default App
