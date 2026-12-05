import { AgentColumnHeaderCell } from "./AgentColumnHeaderCell";

export type AgentColumns = readonly [string, string, string, string, string];
const defaultColumns = ["Agent", "Role", "Connection", "Activity", "Closed"] as const;

export function AgentColumnHeader({ columns = defaultColumns }: { columns?: AgentColumns }) {
  return <tr>{columns.map((label, index) => <AgentColumnHeaderCell key={index} label={label} />)}</tr>;
}