import styles from "./AgentSection.module.css";

export function AgentInitialBadge({ initial }: { initial: string }) {
  return <span className={styles.badge} aria-hidden="true">{initial}</span>;
}