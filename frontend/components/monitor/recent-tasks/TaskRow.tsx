import { TaskCompletionIcon } from "./TaskCompletionIcon";

export type RecentTask = { id: string; name: string; agent: string; status: string; time: string; dateTime?: string; completed?: boolean };

// FigCraft 9482: 30px icon rail and a flexible task-name column.
export function TaskRow({ name, agent, status, time, dateTime, completed = /^(closed|completed)$/i.test(status) }: RecentTask) {
  return (
    <li className="grid min-h-[38px] grid-cols-[24px_minmax(0,1fr)] items-center gap-y-1 border-b border-black/10 px-4 py-2 text-[13px] leading-4 font-medium last:border-b-0 @min-[820px]/recent:grid-cols-[30px_minmax(0,1fr)_181px_179px_64px] @min-[820px]/recent:gap-y-0 @min-[820px]/recent:px-6 @min-[820px]/recent:py-0 group-data-[appearance=dark]/recent:border-white/10">
      <span>{completed && <TaskCompletionIcon />}</span>
      <span className="min-w-0 break-words @min-[820px]/recent:py-2 @min-[820px]/recent:pr-4">{name}</span>
      <div className="col-start-2 flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-1 text-black/65 @min-[820px]/recent:contents group-data-[appearance=dark]/recent:text-white/55">
        <span className="min-w-0 break-words @min-[820px]/recent:py-2 @min-[820px]/recent:pr-3"><span className="sr-only">Assigned agent: </span>{agent}</span>
        <span className="min-w-0 break-words @min-[820px]/recent:py-2 @min-[820px]/recent:pr-3"><span className="sr-only">Task status: </span>{status}</span>
        <time dateTime={dateTime ?? time} className="min-w-0 break-words tabular-nums @min-[820px]/recent:py-2"><span className="sr-only">Time: </span>{time}</time>
      </div>
    </li>
  );
}
