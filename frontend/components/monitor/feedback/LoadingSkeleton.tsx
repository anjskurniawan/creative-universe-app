import typography from "../Typography.module.css";
import { SkeletonRow } from "./SkeletonRow";

export function LoadingSkeleton({ appearance = "light", label = "Loading records…", rowCount = 3, className }: {
  appearance?: "light" | "dark";
  label?: string;
  rowCount?: number;
  className?: string;
}) {
  const dark = appearance === "dark";

  return (
    <div data-monitor-feedback="loading" className={`${typography.typography} flex w-full max-w-[540px] flex-col items-start gap-2 rounded-[10px] px-4 py-3 ${rowCount === 3 ? "min-h-[174px]" : ""} ${dark ? "bg-[#ffffff08] text-[#ffffff8c]" : "bg-[#00000008] text-[#00000080]"} ${className ?? ""}`}>
      <p role="status" className="text-[13px] leading-4 font-normal">{label}</p>
      {Array.from({ length: rowCount }, (_, index) => <SkeletonRow key={index} appearance={appearance} />)}
    </div>
  );
}
