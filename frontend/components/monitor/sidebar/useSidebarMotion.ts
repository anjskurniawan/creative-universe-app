import { useEffect, useLayoutEffect, useRef } from "react";
import type { SidebarState } from "./Sidebar";
import css from "./Sidebar.module.css";

const motionPreference = "(prefers-reduced-motion: reduce)";
const sidebarTiming = { duration: 240, easing: "cubic-bezier(.2, .75, .25, 1)" } as const;
const labelTiming = { duration: 150, delay: 45, easing: "ease-out", fill: "backwards" } as const;

function readRows(surface: HTMLElement) {
  return Array.from(surface.querySelectorAll<HTMLElement>("[data-sidebar-motion-row]"), (row) => ({
    row,
    key: row.dataset.sidebarMotionRow!,
    rect: (row.querySelector(`.${css.glyph}`) ?? row).getBoundingClientRect(),
  }));
}

function readShell(surface: HTMLElement) {
  const { paddingInlineStart, paddingInlineEnd } = getComputedStyle(surface);
  return { width: `${surface.getBoundingClientRect().width}px`, paddingInlineStart, paddingInlineEnd };
}

function snapshot(surface: HTMLElement) {
  return { shell: readShell(surface), rows: new Map(readRows(surface).map(({ key, rect }) => [key, rect])) };
}

export function useSidebarMotion(state: SidebarState) {
  const surface = useRef<HTMLElement>(null);
  const pending = useRef<ReturnType<typeof snapshot> | null>(null);
  const animations = useRef<Animation[]>([]);

  function captureMotion() {
    // Capture what is currently painted so reversing mid-flight doesn't jump.
    pending.current = surface.current && !window.matchMedia(motionPreference).matches ? snapshot(surface.current) : null;
  }

  useLayoutEffect(() => {
    animations.current.forEach((animation) => animation.cancel());
    animations.current = [];
    const before = pending.current;
    pending.current = null;
    const panel = surface.current;
    if (!before || !panel || window.matchMedia(motionPreference).matches || !panel.animate) return;

    const shell = panel.animate([before.shell, readShell(panel)], sidebarTiming);
    shell.currentTime = 0;
    animations.current.push(shell);

    // Measure the new layout with the shell held at its starting size. The rows
    // then animate their position independently as the shell changes width.
    for (const { row, key, rect } of readRows(panel)) {
      const previous = before.rows.get(key);
      if (!previous) continue;
      const x = previous.left - rect.left;
      const y = previous.top - rect.top;
      if (Math.hypot(x, y) < 0.5) continue;
      animations.current.push(row.animate([
        { transform: `translate(${x}px, ${y}px)` },
        { transform: "none" },
      ], sidebarTiming));
    }

    if (state === "Expanded") {
      const labels = panel.querySelectorAll(`.${css.brand} > div, .${css.sectionHeader}, .${css.itemLabel}, .${css.count}, .${css.connection}`);
      for (const label of labels) {
        animations.current.push(label.animate([
          { opacity: 0, transform: "translateX(-4px)" },
          { opacity: 1, transform: "none" },
        ], labelTiming));
      }
    }
  }, [state]);

  useEffect(() => {
    const preference = window.matchMedia(motionPreference);
    const stopAnimations = () => {
      animations.current.forEach((animation) => animation.cancel());
      animations.current = [];
    };
    const onPreferenceChange = (event: MediaQueryListEvent) => {
      if (event.matches) stopAnimations();
    };
    preference.addEventListener("change", onPreferenceChange);
    return () => {
      preference.removeEventListener("change", onPreferenceChange);
      stopAnimations();
    };
  }, []);

  return { surface, captureMotion };
}
