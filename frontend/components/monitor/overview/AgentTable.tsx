import { AgentColumnHeader, type AgentColumns } from "./AgentColumnHeader";
import { AgentTableRow, type OverviewAgentRow } from "./AgentTableRow";
import styles from "./AgentSection.module.css";

export type OverviewAgent = OverviewAgentRow & { id: string };

export function AgentTable({ agents, columns, label }: { agents: readonly OverviewAgent[]; columns?: AgentColumns; label: string }) {
  return <div className={styles.scroll} role="region" aria-label={label} tabIndex={0}>
    <table className={styles.table} aria-label={label}>
      <colgroup><col /><col className={styles.roleCol} /><col className={styles.connectionCol} /><col className={styles.activityCol} /><col className={styles.closedCol} /></colgroup>
      <thead><AgentColumnHeader columns={columns} /></thead>
      <tbody>{agents.map(({ id, ...row }) => <AgentTableRow key={id} {...row} />)}</tbody>
    </table>
  </div>;
}