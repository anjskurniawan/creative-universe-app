import type { AgentRosterEntry } from "@/components/monitor";
import type { OverviewAgent } from "@/components/monitor/overview";

export const roles = ["Lead", "Backend", "Frontend", "Build", "QA"] as const;
export const connections = ["Online", "Offline"] as const;
export const activities = ["Running", "Idle", "Unknown"] as const;
// Design fixtures only. These values do not reflect the live agent runtime.
export const agents: AgentRosterEntry[] = [
  { id: "creacode", name: "CREACODE", role: "Lead", connection: "Online", activity: "Idle", openTasks: 0, closedTasks: 0, latestActivity: null },
  { id: "core", name: "Core", role: "Backend", connection: "Online", activity: "Idle", openTasks: 0, closedTasks: 1, latestActivity: null },
  { id: "canvas", name: "Canvas", role: "Frontend", connection: "Online", activity: "Unknown", openTasks: 0, closedTasks: 2, latestActivity: null },
  { id: "forge", name: "Forge", role: "Build", connection: "Online", activity: "Unknown", openTasks: 0, closedTasks: 1, latestActivity: null },
  { id: "lens", name: "Lens", role: "QA", connection: "Online", activity: "Unknown", openTasks: 0, closedTasks: 1, latestActivity: null },
];

export const metrics = [
  ["Total agents", agents.length],
  ["Online agents", agents.filter((agent) => agent.connection === "Online").length],
  ["Offline agents", agents.filter((agent) => agent.connection === "Offline").length],
  ["Running agents", agents.filter((agent) => agent.activity === "Running").length],
  ["Idle agents", agents.filter((agent) => agent.activity === "Idle").length],
  ["Unknown activity", agents.filter((agent) => agent.activity === "Unknown").length],
] as const;

// Monitor / Overview FigCraft specimen 8751. Frontend sample data, not live.
export const overviewMetrics = [
  ["Online agents", "5 / 5"],
  ["Queued", 0],
  ["Running", 0],
  ["Review", 0],
  ["Blocked", 0],
  ["Closed", 5],
] as const;

// Monitor / Overview AgentSection specimen 9302. Status and visual tone are independent.
export const overviewAgents: OverviewAgent[] = agents.map(agent => ({
  id: agent.id, name: agent.name, role: agent.role, closed: agent.closedTasks,
  connection: { status: agent.connection, tone: agent.connection === "Online" ? "positive" : "neutral" },
  activity: { status: agent.activity, tone: agent.activity === "Unknown" ? "unknown" : "neutral" },
}));
