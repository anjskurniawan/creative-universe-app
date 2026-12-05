"use client";

import { useId, useLayoutEffect, useRef, type ComponentType } from "react";
import typography from "../Typography.module.css";
import css from "./Sidebar.module.css";
import { useSidebarMotion } from "./useSidebarMotion";
import { SidebarBrandMark, SidebarEnvironmentIcon, SidebarProjectIcon, SidebarToggleIcon } from "./SidebarPrimitives";
import { SidebarBrand, SidebarEnvironmentLabel, SidebarExpandButton, SidebarGatewayStatus, SidebarListItem, SidebarRailGatewayStatus, SidebarRailItem, SidebarSectionHeader, SidebarTooltipAnchor, type SidebarGatewayState, type SidebarItemState } from "./SidebarControls";

export type SidebarState = "Expanded" | "Collapsed";
export type SidebarAppearance = "Light" | "Dark";
export type SidebarNavigationItem = {
  id: string;
  label: string;
  icon: ComponentType;
  activeIcon?: ComponentType;
  href?: string;
  onSelect?: () => void;
  state?: SidebarItemState;
  unread?: boolean;
  unreadCount?: number;
  tooltip?: string;
};

export type SidebarProps = {
  state?: SidebarState;
  appearance?: SidebarAppearance;
  brandTitle: string;
  brandSubtitle: string;
  navigation: readonly SidebarNavigationItem[];
  activeId?: string;
  project: string;
  gatewayState: SidebarGatewayState;
  gatewayLabel?: string;
  environment: string;
  onStateChange?: (state: SidebarState) => void;
};

// FigCraft Monitor / Sidebar, set 6378: Expanded 6284 and Collapsed 6297.
export function Sidebar({ state = "Expanded", appearance = "Light", brandTitle, brandSubtitle, navigation, activeId, project, gatewayState, gatewayLabel, environment, onStateChange }: SidebarProps) {
  const rail = state === "Collapsed";
  const contentId = useId();
  const Item = rail ? SidebarRailItem : SidebarListItem;
  const { surface, captureMotion } = useSidebarMotion(state);
  const toggleHost = useRef<HTMLDivElement>(null);
  const restoreToggleFocus = useRef(false);

  useLayoutEffect(() => {
    if (!restoreToggleFocus.current) return;
    restoreToggleFocus.current = false;
    toggleHost.current?.querySelector("button")?.focus({ preventScroll: true });
  }, [state]);

  function toggleSidebar() {
    if (!onStateChange) return;
    restoreToggleFocus.current = Boolean(toggleHost.current?.querySelector("button:focus-visible"));
    captureMotion();
    onStateChange(rail ? "Expanded" : "Collapsed");
  }

  return (
    <aside ref={surface} aria-label={`${brandTitle} ${brandSubtitle}`} className={`${typography.typography} ${css.surface}`} data-state={state} data-appearance={appearance}>
      <div className={rail ? css.railTop : css.top} id={contentId}>
        {rail ? <SidebarBrandMark /> : <SidebarBrand title={brandTitle} subtitle={brandSubtitle} />}
        {rail && <div className={css.divider} aria-hidden="true" />}
        <nav aria-label="Workspace" className={rail ? css.railMenu : undefined}>
          {!rail && <SidebarSectionHeader>Workspace</SidebarSectionHeader>}
          {navigation.map(({ id, state: itemState, ...item }) => (
            <div key={id} data-sidebar-motion-row={`workspace:${id}`}>
              <Item {...item} state={itemState ?? (id === activeId ? "Active" : "Inactive")} />
            </div>
          ))}
        </nav>
        {rail && <div className={css.divider} aria-hidden="true" />}
        <div aria-label="Project" className={rail ? css.railProject : undefined}>
          {!rail && <SidebarSectionHeader>Project</SidebarSectionHeader>}
          <div data-sidebar-motion-row="project"><Item label={project} icon={SidebarProjectIcon} state="Active" /></div>
        </div>
      </div>
      <div className={rail ? css.railFooter : css.footer}>
        <div ref={toggleHost}>
          {rail ? <SidebarExpandButton controlsId={contentId} onClick={toggleSidebar} state={onStateChange ? "Default" : "Disabled"} /> : <SidebarListItem label="Collapse sidebar" icon={SidebarToggleIcon} controlsId={contentId} expanded onSelect={toggleSidebar} state={onStateChange ? "Inactive" : "Disabled"} />}
        </div>
        <div className={css.divider} aria-hidden="true" />
        {rail ? <>
          <SidebarRailGatewayStatus state={gatewayState} label={gatewayLabel} />
          <SidebarTooltipAnchor tooltip={environment}>
            {() => <span className={css.railEnvironment} role="img" aria-label={environment}><SidebarEnvironmentIcon /></span>}
          </SidebarTooltipAnchor>
        </> : <div className={css.connection}><SidebarGatewayStatus state={gatewayState} label={gatewayLabel} /><SidebarEnvironmentLabel>{environment}</SidebarEnvironmentLabel></div>}
      </div>
    </aside>
  );
}
