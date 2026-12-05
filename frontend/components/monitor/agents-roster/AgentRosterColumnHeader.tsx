const columns = [
  "Agent name", "Agent ID", "Role", "Connection status", "Activity status",
  "Open tasks", "Closed tasks", "Latest activity",
] as const;

export const rosterColumnCount = columns.length;

// FigCraft Monitor: AgentRosterColumnHeader 12247 / instance 12373.
export function AgentRosterColumnHeader() {
  return (
    <thead className="bg-[#f5f5f7] text-[11px] leading-[14px] font-semibold text-black/70">
      <tr>
        {columns.map((label) => (
          <th scope="col" key={label} className="h-[38px] py-1 pr-2 first:pl-5 last:pr-5">
            {label}
          </th>
        ))}
      </tr>
    </thead>
  );
}
