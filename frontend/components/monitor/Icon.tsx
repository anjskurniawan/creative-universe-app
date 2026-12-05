import Image from "next/image";

const iconPaths = {
  agents: "M16 19v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M12 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm7 0a3 3 0 0 1-3 3m0-6a3 3 0 0 1 3 3Z",
  folder: "M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z",
  search: "m21 21-4.3-4.3M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z",
  chevrons: "m8 9 4-4 4 4m-8 6 4 4 4-4",
  right: "m9 6 6 6-6 6",
  close: "m6 6 12 12M18 6 6 18",
  check: "m5 12 4 4L19 6",
};

export function Icon({ name, className = "size-4" }: { name: keyof typeof iconPaths; className?: string }) {
  return <svg aria-hidden="true" className={className} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.65" strokeLinecap="round" strokeLinejoin="round"><path d={iconPaths[name]} /></svg>;
}

export function DesignIcon({ name, size }: { name: string; size: number }) {
  return <Image aria-hidden="true" alt="" src={`/monitor-agent/${name}.svg`} width={size} height={size} className="shrink-0" loading="eager" unoptimized />;
}
