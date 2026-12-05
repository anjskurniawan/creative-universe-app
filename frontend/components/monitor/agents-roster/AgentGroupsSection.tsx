import type { ReactNode } from "react";
import typography from "../Typography.module.css";
import { AgentGroupCard } from "./AgentGroupCard";

export type AgentGroup = { id: string; name: string; members: ReactNode };
export type AgentGroupsSectionProps = { groups: readonly AgentGroup[]; title?: string; className?: string };

// FigCraft Monitor: AgentGroupsSection 12472. Pass groups independently of roster filters.
export function AgentGroupsSection({ groups, title = "Agent groups", className = "" }: AgentGroupsSectionProps) {
  return (
    <section aria-label={title} className={`${typography.typography} flex flex-col gap-[13px] ${className}`}>
      <h2 className="text-[20px] leading-6 font-semibold text-black/85">{title}</h2>
      <div className="grid grid-cols-[repeat(auto-fit,minmax(min(100%,280px),1fr))] gap-4">
        {groups.map(({ id, name, members }) => <AgentGroupCard key={id} name={name}>{members}</AgentGroupCard>)}
      </div>
    </section>
  );
}
