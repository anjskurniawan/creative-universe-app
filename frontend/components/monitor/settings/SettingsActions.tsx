"use client";

import type { ComponentPropsWithoutRef } from "react";
import { focusRing } from "../focusRing";
import typography from "../Typography.module.css";

export type SettingsActionTone = "Primary" | "Secondary";
export type SettingsActionState = "Idle" | "Clicked" | "Disabled";

const primaryPressed = "bg-[#0d6fff] bg-[linear-gradient(#00000026,#00000026)]";
const backgrounds = {
  Primary: {
    Idle: "bg-[#0d6fff] group-hover/settings-action:bg-[#0764ed] group-active/settings-action:bg-[#0d6fff] group-active/settings-action:bg-[linear-gradient(#00000026,#00000026)]",
    Clicked: primaryPressed,
    Disabled: "bg-[#0d6fff]/25",
  },
  Secondary: {
    Idle: "bg-black/5 group-hover/settings-action:bg-black/10 group-active/settings-action:bg-black/15",
    Clicked: "bg-black/15",
    Disabled: "bg-black/2.5",
  },
} satisfies Record<SettingsActionTone, Record<SettingsActionState, string>>;

export type SettingsActionBackgroundProps = {
  tone: SettingsActionTone;
  state?: SettingsActionState;
  className?: string;
};

// The standalone FigCraft background masters are 20×20; buttons stretch the same surface to their bounds.
export function SettingsActionBackground({ tone, state = "Idle", className = "size-5" }: SettingsActionBackgroundProps) {
  return <span aria-hidden="true" className={`pointer-events-none block ${backgrounds[tone][state]} ${className}`} />;
}

export type SettingsActionProps = Omit<ComponentPropsWithoutRef<"button">, "children" | "title"> & {
  label: string;
  state?: SettingsActionState;
};

function SettingsAction({ tone, label, state = "Idle", disabled, type = "button", className = "", ...buttonProps }: SettingsActionProps & { tone: SettingsActionTone }) {
  const visualState = disabled ? "Disabled" : state;
  const labelColor = tone === "Primary"
    ? visualState === "Disabled" ? "text-white/50" : "text-white"
    : visualState === "Disabled" ? "text-[#bfbfbf]" : "text-[#1a1a1a]";

  return (
    <button
      {...buttonProps}
      type={type}
      disabled={visualState === "Disabled"}
      data-state={visualState}
      className={`${typography.typography} group/settings-action relative isolate inline-flex min-h-6 items-center justify-center overflow-hidden rounded-[6px] px-4 py-1 text-center text-[13px] leading-4 font-medium ${labelColor} ${focusRing} ${className}`}
    >
      <SettingsActionBackground tone={tone} state={visualState} className="absolute inset-0" />
      <span className="relative">{label}</span>
    </button>
  );
}

export function SettingsPrimaryAction(props: SettingsActionProps) {
  return <SettingsAction {...props} tone="Primary" />;
}

export function SettingsSecondaryAction(props: SettingsActionProps) {
  return <SettingsAction {...props} tone="Secondary" />;
}
