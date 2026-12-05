"use client";

import { SettingsAppearanceControls } from "./SettingsControls";
import { SettingsFieldGroup } from "./SettingsFields";
import type { SettingsEditableProps } from "./types";

// FigCraft Monitor: SettingsAppearance 10443 / instance 10546.
export function SettingsAppearance(props: SettingsEditableProps) {
  return (
    <SettingsFieldGroup title="Appearance">
      <SettingsAppearanceControls {...props} layout="rows" />
    </SettingsFieldGroup>
  );
}
