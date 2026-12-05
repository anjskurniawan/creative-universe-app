"use client";

import { useEffect, useRef, useState, type FormEvent } from "react";
import { Dialog, DialogPanel, DialogTitle } from "@headlessui/react";
import { InputForm } from "./InputForm";
import { LoginButton, LoginHeader, LoginSupport } from "./LoginControls";

const steps = {
  username: { heading: "Masuk", description: "Gunakan akun PastiSukses Anda.", label: "Username", action: "Berikutnya" },
  password: { heading: "Masukkan kata sandi", description: "Gunakan kata sandi akun PastiSukses Anda.", label: "Kata sandi", action: "Masuk" },
} as const;

export function LoginForm() {
  const [step, setStep] = useState<keyof typeof steps>("username");
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");
  const [help, setHelp] = useState<"recovery" | "support" | null>(null);
  const input = useRef<HTMLInputElement>(null);
  const moved = useRef(false);
  const isPassword = step === "password";
  const copy = steps[step];

  useEffect(() => {
    if (moved.current) input.current?.focus();
  }, [step]);

  function changeStep(next: keyof typeof steps) {
    moved.current = true;
    setError("");
    setNotice("");
    setPassword("");
    setStep(next);
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!isPassword) {
      if (!username.trim()) {
        setError("Masukkan username Anda.");
        input.current?.focus();
      } else {
        changeStep("password");
      }
    } else if (!password) {
      setError("Masukkan kata sandi Anda.");
      input.current?.focus();
    } else {
      setPassword("");
      setNotice("Autentikasi belum terhubung. Tidak ada data yang dikirim.");
    }
  }

  return <section aria-labelledby="login-heading" data-login-step={step} className="min-h-[424px] w-full max-w-[427px] rounded-xl bg-white p-6 min-[400px]:p-10">
    <LoginHeader heading={copy.heading} description={copy.description} onBack={isPassword ? () => changeStep("username") : undefined} />
    <form noValidate onSubmit={submit} className="pt-8">
      <InputForm key={step} kind={isPassword ? "Password" : "Text"} label={copy.label} inputRef={input} error={error} value={isPassword ? password : username} onChange={(value) => {
        if (isPassword) setPassword(value); else setUsername(value);
        setError(""); setNotice("");
      }} />
      {!isPassword && <div className="pt-3 text-sm leading-[18px]">
        <button type="button" onClick={() => setHelp("recovery")} className="cursor-pointer rounded-sm font-bold text-[#155bb5] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2262bf]">Lupa nama pengguna Anda</button>
      </div>}
      <div className="pt-8"><LoginButton type="submit" label={copy.action} /></div>
      {notice && <p role="status" className="mt-3 text-sm leading-5 text-[#545454]">{notice}</p>}
    </form>
    <LoginSupport onHelp={() => setHelp("support")} />
    <Dialog open={help !== null} onClose={() => setHelp(null)} className="relative z-50 font-['Segoe_UI',Arial,sans-serif]">
      <div className="fixed inset-0 bg-black/30" aria-hidden="true" />
      <div className="fixed inset-0 grid place-items-center p-4">
        <DialogPanel className="w-full max-w-sm rounded-xl bg-white p-6 text-[#171717] shadow-xl">
          <DialogTitle className="text-lg font-bold">{help === "recovery" ? "Lupa nama pengguna" : "Pusat Bantuan"}</DialogTitle>
          <p className="mt-2 text-sm text-[#545454]">{help === "recovery" ? "Pemulihan akun belum terhubung di halaman ini." : "Layanan bantuan belum terhubung di halaman ini."}</p>
          <div className="mt-5"><LoginButton label="Tutup" onClick={() => setHelp(null)} /></div>
        </DialogPanel>
      </div>
    </Dialog>
  </section>;
}
