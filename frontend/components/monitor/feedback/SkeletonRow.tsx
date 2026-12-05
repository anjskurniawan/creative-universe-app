export function SkeletonRow({ appearance = "light", className }: {
  appearance?: "light" | "dark";
  className?: string;
}) {
  const fill = appearance === "dark" ? "bg-[#ffffff14]" : "bg-[#00000014]";

  return (
    <div aria-hidden="true" data-monitor-feedback="skeleton-row" className={`flex h-9 w-full min-w-0 max-w-[540px] items-center ${className ?? ""}`}>
      <div className="grid w-full max-w-[484px] grid-cols-[minmax(0,208fr)_minmax(0,90fr)_minmax(0,76fr)_minmax(0,62fr)] gap-[min(4%,16px)]">
        {Array.from({ length: 4 }, (_, index) => <span key={index} className={`h-2.5 rounded-[5px] ${fill}`} />)}
      </div>
    </div>
  );
}
