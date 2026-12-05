import completionIcon from "./task-completion.svg";

// FigCraft 9467: original check path and 15px completion ring in both appearances.
export function TaskCompletionIcon({ className = "" }: { className?: string }) {
  return <span aria-hidden="true" style={{ maskImage: `url(${JSON.stringify(completionIcon.src)})` }} className={`block size-[15px] shrink-0 bg-[#34c759] mask-contain mask-center mask-no-repeat group-data-[appearance=dark]/recent:bg-[#30d158] ${className}`} />;
}
