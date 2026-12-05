import { TaskRow, type RecentTask } from "./TaskRow";

export type TaskListProps = { tasks: readonly RecentTask[]; label?: string; emptyMessage?: string };

// FigCraft 9511.
export function TaskList({ tasks, label = "Recent tasks", emptyMessage = "No recent tasks." }: TaskListProps) {
  const surface = "min-w-0 rounded-xl border border-black/10 bg-[#00000004] group-data-[appearance=dark]/recent:border-white/10 group-data-[appearance=dark]/recent:bg-[#ffffff04]";
  if (!tasks.length) return <p className={`${surface} px-6 py-3 text-[13px]`}>{emptyMessage}</p>;
  return <ul role="list" aria-label={label} className={surface}>{tasks.map((task) => <TaskRow key={task.id} {...task} />)}</ul>;
}
