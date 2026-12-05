import { MetricLabel } from "./MetricLabel";
import { MetricValue } from "./MetricValue";
import { MetricCardSurface } from "./MetricCardSurface";
import styles from "./MetricCard.module.css";

// FigCraft Monitor: MetricCard (8733). Place inside a <dl>.
export function MetricCard({ label, value, appearance }: { label: string; value: string | number; appearance?: "light" | "dark" }) {
  return (
    <div className={styles.card} data-metric-card data-metric-appearance={appearance}>
      <MetricLabel label={label}><MetricCardSurface overlay /></MetricLabel>
      <MetricValue value={value} />
    </div>
  );
}
