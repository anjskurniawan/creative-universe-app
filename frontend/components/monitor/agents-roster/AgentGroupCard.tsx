import type { ReactNode } from "react";

export type AgentGroupCardProps = { name: string; children: ReactNode };

// FigCraft Monitor: AgentGroupCard 12266 / instances 12475 and 12478.
export function AgentGroupCard({ name, children }: AgentGroupCardProps) {
  return (
    <article className="flex min-h-[92px] min-w-0 flex-col gap-[7px] rounded-xl border border-black/8 bg-[#f5f5f7] px-4 py-3.5 text-[13px] leading-4 wrap-anywhere">
      <h3 className="font-semibold text-black/85">{name}</h3>
      <div className="whitespace-pre-line text-black/65">{children}</div>
    </article>
  );
}
