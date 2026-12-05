import styles from "./AgentSection.module.css";

export function AgentColumnHeaderCell({ label }: { label: string }) {
  return <th scope="col" className={styles.columnCell}><span className={styles.label}>{label}</span></th>;
}