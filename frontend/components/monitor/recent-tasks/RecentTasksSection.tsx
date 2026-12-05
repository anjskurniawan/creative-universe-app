import typography from "../Typography.module.css";
import { TaskList, type TaskListProps } from "./TaskList";
import { TaskSectionHeading, type TaskSectionHeadingProps } from "./TaskSectionHeading";

export type RecentTasksSectionProps = Omit<TaskSectionHeadingProps, "historyHref"> & Pick<TaskListProps, "tasks" | "emptyMessage"> & { historyHref?: string; appearance?: "light" | "dark" };

// FigCraft 9694; placed examples 9742 and 9788.
export function RecentTasksSection({ tasks, title = "Recent tasks", historyHref = "/admin/dashboard/agents/task-history", historyLabel, historyState, emptyMessage, appearance = "light" }: RecentTasksSectionProps) {
  return (
    <section aria-label={title} data-appearance={appearance} className={`${typography.typography} group/recent @container/recent flex w-full min-w-0 flex-col gap-[11px] text-black/85 data-[appearance=dark]:text-white/85`}>
      <TaskSectionHeading title={title} historyHref={historyHref} historyLabel={historyLabel} historyState={historyState} />
      <TaskList tasks={tasks} label={title} emptyMessage={emptyMessage} />
    </section>
  );
}
