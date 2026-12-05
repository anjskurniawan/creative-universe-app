"use client";

import typography from "../Typography.module.css";
import { SettingsPrimaryAction, SettingsSecondaryAction } from "./SettingsActions";

export type SettingsPreferencesProps = {
  onReset: () => void;
  onSave?: () => void;
  saveDisabled?: boolean;
  resetDisabled?: boolean;
};

// FigCraft Monitor: SettingsPreferences 10413 / instance 10424. With no onSave, submits its surrounding form.
export function SettingsPreferences({ onReset, onSave, saveDisabled, resetDisabled }: SettingsPreferencesProps) {
  return (
    <div role="group" aria-label="Preferences" className={`${typography.typography} flex min-h-[66px] w-full max-w-[620px] flex-wrap items-center justify-between gap-x-4 gap-y-2 rounded-xl bg-[#ededef] px-4 py-2 text-[13px] leading-4 text-[#242424]`}>
      <span className="font-semibold">Preferences</span>
      <div className="flex flex-wrap items-center gap-3">
        <SettingsSecondaryAction label="Reset to default" onClick={onReset} disabled={resetDisabled} />
        <SettingsPrimaryAction label="Save preferences" type={onSave ? "button" : "submit"} onClick={onSave} disabled={saveDisabled} />
      </div>
    </div>
  );
}
