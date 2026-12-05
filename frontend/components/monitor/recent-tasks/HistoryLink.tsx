import Link from "next/link";
import { focusRing } from "../focusRing";

export type HistoryLinkState = "Idle" | "Clicked" | "Disabled";
export type HistoryLinkProps = { href: string; label?: string; state?: HistoryLinkState };

// FigCraft 9651: Idle / Clicked / Disabled.
export function HistoryLink({ href, label = "View history", state = "Idle" }: HistoryLinkProps) {
  const classes = "inline-flex shrink-0 items-center rounded-sm text-[13px] leading-4 text-[#006bd6] group-data-[appearance=dark]/recent:text-[#0a84ff]";
  if (state === "Disabled") return <span role="link" aria-disabled="true" className={`${classes} opacity-35`}>{label}</span>;
  return <Link href={href} className={`${classes} ${focusRing} hover:underline active:underline ${state === "Clicked" ? "underline" : ""}`}>{label}</Link>;
}
