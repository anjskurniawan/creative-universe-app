"use client";

import { useId, type ReactNode } from "react";
import typography from "../Typography.module.css";

export const settingsRowClassName = "flex min-h-[42px] flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-black/5 py-0.5 last:border-b-0";

export function SettingsFieldGroup({ title, children, readOnly = false }: {
  title: string;
  children: ReactNode;
  readOnly?: boolean;
}) {
  const headingId = useId();
  const group = "w-full rounded-xl bg-black/3 px-2.5";
  return (
    <section aria-labelledby={headingId} className={`${typography.typography} w-full max-w-[620px] text-[13px] leading-4 font-medium text-black/85`}>
      <div className="flex min-h-8 flex-wrap items-center justify-between gap-2 px-2.5">
        <h2 id={headingId} className="font-semibold">{title}</h2>
        {readOnly && <span className="shrink-0 text-[11px] text-black/50">Read-only</span>}
      </div>
      {readOnly ? <dl className={group}>{children}</dl> : <div className={group}>{children}</div>}
    </section>
  );
}

export function SettingsValueRow({ label, value }: { label: string; value?: string | null }) {
  return (
    <div className={settingsRowClassName}>
      <dt>{label}</dt>
      <dd className="ml-auto min-w-0 text-right text-black/50 wrap-anywhere">{value || "—"}</dd>
    </div>
  );
}
