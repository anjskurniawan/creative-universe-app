import { focusRing } from "../focusRing";
import type { AgentRosterEntry } from "../types";
import typography from "../Typography.module.css";
import { AgentRosterColumnHeader, rosterColumnCount } from "./AgentRosterColumnHeader";
import { AgentRosterRow } from "./AgentRosterRow";

const columnWidths = [
  "w-[24.0672%]", "w-[11.9403%]", "w-[10.4478%]", "w-[11.1940%]",
  "w-[10.8209%]", "w-[8.5821%]", "w-[9.3284%]", "w-auto",
] as const;

export type AgentRosterTableProps = {
  agents: readonly AgentRosterEntry[];
  onReset?: () => void;
  onAgentSelect?: (agent: AgentRosterEntry) => void;
  emptyMessage?: string;
  label?: string;
};

// FigCraft Monitor: AgentRosterTable 12372. Pass the already-filtered rows.
export function AgentRosterTable({
  agents, onReset, onAgentSelect, emptyMessage = "No agents match your filters.", label = "Agent roster",
}: AgentRosterTableProps) {
  return (
    <div tabIndex={0} role="region" aria-label={label} className={`${typography.typography} overflow-x-auto rounded-xl border border-black/10 ${focusRing}`}>
      <table className="w-full min-w-[870px] table-fixed border-collapse text-left text-[13px] leading-4 text-black/85">
        <colgroup>{columnWidths.map((width) => <col key={width} className={width} />)}</colgroup>
        <AgentRosterColumnHeader />
        <tbody>
          {agents.map((agent) => <AgentRosterRow key={agent.id} agent={agent} onSelect={onAgentSelect ? () => onAgentSelect(agent) : undefined} />)}
          {agents.length === 0 && (
            <tr className="border-t border-[#e6e6ea] bg-white">
              <td colSpan={rosterColumnCount} className="px-4 py-8 text-center">
                <p>{emptyMessage}</p>
                {onReset && <button type="button" onClick={onReset} className={`mt-2 rounded px-1 font-medium text-blue-700 hover:underline ${focusRing}`}>Reset filter</button>}
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}
