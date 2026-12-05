import Image from "next/image";
import { GeneratedReact } from "./_comparison/GeneratedReact";
import { GeneratedTailwind } from "./_comparison/GeneratedTailwind";
import { GeometrySvg } from "./_comparison/GeometrySvg";
import measures from "./_comparison/measurements.json";

const strategies = [
  { id: "react", label: "A · React + CSS (baseline saja)", Component: GeneratedReact },
  { id: "tailwind", label: "B · React + Tailwind FigCraft", Component: GeneratedTailwind },
  { id: "geometry", label: "C · Tailwind + SVG", Component: GeometrySvg },
] as const;

export default function DashboardTestPage() {
  return <main className="mx-auto max-w-4xl p-6 text-sm text-zinc-900">
    <h1 className="text-xl font-semibold">FigToCode: Test Component</h1>
    <p className="mt-1 text-zinc-600">Creative Universe · FigCraft 16999 · Sandbox frontend</p>
    <div className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <section className="rounded-lg border border-zinc-200 p-4">
        <h2 className="font-medium">Referensi FigCraft</h2>
        <div className="mt-4"><Image src="/figtocode-sandbox/reference.png" alt="Komponen pengaturan ungu dari FigCraft" width={48} height={48} unoptimized /></div>
        <p className="mt-3 text-zinc-600">48 × 48 px</p>
      </section>
      {strategies.map(({ id, label, Component }) => <section key={id} className="rounded-lg border border-zinc-200 p-4">
        <h2 className="font-medium">{label}</h2>
        <div data-strategy={id} className="mt-4"><Component /></div>
        <p className="mt-3 text-zinc-600">{measures[id].median_mcp_ms} ms · {measures[id].source_payload_bytes.toLocaleString("id-ID")} B</p>
      </section>)}
    </div>
    <p className="mt-4 text-zinc-600">Median 3 pengambilan dari FigCraft dan ukuran payload input. Bukan durasi implementasi atau jumlah token model.</p>
  </main>;
}
