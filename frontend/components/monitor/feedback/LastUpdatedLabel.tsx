"use client";

import typography from "../Typography.module.css";
import { Tooltip } from "./Tooltip";

export type MonitorTimestamp = { text: string; dateTime: string };

export function LastUpdatedLabel({ appearance = "light", timestamp, tooltip, className }: {
  appearance?: "light" | "dark";
  timestamp?: MonitorTimestamp | null;
  tooltip?: string;
  className?: string;
}) {
  function renderLabel(descriptionId?: string) {
    return (
      <span data-monitor-feedback="last-updated" aria-describedby={descriptionId} tabIndex={tooltip ? 0 : undefined}
        className={`${typography.typography} inline-block max-w-full rounded-sm px-1.5 text-[10px] leading-[13px] font-normal wrap-anywhere focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059ce] ${appearance === "dark" ? "text-[#ffffff8c]" : "text-[#00000080]"} ${className ?? ""}`}>
        {"Last updated: "}{timestamp ? <time dateTime={timestamp.dateTime}>{timestamp.text}</time> : "—"}
      </span>
    );
  }

  return tooltip ? <Tooltip label={tooltip}>{renderLabel}</Tooltip> : renderLabel();
}
