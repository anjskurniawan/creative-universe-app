"use client";

import { useState } from "react";
import { TaskDetailDrawer, type TaskDetailData } from "@/components/monitor/drawers";
import { PageHeader } from "@/components/monitor/header/PageHeader";
import { KanbanBoard, countKanbanTasks, type KanbanBoardData, type OpenKanbanTask, type KanbanTask, type KanbanStage } from "@/components/monitor/kanban";
import { kanbanSamples } from "./kanban-samples";
import { taskHistory } from "./task-samples";

interface MonitorKanbanViewProps {
  data?: KanbanBoardData;
  project?: string;
  onTaskOpen?: OpenKanbanTask;
  enableSampleDetails?: boolean;
}

const sampleBoard: KanbanBoardData = { state: "Ready", lanes: kanbanSamples };

// Only this card is linked to Task Detail in the desktop prototype (14699).
const canOpenTask = (task: KanbanTask, stage: KanbanStage) => stage === "done" && task.id === "TSK-005";

export default function MonitorKanbanView({ data = sampleBoard, project = "Creative Universe", onTaskOpen, enableSampleDetails = false }: MonitorKanbanViewProps) {
  const [selectedTask, setSelectedTask] = useState<TaskDetailData | null>(null);
  const count = "lanes" in data ? countKanbanTasks(data.lanes) : undefined;
  const boardData = data.state === "Loading" ? { ...data, project: data.project ?? project } : data;
  const openTask: OpenKanbanTask | undefined = onTaskOpen ?? (enableSampleDetails && data === sampleBoard
    ? (task) => setSelectedTask(taskHistory.find(({ id }) => id === task.id) ?? null)
    : undefined);

  return (
    <div className="grid min-w-0 gap-6">
      <div className="flex min-h-[52px] items-center justify-between gap-6">
        <PageHeader title="Kanban" subtitle={`Track work across the ${project} project board.`} />
        <div className="grid shrink-0 gap-0.5 text-right">
          <p className="text-[13px]/[18px] font-medium text-[#242529]">{project}  ·  Project board</p>
          <p className="text-[12px]/4 text-[#60636a]">Sample data  ·  Read only</p>
        </div>
      </div>
      <div className="flex min-h-8 items-center justify-between gap-6">
        <h2 className="text-[22px]/[26px] font-bold text-[#242529]">Task board</h2>
        {count !== undefined && <p className="text-right text-[13px]/[18px] text-[#60636a]">{count} {count === 1 ? "task" : "tasks"} across 5 stages</p>}
      </div>
      <KanbanBoard data={boardData} onTaskOpen={openTask} canOpenTask={canOpenTask} />
      <div className="grid gap-1 text-[12px]/[17px] text-[#60636a]">
        <p>Queue includes Backlog, Triage, To do, Ready and Scheduled.</p>
        <p>Done reflects board status, not delivery acceptance.</p>
      </div>
      {selectedTask && <TaskDetailDrawer open task={selectedTask} onClose={() => setSelectedTask(null)} />}
    </div>
  );
}
