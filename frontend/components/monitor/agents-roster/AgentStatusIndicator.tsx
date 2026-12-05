import typography from "../Typography.module.css";
import type { AgentRosterEntry } from "../types";

export type AgentRosterStatus = AgentRosterEntry["connection"] | AgentRosterEntry["activity"];
export type AgentStatusIndicatorProps = { value: AgentRosterStatus; appearance?: "light" | "dark" };

const statusColor: Record<AgentRosterStatus, Record<"light" | "dark", string>> = {
  Online: { light: "bg-[#34c759]", dark: "bg-[#30d158]" },
  Idle: { light: "bg-[#8e8e93]", dark: "bg-[#98989f]" },
  Unknown: { light: "bg-[#a86124]", dark: "bg-[#e5ac73]" },
  Offline: { light: "bg-[#d64545]", dark: "bg-[#ff6961]" },
  Running: { light: "bg-[#2177e0]", dark: "bg-[#64a8ff]" },
};

// FigCraft Monitor / Agents: AgentStatusIndicator (10074). Offline and Running preserve roster states beyond the specimens.
export function AgentStatusIndicator({ value, appearance = "light" }: AgentStatusIndicatorProps) {
  return (
    <span className={`${typography.typography} inline-flex min-h-[38px] items-center gap-[9px] whitespace-nowrap align-middle text-[13px] leading-4 font-medium ${appearance === "dark" ? "text-white/55" : "text-black/50"}`}>
      <span aria-hidden="true" className={`size-2 shrink-0 rounded-full ${statusColor[value][appearance]}`} />
      <span>{value}</span>
    </span>
  );
}
