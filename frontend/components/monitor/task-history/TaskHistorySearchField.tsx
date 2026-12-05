"use client";

import { useRef } from "react";
import { Icon } from "../Icon";
import { focusRing } from "../focusRing";

export type TaskHistorySearchFieldProps = {
  value: string;
  onChange?: (value: string) => void;
  label?: string;
  placeholder?: string;
  appearance?: "light" | "dark";
  className?: string;
};

export function TaskHistorySearchField({ value, onChange, label = "Task history search", placeholder = "Search", appearance, className = "" }: TaskHistorySearchFieldProps) {
  const input = useRef<HTMLInputElement>(null);
  return (
    <div className={`group/history-search relative w-full min-w-0 ${className}`} data-appearance={appearance} data-content={value ? "Filled" : "Empty"}>
      <Icon name="search" className="pointer-events-none absolute top-[10px] left-2.5 size-4 text-black group-data-[appearance=dark]/history-search:text-white group-data-[appearance=dark]/history:text-white" />
      <input ref={input} type="search" aria-label={label} placeholder={placeholder} value={value} onChange={(event) => onChange?.(event.target.value)} readOnly={!onChange}
        className={`h-9 w-full rounded-full bg-white pr-[26px] pl-7 text-[13px] leading-4 font-medium text-[#1a1a1a] shadow-[0_0_0_1px_rgb(0_0_0/0.08)] placeholder:text-current group-data-[appearance=dark]/history-search:bg-white/10 group-data-[appearance=dark]/history-search:text-[#f5f5f5] group-data-[appearance=dark]/history:bg-white/10 group-data-[appearance=dark]/history:text-[#f5f5f5] [&::-webkit-search-cancel-button]:hidden ${focusRing}`} />
      {value && onChange && <button type="button" aria-label={`Clear ${label.toLowerCase()}`} onClick={() => { onChange(""); input.current?.focus(); }}
        className={`absolute top-1/2 right-1 grid size-6 -translate-y-1/2 place-items-center rounded-full text-[#727272] hover:bg-black/10 group-data-[appearance=dark]/history-search:text-[#8a8a8a] group-data-[appearance=dark]/history:text-[#8a8a8a] group-data-[appearance=dark]/history-search:hover:bg-white/10 group-data-[appearance=dark]/history:hover:bg-white/10 ${focusRing}`}>
        <Icon name="close" className="size-4" />
      </button>}
    </div>
  );
}