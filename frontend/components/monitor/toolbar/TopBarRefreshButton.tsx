"use client";

import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import styles from "../Toolbar.module.css";
import type { RefreshState } from "./types";
import { Glyph } from "./ToolbarGlyph";

export function TopBarRefreshButton({ state = "Default", focusVisible, onClick }: { state?: RefreshState; focusVisible?: boolean; onClick?: () => void }) {
  const label = state === "Refreshing" ? "Refreshing view" : state === "Error" ? "Retry refreshing view" : "Refresh view";
  const glyph = state === "Refreshing" ? "toolbar-refreshing" : state === "Error" ? "toolbar-refresh-error" : "toolbar-refresh";
  return <SidebarTooltipAnchor tooltip={label} placement="below-end">{() => <button type="button" className={`${styles.slot} ${styles.button}`} data-state={state} data-focus-visible={focusVisible} disabled={state === "Disabled"} aria-disabled={state === "Refreshing" || undefined} aria-busy={state === "Refreshing" || undefined} aria-label={label} onClick={state === "Refreshing" ? undefined : onClick}><Glyph name={glyph} spinning={state === "Refreshing"} /></button>}</SidebarTooltipAnchor>;
}
