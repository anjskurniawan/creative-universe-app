import type { KanbanLanes } from "@/components/monitor/kanban";

// FigCraft desktop placement 14645: sample records, not current agent or task status.
export const kanbanSamples = {
  queue: [
    { id: "sample-draft-navigation", title: "Draft mobile navigation brief", assignee: "Unassigned", meta: "Backlog" },
    { id: "sample-session-review", title: "Prepare session review notes", assignee: "CREACODE", meta: "Ready" },
    { id: "sample-roster-copy", title: "Verify agent roster copy", assignee: "Canvas", meta: "To do" },
  ],
  running: [
    { id: "sample-responsive-tables", title: "Audit responsive table layouts", assignee: "Lens", meta: "Verified · 4 min" },
    { id: "sample-monitor-api", title: "Check monitor API snapshots", assignee: "Forge", meta: "Claim not verified" },
  ],
  review: [
    { id: "sample-overview-review", title: "Review dashboard overview states", assignee: "CREACODE", meta: "Waiting · 6 min" },
  ],
  blocked: [
    { id: "sample-staging-deployment", title: "Verify staging deployment", assignee: "Core", meta: "Blocked · 18 min" },
  ],
  done: [
    { id: "TSK-005", title: "Main App Next.js | Home ke Panduan Bantuan", assignee: "Canvas", meta: "Closed · TSK-005" },
    { id: "sample-drawer-audit", title: "Audit task detail drawer", assignee: "Lens", meta: "Closed" },
  ],
} satisfies KanbanLanes;
