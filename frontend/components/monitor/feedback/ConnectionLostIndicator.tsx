import typography from "../Typography.module.css";

export function ConnectionLostIndicator({ appearance = "light", label = "Connection lost", className }: {
  appearance?: "light" | "dark";
  label?: string;
  className?: string;
}) {
  const dark = appearance === "dark";

  return (
    <span role="status" data-monitor-feedback="connection-lost" className={`${typography.typography} inline-flex min-h-[27px] max-w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-[10px] leading-[13px] font-medium ${dark ? "bg-[#ffffff0d] text-[#ffffffd9]" : "bg-[#0000000d] text-[#000000d9]"} ${className ?? ""}`}>
      <span aria-hidden="true" className={`size-2 shrink-0 rounded-full ${dark ? "bg-[#ff4245]" : "bg-[#ff383c]"}`} />
      <span className="wrap-anywhere">{label}</span>
    </span>
  );
}
