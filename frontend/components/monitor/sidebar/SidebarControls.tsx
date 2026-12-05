"use client";

import Link from "next/link";
import { useEffect, useId, useRef, useState, type ComponentType, type ReactNode } from "react";
import {
  SidebarBrandMark, SidebarFocusRing, SidebarGatewayConnectingIcon, SidebarGatewayOfflineIcon,
  SidebarGatewayOnlineIcon, SidebarNotificationCount, SidebarToggleIcon, SidebarToggleMutedIcon,
  SidebarTooltip, SidebarUnreadDot,
} from "./SidebarPrimitives";
import css from "./Sidebar.module.css";

export type SidebarItemState = "Inactive" | "Active" | "Hover" | "Disabled";
export type SidebarGatewayState = "Online" | "Offline" | "Connecting";
type TextState = "Default" | "Emphasized";
type SidebarItemProps = {
  label: string;
  icon: ComponentType;
  activeIcon?: ComponentType;
  state?: SidebarItemState;
  unread?: boolean;
  unreadCount?: number;
  tooltip?: string;
  focusVisible?: boolean;
  href?: string;
  onSelect?: () => void;
  controlsId?: string;
  expanded?: boolean;
};

export function SidebarBrand({ title, subtitle, state = "Default" }: { title: string; subtitle: string; state?: "Default" | "Muted" }) {
  return <div className={css.brand} data-state={state}><SidebarBrandMark /><div><p>{title}</p><p>{subtitle}</p></div></div>;
}

export function SidebarSectionHeader({ children, state = "Default" }: { children: ReactNode; state?: TextState }) {
  return <p className={css.sectionHeader} data-state={state}>{children}</p>;
}

export function SidebarEnvironmentLabel({ children, state = "Default" }: { children: ReactNode; state?: TextState }) {
  return <p className={css.environment} data-state={state}>{children}</p>;
}

export function SidebarTooltipAnchor({ tooltip, describes = false, placement = "right", className, children }: {
  tooltip?: string;
  describes?: boolean;
  placement?: "right" | "below-start" | "below-end";
  className?: string;
  children: (descriptionId: string | undefined) => ReactNode;
}) {
  const tooltipId = useId();
  const [hovered, setHovered] = useState(false);
  const [focused, setFocused] = useState(false);
  const [dismissed, setDismissed] = useState(false);
  const hoverTimer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
  const open = Boolean(tooltip && !dismissed && (hovered || focused));
  useEffect(() => () => clearTimeout(hoverTimer.current), []);
  useEffect(() => {
    if (!open) return;
    function dismiss(event: KeyboardEvent) {
      if (event.key === "Escape") setDismissed(true);
    }
    window.addEventListener("keydown", dismiss);
    return () => window.removeEventListener("keydown", dismiss);
  }, [open]);

  function startHover(pointerType: string) {
    if (!tooltip || pointerType === "touch") return;
    setDismissed(false);
    clearTimeout(hoverTimer.current);
    hoverTimer.current = setTimeout(() => setHovered(true), 600);
  }

  return (
    <div className={className ? `${css.itemHost} ${className}` : css.itemHost} data-tooltip-open={open || undefined} data-tooltip-placement={placement}
      onPointerEnter={(event) => startHover(event.pointerType)}
      onPointerLeave={() => { clearTimeout(hoverTimer.current); setHovered(false); }}
      onFocus={(event) => { setDismissed(false); setFocused(event.target.matches(":focus-visible")); }}
      onBlur={(event) => { if (!event.currentTarget.contains(event.relatedTarget)) setFocused(false); }}>
      {children(open && describes ? tooltipId : undefined)}
      {tooltip && <SidebarTooltip id={tooltipId}>{tooltip}</SidebarTooltip>}
    </div>
  );
}

function SidebarItem({ label, icon, activeIcon, state = "Inactive", unread = false, unreadCount = unread ? 1 : 0, tooltip, focusVisible, href, onSelect, controlsId, expanded, rail }: SidebarItemProps & { rail: boolean }) {
  const disabled = state === "Disabled";
  const Glyph = state === "Active" ? activeIcon ?? icon : icon;
  const description = tooltip ?? (rail ? label : undefined);
  const contents = <><Glyph />{!rail && <span className={css.itemLabel}>{label}</span>}{rail ? unreadCount > 0 && <SidebarUnreadDot /> : <SidebarNotificationCount count={unreadCount} />}<SidebarFocusRing visible={focusVisible && !disabled} /></>;
  const attrs = { className: rail ? css.railItem : css.listItem, "data-state": state, "aria-current": (state === "Active" ? "page" : undefined) as "page" | undefined, "aria-label": rail ? `${label}${unreadCount > 0 ? `, ${unreadCount} unread` : ""}` : undefined, "aria-controls": controlsId, "aria-expanded": expanded };
  return (
    <SidebarTooltipAnchor tooltip={description} describes={description !== label}>
      {(descriptionId) => !disabled && href
        ? <Link {...attrs} aria-describedby={descriptionId} href={href} onClick={onSelect}>{contents}</Link>
        : onSelect || disabled
          ? <button {...attrs} aria-describedby={descriptionId} type="button" disabled={disabled} onClick={onSelect}>{contents}</button>
          : <span {...attrs} aria-describedby={descriptionId}>{contents}</span>}
    </SidebarTooltipAnchor>
  );
}

// FigCraft Monitor / Sidebar: sets 6277 and 6283. Focus and unread are independent of selection.
export function SidebarListItem(props: SidebarItemProps) { return <SidebarItem {...props} rail={false} />; }
export function SidebarRailItem(props: SidebarItemProps) { return <SidebarItem {...props} rail />; }

export function SidebarExpandButton({ label = "Expand sidebar", state = "Default", focusVisible, onClick, controlsId }: {
  label?: string; state?: "Default" | "Hover" | "Disabled"; focusVisible?: boolean; onClick?: () => void; controlsId?: string;
}) {
  return (
    <SidebarTooltipAnchor tooltip={label}>
      {() => <button type="button" aria-label={label} aria-expanded={false} aria-controls={controlsId} className={css.expand} data-state={state} disabled={state === "Disabled"} onClick={onClick}>{state === "Disabled" ? <SidebarToggleMutedIcon /> : <SidebarToggleIcon />}<SidebarFocusRing visible={focusVisible && state !== "Disabled"} /></button>}
    </SidebarTooltipAnchor>
  );
}

const gatewayLabels: Record<SidebarGatewayState, string> = { Online: "Gateway online", Offline: "Gateway offline", Connecting: "Connecting…" };
const gatewayIcons = { Online: SidebarGatewayOnlineIcon, Offline: SidebarGatewayOfflineIcon, Connecting: SidebarGatewayConnectingIcon };

export function SidebarGatewayStatus({ state, label = gatewayLabels[state] }: { state: SidebarGatewayState; label?: string }) {
  return <span className={css.gateway} data-state={state}><span aria-hidden="true" className={css.gatewayDot} />{label}</span>;
}

export function SidebarRailGatewayStatus({ state, label = gatewayLabels[state] }: { state: SidebarGatewayState; label?: string }) {
  const Glyph = gatewayIcons[state];
  return <SidebarTooltipAnchor tooltip={label}>
    {() => <span className={css.railGateway} data-state={state} role="img" aria-label={label}><Glyph /></span>}
  </SidebarTooltipAnchor>;
}
