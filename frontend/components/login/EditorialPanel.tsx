import Image from "next/image";

export function BrandFooter({ edition, credit }: { edition: string; credit: string }) {
  return <figcaption className="flex h-[50px] flex-col items-center gap-2 pt-[5px] text-center font-[Arial,sans-serif] text-[13px]/[15px] text-[#626259]">
    <span>{edition}</span><span>{credit}</span>
  </figcaption>;
}

export function EditorialPanel({ artwork, alt, edition, credit }: { artwork: string; alt: string; edition: string; credit: string }) {
  return <figure className="grid w-full max-w-[584px] gap-3.5">
    <Image src={artwork} width={584} height={656} alt={alt} preload unoptimized className="h-auto w-full" />
    <BrandFooter edition={edition} credit={credit} />
  </figure>;
}
