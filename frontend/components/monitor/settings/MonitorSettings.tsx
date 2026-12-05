"use client";

import { useState, type FormEvent } from "react";
import { SettingsAbout } from "./SettingsAbout";
import { SettingsAppearance } from "./SettingsAppearance";
import { SettingsConnectionInformation } from "./SettingsConnectionInformation";
import { SettingsGeneral } from "./SettingsGeneral";
import { SettingsMonitoring } from "./SettingsMonitoring";
import { SettingsPreferences } from "./SettingsPreferences";
import {
  defaultMonitorPreferences,
  type MonitorAboutInformation, type MonitorConnectionInformation,
  type MonitorPreferenceChoices, type MonitorPreferences,
} from "./types";

export type MonitorSettingsProps = {
  initialPreferences?: Partial<MonitorPreferences>;
  defaults?: Partial<MonitorPreferences>;
  choices?: MonitorPreferenceChoices;
  connection?: MonitorConnectionInformation;
  about?: MonitorAboutInformation;
  onSave?: (preferences: MonitorPreferences) => void;
  className?: string;
};

// UI-local preferences only. Connection and version data are supplied separately and never edited.
export function MonitorSettings({ initialPreferences, defaults, choices, connection, about, onSave, className = "" }: MonitorSettingsProps) {
  const [draft, setDraft] = useState<MonitorPreferences>(() => ({ ...defaultMonitorPreferences, ...defaults, ...initialPreferences }));
  const [message, setMessage] = useState("");

  function update<K extends keyof MonitorPreferences>(key: K, value: MonitorPreferences[K]) {
    setDraft((current) => ({ ...current, [key]: value }));
    setMessage("");
  }

  function reset() {
    setDraft({ ...defaultMonitorPreferences, ...defaults });
    setMessage("Defaults restored in the form. Save preferences to confirm.");
  }

  function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const next = { ...draft, applicationName: draft.applicationName.trim() };
    onSave?.(next);
    setDraft(next);
    setMessage("Preferences saved for this view.");
  }

  const editable = { value: draft, onChange: update, choices };

  return (
    <form aria-label="Monitor settings" onSubmit={save} className={`flex w-full max-w-[620px] flex-col gap-3 ${className}`}>
      <SettingsGeneral {...editable} />
      <SettingsAppearance {...editable} />
      <SettingsMonitoring {...editable} />
      <SettingsConnectionInformation values={connection} />
      <SettingsAbout values={about} />
      <div className="pt-1">
        <SettingsPreferences onReset={reset} />
        <p role="status" className={message ? "mt-2 px-2.5 text-[13px] text-black/65" : "sr-only"}>{message}</p>
      </div>
    </form>
  );
}
