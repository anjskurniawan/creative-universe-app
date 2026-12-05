"use client";

import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import styles from "../Toolbar.module.css";
import type { ConnectionState } from "./types";
import { Glyph } from "./ToolbarGlyph";

export function TopBarConnectionStatus({ state = "Online", label = `Connection: ${state}` }: { state?: ConnectionState; label?: string }) {
  return <SidebarTooltipAnchor tooltip={label} placement="below-end">{() => <span className={styles.slot} role="status" aria-label={label} data-state={state}>
    <Glyph name={state === "Online" ? "signal" : state === "Connecting" ? "toolbar-connection-connecting" : "toolbar-connection-offline"} />
  </span>}</SidebarTooltipAnchor>;
}
