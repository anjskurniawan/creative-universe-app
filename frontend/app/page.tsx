import type { Metadata } from "next";
import { EditorialPanel, LoginForm } from "@/components/login";

export const metadata: Metadata = { title: "Masuk | Creative Universe" };

export default function Home() {
  return <main lang="id" className="grid min-h-dvh flex-1 place-items-center bg-white font-['Segoe_UI',Arial,sans-serif] text-[#171717]">
    <div className="grid w-full max-w-[1440px] items-center px-4 py-8 min-[960px]:grid-cols-[minmax(0,584px)_minmax(360px,427px)] min-[960px]:gap-[clamp(40px,10.9vw,157px)] min-[960px]:pl-[min(10.833vw,156px)] min-[960px]:pr-[min(8.056vw,116px)]">
      <div className="hidden min-w-0 min-[960px]:block">
        <EditorialPanel artwork="/login/editorial-artwork.png" alt="Kolase editorial Creative Universe" edition="Creative Universe   2026" credit="Creative   │   PT. Doran Sukses Indonesia" />
      </div>
      <div className="grid min-w-0 justify-items-center"><LoginForm /></div>
    </div>
  </main>;
}