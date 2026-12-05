import styles from "./MetricCard.module.css";

export function MetricCardSurface({ appearance, overlay = false }: { appearance?: "light" | "dark"; overlay?: boolean }) {
  return <span className={styles.surface} data-metric-appearance={appearance} data-overlay={overlay || undefined} aria-hidden="true" />;
}