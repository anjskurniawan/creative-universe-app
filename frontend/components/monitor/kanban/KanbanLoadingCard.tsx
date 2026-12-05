export function KanbanLoadingCard() {
  return (
    <div aria-hidden="true" data-kanban-placeholder="" className="flex h-24 w-full flex-col items-start gap-[9px] rounded-[9px] border border-[#e0e1e4] bg-white p-3">
      <span className="h-3 w-full max-w-[132px] rounded-sm bg-[#e7e9ef]" />
      <span className="h-2.5 w-[76px] max-w-full rounded-sm bg-[#e7e9ef]" />
      <span className="h-2.5 w-[98px] max-w-full rounded-sm bg-[#e7e9ef]" />
    </div>
  );
}
