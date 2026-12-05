"use client";

import { focusRing } from "../focusRing";
import { HistorySelect } from "./HistorySelect";
import { TaskHistorySearchField } from "./TaskHistorySearchField";
import type { TaskHistoryFilters } from "./model";

export type TaskHistoryControlsProps = { filters: TaskHistoryFilters; agents: readonly string[]; statuses: readonly string[]; onChange: (filters: TaskHistoryFilters) => void };

const dateOptions = [{ value: "any", label: "Any date range" }, { value: "custom", label: "Custom range" }] as const;
const sortOptions = [{ value: "timestamp", label: "Timestamp" }, { value: "duration", label: "Duration" }] as const;
const dateOrders = [{ value: "desc", label: "Newest first" }, { value: "asc", label: "Oldest first" }] as const;
const durationOrders = [{ value: "desc", label: "Longest first" }, { value: "asc", label: "Shortest first" }] as const;
const controlSurface = "h-9 rounded-full border border-[#e3e3e8] px-3 text-[13px] group-data-[appearance=dark]/history:border-white/20 group-data-[appearance=dark]/history:[color-scheme:dark]";
const filterWidth = "w-full @min-[540px]/history:w-[144px]";
const filterOptions = (values: readonly string[], allLabel: string) => [{ value: "", label: allLabel }, ...values.filter(Boolean).map((value) => ({ value, label: value }))];


// FigCraft 13068; use native select keys/popup semantics without connecting external masters.
export function TaskHistoryControls({ filters, agents, statuses, onChange }: TaskHistoryControlsProps) {
  const set = <K extends keyof TaskHistoryFilters,>(key: K, value: TaskHistoryFilters[K]) => onChange({ ...filters, [key]: value });
  const invalidRange = Boolean(filters.startDate && filters.endDate && filters.startDate > filters.endDate);
  const sortingByTimestamp = filters.sortBy === "timestamp";
  return (
    <div role="group" aria-label="Task history filters and sorting" className="grid min-w-0 grid-cols-1 gap-2.5">
      <div className="flex flex-wrap items-center gap-3">
        <TaskHistorySearchField className="@min-[540px]/history:w-60" label="Task name search" placeholder="Search by task name…" value={filters.name} onChange={(value) => set("name", value)} />
        <TaskHistorySearchField className="@min-[540px]/history:w-60" label="Task ID search" placeholder="Search by task ID…" value={filters.id} onChange={(value) => set("id", value)} />
        <HistorySelect label="Assigned agent" value={filters.agent} options={filterOptions(agents, "All agents")} onChange={(value) => set("agent", value)} className={filterWidth} />
        <HistorySelect label="Task status" value={filters.status} options={filterOptions(statuses, "All statuses")} onChange={(value) => set("status", value)} className={filterWidth} />
        <HistorySelect label="Date range" value={filters.dateRange} options={dateOptions} onChange={(value) => set("dateRange", value)} className={filterWidth} />
      </div>
      {filters.dateRange === "custom" && (
        <div role="group" aria-label="Custom date range" className="flex flex-wrap items-end gap-3 text-[13px]">
          <label className="grid gap-1"><span>Start date</span><input type="date" value={filters.startDate} max={filters.endDate || undefined} aria-invalid={invalidRange} onChange={(event) => set("startDate", event.target.value)} className={`${controlSurface} ${focusRing}`} /></label>
          <label className="grid gap-1"><span>End date</span><input type="date" value={filters.endDate} min={filters.startDate || undefined} aria-invalid={invalidRange} onChange={(event) => set("endDate", event.target.value)} className={`${controlSurface} ${focusRing}`} /></label>
          {invalidRange && <p role="status" className="text-red-700 group-data-[appearance=dark]/history:text-red-300">End date must not be before start date.</p>}
        </div>
      )}
      <div className="flex flex-wrap items-center gap-3 text-[13px] leading-4">
        <span aria-hidden="true" className="font-medium">Sort by</span>
        <HistorySelect label="Sort by" value={filters.sortBy} options={sortOptions} onChange={(value) => set("sortBy", value)} className="w-[132px] max-w-full" />
        <HistorySelect label="Sort order" value={filters.sortOrder} options={sortingByTimestamp ? dateOrders : durationOrders} onChange={(value) => set("sortOrder", value)} className="w-[144px] max-w-full" />
        <span className="text-black/65 group-data-[appearance=dark]/history:text-white/65">Also available: {sortingByTimestamp ? "Duration" : "Timestamp"}</span>
      </div>
    </div>
  );
}
