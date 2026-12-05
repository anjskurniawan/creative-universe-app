import type { ReactNode } from "react";
import typography from "../Typography.module.css";
import type { DrawerAppearance } from "./DrawerCloseButton";

export type AgentDetailItemProps = {
  label: string;
  value?: ReactNode;
  appearance?: DrawerAppearance;
  className?: string;
};

// FigCraft 10126. Use inside a description list.
export function AgentDetailItem({ label, value, appearance = "light", className = "" }: AgentDetailItemProps) {
  return (
    <div data-appearance={appearance} className={`${typography.typography} group/detail-item flex min-h-10 min-w-0 flex-col gap-[3px] ${className}`}>
      <dt className="text-[11px] leading-[14px] font-semibold wrap-anywhere text-black/50 group-data-[appearance=dark]/detail-item:text-white/55">{label}</dt>
      <dd className="text-[13px] leading-4 wrap-anywhere text-black/85 group-data-[appearance=dark]/detail-item:text-white/85">{value ?? "—"}</dd>
    </div>
  );
}
