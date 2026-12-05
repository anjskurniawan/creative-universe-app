"use client";

import Image from "next/image";
import { useId, useState, type Ref } from "react";

export type InputFormState = "Default" | "Focus" | "Filled" | "FilledFocus" | "Error";

export function InputForm({ kind = "Text", label, value, onChange, error, previewState, previewVisibility, inputRef }: {
  kind?: "Text" | "Password";
  label: string;
  value: string;
  onChange: (value: string) => void;
  error?: string;
  previewState?: InputFormState;
  previewVisibility?: "Hidden" | "Visible";
  inputRef?: Ref<HTMLInputElement>;
}) {
  const id = useId();
  const [focused, setFocused] = useState(false);
  const [visible, setVisible] = useState(previewVisibility === "Visible");
  const password = kind === "Password";
  const state = previewState ?? (error ? "Error" : focused ? (value ? "FilledFocus" : "Focus") : value ? "Filled" : "Default");
  const active = state === "Focus" || state === "FilledFocus";
  const invalid = state === "Error";
  return <div>
    <div data-state={state} className={`relative flex h-10 w-full items-center rounded border bg-white ${invalid ? "border-[#a32424]" : "border-[#c3c3c3]"}`}>
      <label htmlFor={id} className={`pointer-events-none absolute ${state === "Default" ? "left-2 text-sm leading-5 font-light text-[#626262]" : `-top-2 left-1 bg-white px-1 text-xs leading-[14px] ${invalid ? "text-[#a32424]" : active ? "text-[#155bb5]" : "text-[#626262]"}`}`}>{label}</label>
      <input id={id} ref={inputRef} type={password && !visible ? "password" : "text"} autoComplete={password ? "current-password" : "username"} autoCapitalize="none" spellCheck={false} required
        value={value} onChange={(event) => onChange(event.target.value)} onFocus={() => setFocused(true)} onBlur={() => setFocused(false)} aria-invalid={invalid || undefined} aria-describedby={error ? `${id}-error` : undefined}
        className={`h-full min-w-0 flex-1 px-2 text-sm leading-5 text-[#171717] outline-none ${password ? "pr-10" : ""}`} />
      {(active || focused) && <span aria-hidden="true" className="pointer-events-none absolute inset-x-px bottom-0 h-0.5 rounded-sm bg-[#2262bf]" />}
      {password && <button type="button" className="absolute right-0 grid size-10 cursor-pointer place-items-center rounded focus-visible:-outline-offset-2 focus-visible:outline-2 focus-visible:outline-[#2262bf]" aria-label={visible ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"}
        onMouseDown={(event) => event.preventDefault()} onClick={() => setVisible(!visible)}>
        <Image src={visible ? "/login/hide-password.svg" : "/login/show-password.svg"} width={40} height={40} alt="" unoptimized />
      </button>}
    </div>
    {error && <p role="alert" id={`${id}-error`} className="mt-1 text-[13px] leading-[18px] font-semibold text-[#a32424]">{error}</p>}
  </div>;
}
