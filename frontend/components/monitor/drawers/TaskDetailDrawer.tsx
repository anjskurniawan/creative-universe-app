"use client";

import { DetailDrawer, DetailGroup, type DetailDrawerControls } from "./DetailDrawer";

export type TaskDetailData = {
  id: string;
  name: string;
  agent: string;
  status: string;
  description?: string;
  startTime?: string;
  endTime?: string;
  duration?: string;
  attemptCount?: number | null;
  lastHeartbeat?: string;
  attemptNumber?: number;
  attemptStatus?: string;
  attemptDuration?: string;
  errorMessage?: string;
  outputSummary?: string;
  errorDetails?: string;
  artifact?: string;
  createdAt?: string;
  assignedAt?: string;
  executionStartedAt?: string;
  statusChangedAt?: string;
  closedAt?: string;
};

export type TaskDetailDrawerProps = DetailDrawerControls & { task: TaskDetailData };

// FigCraft 13165. A generic history timestamp does not identify a timeline event.
export function TaskDetailDrawer({ task, appearance = "light", ...controls }: TaskDetailDrawerProps) {
  const group = { kind: "task" as const, appearance };
  return (
    <DetailDrawer {...controls} appearance={appearance} kind="task" title={`Task detail · ${task.id}`}>
      <DetailGroup {...group} title="General information" fields={[
        ["Task ID", task.id], ["Assigned agent", task.agent], ["Current status", task.status],
        ["Task title", task.name, "full"], ["Task description", task.description, "full"],
      ]} />
      <DetailGroup {...group} title="Execution information" fields={[
        ["Start time", task.startTime], ["End time", task.endTime], ["Total duration", task.duration],
        ["Attempt count", task.attemptCount], ["Last heartbeat", task.lastHeartbeat],
      ]} />
      <DetailGroup {...group} title="Execution attempts" fields={[
        ["Attempt number", task.attemptNumber], ["Attempt status", task.attemptStatus], ["Attempt duration", task.attemptDuration],
        ["Error message", task.errorMessage, "full"],
      ]} />
      <DetailGroup {...group} title="Execution result" fields={[
        ["Output summary", task.outputSummary, "half"], ["Error details", task.errorDetails, "half"], ["Reference or artifact", task.artifact, "full"],
      ]} />
      <DetailGroup {...group} title="Activity timeline" fields={[
        ["Task created", task.createdAt], ["Task assigned", task.assignedAt], ["Execution started", task.executionStartedAt],
        ["Status changed", task.statusChangedAt], ["Task closed", task.closedAt],
      ]} />
    </DetailDrawer>
  );
}
