// FigCraft Monitor: AgentStatusIndicator (10074).
const statusColor = {
  Online: "bg-[#34c759]",
  Offline: "bg-[#d64545]",
  Running: "bg-[#2177e0]",
  Idle: "bg-[#8e8e93]",
  "Unknown": "bg-[#a86124]",
};

export type AgentStatus = keyof typeof statusColor;

export function AgentStatusIndicator({ value }: { value: AgentStatus }) {
  return <span className="inline-flex items-center gap-2 whitespace-nowrap text-[#55555c]"><span aria-hidden="true" className={`size-2 shrink-0 rounded-full ${statusColor[value]}`} />{value}</span>;
}
