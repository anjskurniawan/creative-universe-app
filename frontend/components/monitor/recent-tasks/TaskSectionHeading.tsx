import { HistoryLink, type HistoryLinkState } from "./HistoryLink";

export type TaskSectionHeadingProps = { title?: string; historyHref: string; historyLabel?: string; historyState?: HistoryLinkState };

// FigCraft 9677.
export function TaskSectionHeading({ title = "Recent tasks", historyHref, historyLabel, historyState }: TaskSectionHeadingProps) {
  return (
    <div className="flex min-w-0 flex-wrap items-center justify-between gap-2">
      <h2 className="min-w-0 break-words text-[22px] leading-[26px] font-bold">{title}</h2>
      <HistoryLink href={historyHref} label={historyLabel} state={historyState} />
    </div>
  );
}
