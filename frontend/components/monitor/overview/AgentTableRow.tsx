import { AgentIdentityCell } from "./AgentIdentityCell";
import { AgentStatusIndicator, type OverviewAgentStatus } from "./AgentStatusIndicator";
import styles from "./AgentSection.module.css";

export type OverviewAgentRow = { name: string; initial?: string; role: string; connection: OverviewAgentStatus; activity: OverviewAgentStatus; closed: string | number };

export function AgentTableRow({ name, initial, role, connection, activity, closed }: OverviewAgentRow) {
  return <tr className={styles.row}>
    <th scope="row"><AgentIdentityCell name={name} initial={initial} /></th>
    <td><span className={styles.label}>{role}</span></td>
    <td><AgentStatusIndicator {...connection} /></td>
    <td><AgentStatusIndicator {...activity} /></td>
    <td><span className={styles.label}>{closed}</span></td>
  </tr>;
}