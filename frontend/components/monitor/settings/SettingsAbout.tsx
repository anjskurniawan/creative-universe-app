import { SettingsFieldGroup, SettingsValueRow } from "./SettingsFields";
import type { MonitorAboutInformation } from "./types";

// FigCraft Monitor: SettingsAbout 10456 / instance 10601.
export function SettingsAbout({ values = {} }: { values?: MonitorAboutInformation }) {
  return (
    <SettingsFieldGroup title="About" readOnly>
      <SettingsValueRow label="Application version" value={values.applicationVersion} />
      <SettingsValueRow label="Hermes version" value={values.hermesVersion} />
      <SettingsValueRow label="Environment information" value={values.environmentInformation} />
    </SettingsFieldGroup>
  );
}
