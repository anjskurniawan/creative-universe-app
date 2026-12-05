"use client";

import { useId, useRef, useState } from "react";
import styles from "../Toolbar.module.css";
import type { BreadcrumbProps, ConnectionState, RefreshState } from "./types";
import { TopBarBreadcrumbs } from "./TopBarBreadcrumbs";
import { TopBarConnectionStatus } from "./TopBarConnectionStatus";
import { TopBarInfoButton } from "./TopBarInfoButton";
import { TopBarRefreshButton } from "./TopBarRefreshButton";

export function TopBar({ parentLabel, currentLabel, appearance = "light", connection = "Online", connectionLabel, info, refreshState, onRefresh }: BreadcrumbProps & {
  appearance?: "light" | "dark"; connection?: ConnectionState; connectionLabel?: string; info: string; refreshState?: RefreshState; onRefresh: () => void;
}) {
  const [infoOpen, setInfoOpen] = useState(false);
  const infoId = useId();
  const infoAnchor = useRef<HTMLSpanElement>(null);
  return (
    <header className={styles.bar} data-appearance={appearance} data-sidebar-appearance={appearance === "dark" ? "Dark" : undefined} onKeyDown={(event) => {
      if (event.key === "Escape" && infoOpen) {
        setInfoOpen(false);
        infoAnchor.current?.querySelector("button")?.focus();
      }
    }}>
      <div className={styles.content}>
        <TopBarBreadcrumbs parentLabel={parentLabel} currentLabel={currentLabel} />
        <div className={styles.group} role="group" aria-label="Monitor controls">
          <TopBarConnectionStatus state={connection} label={connectionLabel} />
          <span ref={infoAnchor} style={{ display: "contents" }}><TopBarInfoButton panelId={infoId} expanded={infoOpen} onClick={() => setInfoOpen((open) => !open)} /></span>
          <TopBarRefreshButton state={refreshState} onClick={onRefresh} />
        </div>
      </div>
      <div id={infoId} className={styles.info} hidden={!infoOpen}>{info}</div>
    </header>
  );
}
