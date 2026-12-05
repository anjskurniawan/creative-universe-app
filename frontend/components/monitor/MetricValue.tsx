import styles from "./MetricCard.module.css";
import typography from "./Typography.module.css";

export function MetricValue({ value, appearance }: { value: number | string; appearance?: "light" | "dark" }) {
  return <dd className={`${typography.typography} ${styles.value}`} data-metric-appearance={appearance}>{value}</dd>;
}