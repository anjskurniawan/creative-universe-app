"use client";

import { useMemo, useState } from "react";
import typography from "../Typography.module.css";
import { TaskDetailDrawer } from "../drawers";
import { formatTaskDuration, initialFilters, paginateTaskHistory, selectTaskHistory, type TaskHistoryFilters, type TaskHistoryTask } from "./model";
import { TaskHistoryControls } from "./TaskHistoryControls";
import { TaskHistoryList } from "./TaskHistoryList";
import { defaultPageSizes, TaskHistoryPagination } from "./TaskHistoryPagination";

export type TaskHistoryResultsProps = {
  tasks: readonly TaskHistoryTask[];
  title?: string;
  emptyMessage?: string;
  initialPageSize?: number;
  pageSizes?: readonly number[];
  appearance?: "light" | "dark";
};

// FigCraft 12857. Contains the separate 13068 controls before the results composition.
export function TaskHistoryResults({ tasks, title = "Task list", emptyMessage, initialPageSize = 10, pageSizes = defaultPageSizes, appearance = "light" }: TaskHistoryResultsProps) {
  const choices = [...new Set(pageSizes.filter((size) => Number.isSafeInteger(size) && size > 0))];
  const availableSizes: readonly number[] = choices.length ? choices : defaultPageSizes;
  const [filters, setFilters] = useState<TaskHistoryFilters>(initialFilters);
  const [requestedSize, setRequestedSize] = useState(initialPageSize);
  const [requestedPage, setRequestedPage] = useState(1);
  const [selectedTask, setSelectedTask] = useState<TaskHistoryTask | null>(null);
  const pageSize = availableSizes.includes(requestedSize) ? requestedSize : availableSizes[0];
  const { agents, statuses } = useMemo(() => ({
    agents: [...new Set(tasks.map((task) => task.agent))].sort(),
    statuses: [...new Set(tasks.map((task) => task.status))].sort(),
  }), [tasks]);
  const activeFilters = useMemo(() => ({
    ...filters,
    agent: agents.includes(filters.agent) ? filters.agent : "",
    status: statuses.includes(filters.status) ? filters.status : "",
  }), [agents, filters, statuses]);
  const filtered = useMemo(() => selectTaskHistory(tasks, activeFilters), [activeFilters, tasks]);
  const { page, pageCount, rows } = paginateTaskHistory(filtered, requestedPage, pageSize);
  return (
    <div data-appearance={appearance} className={`${typography.typography} group/history @container/history flex w-full min-w-0 flex-col gap-5 text-black/85 data-[appearance=dark]:text-white/85`}>
      <TaskHistoryControls filters={activeFilters} agents={agents} statuses={statuses} onChange={(value) => { setFilters(value); setRequestedPage(1); }} />
      <section aria-label={title} className="flex w-full min-w-0 flex-col gap-3.5">
        <h2 className="text-[20px] leading-6 font-semibold">{title}</h2>
        <TaskHistoryList tasks={rows} label={title} emptyMessage={emptyMessage ?? (tasks.length ? undefined : "No task history yet.")} onTaskSelect={setSelectedTask} />
        <TaskHistoryPagination totalRecords={filtered.length} page={page} pageCount={pageCount} pageSize={pageSize} pageSizes={availableSizes} onPageChange={setRequestedPage} onPageSizeChange={(value) => { setRequestedSize(value); setRequestedPage(1); }} />
      </section>
      {selectedTask && <TaskDetailDrawer open task={{ ...selectedTask, duration: formatTaskDuration(selectedTask) }} appearance={appearance} onClose={() => setSelectedTask(null)} />}
    </div>
  );
}
