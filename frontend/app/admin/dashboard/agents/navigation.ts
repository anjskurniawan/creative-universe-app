import {
  SidebarAgentsAccentIcon, SidebarAgentsIcon, SidebarKanbanAccentIcon, SidebarKanbanIcon,
  SidebarMonitorAccentIcon, SidebarMonitorIcon, SidebarOverviewAccentIcon, SidebarOverviewIcon,
  SidebarSettingsAccentIcon, SidebarSettingsIcon, SidebarTaskHistoryAccentIcon, SidebarTaskHistoryIcon,
  type SidebarNavigationItem,
} from "@/components/monitor/sidebar";

const base = "/admin/dashboard/agents";

export const navigation = [
  { id: "overview", label: "Overview", icon: SidebarOverviewIcon, activeIcon: SidebarOverviewAccentIcon, href: base },
  { id: "monitor", label: "Monitor", icon: SidebarMonitorIcon, activeIcon: SidebarMonitorAccentIcon, href: `${base}/monitor` },
  { id: "monitor-agent", label: "Agents", icon: SidebarAgentsIcon, activeIcon: SidebarAgentsAccentIcon, href: `${base}/monitor-agent` },
  { id: "kanban", label: "Kanban", icon: SidebarKanbanIcon, activeIcon: SidebarKanbanAccentIcon, href: `${base}/kanban` },
  { id: "task-history", label: "Task History", icon: SidebarTaskHistoryIcon, activeIcon: SidebarTaskHistoryAccentIcon, href: `${base}/task-history` },
  { id: "settings", label: "Settings", icon: SidebarSettingsIcon, activeIcon: SidebarSettingsAccentIcon, href: `${base}/settings` },
] as const satisfies readonly SidebarNavigationItem[];
