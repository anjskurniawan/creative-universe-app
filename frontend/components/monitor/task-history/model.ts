export type TaskHistoryTask = {
  id: string;
  name: string;
  agent: string;
  status: string;
  statusTone?: "positive" | "neutral" | "warning" | "critical";
  attemptCount?: number | null;
  /** Visible timestamp (e.g. 10:11:41). */
  timestamp: string;
  /** ISO timestamp supplying the calendar date; recommended for multi-day data. */
  dateTime?: string;
  durationMs?: number | null;
  duration?: string;
  href?: string;
};

export type TaskHistoryFilters = {
  name: string;
  id: string;
  agent: string;
  status: string;
  dateRange: "any" | "custom";
  startDate: string;
  endDate: string;
  sortBy: "timestamp" | "duration";
  sortOrder: "asc" | "desc";
};

export const initialFilters: TaskHistoryFilters = {
  name: "", id: "", agent: "", status: "", dateRange: "any", startDate: "", endDate: "", sortBy: "timestamp", sortOrder: "desc",
};

const dayPrefix = /^\d{4}-\d{2}-\d{2}(?:$|T)/;
const clockValue = /^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d+)?)?$/;

function timestampValue(task: TaskHistoryTask) {
  const value = task.dateTime ?? task.timestamp;
  if (dayPrefix.test(value)) {
    const result = Date.parse(/T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?$/.test(value) ? `${value}Z` : value);
    if (Number.isFinite(result)) return result;
  }
  if (clockValue.test(value)) {
    const [hours, minutes, seconds = 0] = value.split(":").map(Number);
    return ((hours * 60 + minutes) * 60 + seconds) * 1000;
  }
  return null;
}

function durationValue(task: TaskHistoryTask) {
  const value = task.durationMs;
  return typeof value === "number" && Number.isFinite(value) && value >= 0 ? value : null;
}

export function formatTaskDuration(task: TaskHistoryTask) {
  if (task.duration) return task.duration;
  const value = durationValue(task);
  if (value === null) return "—";
  if (value < 1000) return `${value} ms`;
  const seconds = Math.floor(value / 1000);
  const minutes = Math.floor(seconds / 60);
  const hours = Math.floor(minutes / 60);
  if (hours) return `${hours}h ${minutes % 60}m`;
  return minutes ? `${minutes}m ${seconds % 60}s` : `${seconds}s`;
}

function compareValues(left: number | null, right: number | null, direction: 1 | -1) {
  if (left === null) return right === null ? 0 : 1;
  if (right === null) return -1;
  return (left - right) * direction;
}

export function selectTaskHistory(tasks: readonly TaskHistoryTask[], filters: TaskHistoryFilters) {
  const name = filters.name.trim().toLowerCase();
  const id = filters.id.trim().toLowerCase();
  const { agent, status, dateRange, startDate, endDate, sortBy, sortOrder } = filters;
  const by = sortBy === "duration" ? durationValue : timestampValue;
  return tasks.filter((task) => {
    if (name && !task.name.toLowerCase().includes(name)) return false;
    if (id && !task.id.toLowerCase().includes(id)) return false;
    if (agent && task.agent !== agent) return false;
    if (status && task.status !== status) return false;
    if (dateRange === "custom" && (startDate || endDate)) {
      const value = task.dateTime ?? task.timestamp;
      // Compare the supplied calendar date, not a date shifted into the browser's timezone.
      if (!dayPrefix.test(value)) return false;
      const day = value.slice(0, 10);
      if ((startDate && day < startDate) || (endDate && day > endDate)) return false;
    }
    return true;
  }).sort((left, right) => compareValues(by(left), by(right), sortOrder === "asc" ? 1 : -1));
}

export function paginateTaskHistory<T>(rows: readonly T[], requestedPage: number, pageSize: number) {
  const pageCount = Math.max(1, Math.ceil(rows.length / pageSize));
  const page = Math.max(1, Math.min(requestedPage, pageCount));
  return { page, pageCount, rows: rows.slice((page - 1) * pageSize, page * pageSize) };
}
