import { AgentStatusIndicator } from "./AgentStatusIndicator";
import type { AgentRosterEntry } from "./types";

// FigCraft Monitor: AgentRosterRow (12256).
export function AgentRosterRow({ agent }: { agent: AgentRosterEntry }) {
  return (
    <tr className="h-[41px] border-t border-[#e6e6ea] hover:bg-[#fafafb]">
      <th scope="row" className="py-2 pr-2.5 pl-5 font-semibold"><span className="inline-flex items-center gap-2.5"><span aria-hidden="true" className="grid size-6 shrink-0 place-items-center rounded-md bg-[#e8e8eb] text-[11px]">{agent.name[0]}</span>{agent.name}</span></th>
      <td className="px-0 text-[#55555c]">{agent.id}</td><td className="px-0">{agent.role}</td>
      <td className="px-0"><AgentStatusIndicator value={agent.connection} /></td><td className="px-0"><AgentStatusIndicator value={agent.activity} /></td>
      <td className="px-0 tabular-nums">{agent.openTasks}</td><td className="px-0 tabular-nums">{agent.closedTasks}</td>
      <td className="px-0 pr-5 text-[#55555c]">{agent.latestActivity ?? "—"}</td>
    </tr>
  );
}
