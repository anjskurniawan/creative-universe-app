import { AgentSectionHeading } from "./AgentSectionHeading";
import { AgentTable, type OverviewAgent } from "./AgentTable";
import type { AgentColumns } from "./AgentColumnHeader";
import styles from "./AgentSection.module.css";
import typography from "../Typography.module.css";

export function AgentSection({ title, teamCount, agents, columns, appearance = "light" }: {
  title: string; teamCount?: string; agents: readonly OverviewAgent[]; columns?: AgentColumns; appearance?: "light" | "dark";
}) {
  return <section className={`${styles.section} ${typography.typography}`} data-overview-agent-section data-appearance={appearance}>
    <AgentSectionHeading title={title} teamCount={teamCount} />
    <AgentTable agents={agents} columns={columns} label={title} />
  </section>;
}