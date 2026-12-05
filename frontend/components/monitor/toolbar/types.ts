export type BreadcrumbProps = { parentLabel: string; currentLabel: string };
export type ButtonState = "Default" | "Hover" | "Pressed" | "Disabled";
export type RefreshState = ButtonState | "Refreshing" | "Error";
export type ConnectionState = "Online" | "Connecting" | "Offline";
