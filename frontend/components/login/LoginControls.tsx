import Image from "next/image";
import type { ComponentPropsWithoutRef } from "react";

const focus = "focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2262bf]";

export function CreaLogo() {
  return <Image src="/login/crea.svg" alt="Creative Universe" width={22} height={24} unoptimized />;
}

export function LoginHeader({ heading, description, onBack }: { heading: string; description: string; onBack?: () => void }) {
  return <header className="text-center">
    <div className="relative flex justify-center pb-8">
      {onBack && <button type="button" onClick={onBack} aria-label="Kembali ke username" className={`absolute left-0 top-0 grid size-6 cursor-pointer place-items-center rounded-sm ${focus}`}>
        <Image src="/login/back.svg" width={18} height={17} alt="" unoptimized />
      </button>}
      <CreaLogo />
    </div>
    <h1 id="login-heading" className="text-2xl leading-8 font-bold text-[#171717]">{heading}</h1>
    <p className="pt-3 text-sm leading-5 text-[#545454]">{description}</p>
  </header>;
}

export type LoginButtonState = "Default" | "Hover" | "Pressed" | "FocusVisible" | "Loading" | "Disabled" | "Retry";

export function LoginButton({ label, state = "Default", disabled, type = "button", ...props }: { label: string; state?: LoginButtonState } & Omit<ComponentPropsWithoutRef<"button">, "children" | "className">) {
  const unavailable = disabled || state === "Disabled";
  return <button {...props} type={type} disabled={unavailable || state === "Loading"} aria-busy={state === "Loading" || undefined} data-state={state}
    className={`flex h-10 w-full items-center justify-between gap-2.5 rounded px-5 text-left text-sm leading-5 font-bold ${focus} ${unavailable ? "bg-[#eaeaea] text-[#545454]" : "bg-[#080808] text-white enabled:cursor-pointer enabled:hover:bg-[#262626] enabled:active:bg-[#404040] data-[state=Hover]:bg-[#262626] data-[state=Pressed]:bg-[#404040] data-[state=FocusVisible]:outline-2 data-[state=FocusVisible]:outline-offset-2 data-[state=FocusVisible]:outline-[#2262bf]"}`}>
    <span>{label}</span>
    <Image src={state === "Loading" ? "/login/spinner.svg" : "/login/arrow-up-right.svg"} alt="" width={11} height={11} unoptimized className={unavailable ? "brightness-[.35]" : ""} />
  </button>;
}

export function LoginSupport({ onHelp }: { onHelp: () => void }) {
  return <p className="pt-8 text-center text-sm leading-[18px] text-[#545454]">Mengalami Kesulitan?{" "}
    <button type="button" onClick={onHelp} className={`cursor-pointer rounded-sm font-bold text-[#155bb5] hover:underline ${focus}`}>Pusat Bantuan</button>
  </p>;
}
