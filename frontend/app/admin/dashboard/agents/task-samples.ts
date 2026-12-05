import type { RecentTask } from "@/components/monitor/recent-tasks";
import type { TaskHistoryTask } from "@/components/monitor/task-history";

// Frontend samples from FigCraft instances 9742 and 12772, not live records.
const specimens = [
  ["TSK-005", "Main App Next.js | Home ke Panduan Bantuan", "Canvas", "10:11:41"],
  ["TSK-004", "Pilot worker forge | bukti sintetis", "Forge", "09:04:47"],
  ["TSK-003", "Pilot worker lens | bukti sintetis", "Lens", "09:02:49"],
  ["TSK-002", "Pilot worker canvas | bukti sintetis", "Canvas", "09:00:42"],
  ["TSK-001", "Pilot Atlas ke Core: peta login backend", "Core", "07:58:40"],
] as const;

export const recentTasks: RecentTask[] = specimens.map(([id, name, agent, time]) => ({ id, name, agent, time, status: "Closed" }));
export const taskHistory: TaskHistoryTask[] = specimens.map(([id, name, agent, timestamp]) => ({ id, name, agent, timestamp, status: "Closed", statusTone: "positive" }));