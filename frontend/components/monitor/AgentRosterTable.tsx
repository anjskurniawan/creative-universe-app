import { AgentRosterRow } from "./AgentRosterRow";
import { focusRing } from "./focusRing";
import type { AgentRosterEntry } from "./types";

const columns = ["Agent name", "Agent ID", "Role", "Connection status", "Activity status", "Open tasks", "Closed tasks", "Latest activity"];

// FigCraft Monitor: AgentRosterTable (12372).
export function AgentRosterTable({ agents, onReset, emptyMessage = "No agents match your filters." }: {
  agents: readonly AgentRosterEntry[]; onReset?: () => void; emptyMessage?: string;
}) {
  return (
    <div tabIndex={0} role="region" aria-label="Tabel daftar agent" className={`overflow-x-auto rounded-xl border border-[#e0e0e5] ${focusRing}`}>
      <table className="w-full min-w-[870px] table-fixed border-collapse text-left text-[13px]">
        <colgroup>{[257, 128, 112, 120, 116, 92, 100, 145].map((width, index) => <col key={index} style={{ width: `${width / 10.7}%` }} />)}</colgroup>
        <thead className="bg-[#f2f2f4] text-[11px]">
          <tr>{columns.map((column) => <th key={column} scope="col" className="h-9 px-0 font-medium whitespace-nowrap first:pl-[19px] last:pr-5">{column}</th>)}</tr>
        </thead>
        <tbody>
          {agents.map((agent) => <AgentRosterRow key={agent.id} agent={agent} />)}
          {agents.length === 0 && <tr><td colSpan={columns.length} className="border-t border-[#e6e6ea] px-4 py-8 text-center"><p>{emptyMessage}</p>{onReset && <button type="button" onClick={onReset} className={`mt-2 rounded px-1 font-medium text-blue-700 hover:underline ${focusRing}`}>Reset filter</button>}</td></tr>}
        </tbody>
      </table>
    </div>
  );
}
