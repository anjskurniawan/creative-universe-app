"use client";

import { Field, Input, Label, Listbox, ListboxButton, ListboxOption, ListboxOptions, Switch } from "@headlessui/react";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { Icon } from "../Icon";
import { focusRing } from "../focusRing";
import { SidebarTooltipAnchor } from "../sidebar/SidebarControls";
import typography from "../Typography.module.css";
import { settingsRowClassName } from "./SettingsFields";
import { defaultMonitorPreferenceChoices as defaults, type SettingsEditableProps, type MonitorPreferences } from "./types";

const width = "w-[210px] max-w-full min-w-0";
const text = "text-[13px] leading-4";

export type SettingsNameFieldProps = {
  value: string;
  onChange: (value: string) => void;
  "aria-label"?: string;
};

export function SettingsNameField({ value, onChange, "aria-label": label }: SettingsNameFieldProps) {
  return (
    <Input aria-label={label} type="text" required pattern={String.raw`.*\S.*`} value={value} onChange={(event) => onChange(event.target.value)}
      className={`${typography.typography} ${width} ${text} block h-[30px] rounded-[7px] border border-black/15 bg-white px-2 font-normal text-black/85 ${focusRing}`} />
  );
}

export type SettingsAutoRefreshToggleProps = {
  checked: boolean;
  onChange: (checked: boolean) => void;
  "aria-label"?: string;
};

export function SettingsAutoRefreshToggle({ checked, onChange, "aria-label": label }: SettingsAutoRefreshToggleProps) {
  return (
    <div className={`${width} flex justify-end`}>
      <Switch aria-label={label} checked={checked} onChange={onChange} className={`${typography.typography} ${text} flex min-h-[30px] items-center gap-2 rounded font-normal text-black/65 ${focusRing}`}>
        <span aria-hidden="true">{checked ? "On" : "Off"}</span>
        <span aria-hidden="true" className={`relative h-5 w-9 rounded-full ${checked ? "bg-[#007aff]" : "bg-black/30"}`}>
          <span className={`absolute top-0.5 size-4 rounded-full bg-white ${checked ? "left-[18px]" : "left-0.5"}`} />
        </span>
      </Switch>
    </div>
  );
}

function SettingsChoice({ value, choices, onChange, disabled }: {
  value: string;
  choices: readonly string[];
  onChange: (value: string) => void;
  disabled?: boolean;
}) {
  const options = Array.from(new Set(choices.includes(value) ? choices : [value, ...choices]));
  const valueRef = useRef<HTMLSpanElement>(null);
  const [truncated, setTruncated] = useState(false);

  useEffect(() => {
    const label = valueRef.current;
    if (!label) return;
    const observer = new ResizeObserver(() => setTruncated(label.scrollWidth > label.clientWidth));
    observer.observe(label);
    return () => observer.disconnect();
  }, [value]);

  return (
    <Listbox value={value} onChange={onChange} disabled={disabled}>
      {({ open }) => (
        <>
          <SidebarTooltipAnchor tooltip={truncated && !open ? value : undefined} placement="below-end">
            {() => (
              <ListboxButton className={`flex h-9 w-full items-center rounded-full bg-black/5 pl-2 text-left enabled:hover:bg-black/8 enabled:active:bg-black/10 disabled:opacity-50 ${focusRing}`}>
                <span ref={valueRef} className="min-w-0 flex-1 truncate">{value}</span>
                <span className="grid size-9 shrink-0 place-items-center"><Icon name="chevrons" className="size-3.5" /></span>
              </ListboxButton>
            )}
          </SidebarTooltipAnchor>
          <ListboxOptions modal={false} anchor="bottom end" className={`${typography.typography} ${text} z-30 max-h-64 w-[var(--button-width)] max-w-[calc(100vw-24px)] overflow-y-auto rounded-xl border border-black/10 bg-white p-1 text-black/85 shadow-lg [--anchor-gap:4px] focus:outline-none`}>
            {options.map((option) => (
              <ListboxOption key={option} value={option} className="group flex cursor-default items-center justify-between gap-2 rounded-md px-2 py-1.5 data-focus:bg-black/6">
                <span className="wrap-anywhere">{option}</span>
                <Icon name="check" className="invisible size-3.5 shrink-0 group-data-selected:visible" />
              </ListboxOption>
            ))}
          </ListboxOptions>
        </>
      )}
    </Listbox>
  );
}

type SettingsControlsLayout = "column" | "rows";
export type SettingsControlsProps = SettingsEditableProps & { layout?: SettingsControlsLayout };

type Control = { label: string; content: ReactNode; disabled?: boolean };
type ChoiceKey = Exclude<keyof MonitorPreferences, "applicationName" | "autoRefresh">;

function choice({ value, choices, onChange }: SettingsEditableProps, key: ChoiceKey, label: string, disabled?: boolean): Control {
  return {
    label,
    disabled,
    content: <SettingsChoice value={value[key]} choices={choices?.[key] ?? defaults[key]} onChange={(next) => onChange(key, next)} disabled={disabled} />,
  };
}

function Controls({ layout, items }: { layout: SettingsControlsLayout; items: readonly Control[] }) {
  const rows = layout === "rows";
  const fields = items.map(({ label, content, disabled }) => (
    <Field key={label} disabled={disabled} className={rows ? settingsRowClassName : "flex min-h-9 items-center"}>
      <Label className={rows ? undefined : "sr-only"}>{label}</Label>
      <div className={`ml-auto ${width}`}>{content}</div>
    </Field>
  ));
  // In the form, labels and controls stay paired within each row. Standalone design masters hide labels.
  return rows ? fields : <div className={`${typography.typography} ${width} ${text} flex flex-col gap-1.5 font-medium text-black/85`}>{fields}</div>;
}

export function SettingsGeneralControls({ layout = "column", ...editable }: SettingsControlsProps) {
  const { value, onChange } = editable;
  return <Controls layout={layout} items={[
    { label: "Application name", content: <SettingsNameField value={value.applicationName} onChange={(next) => onChange("applicationName", next)} /> },
    choice(editable, "language", "Language"),
    choice(editable, "timezone", "Timezone"),
    choice(editable, "dateFormat", "Date format"),
    choice(editable, "timeFormat", "Time format"),
  ]} />;
}

export function SettingsAppearanceControls({ layout = "column", ...editable }: SettingsControlsProps) {
  return <Controls layout={layout} items={[
    choice(editable, "theme", "Theme"),
    choice(editable, "displayDensity", "Display density"),
    choice(editable, "sidebarState", "Default sidebar state"),
  ]} />;
}

export function SettingsMonitoringControls({ layout = "column", ...editable }: SettingsControlsProps) {
  const { value, onChange } = editable;
  return <Controls layout={layout} items={[
    { label: "Auto-refresh", content: <SettingsAutoRefreshToggle checked={value.autoRefresh} onChange={(next) => onChange("autoRefresh", next)} /> },
    choice(editable, "refreshInterval", "Refresh interval", !value.autoRefresh),
    choice(editable, "agentFilter", "Default agent filter"),
    choice(editable, "taskHistoryFilter", "Default task history filter"),
    choice(editable, "rowsPerPage", "Default rows per page"),
  ]} />;
}
