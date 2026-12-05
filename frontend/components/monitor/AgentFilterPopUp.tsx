"use client";

import { Field, Label, Listbox, ListboxButton, ListboxOption, ListboxOptions } from "@headlessui/react";
import { Icon } from "./Icon";
import { focusRing } from "./focusRing";
import styles from "./Typography.module.css";
import chevrons from "./agents-roster/filter-chevrons.svg";

export type AgentFilterPopUpState = "Idle" | "Clicked" | "Disabled";
export type AgentFilterPopUpProps = {
  label: string;
  allLabel: string;
  options: readonly string[];
  value: string;
  onChange: (value: string) => void;
  state?: AgentFilterPopUpState;
  appearance?: "light" | "dark";
  fill?: boolean;
};

// FigCraft Monitor: 10622 / 10834 are the normal and pressed trigger surface layers.
export function FilterTriggerBackground({ dark = false, state, overlay = false }: { dark?: boolean; state: AgentFilterPopUpState; overlay?: boolean }) {
  const neutral = dark ? "bg-white/5" : "bg-black/5";
  const pressed = dark ? "bg-white/15" : "bg-black/15";
  const whenPressed = dark ? "group-data-active:bg-white/15 group-data-open:bg-white/15" : "group-data-active:bg-black/15 group-data-open:bg-black/15";
  const style = state === "Disabled" ? `${neutral} opacity-50` : state === "Clicked" ? pressed : `${neutral} ${whenPressed}`;
  return <span aria-hidden="true" className={`pointer-events-none block rounded-full ${overlay ? "absolute inset-0" : "h-9 w-full"} ${style}`} />;
}

// FigCraft Monitor: AgentFilterPopUp (10823). Clicked can be previewed without opening the menu.
export function AgentFilterPopUp({ label, allLabel, options, value, onChange, state = "Idle", appearance = "light", fill = false }: AgentFilterPopUpProps) {
  const disabled = state === "Disabled";
  const dark = appearance === "dark";
  const labelColor = disabled ? (dark ? "text-white/25" : "text-black/25") : (dark ? "text-white/85" : "text-black/85");

  return (
    <Field className={`${styles.typography} w-full min-w-0 ${fill ? "" : "max-w-36"}`} disabled={disabled}>
      <Label className="sr-only">{label}</Label>
      <Listbox value={value} onChange={onChange} disabled={disabled}>
        <ListboxButton data-state={state} className={`group relative flex h-9 w-full items-center rounded-full pl-2 text-left text-[13px] leading-4 font-medium disabled:cursor-not-allowed ${labelColor} ${focusRing}`}>
          <FilterTriggerBackground dark={dark} state={state} overlay />
          <span className="relative min-w-0 flex-1 truncate">{value || allLabel}</span>
          <span aria-hidden="true" className="pointer-events-none relative block size-9 shrink-0 bg-current mask-contain mask-no-repeat" style={{ maskImage: `url(${chevrons.src})` }} />
        </ListboxButton>
        <ListboxOptions anchor="bottom start" className={`${styles.typography} z-20 min-w-[var(--button-width)] max-w-[calc(100vw-24px)] rounded-xl border p-1 text-[13px] shadow-lg [--anchor-gap:6px] focus:outline-none ${dark ? "border-white/15 bg-[#262628] text-white/85" : "border-[#dfdfe4] bg-white text-[#242426]"}`}>
          {["", ...options].map((option) => (
            <ListboxOption key={option} value={option} className={`group flex cursor-default items-center justify-between gap-3 rounded-md px-2.5 py-1.5 ${dark ? "data-focus:bg-white/10" : "data-focus:bg-[#ececf1]"}`}>
              {option || allLabel}<Icon name="check" className="invisible size-3.5 group-data-selected:visible" />
            </ListboxOption>
          ))}
        </ListboxOptions>
      </Listbox>
    </Field>
  );
}
