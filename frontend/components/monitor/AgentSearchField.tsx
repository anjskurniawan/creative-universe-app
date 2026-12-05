"use client";

import { useRef, useState } from "react";
import { focusRing } from "./focusRing";
import { SidebarTooltipAnchor } from "./sidebar/SidebarControls";
import typography from "./Typography.module.css";
import magnifier from "./agents-roster/search-magnifier.svg";
import clear from "./agents-roster/search-clear.svg";

export type AgentSearchFieldState = "Idle" | "Focused" | "Disabled";
export type AgentSearchFieldProps = {
  query: string;
  onChange: (query: string) => void;
  label?: string;
  placeholder?: string;
  clearLabel?: string;
  state?: AgentSearchFieldState;
  appearance?: "light" | "dark";
  fill?: boolean;
};

type SearchGlyphProps = { appearance?: "light" | "dark" };

function SearchGlyph({ asset, color }: { asset: string; color: string }) {
  return <span aria-hidden="true" className={`pointer-events-none block h-[15px] w-4 shrink-0 bg-current mask-contain mask-no-repeat ${color}`} style={{ maskImage: `url(${asset})` }} />;
}

// FigCraft Monitor: search glyph masters 9847 and 9849. Interaction belongs to the field.
export function AgentSearchFieldMagnifier({ appearance = "light" }: SearchGlyphProps) {
  return <SearchGlyph asset={magnifier.src} color={appearance === "dark" ? "text-white" : "text-black"} />;
}

export function AgentSearchFieldClear({ appearance = "light" }: SearchGlyphProps) {
  return <SearchGlyph asset={clear.src} color={appearance === "dark" ? "text-[#8a8a8a]" : "text-[#727272]"} />;
}

// FigCraft Monitor: 9844 / 9881 / 9884 are the field's idle, disabled and focused surface layers.
export function SearchFieldBackground({ state, dark = false, overlay = false }: { state: AgentSearchFieldState; dark?: boolean; overlay?: boolean }) {
  return (
    <span aria-hidden="true" className={`pointer-events-none block rounded-full ${overlay ? "absolute inset-0" : "relative h-9 w-full"}`}>
      <span className={`absolute inset-0 rounded-full ${dark ? "" : state === "Disabled" ? "shadow-[0_0_0_1px_rgba(0,0,0,0.04)]" : "shadow-[0_0_0_1px_rgba(0,0,0,0.08)]"}`} />
      {state === "Focused" && <span className="absolute inset-0 rounded-full shadow-[0_0_0_1px_rgba(0,122,255,0.15),0_0_0_3.5px_rgba(0,122,255,0.25)]" />}
      <span className={`absolute inset-0 rounded-full ${dark ? "bg-white/10" : "bg-white"} ${state === "Disabled" ? "opacity-50" : ""}`} />
    </span>
  );
}

// FigCraft Monitor: AgentSearchField (9871). Value determines Empty/Filled.
export function AgentSearchField({ query, onChange, label = "Cari agent", placeholder = "Search by name…", clearLabel = "Hapus pencarian", state, appearance = "light", fill = false }: AgentSearchFieldProps) {
  const input = useRef<HTMLInputElement>(null);
  const [focused, setFocused] = useState(false);
  const disabled = state === "Disabled";
  const visualState = disabled ? "Disabled" : focused || state === "Focused" ? "Focused" : "Idle";
  const dark = appearance === "dark";

  return (
    <div data-state={visualState} data-content={query ? "Filled" : "Empty"} className={`${typography.typography} relative flex h-9 w-full min-w-0 items-center gap-0.5 pr-2 pl-2.5 ${fill ? "" : "max-w-[240px]"} ${dark ? "text-[#f5f5f5]" : "text-[#1a1a1a]"}`}
      onFocus={() => setFocused(true)} onBlur={(event) => { if (!event.currentTarget.contains(event.relatedTarget)) setFocused(false); }}>
      <SearchFieldBackground state={visualState} dark={dark} overlay />
      <span className="relative"><AgentSearchFieldMagnifier appearance={appearance} /></span>
      <input ref={input} aria-label={label} disabled={disabled} placeholder={placeholder} value={query} onChange={(event) => onChange(event.target.value)} className="relative h-full min-w-0 flex-1 bg-transparent text-[13px] leading-4 font-medium caret-[#007aff] placeholder:text-current focus:outline-none disabled:cursor-not-allowed" />
      {query && !disabled ? (
        <SidebarTooltipAnchor tooltip={clearLabel} placement="below-end" className="relative shrink-0">
          {() => <button aria-label={clearLabel} type="button" onClick={() => { onChange(""); input.current?.focus(); }} className={`relative grid h-7 w-4 place-items-center rounded-full ${focusRing}`}><AgentSearchFieldClear appearance={appearance} /></button>}
        </SidebarTooltipAnchor>
      ) : <span aria-hidden="true" className="w-4 shrink-0" />}
    </div>
  );
}
