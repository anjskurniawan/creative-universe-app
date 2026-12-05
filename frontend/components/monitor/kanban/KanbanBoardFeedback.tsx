const variants = {
  Loading: { title: "Loading board", detail: "Fetching tasks…", surface: "bg-[#f1f6fb]", heading: "text-[#235686]" },
  Empty: { title: "No tasks on this board", detail: "The board loaded successfully and contains no tasks.", surface: "bg-[#f6f7f9]", heading: "text-[#242529]" },
  Stale: { title: "Refresh failed · Showing last snapshot", detail: "Use Refresh to retry.", surface: "bg-[#fff6e9]", heading: "text-[#945015]" },
  Unavailable: { title: "Board unavailable", detail: "No previous snapshot available. Use Refresh to retry.", surface: "bg-[#fdf1ef]", heading: "text-[#a63f34]" },
  Refreshing: { title: "Refreshing board…", detail: "Keep existing cards visible while fetching a fresh snapshot.", surface: "bg-[#f1f6fb]", heading: "text-[#235686]" },
};

export type KanbanFeedbackState = keyof typeof variants;

export interface KanbanBoardFeedbackProps {
  state: KanbanFeedbackState;
  title?: string;
  detail?: string;
}

export function KanbanBoardFeedback({ state, title, detail }: KanbanBoardFeedbackProps) {
  const variant = variants[state];
  return (
    <div role="status" className={`flex min-h-[76px] w-full max-w-[492px] flex-col gap-[5px] rounded-[9px] border border-[#e0e1e4] px-4 py-3 ${variant.surface}`}>
      <p className={`text-[14px]/[21px] font-semibold ${variant.heading}`}>{title ?? variant.title}</p>
      <p className="text-[12px]/[18px] text-[#60636a]">{detail ?? variant.detail}</p>
    </div>
  );
}
