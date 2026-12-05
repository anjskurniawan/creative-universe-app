import type { AgentRosterEntry } from "../types";
import { focusRing } from "../focusRing";
import { AgentInitialBadge } from "./AgentInitialBadge";
import { AgentStatusIndicator } from "./AgentStatusIndicator";

const textCell = "py-2 pr-2 wrap-anywhere";

// FigCraft Monitor: AgentRosterRow 12256 / instance 12400.
export function AgentRosterRow({ agent, onSelect }: { agent: AgentRosterEntry; onSelect?: () => void }) {
  const name = <><AgentInitialBadge initial={Array.from(agent.name)[0] ?? ""} /><span>{agent.name}</span></>;
  return (
    <tr className="h-[41px] border-t border-[#e6e6ea] bg-white hover:bg-[#fafafb]">
      <th scope="row" className={`${textCell} pl-5 font-semibold`}>
        {onSelect ? (
          <button type="button" aria-haspopup="dialog" aria-label={`View details for ${agent.name}`} onClick={onSelect}
            className={`flex min-w-0 max-w-full cursor-pointer items-center gap-2.5 rounded-sm text-left hover:underline ${focusRing}`}>{name}</button>
        ) : <span className="flex items-center gap-2.5">{name}</span>}
      </th>
      <td className={`${textCell} text-black/65`}>{agent.id}</td>
      <td className={textCell}>{agent.role}</td>
      <td className="pr-2 align-middle"><AgentStatusIndicator value={agent.connection} /></td>
      <td className="pr-2 align-middle"><AgentStatusIndicator value={agent.activity} /></td>
      <td className="py-2 pr-2 tabular-nums">{agent.openTasks}</td>
      <td className="py-2 pr-2 tabular-nums">{agent.closedTasks}</td>
      <td className="py-2 pr-5 wrap-anywhere text-black/65">{agent.latestActivity ?? "—"}</td>
    </tr>
  );
}
