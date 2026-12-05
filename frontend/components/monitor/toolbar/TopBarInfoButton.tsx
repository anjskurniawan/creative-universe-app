"use client";

import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import styles from "../Toolbar.module.css";
import type { ButtonState } from "./types";
import { Glyph } from "./ToolbarGlyph";

export function TopBarInfoButton({ state = "Default", label, panelId, expanded, focusVisible, onClick }: {
  state?: ButtonState; label?: string; panelId?: string; expanded?: boolean; focusVisible?: boolean; onClick?: () => void;
}) {
  return <SidebarTooltipAnchor tooltip={label ?? "Monitor information"} placement="below-end" describes={Boolean(label && label !== "Monitor information")}>{(descriptionId) => <button aria-describedby={descriptionId} type="button" className={`${styles.slot} ${styles.button}`} data-state={state} data-focus-visible={focusVisible} disabled={state === "Disabled"} aria-label="Monitor information" aria-controls={panelId} aria-expanded={expanded} onClick={onClick}><Glyph name="info" /></button>}</SidebarTooltipAnchor>;
}
