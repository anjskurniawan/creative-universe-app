"use client";

import { Dialog, DialogPanel, DialogTitle } from "@headlessui/react";
import { useRef, type ReactNode } from "react";
import typography from "../Typography.module.css";
import { AgentDrawerCloseButton, TaskDrawerCloseButton, type DrawerAppearance } from "./DrawerCloseButton";
import { AgentDetailItem } from "./AgentDetailItem";

export type DetailDrawerControls = {
  open: boolean;
  onClose: () => void;
  appearance?: DrawerAppearance;
};

type DetailDrawerProps = DetailDrawerControls & { kind: "agent" | "task"; title: string; children: ReactNode };

export function DetailDrawer({ open, onClose, appearance = "light", title, kind, children }: DetailDrawerProps) {
  const closeRef = useRef<HTMLButtonElement>(null);
  const agent = kind === "agent";
  const dark = appearance === "dark";
  const Close = agent ? AgentDrawerCloseButton : TaskDrawerCloseButton;
  return (
    <Dialog open={open} onClose={onClose} initialFocus={closeRef} className={`${typography.typography} relative z-50`}>
      <div className="pointer-events-none fixed inset-0 flex justify-end">
        <DialogPanel
          data-sidebar-appearance={dark ? "Dark" : "Light"}
          className={`pointer-events-auto flex h-full w-full min-w-0 flex-col gap-3.5 overflow-y-auto overscroll-contain px-6 py-5 ${
            agent ? `max-w-[520px] ${dark ? "shadow-[inset_1px_0_0_#ffffff1c]" : "shadow-[inset_1px_0_0_#0000001c]"}` : "max-w-[600px]"
          } ${dark ? "bg-[#242424] text-white/85" : "bg-white text-black/85"}`}
        >
          <header className="flex min-h-10 shrink-0 items-center justify-between gap-3">
            <DialogTitle className={`min-w-0 wrap-anywhere ${agent ? "text-[22px] leading-[26px] font-bold" : "text-[20px] leading-6 font-semibold"}`}>{title}</DialogTitle>
            <Close ref={closeRef} onClose={onClose} appearance={appearance} />
          </header>
          {children}
        </DialogPanel>
      </div>
    </Dialog>
  );
}

export type DetailField = readonly [label: string, value?: string | number | null, width?: "full" | "half"];

export function DetailGroup({ title, fields, appearance, kind, children }: {
  title: string;
  fields?: readonly DetailField[];
  appearance: DrawerAppearance;
  kind: "agent" | "task";
  children?: ReactNode;
}) {
  return (
    <section className={`flex shrink-0 flex-col rounded-xl ${appearance === "dark" ? "bg-white/3" : "bg-black/3"} ${
      kind === "agent" ? `gap-1.5 px-3 pt-2.5 ${fields ? "pb-2" : "pb-2.5"}` : "gap-[7px] px-4 pt-3 pb-1.5"
    }`}>
      <h3 className="text-[13px] leading-4 font-semibold">{title}</h3>
      {fields && (
        <dl className={`grid grid-cols-6 ${kind === "agent" ? "gap-x-3 gap-y-1.5" : "gap-x-2 gap-y-1"}`}>
          {fields.map(([label, value, span]) => (
            <AgentDetailItem key={label} appearance={appearance} label={label} value={value} className={span === "full" ? "col-span-full" : span === "half" ? "col-span-3" : "col-span-2"} />
          ))}
        </dl>
      )}
      {children}
    </section>
  );
}
