import { focusRing } from "../focusRing";
import { TaskHistoryColumnHeader } from "./TaskHistoryColumnHeader";
import { TaskHistoryRow } from "./TaskHistoryRow";
import type { TaskHistoryTask } from "./model";

export type TaskHistoryListProps = { tasks: readonly TaskHistoryTask[]; label?: string; emptyMessage?: string; onTaskSelect?: (task: TaskHistoryTask) => void };

// FigCraft 12772 and nested specimen 12859; keep real column headers on narrow displays.
export function TaskHistoryList({ tasks, label = "Task list", emptyMessage = "No tasks match the current filters.", onTaskSelect }: TaskHistoryListProps) {
  return (
    <div role="region" aria-label={`${label} table`} tabIndex={0} className={`min-w-0 overflow-x-auto rounded-xl border border-black/10 group-data-[appearance=dark]/history:border-white/10 ${focusRing}`}>
      <table className="w-full min-w-[768px] table-fixed border-collapse">
        <caption className="sr-only">{label}</caption>
        <colgroup><col className="w-[112px]" /><col /><col className="w-[114px]" /><col className="w-[104px]" /><col className="w-[92px]" /><col className="w-[106px]" /><col className="w-[98px]" /></colgroup>
        <TaskHistoryColumnHeader />
        <tbody>
          {tasks.map((task) => <TaskHistoryRow key={task.id} {...task} onSelect={onTaskSelect ? () => onTaskSelect(task) : undefined} />)}
          {!tasks.length && <tr><td colSpan={7} className="border-t border-black/10 px-5 py-4 text-[13px] group-data-[appearance=dark]/history:border-white/10">{emptyMessage}</td></tr>}
        </tbody>
      </table>
    </div>
  );
}
