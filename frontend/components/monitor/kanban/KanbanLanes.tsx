import type { ReactNode } from "react";
import { KanbanCard } from "./KanbanCard";
import { KanbanLoadingCard } from "./KanbanLoadingCard";

export type KanbanStage = "queue" | "running" | "review" | "blocked" | "done";

export interface KanbanTask {
  id: string;
  title: string;
  assignee: string;
  meta: string;
}

export type KanbanLanes = Readonly<Record<KanbanStage, readonly KanbanTask[]>>;
export type OpenKanbanTask = (task: KanbanTask, stage: KanbanStage) => void;

export const kanbanStageLabels = {
  queue: "Queue", running: "Running", review: "Review", blocked: "Blocked", done: "Done",
} satisfies Record<KanbanStage, string>;

export function KanbanLaneCount({ count }: { count: number | "…" }) {
  return (
    <span className="grid h-5 min-w-7 shrink-0 place-items-center rounded-md bg-[#e9eaee] px-1 text-[11px]/5 font-medium tabular-nums text-[#60636a]">
      {count === "…" ? <><span aria-hidden="true">…</span><span className="sr-only">Count loading</span></> : count}
    </span>
  );
}

export function KanbanLaneHeader({ stage, count }: { stage: string; count: number | "…" }) {
  return (
    <header className="flex min-h-[22px] shrink-0 items-center justify-between gap-2">
      <h3 className="min-w-0 text-[14px]/[22px] font-semibold text-[#242529]">{stage}</h3>
      <KanbanLaneCount count={count} />
    </header>
  );
}

export function KanbanEmptyLane({ message = "No tasks in this lane" }: { message?: string }) {
  return <p className="flex min-h-14 items-center justify-center rounded-lg border border-dashed border-[#dcdddf] p-3 text-center text-[12px]/[18px] text-[#60636a]">{message}</p>;
}

export interface KanbanLaneProps {
  tasks: readonly KanbanTask[];
  onTaskOpen?: OpenKanbanTask;
  canOpenTask?: (task: KanbanTask, stage: KanbanStage) => boolean;
}

function LaneShell({ stage, count, compact = false, children }: { stage: KanbanStage; count: number | "…"; compact?: boolean; children: ReactNode }) {
  const label = kanbanStageLabels[stage];
  return (
    <section aria-label={label} data-stage={stage} className={`flex min-w-0 flex-col gap-2.5 rounded-[11px] bg-[#f4f5f7] p-[11px] ${compact ? "h-[356px]" : "h-[464px]"}`}>
      <KanbanLaneHeader stage={label} count={count} />
      <div className="min-h-0 overflow-y-auto overscroll-y-contain">{children}</div>
    </section>
  );
}

export interface KanbanLaneContentProps {
  stage: KanbanStage;
  content: "Empty" | "Loading";
  message?: string;
}

export function KanbanLaneContent({ stage, content, message }: KanbanLaneContentProps) {
  return (
    <LaneShell stage={stage} count={content === "Loading" ? "…" : 0} compact>
      {content === "Loading" ? <div className="flex flex-col gap-2.5"><KanbanLoadingCard /><KanbanLoadingCard /></div> : <KanbanEmptyLane message={message} />}
    </LaneShell>
  );
}

function KanbanLane({ stage, tasks, onTaskOpen, canOpenTask }: KanbanLaneProps & { stage: KanbanStage }) {
  if (!tasks.length) return <KanbanLaneContent stage={stage} content="Empty" />;
  return (
    <LaneShell stage={stage} count={tasks.length}>
      <ul className="flex flex-col gap-2.5">
        {tasks.map((task) => <li key={task.id}>
          <KanbanCard title={task.title} assignee={task.assignee} meta={task.meta}
            onOpen={onTaskOpen && (canOpenTask?.(task, stage) ?? true) ? () => onTaskOpen(task, stage) : undefined} />
        </li>)}
      </ul>
    </LaneShell>
  );
}

export function KanbanLaneQueue(props: KanbanLaneProps) { return <KanbanLane {...props} stage="queue" />; }
export function KanbanLaneRunning(props: KanbanLaneProps) { return <KanbanLane {...props} stage="running" />; }
export function KanbanLaneReview(props: KanbanLaneProps) { return <KanbanLane {...props} stage="review" />; }
export function KanbanLaneBlocked(props: KanbanLaneProps) { return <KanbanLane {...props} stage="blocked" />; }
export function KanbanLaneDone(props: KanbanLaneProps) { return <KanbanLane {...props} stage="done" />; }
