"use client";

import Image from "next/image";
import type { Ref } from "react";
import { focusRing } from "../focusRing";
import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import agentLight from "./agent-close-light.svg";
import agentDark from "./agent-close-dark.svg";
import taskLight from "./task-close-light.svg";
import taskDark from "./task-close-dark.svg";

export type DrawerAppearance = "light" | "dark";
export type DrawerCloseButtonProps = {
  onClose: () => void;
  label?: string;
  appearance?: DrawerAppearance;
  ref?: Ref<HTMLButtonElement>;
};
export type AgentDrawerCloseButtonProps = DrawerCloseButtonProps & { state?: "Default" | "Pressed" };
export type TaskDrawerCloseButtonProps = DrawerCloseButtonProps;

function DrawerCloseButton({ onClose, label, appearance = "light", state = "Default", glyph, ref }: DrawerCloseButtonProps & {
  label: string;
  state?: AgentDrawerCloseButtonProps["state"];
  glyph: "agent" | "task";
}) {
  const dark = appearance === "dark";
  const asset = glyph === "agent" ? (dark ? agentDark : agentLight) : (dark ? taskDark : taskLight);
  return (
    <SidebarTooltipAnchor tooltip={label} placement="below-end" className="shrink-0">
      {() => <button
        type="button" ref={ref} aria-label={label} data-state={state} onClick={onClose}
        className={`relative isolate grid size-9 cursor-pointer place-items-center rounded-full shadow-[0_8px_40px_rgba(0,0,0,0.12)] ${focusRing} ${
          dark
            ? "bg-[linear-gradient(#ffffff0f,#ffffff0f),linear-gradient(#0009,#0009),#cccccc80] hover:bg-[#494949] active:bg-[#141414] data-[state=Pressed]:bg-[#141414] active:bg-none data-[state=Pressed]:bg-none"
            : "bg-[#f7f7f7] bg-[linear-gradient(145deg,#00000005,transparent,#ffffffb3)] ring-1 ring-inset ring-black/4 hover:bg-[#ededed] active:bg-[#e6e6e6] data-[state=Pressed]:bg-[#e6e6e6]"
        }`}
      >
        <span aria-hidden="true" className="pointer-events-none absolute inset-0 -z-10 rounded-full backdrop-blur-[3.5px]" />
        <Image src={asset} alt="" width={11} height={11} loading="eager" unoptimized className={glyph === "agent" ? "size-[10.99px]" : "h-[10.221px] w-[10.23px]"} />
      </button>}
    </SidebarTooltipAnchor>
  );
}

// FigCraft set 10137 (10112 Default / 10138 Pressed).
export function AgentDrawerCloseButton({ label = "Close agent detail", ...props }: AgentDrawerCloseButtonProps) {
  return <DrawerCloseButton {...props} label={label} glyph="agent" />;
}

// FigCraft 10297 CloseIdle and 10326 CloseIdleDark.
export function TaskDrawerCloseButton({ label = "Close task detail", ...props }: TaskDrawerCloseButtonProps) {
  return <DrawerCloseButton {...props} label={label} glyph="task" />;
}
