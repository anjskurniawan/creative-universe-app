import type { CSSProperties, ReactNode } from "react";
import Image from "next/image";
import css from "./Sidebar.module.css";

// FigCraft Monitor / Sidebar: source glyphs, not state-specific copies of controls.
const files = {
  overview: "overview-outline", overviewAccent: "overview", agents: "agents", agentsAccent: "agents-accent",
  history: "history", historyAccent: "history-accent", settings: "settings", settingsAccent: "settings-accent",
  folder: "folder", environment: "sidebar-environment", toggle: "sidebar", toggleMuted: "sidebar-toggle-muted",
  online: "sidebar-gateway-online", offline: "sidebar-gateway-offline", connecting: "sidebar-gateway-connecting",
  monitor: "monitor",
} as const;

type Glyph = keyof typeof files;
function glyph(name: Glyph, color: "inherit" | "source" | "accent" = "inherit") {
  function SidebarGlyph() {
    return <span aria-hidden="true" className={`${css.glyph} ${color === "source" ? css.sourceGlyph : color === "accent" ? css.accentGlyph : ""}`} style={{ "--sidebar-icon": `url('/monitor-agent/${files[name]}.svg')` } as CSSProperties} />;
  }
  return SidebarGlyph;
}

export const SidebarOverviewIcon = glyph("overview");
export const SidebarOverviewAccentIcon = glyph("overviewAccent", "source");
export const SidebarAgentsIcon = glyph("agents");
export const SidebarAgentsAccentIcon = glyph("agentsAccent", "source");
export const SidebarTaskHistoryIcon = glyph("history");
export const SidebarTaskHistoryAccentIcon = glyph("historyAccent", "source");
export const SidebarSettingsIcon = glyph("settings");
export const SidebarSettingsAccentIcon = glyph("settingsAccent", "source");
export const SidebarProjectIcon = glyph("folder", "source");
export const SidebarEnvironmentIcon = glyph("environment");
export const SidebarToggleIcon = glyph("toggle");
export const SidebarToggleMutedIcon = glyph("toggleMuted");
export const SidebarGatewayOnlineIcon = glyph("online", "source");
export const SidebarGatewayOfflineIcon = glyph("offline", "source");
export const SidebarGatewayConnectingIcon = glyph("connecting", "source");
export const SidebarMonitorIcon = glyph("monitor");
export const SidebarMonitorAccentIcon = glyph("monitor", "accent");

function KanbanGlyph({ accent = false }: { accent?: boolean }) {
  return <svg aria-hidden="true" className={`${css.glyph}${accent ? ` ${css.accentGlyph}` : ""}`} viewBox="0 0 22 16" fill="currentColor"><rect x="3" y="2" width="4" height="12" rx="1.2"/><rect x="9" y="2" width="4" height="10" rx="1.2"/><rect x="15" y="2" width="4" height="8" rx="1.2"/></svg>;
}

export function SidebarKanbanIcon() { return <KanbanGlyph />; }
export function SidebarKanbanAccentIcon() { return <KanbanGlyph accent />; }

export function SidebarBrandMark() {
  return <span className={css.mark}><Image aria-hidden="true" alt="" src="/monitor-agent/crea.svg" width={22} height={24} loading="eager" unoptimized /></span>;
}

export function SidebarNotificationCount({ count }: { count: number }) {
  return count > 0 ? <span className={css.count} aria-label={`${count} unread`}>{count}</span> : null;
}

export function SidebarUnreadDot() {
  return <span aria-hidden="true" className={css.unreadDot} />;
}

export function SidebarTooltip({ children, id }: { children: ReactNode; id?: string }) {
  return <span id={id} role="tooltip" className={css.tooltip}>{children}</span>;
}

export function SidebarFocusRing({ visible = false }: { visible?: boolean }) {
  return <span aria-hidden="true" className={css.focusRing} data-visible={visible || undefined} />;
}
