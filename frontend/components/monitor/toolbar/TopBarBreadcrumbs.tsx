"use client";

import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import styles from "../Toolbar.module.css";
import type { BreadcrumbProps } from "./types";

export function TopBarBreadcrumbs({ parentLabel, currentLabel }: BreadcrumbProps) {
  return <nav aria-label="Breadcrumb" className={styles.breadcrumb}>
    <span className={styles.parent}>{parentLabel}</span>
    <span className={styles.separator} aria-hidden="true">›</span>
    <SidebarTooltipAnchor tooltip={currentLabel} placement="below-start">
      {() => <span aria-current="page" className={styles.current}>{currentLabel}</span>}
    </SidebarTooltipAnchor>
  </nav>;
}
