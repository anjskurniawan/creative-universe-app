import typography from "../Typography.module.css";

export type AgentInitialBadgeProps = { initial: string; appearance?: "light" | "dark" };

// FigCraft Monitor / Agents: AgentInitialBadge (10072). Not the Overview badge.
export function AgentInitialBadge({ initial, appearance = "light" }: AgentInitialBadgeProps) {
  return <span aria-hidden="true" className={`${typography.typography} inline-grid size-6 shrink-0 place-items-center rounded-md text-[11px] leading-[14px] font-bold ${appearance === "dark" ? "bg-white/10 text-white/85" : "bg-black/10 text-black/85"}`}>{initial}</span>;
}
