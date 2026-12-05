"use client";

import type { ReactNode } from "react";
import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import typography from "../Typography.module.css";

export function Tooltip({ label = "Last successful refresh", placement = "below-start", className, children }: {
  label?: string;
  placement?: "right" | "below-start" | "below-end";
  className?: string;
  children: (descriptionId: string | undefined) => ReactNode;
}) {
  return (
    <SidebarTooltipAnchor tooltip={label} describes placement={placement}
      className={`${typography.typography} w-fit max-w-full [&>[role=tooltip]]:bg-[rgb(246_246_246/72%)]! [&>[role=tooltip]]:pt-[3px]! [&>[role=tooltip]]:pb-0.5! [&>[role=tooltip]]:text-[#4d4d4d]! [&>[role=tooltip]]:shadow-[0_1px_3px_rgb(0_0_0/20%)] [&>[role=tooltip]]:backdrop-blur-[10px]! ${className ?? ""}`}>
      {children}
    </SidebarTooltipAnchor>
  );
}
