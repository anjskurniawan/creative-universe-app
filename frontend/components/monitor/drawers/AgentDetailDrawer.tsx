"use client";

import { DetailDrawer, DetailGroup, type DetailDrawerControls } from "./DetailDrawer";

export type AgentDetailData = {
  id?: string;
  name?: string;
  role?: string;
  description?: string;
  connection?: string;
  gatewayStatus?: string;
  lastHeartbeat?: string;
  activity?: string;
  currentTask?: string;
  executionDuration?: string;
  totalAssigned?: number;
  queuedTasks?: number;
  runningTasks?: number;
  reviewTasks?: number;
  blockedTasks?: number;
  closedTasks?: number;
  recentTaskHistory?: readonly string[];
};

export type AgentDetailDrawerProps = DetailDrawerControls & { agent?: AgentDetailData; title?: string };

// FigCraft 10869 and specimens 10941/11013.
export function AgentDetailDrawer({ agent, title = "Agent detail", appearance = "light", ...controls }: AgentDetailDrawerProps) {
  const group = { kind: "agent" as const, appearance };
  const history = agent?.recentTaskHistory;
  const historyClass = `text-[12px] leading-[15px] wrap-anywhere ${appearance === "dark" ? "text-white/55" : "text-black/50"}`;
  return (
    <DetailDrawer {...controls} appearance={appearance} kind="agent" title={title}>
      <DetailGroup {...group} title="General information" fields={[
        ["Agent name", agent?.name], ["Agent ID", agent?.id], ["Role", agent?.role], ["Description", agent?.description, "full"],
      ]} />
      <DetailGroup {...group} title="Connection" fields={[
        ["Connection status", agent?.connection], ["Gateway status", agent?.gatewayStatus], ["Last heartbeat", agent?.lastHeartbeat],
      ]} />
      <DetailGroup {...group} title="Current activity" fields={[
        ["Activity status", agent?.activity], ["Current task", agent?.currentTask], ["Execution duration", agent?.executionDuration],
      ]} />
      <DetailGroup {...group} title="Task statistics" fields={[
        ["Total assigned", agent?.totalAssigned], ["Queued", agent?.queuedTasks], ["Running", agent?.runningTasks],
        ["Review", agent?.reviewTasks], ["Blocked", agent?.blockedTasks], ["Closed", agent?.closedTasks],
      ]} />
      <DetailGroup {...group} title="Recent task history">
        {history?.length ? <ul className={historyClass}>{history.map((entry, index) => <li key={`${index}:${entry}`}>{entry}</li>)}</ul> : <p className={historyClass}>No recent task available.</p>}
      </DetailGroup>
    </DetailDrawer>
  );
}
