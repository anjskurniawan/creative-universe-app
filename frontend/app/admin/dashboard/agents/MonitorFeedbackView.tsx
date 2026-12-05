"use client";

import { useLayoutEffect, useRef, type ReactNode } from "react";
import {
  ConnectionLostIndicator, LastUpdatedLabel, LoadingSkeleton, type MonitorTimestamp,
} from "@/components/monitor/feedback";

export type MonitorFeedbackState = "ready" | "loading" | "disconnected" | "retrying";

export function MonitorFeedbackView({ state = "ready", timestamp, onRetry, appearance = "light", children }: {
  state?: MonitorFeedbackState;
  /** Leave undefined to omit; pass null to explicitly show an unknown refresh time. */
  timestamp?: MonitorTimestamp | null;
  onRetry?: () => void;
  appearance?: "light" | "dark";
  children?: ReactNode;
}) {
  const records = useRef<HTMLDivElement>(null);
  const retryHadFocus = useRef(false);
  const retrying = state === "retrying";
  const connectionUnavailable = state === "disconnected" || retrying;
  const showRetry = connectionUnavailable && Boolean(onRetry);

  useLayoutEffect(() => {
    if (!showRetry && retryHadFocus.current) {
      retryHadFocus.current = false;
      if (document.activeElement === document.body) records.current?.focus({ preventScroll: true });
    }
  }, [showRetry]);

  return (
    <div ref={records} data-monitor-records={state} tabIndex={-1} className="min-w-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059ce]">
      {connectionUnavailable && (
        <div className="mb-3 flex flex-wrap items-center gap-2">
          <ConnectionLostIndicator appearance={appearance} label={retrying ? "Reconnecting…" : undefined} />
          {showRetry && (
            <button type="button" data-monitor-feedback="retry" aria-disabled={retrying || undefined}
              onClick={retrying ? undefined : onRetry}
              onFocus={() => { retryHadFocus.current = true; }}
              onBlur={() => { retryHadFocus.current = false; }}
              className={`min-h-[27px] rounded-md border border-current px-2.5 text-[11px] leading-[13px] font-medium focus-visible:outline-2 focus-visible:outline-offset-2 aria-disabled:opacity-60 ${appearance === "dark" ? "text-[#a9d0ff]" : "text-[#0059ce]"}`}>
              {retrying ? "Retrying…" : "Retry"}
            </button>
          )}
        </div>
      )}
      {state === "loading" ? <LoadingSkeleton appearance={appearance} /> : children}
      {timestamp !== undefined && (
        <LastUpdatedLabel appearance={appearance} timestamp={timestamp} tooltip="Last successful refresh" className="mt-3" />
      )}
    </div>
  );
}
