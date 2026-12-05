import { SettingsFieldGroup, SettingsValueRow } from "./SettingsFields";
import type { MonitorConnectionInformation } from "./types";

// FigCraft Monitor: SettingsConnectionInformation 10451 / instance 10578.
export function SettingsConnectionInformation({ values = {} }: { values?: MonitorConnectionInformation }) {
  return (
    <SettingsFieldGroup title="Connection Information" readOnly>
      <SettingsValueRow label="Gateway status" value={values.gatewayStatus} />
      <SettingsValueRow label="Gateway endpoint" value={values.gatewayEndpoint} />
      <SettingsValueRow label="Environment" value={values.environment} />
      <SettingsValueRow label="Data source" value={values.dataSource} />
      <SettingsValueRow label="Monitoring mode" value={values.monitoringMode} />
      <SettingsValueRow label="Last successful synchronization" value={values.lastSuccessfulSynchronization} />
    </SettingsFieldGroup>
  );
}
