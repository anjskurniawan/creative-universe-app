"use client";

import {
  KanbanLaneQueue, KanbanLaneRunning, KanbanLaneReview, KanbanLaneBlocked, KanbanLaneDone, KanbanLaneContent,
  type KanbanLanes, type KanbanLaneProps, type KanbanStage,
} from "./KanbanLanes";
import { KanbanBoardFeedback } from "./KanbanBoardFeedback";

const columns = [
  ["queue", KanbanLaneQueue], ["running", KanbanLaneRunning], ["review", KanbanLaneReview],
  ["blocked", KanbanLaneBlocked], ["done", KanbanLaneDone],
] as const satisfies ReadonlyArray<readonly [KanbanStage, (props: KanbanLaneProps) => React.ReactNode]>;

export type KanbanBoardData =
  | { state: "Ready" | "Refreshing"; lanes: KanbanLanes }
  | { state: "Stale"; lanes: KanbanLanes; lastUpdated?: string }
  | { state: "Loading"; project?: string }
  | { state: "Unavailable" };

export function countKanbanTasks(lanes: KanbanLanes) {
  return columns.reduce((sum, [stage]) => sum + lanes[stage].length, 0);
}

export interface KanbanBoardProps extends Pick<KanbanLaneProps, "onTaskOpen" | "canOpenTask"> {
  data: KanbanBoardData;
}

export function KanbanBoard({ data, onTaskOpen, canOpenTask }: KanbanBoardProps) {
  if (data.state === "Unavailable") return <KanbanBoardFeedback state="Unavailable" />;

  const loading = data.state === "Loading";
  const feedback = loading ? (
    <KanbanBoardFeedback state="Loading" detail={data.project ? `Fetching tasks for ${data.project}…` : undefined} />
  ) : data.state === "Stale" ? (
    <KanbanBoardFeedback state="Stale" detail={data.lastUpdated ? `Last updated ${data.lastUpdated}. Use Refresh to retry.` : undefined} />
  ) : data.state === "Refreshing" ? <KanbanBoardFeedback state="Refreshing" />
    : countKanbanTasks(data.lanes) === 0 ? <KanbanBoardFeedback state="Empty" /> : null;

  return (
    <div className="grid min-w-0 gap-3">
      {feedback}
      <div role="region" aria-label="Kanban lanes" aria-busy={loading || data.state === "Refreshing" || undefined} tabIndex={0} className="min-w-0 overflow-x-auto overscroll-x-contain focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0071e3]">
        <div className="grid min-w-[900px] grid-cols-5 gap-3 [&>[data-stage]]:h-[464px]">
          {columns.map(([stage, Lane]) => loading
            ? <KanbanLaneContent key={stage} stage={stage} content="Loading" />
            : <Lane key={stage} tasks={data.lanes[stage]} onTaskOpen={onTaskOpen} canOpenTask={canOpenTask} />)}
        </div>
      </div>
    </div>
  );
}
