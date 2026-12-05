import { useGSAP } from "@gsap/react";
import gsap from "gsap";
import { useRef } from "react";
import type { SidebarState } from "./Sidebar";
import css from "./Sidebar.module.css";

gsap.registerPlugin(useGSAP);

const motionPreference = "(prefers-reduced-motion: reduce)";
const sidebarTiming = { duration: 0.24, ease: "power3.out" };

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

  function captureMotion() {
    // Capture the painted position before an in-flight transition is reverted.
    pending.current = surface.current && !window.matchMedia(motionPreference).matches ? snapshot(surface.current) : null;
  }

  useGSAP(() => {
    const before = pending.current;
    pending.current = null;
    const panel = surface.current;
    const preference = window.matchMedia(motionPreference);
    if (!before || !panel || preference.matches) return;

    const motion = gsap.context(() => {
      const after = readShell(panel);
      const timeline = gsap.timeline();
      timeline.fromTo(panel, before.shell, { ...after, ...sidebarTiming }, 0);
      timeline.progress(0);

      for (const { row, key, rect } of readRows(panel)) {
        const previous = before.rows.get(key);
        if (!previous) continue;
        const x = previous.left - rect.left;
        const y = previous.top - rect.top;
        if (Math.hypot(x, y) < 0.5) continue;
        timeline.fromTo(row, { x, y }, { x: 0, y: 0, ...sidebarTiming }, 0);
      }

      if (state === "Expanded") {
        const labels = panel.querySelectorAll(`.${css.brand} > div, .${css.sectionHeader}, .${css.itemLabel}, .${css.count}, .${css.connection}`);
        timeline.fromTo(labels, { opacity: 0, x: -4 }, { opacity: 1, x: 0, duration: 0.15, ease: "power1.out" }, 0.045);
      }

      // Remove transient inline styles so the final layout remains CSS-driven.
      timeline.set(panel, { clearProps: "width,paddingInlineStart,paddingInlineEnd" });
      timeline.set(panel.querySelectorAll("[data-sidebar-motion-row]"), { clearProps: "transform" });
      if (state === "Expanded") {
        timeline.set(panel.querySelectorAll(`.${css.brand} > div, .${css.sectionHeader}, .${css.itemLabel}, .${css.count}, .${css.connection}`), { clearProps: "opacity,transform" });
      }
    }, panel);

    function onPreferenceChange(event: MediaQueryListEvent) {
      if (event.matches) motion.revert();
    }
    preference.addEventListener("change", onPreferenceChange);
    return () => {
      preference.removeEventListener("change", onPreferenceChange);
      motion.revert();
    };
  }, { dependencies: [state], scope: surface, revertOnUpdate: true });

  return { surface, captureMotion };
}
