import type { ReactNode } from "react";
import typography from "../Typography.module.css";

export type AgentRosterHeaderProps = {
  title?: string;
  countText: string;
  headingId?: string;
  toolbar: ReactNode;
  appearance?: "light" | "dark";
};

// FigCraft Monitor: AgentRosterHeader (10734). The count and toolbar state belong to the caller.
export function AgentRosterHeader({ title = "Agent roster", countText, headingId, toolbar, appearance = "light" }: AgentRosterHeaderProps) {
  const dark = appearance === "dark";
  return (
    <header className={`${typography.typography} flex w-full flex-wrap items-center justify-between gap-x-5 gap-y-3`}>
      <div className="flex min-w-0 flex-col gap-0.5">
        <h2 id={headingId} className={`text-[22px] leading-[26px] font-bold ${dark ? "text-white/85" : "text-black/85"}`}>{title}</h2>
        <p role="status" className={`text-[12px] leading-[15px] ${dark ? "text-white/55" : "text-black/50"}`}>{countText}</p>
      </div>
      <div className="min-w-0 max-w-[708px] flex-1 basis-[570px]">{toolbar}</div>
    </header>
  );
}
