import type { ReactNode } from "react";
import styles from "./MetricCard.module.css";
import typography from "./Typography.module.css";

export function MetricLabel({ label, appearance, children }: { label: string; appearance?: "light" | "dark"; children?: ReactNode }) {
  return <dt className={`${typography.typography} ${styles.label}`} data-metric-appearance={appearance}>{label}{children}</dt>;
}