import type { ReactNode } from "react";

// FigCraft Monitor: AgentGroupCard (12266).
export function AgentGroupCard({ name, children }: { name: string; children: ReactNode }) {
  return (
    <article className="min-h-[92px] rounded-xl border border-[#e1e1e6] bg-[#f5f5f7] px-4 py-3.5">
      <h3 className="font-semibold">{name}</h3>
      <p className="mt-1 text-[#55555c]">{children}</p>
    </article>
  );
}
