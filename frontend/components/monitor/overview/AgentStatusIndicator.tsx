import styles from "./AgentSection.module.css";

export type AgentStatusTone = "positive" | "neutral" | "unknown";
export type OverviewAgentStatus = { status: string; tone?: AgentStatusTone };

export function AgentStatusIndicator({ status, tone = "neutral" }: OverviewAgentStatus) {
  return <span className={styles.status}><span aria-hidden="true" className={styles.dot} data-tone={tone} /><span className={styles.label}>{status}</span></span>;
}