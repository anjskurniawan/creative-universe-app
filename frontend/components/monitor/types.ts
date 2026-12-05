export type AgentRosterEntry = {
  id: string;
  name: string;
  role: string;
  connection: "Online" | "Offline";
  activity: "Running" | "Idle" | "Unknown";
  openTasks: number;
  closedTasks: number;
  latestActivity: string | null;
};
