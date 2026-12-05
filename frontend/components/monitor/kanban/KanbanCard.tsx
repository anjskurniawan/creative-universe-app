"use client";

export interface KanbanCardProps {
  title: string;
  assignee: string;
  meta: string;
  /** Controlled appearance for design previews. Interactive cards also respond to the pointer. */
  state?: "Default" | "Hover" | "Pressed";
  focusVisible?: boolean;
  onOpen?: () => void;
}

const appearances = {
  Default: "border-[#e0e1e4] bg-white",
  Hover: "border-[#9bbee4] bg-[#f5f9ff]",
  Pressed: "border-[#76a3d3] bg-[#eaf2ff]",
};

export function KanbanCard({ title, assignee, meta, state = "Default", focusVisible = false, onOpen }: KanbanCardProps) {
  const className = `flex h-24 w-full min-w-0 flex-col items-start gap-[5px] rounded-[9px] border px-3 py-2.5 text-left ${appearances[state]} ${focusVisible ? "outline-2 -outline-offset-2 outline-[#0071e3]" : ""}`;
  const content = <>
    <span className="line-clamp-2 h-[34px] w-full shrink-0 wrap-anywhere text-[13px]/[17px] font-medium text-[#242529]">{title}</span>
    <span className="w-full truncate text-[12px]/[15px] font-medium text-[#60636a]">{assignee}</span>
    <span className="w-full truncate text-[11px]/[15px] text-[#60636a]">{meta}</span>
  </>;
  return onOpen ? (
    <button type="button" aria-label={title} onClick={onOpen} className={`${className} cursor-pointer hover:border-[#9bbee4] hover:bg-[#f5f9ff] hover:active:border-[#76a3d3] hover:active:bg-[#eaf2ff] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0071e3]`}>
      {content}
    </button>
  ) : <article className={className}>{content}</article>;
}
