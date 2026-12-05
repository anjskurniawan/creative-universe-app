"use client";

import { SettingsGeneralControls } from "./SettingsControls";
import { SettingsFieldGroup } from "./SettingsFields";
import type { SettingsEditableProps } from "./types";

// FigCraft Monitor: SettingsGeneral 10439 / instance 10527.
export function SettingsGeneral(props: SettingsEditableProps) {
  return (
    <SettingsFieldGroup title="General">
      <SettingsGeneralControls {...props} layout="rows" />
    </SettingsFieldGroup>
  );
}
