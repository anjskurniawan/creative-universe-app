"use client";

import { SettingsMonitoringControls } from "./SettingsControls";
import { SettingsFieldGroup } from "./SettingsFields";
import type { SettingsEditableProps } from "./types";

// FigCraft Monitor: SettingsMonitoring 10447 / instance 10559.
export function SettingsMonitoring(props: SettingsEditableProps) {
  return (
    <SettingsFieldGroup title="Monitoring">
      <SettingsMonitoringControls {...props} layout="rows" />
    </SettingsFieldGroup>
  );
}
