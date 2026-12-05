import { AgentInitialBadge } from "./AgentInitialBadge";
import styles from "./AgentSection.module.css";

export function AgentIdentityCell({ name, initial = [...name][0] ?? "" }: { name: string; initial?: string }) {
  return <span className={styles.identity}><AgentInitialBadge initial={initial} /><span className={styles.label}>{name}</span></span>;
}