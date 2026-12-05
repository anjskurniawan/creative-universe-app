export type MonitorPreferences = {
  applicationName: string;
  language: string;
  timezone: string;
  dateFormat: string;
  timeFormat: string;
  theme: string;
  displayDensity: string;
  sidebarState: string;
  autoRefresh: boolean;
  refreshInterval: string;
  agentFilter: string;
  taskHistoryFilter: string;
  rowsPerPage: string;
};

type ChoiceKey = Exclude<keyof MonitorPreferences, "applicationName" | "autoRefresh">;
export type MonitorPreferenceChoices = Partial<Record<ChoiceKey, readonly string[]>>;

export type SettingsEditableProps = {
  value: MonitorPreferences;
  onChange: <K extends keyof MonitorPreferences>(key: K, value: MonitorPreferences[K]) => void;
  choices?: MonitorPreferenceChoices;
};

export type MonitorConnectionInformation = {
  gatewayStatus?: string | null;
  gatewayEndpoint?: string | null;
  environment?: string | null;
  dataSource?: string | null;
  monitoringMode?: string | null;
  lastSuccessfulSynchronization?: string | null;
};

export type MonitorAboutInformation = {
  applicationVersion?: string | null;
  hermesVersion?: string | null;
  environmentInformation?: string | null;
};

// The Light specimen's starting preferences, not readings from Hermes runtime.
export const defaultMonitorPreferences: Readonly<MonitorPreferences> = {
  applicationName: "Hermes Monitor",
  language: "English",
  timezone: "Asia/Jakarta (UTC+07:00)",
  dateFormat: "YYYY-MM-DD",
  timeFormat: "24-hour",
  theme: "Dark",
  displayDensity: "Comfortable",
  sidebarState: "Expanded",
  autoRefresh: true,
  refreshInterval: "5 seconds",
  agentFilter: "All agents",
  taskHistoryFilter: "All statuses",
  rowsPerPage: "10 rows",
};

// Runtime choices are caller-overridable; the specimen only shows selected values.
export const defaultMonitorPreferenceChoices: Readonly<Record<ChoiceKey, readonly string[]>> = {
  language: ["English", "Bahasa Indonesia"],
  timezone: ["Asia/Jakarta (UTC+07:00)", "UTC"],
  dateFormat: ["YYYY-MM-DD", "DD/MM/YYYY", "MM/DD/YYYY"],
  timeFormat: ["24-hour", "12-hour"],
  theme: ["Light", "Dark", "System"],
  displayDensity: ["Comfortable", "Compact"],
  sidebarState: ["Expanded", "Collapsed"],
  refreshInterval: ["5 seconds", "10 seconds", "15 seconds", "30 seconds", "60 seconds"],
  agentFilter: ["All agents", "Online", "Offline"],
  taskHistoryFilter: ["All statuses", "Queued", "Running", "Review", "Blocked", "Closed"],
  rowsPerPage: ["10 rows", "25 rows", "50 rows", "100 rows"],
};
